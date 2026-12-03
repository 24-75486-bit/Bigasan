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
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter an amount greater than zero and below PHP 8,000.']);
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
                    'message' => 'An advance is available after 5 present days and once pay has been computed. Your current attendance is ' . $monthSummary['presentDays'] . ' of 5 days, with PHP ' . number_format($monthSummary['earned'], 2) . ' earned this month.',
                ]);
            }
            $outstanding = $this->outstanding((int) $employee['id']);
            $available = max(0, self::LIMIT - $outstanding);
            if ($available <= 0.009) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'You have reached the PHP 8,000 advance limit. Pay part of your current advance before requesting again.',
                    'outstanding' => round($outstanding, 2), 'available' => 0,
                ]);
            }
            if ($amount > $available) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON([
                    'message' => 'This request would exceed the PHP 8,000 limit. Maximum currently available: PHP ' . number_format($available, 2) . '.',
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
            $available = round(max(0, $summary['earned'] - (float) ($claimed['claimed'] ?? 0)), 2);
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
