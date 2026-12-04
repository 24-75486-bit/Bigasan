<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\AttendanceModel;
use App\Models\SalaryAdvanceRequestModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class SalaryAdvances extends BaseController
{
    private const LIMIT = 8000.00;
    private const TZ = 'Asia/Manila';

    public function create(): ResponseInterface
    {
        if (session()->get('role') !== 'staff' || session()->get('password_setup_required')) {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Staff sign-in required.']);
        }
        $employee = $this->currentEmployee();
        if ($employee === null) {
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Staff employee account is not linked.']);
        }
        $payload = $this->request->getJSON(true);
        $amount = is_array($payload) ? filter_var($payload['amount'] ?? null, FILTER_VALIDATE_FLOAT) : false;
        if ($amount !== false) {
            $amount = round((float) $amount, 2);
        }
        if ($amount === false || $amount <= 0 || $amount >= self::LIMIT) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter an amount greater than zero and below ₱8,000.']);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            // Serialize advance requests for this employee so parallel submits cannot pass the cap.
            $db->query('SELECT id FROM employees WHERE id = ? FOR UPDATE', [(int) $employee['id']]);
            $monthSummary = self::monthSummary((int) $employee['id'], new DateTimeImmutable('now', new DateTimeZone(self::TZ)));
            if ($monthSummary['presentDays'] < 5 || $monthSummary['earned'] <= 0) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'You can request an advance after 5 present days and once your pay is calculated. You have ' . $monthSummary['presentDays'] . ' of 5 present days and ₱' . number_format($monthSummary['earned'], 2) . ' in calculated pay this month.',
                ]);
            }
            $outstanding = $this->outstanding((int) $employee['id']);
            $available = max(0, self::LIMIT - $outstanding);
            if ($available <= 0.009) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'You have reached the ₱8,000 advance limit. Repay part of your current balance before requesting another advance.',
                    'outstanding' => round($outstanding, 2), 'available' => 0,
                ]);
            }
            if ($amount > $available) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'This request would exceed the ₱8,000 limit. The maximum currently available is ₱' . number_format($available, 2) . '.',
                    'outstanding' => round($outstanding, 2), 'available' => round($available, 2),
                ]);
            }
            $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
            model(SalaryAdvanceRequestModel::class)->insert([
                'employee_id' => (int) $employee['id'],
                'request_type' => 'advance',
                'amount' => round((float) $amount, 2),
                'repaid_amount' => 0,
                'status' => 'pending',
                'requested_at' => $now->format('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Could not save request.');
            }
            $db->transCommit();
            return $this->response->setStatusCode(201)->setJSON(['message' => 'Advance request saved for review.']);
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not create salary advance request: {error}', ['error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save the advance request. Try again.']);
        }
    }

    public function claimSalary(): ResponseInterface
    {
        if (session()->get('role') !== 'staff' || session()->get('password_setup_required')) {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Staff sign-in required.']);
        }
        $employee = $this->currentEmployee();
        if ($employee === null) {
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Staff employee account is not linked.']);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $db->query('SELECT id FROM employees WHERE id = ? FOR UPDATE', [(int) $employee['id']]);
            $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
            $periodStart = $now->format('Y-m-01');
            $summary = self::monthSummary((int) $employee['id'], $now);
            $claimed = $db->table('salary_advance_requests')->select('COALESCE(SUM(amount), 0) AS claimed', false)
                ->where('employee_id', (int) $employee['id'])->where('request_type', 'salary')
                ->where('period_start', $periodStart)->whereIn('status', ['pending', 'approved'])
                ->get()->getRowArray();
            $deducted = $db->table('salary_advance_repayments')->select('COALESCE(SUM(amount), 0) AS deducted', false)
                ->where('employee_id', (int) $employee['id'])->where('salary_period_start', $periodStart)
                ->get()->getRowArray();
            $available = round(max(0, $summary['earned'] - (float) ($claimed['claimed'] ?? 0) - (float) ($deducted['deducted'] ?? 0)), 2);
            if ($available <= 0) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON(['message' => 'There is no computed salary available to request yet.']);
            }

            model(SalaryAdvanceRequestModel::class)->insert([
                'employee_id' => (int) $employee['id'],
                'request_type' => 'salary',
                'period_start' => $periodStart,
                'amount' => $available,
                'repaid_amount' => 0,
                'status' => 'pending',
                'requested_at' => $now->format('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Could not save salary request.');
            }
            $db->transCommit();
            return $this->response->setStatusCode(201)->setJSON(['message' => 'Computed salary request sent for admin review.']);
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not create computed salary request: {error}', ['error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save the salary request. Try again.']);
        }
    }

    public function updateStatus(int $requestId): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $payload = $this->request->getJSON(true);
        $status = is_array($payload) ? ($payload['status'] ?? '') : '';
        if (! in_array($status, ['approved', 'rejected'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose approve or reject.']);
        }
        $requests = model(SalaryAdvanceRequestModel::class);
        $request = $requests->find($requestId);
        if ($request === null) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Salary request not found.']);
        }
        if ($request['status'] !== 'pending') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This salary request has already been reviewed.']);
        }
        $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
        $requests->update($requestId, [
            'status' => $status,
            'reviewed_by' => session()->get('user_id'),
            'reviewed_at' => $now->format('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['message' => 'Salary request ' . $status . '.', 'status' => $status]);
    }

    public function recordRepayment(int $requestId): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $payload = $this->request->getJSON(true);
        $amount = is_array($payload) ? filter_var($payload['amount'] ?? null, FILTER_VALIDATE_FLOAT) : false;
        if ($amount === false || ! is_finite((float) $amount) || (float) $amount <= 0) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid repayment amount greater than zero.']);
        }
        $amount = round((float) $amount, 2);
        $db = db_connect();
        $db->transBegin();
        try {
            $request = $db->query('SELECT * FROM salary_advance_requests WHERE id = ? FOR UPDATE', [$requestId])->getRowArray();
            if ($request === null) {
                $db->transRollback();
                return $this->response->setStatusCode(404)->setJSON(['message' => 'Salary advance request not found.']);
            }
            if ($request['request_type'] !== 'advance' || $request['status'] !== 'approved') {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Only approved salary advances can be repaid.']);
            }

            $employeeId = (int) $request['employee_id'];
            $db->query('SELECT id FROM employees WHERE id = ? FOR UPDATE', [$employeeId]);
            $balanceBefore = round(max(0, (float) $request['amount'] - (float) $request['repaid_amount']), 2);
            if ($amount > $balanceBefore) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON(['message' => 'The repayment cannot be more than the remaining advance balance of ₱' . number_format($balanceBefore, 2) . '.']);
            }

            $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
            $periodStart = $now->format('Y-m-01');
            $summary = self::monthSummary($employeeId, $now);
            $salaryClaims = $db->table('salary_advance_requests')->select('COALESCE(SUM(amount), 0) AS claimed', false)
                ->where('employee_id', $employeeId)->where('request_type', 'salary')
                ->where('period_start', $periodStart)->whereIn('status', ['pending', 'approved'])->get()->getRowArray();
            $previousDeductions = $db->table('salary_advance_repayments')->select('COALESCE(SUM(amount), 0) AS deducted', false)
                ->where('employee_id', $employeeId)->where('salary_period_start', $periodStart)->get()->getRowArray();
            $salaryAvailable = round(max(0, $summary['earned'] - (float) ($salaryClaims['claimed'] ?? 0) - (float) ($previousDeductions['deducted'] ?? 0)), 2);
            if ($amount > $salaryAvailable) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON(['message' => 'The repayment cannot be more than this month’s available calculated pay of ₱' . number_format($salaryAvailable, 2) . '.']);
            }

            $balanceAfter = round($balanceBefore - $amount, 2);
            $repaymentModel = model(\App\Models\SalaryAdvanceRepaymentModel::class);
            $repaymentId = $repaymentModel->insert([
                'employee_id' => $employeeId,
                'advance_request_id' => $requestId,
                'amount' => $amount,
                'salary_period_start' => $periodStart,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'recorded_by' => session()->get('user_id'),
            ], true);
            if (! $repaymentId) throw new \RuntimeException('Could not save repayment receipt.');
            if (! $db->table('salary_advance_requests')->where('id', $requestId)->update(['repaid_amount' => round((float) $request['repaid_amount'] + $amount, 2)])) {
                throw new \RuntimeException('Could not update advance balance.');
            }
            if ($db->transStatus() === false) throw new \RuntimeException('Could not complete repayment.');
            $db->transCommit();

            $employee = model(EmployeeModel::class)->find($employeeId);
            return $this->response->setJSON([
                'message' => 'Salary deduction saved and receipt generated.',
                'receipt' => [
                    'id' => (int) $repaymentId,
                    'number' => 'ADV-RCP-' . str_pad((string) $repaymentId, 6, '0', STR_PAD_LEFT),
                    'employeeName' => $employee['full_name'] ?? '',
                    'employeeEmail' => $employee['email'] ?? '',
                    'amount' => $amount,
                    'balanceBefore' => $balanceBefore,
                    'balanceAfter' => $balanceAfter,
                    'salaryPeriod' => $now->format('F Y'),
                    'date' => $now->format('M j, Y g:i A'),
                ],
            ]);
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not record salary advance repayment {id}: {error}', ['id' => $requestId, 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save the salary deduction. Please try again.']);
        }
    }

    public function emailRepaymentReceipt(int $repaymentId): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $db = db_connect();
        $receipt = $db->table('salary_advance_repayments repayments')
            ->select('repayments.*, employees.full_name, employees.email, employees.employee_code')
            ->join('employees', 'employees.id = repayments.employee_id')
            ->where('repayments.id', $repaymentId)->get()->getRowArray();
        if ($receipt === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Repayment receipt not found.']);
        if (! empty($receipt['receipt_email_sent_at'])) return $this->response->setStatusCode(409)->setJSON(['message' => 'This receipt has already been emailed.']);
        $config = $this->receiptMailerConfig();
        if ($config === null) return $this->response->setStatusCode(503)->setJSON(['message' => 'Receipt emails are unavailable. Please try again later or contact the system administrator.']);

        $number = 'ADV-RCP-' . str_pad((string) $repaymentId, 6, '0', STR_PAD_LEFT);
        $mailer = service('email', $config, false);
        $mailer->setFrom($config['fromEmail'], $config['fromName']);
        $mailer->setTo($receipt['email']);
        $mailer->setSubject('Salary advance repayment receipt ' . $number);
        $mailer->setMailType('html');
        $mailer->setMessage(view('emails/salary_advance_receipt', [
            'receiptNumber' => $number,
            'name' => $receipt['full_name'],
            'employeeCode' => $receipt['employee_code'],
            'email' => $receipt['email'],
            'amount' => (float) $receipt['amount'],
            'balanceBefore' => (float) $receipt['balance_before'],
            'balanceAfter' => (float) $receipt['balance_after'],
            'salaryPeriod' => date('F Y', strtotime($receipt['salary_period_start'])),
            'date' => date('M j, Y g:i A', strtotime($receipt['created_at'])),
        ]));
        if (! $mailer->send()) {
            log_message('error', 'Salary repayment receipt email failed for receipt {id}; SMTP details withheld.', ['id' => $repaymentId]);
            return $this->response->setStatusCode(503)->setJSON(['message' => 'We could not email the receipt. Please try again later or contact the system administrator.']);
        }
        $db->table('salary_advance_repayments')->where('id', $repaymentId)->update([
            'receipt_email_sent_at' => (new DateTimeImmutable('now', new DateTimeZone(self::TZ)))->format('Y-m-d H:i:s'),
        ]);
        return $this->response->setJSON(['message' => 'Receipt emailed to ' . $receipt['email'] . '.']);
    }

    private function receiptMailerConfig(): ?array
    {
        $host = trim((string) env('email.SMTPHost', ''));
        $user = trim((string) env('email.SMTPUser', ''));
        $password = preg_replace('/\s+/', '', trim((string) env('email.SMTPPass', ''))) ?? '';
        $fromEmail = trim((string) env('email.fromEmail', $user));
        if ($host === '' || $user === '' || $password === '' || $fromEmail === '') return null;
        return [
            'protocol' => 'smtp', 'SMTPHost' => $host, 'SMTPUser' => $user, 'SMTPPass' => $password,
            'SMTPAuthMethod' => 'login', 'SMTPPort' => (int) env('email.SMTPPort', 587),
            'SMTPCrypto' => (string) env('email.SMTPCrypto', 'tls'), 'SMTPTimeout' => 15,
            'mailType' => 'html', 'charset' => 'UTF-8', 'wordWrap' => true,
            'fromEmail' => $fromEmail,
            'fromName' => (string) env('email.fromName', 'Jun & Bebot\'s Rice Retailer'),
        ];
    }

    public static function outstanding(int $employeeId): float
    {
        $row = db_connect()->table('salary_advance_requests')
            ->select('COALESCE(SUM(GREATEST(amount - repaid_amount, 0)), 0) AS outstanding', false)
            ->where('employee_id', $employeeId)
            ->where('request_type', 'advance')
            ->whereIn('status', ['pending', 'approved'])
            ->get()->getRowArray();
        return round((float) ($row['outstanding'] ?? 0), 2);
    }

    public static function currentEmployee(): ?array
    {
        $employeeId = session()->get('employee_id');
        $employees = model(EmployeeModel::class);
        if (is_numeric($employeeId)) {
            return $employees->where('status', 'active')->find((int) $employeeId);
        }
        return null;
    }

    private static function monthSummary(int $employeeId, DateTimeImmutable $now): array
    {
        $start = $now->format('Y-m-01');
        $today = $now->format('Y-m-d');
        $records = model(AttendanceModel::class)->where('employee_id', $employeeId)
            ->where('attendance_date >=', $start)->where('attendance_date <=', $today)->findAll();
        $presentDays = 0;
        $earned = 0.0;
        $employee = model(EmployeeModel::class)->find($employeeId);
        $rate = (float) ($employee['hourly_rate'] ?? 60);
        foreach ($records as $record) {
            if ($record['status'] !== 'present' || empty($record['time_in'])) continue;
            $presentDays++;
            $hours = Attendance::hours($record['time_in'], $record['time_out'], $today === $record['attendance_date'] ? $now->format('Y-m-d H:i:s') : null);
            $earned += round($hours * $rate, 2);
        }
        return ['presentDays' => $presentDays, 'earned' => round($earned, 2)];
    }
}
