<?php

namespace App\Controllers;

use App\Models\ApplicantModel;
use App\Models\AttendanceModel;
use App\Models\EmployeeModel;
use App\Models\ProductModel;
use App\Models\SalaryAdvanceRequestModel;
use App\Models\UserModel;
use App\Libraries\AttendanceService;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class Home extends BaseController
{
    public function index(): string
    {
        $pendingApplicantCount = model(ApplicantModel::class)
            ->where('status', 'for_review')
            ->where('archived_at', null)
            ->countAllResults();

        return view('home', [
            'todayLabel'            => $this->todayLabel(),
            'pendingApplicantCount' => $pendingApplicantCount,
            'teamMembers'           => config('Team')->members,
            'homeStats'             => $this->currentHomeStats(),
        ]);
    }

    public function publicStats(): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON($this->currentHomeStats());
    }

    private function currentHomeStats(): array
    {
        return [
            'activeStaffCount' => model(EmployeeModel::class)->where('status', 'active')->where('archived_at', null)->countAllResults(),
            'riceProductCount' => model(ProductModel::class)->where('archived_at', null)->countAllResults(),
        ];
    }

    public function adminView(string $module): string|\CodeIgniter\HTTP\ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        $allowedModules = ['dashboard', 'employees', 'attendance', 'applicants', 'salary', 'reports', 'settings'];

        if (! in_array($module, $allowedModules, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        if (in_array($module, ['dashboard', 'employees', 'attendance', 'reports'], true)) {
            AttendanceService::closeExpiredShifts(new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')));
        }

        $data = [];
        if ($module === 'attendance') {
            $timezone = new DateTimeZone('Asia/Manila');
            $now = new DateTimeImmutable('now', $timezone);
            $today = $now->format('Y-m-d');
            $monthInput = (string) $this->request->getGet('month');
            $monthKey = preg_match('/^\d{4}-\d{2}$/', $monthInput) ? $monthInput : $now->format('Y-m');
            $monthStart = DateTimeImmutable::createFromFormat('!Y-m-d', $monthKey . '-01', $timezone);
            if ($monthStart === false || $monthStart->format('Y-m') !== $monthKey) {
                $monthStart = $now->modify('first day of this month')->setTime(0, 0);
                $monthKey = $monthStart->format('Y-m');
            }
            $monthEnd = $monthStart->modify('last day of this month');
            $employees = model(EmployeeModel::class)->orderBy('full_name')->findAll();
            $employeeById = [];
            foreach ($employees as $employee) $employeeById[(int) $employee['id']] = $employee;
            $records = model(AttendanceModel::class)->where('attendance_date >=', $monthStart->format('Y-m-d'))
                ->where('attendance_date <=', $monthEnd->format('Y-m-d'))->findAll();
            $recordsByDateEmployee = [];
            foreach ($records as $record) $recordsByDateEmployee[$record['attendance_date']][(int) $record['employee_id']] = $record;

            $daysInMonth = (int) $monthEnd->format('j');
            $calendarDays = [];
            for ($dayNumber = 1; $dayNumber <= $daysInMonth; $dayNumber++) {
                $day = $monthStart->setDate((int) $monthStart->format('Y'), (int) $monthStart->format('n'), $dayNumber);
                $date = $day->format('Y-m-d');
                $dailyRows = [];
                foreach ($employees as $employee) {
                    $employeeId = (int) $employee['id'];
                    $employeeActive = $employee['status'] === 'active';
                    $employedByDate = empty($employee['hire_date']) || $employee['hire_date'] <= $date;
                    $record = $recordsByDateEmployee[$date][$employeeId] ?? null;
                    if (! $employeeActive && $record === null) continue;
                    if ($employeeActive && ! $employedByDate) continue;

                    if ($record !== null && $record['status'] === 'present' && ! empty($record['time_in'])) {
                        $status = 'present';
                        $hours = AttendanceService::hours($record, $now);
                    } elseif ($record !== null) {
                        $status = 'absent';
                        $hours = 0.0;
                    } elseif ($date < $today || ($date === $today && $now->format('H:i:s') >= '19:00:00')) {
                        $status = 'absent';
                        $hours = 0.0;
                    } else {
                        $status = $date > $today ? 'upcoming' : 'no-record';
                        $hours = 0.0;
                    }
                    $rate = (float) ($employee['hourly_rate'] ?? 60);
                    $dailyRows[] = [
                        'employeeId' => $employeeId,
                        'name' => $employee['full_name'],
                        'position' => $employee['position'],
                        'status' => $status,
                        'timeIn' => ! empty($record['time_in']) ? date('g:i A', strtotime($record['time_in'])) : '',
                        'timeOut' => ! empty($record['time_out']) ? date('g:i A', strtotime($record['time_out'])) : '',
                        'hours' => round($hours, 2),
                        'pay' => $record !== null ? AttendanceService::earnings($record, $rate, $now) : 0.0,
                    ];
                }
                $presentCount = count(array_filter($dailyRows, static fn (array $row): bool => $row['status'] === 'present'));
                $absentCount = count(array_filter($dailyRows, static fn (array $row): bool => $row['status'] === 'absent'));
                $notRecordedCount = count(array_filter($dailyRows, static fn (array $row): bool => $row['status'] === 'not-recorded'));
                $calendarDays[$date] = [
                    'date' => $date, 'day' => $dayNumber, 'weekday' => (int) $day->format('N'),
                    'present' => $presentCount, 'absent' => $absentCount, 'notRecorded' => $notRecordedCount,
                    'upcoming' => $date > $today, 'rows' => $dailyRows,
                ];
            }

            $dateInput = (string) $this->request->getGet('date');
            if (isset($calendarDays[$dateInput])) {
                $selectedDate = $dateInput;
            } elseif ($monthKey === $now->format('Y-m')) {
                $selectedDate = $today;
            } elseif ($monthStart > $now) {
                $selectedDate = $monthStart->format('Y-m-d');
            } else {
                $selectedDate = $monthEnd->format('Y-m-d');
            }
            $data['attendanceMonth'] = $monthKey;
            $data['attendanceMonthLabel'] = $monthStart->format('F Y');
            $data['attendanceMonthStartWeekday'] = (int) $monthStart->format('N');
            $data['attendanceCalendarDays'] = $calendarDays;
            $data['attendanceSelectedDate'] = $selectedDate;
            $data['attendanceSelectedRows'] = $calendarDays[$selectedDate]['rows'] ?? [];
            $data['attendanceToday'] = $today;
        }
        if ($module === 'dashboard') {
            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
            $today = $now->format('Y-m-d');
            $activeEmployees = model(EmployeeModel::class)->where('status', 'active')->findAll();
            $employeeById = [];
            foreach ($activeEmployees as $employee) $employeeById[(int) $employee['id']] = $employee;
            $payEmployeeById = [];
            foreach (model(EmployeeModel::class)->findAll() as $employee) $payEmployeeById[(int) $employee['id']] = $employee;
            $data['dashboardEmployeeCount'] = count($activeEmployees);

            $todayRecords = model(AttendanceModel::class)->where('attendance_date', $today)->findAll();
            $todayPresentIds = [];
            foreach ($todayRecords as $record) {
                $employeeId = (int) $record['employee_id'];
                if ($record['status'] === 'present' && ! empty($record['time_in']) && isset($employeeById[$employeeId])) $todayPresentIds[$employeeId] = true;
            }
            $data['dashboardPresentToday'] = count($todayPresentIds);
            $data['dashboardAttendanceTotal'] = count(array_filter($activeEmployees, static fn (array $employee): bool => empty($employee['hire_date']) || $employee['hire_date'] <= $today));

            $data['pendingApplicantCount'] = model(ApplicantModel::class)
                ->where('status', 'for_review')
                ->where('archived_at', null)
                ->countAllResults();

            $monthStart = $now->modify('first day of this month')->setTime(0, 0);
            $sixMonthStart = $monthStart->modify('-5 months');
            $attendanceByDate = [];
            $grossByDate = [];
            $grossByMonth = [];
            for ($month = $sixMonthStart; $month <= $monthStart; $month = $month->modify('+1 month')) {
                $grossByMonth[$month->format('Y-m')] = 0.0;
            }
            $records = model(AttendanceModel::class)->where('attendance_date >=', $sixMonthStart->format('Y-m-d'))
                ->where('attendance_date <=', $today)->findAll();
            foreach ($records as $record) {
                if ($record['status'] !== 'present' || empty($record['time_in'])) continue;
                $employeeId = (int) $record['employee_id'];
                if (! isset($payEmployeeById[$employeeId])) continue;
                $date = $record['attendance_date'];
                if (isset($employeeById[$employeeId]) && (empty($employeeById[$employeeId]['hire_date']) || $employeeById[$employeeId]['hire_date'] <= $date)) {
                    $attendanceByDate[$date] = ($attendanceByDate[$date] ?? 0) + 1;
                }
                $hours = AttendanceService::hours($record, $now);
                $gross = AttendanceService::earnings($record, (float) ($payEmployeeById[$employeeId]['hourly_rate'] ?? 60), $now);
                $grossByDate[$date] = ($grossByDate[$date] ?? 0.0) + $gross;
                $monthKey = substr($date, 0, 7);
                if (array_key_exists($monthKey, $grossByMonth)) $grossByMonth[$monthKey] += $gross;
            }

            $deductionsByDate = [];
            $deductionsByMonth = [];
            $repayments = db_connect()->table('salary_advance_repayments')->where('salary_period_start >=', $sixMonthStart->format('Y-m-d'))
                ->where('salary_period_start <=', $monthStart->format('Y-m-d'))->get()->getResultArray();
            foreach ($repayments as $repayment) {
                $monthKey = substr($repayment['salary_period_start'], 0, 7);
                $deductionsByMonth[$monthKey] = ($deductionsByMonth[$monthKey] ?? 0.0) + (float) $repayment['amount'];
                $deductionDate = substr((string) $repayment['created_at'], 0, 10);
                if ($deductionDate >= $monthStart->format('Y-m-d') && $deductionDate <= $today) {
                    $deductionsByDate[$deductionDate] = ($deductionsByDate[$deductionDate] ?? 0.0) + (float) $repayment['amount'];
                }
            }

            $attendanceWeek = [];
            for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
                $day = $now->modify('-' . $daysAgo . ' days');
                $date = $day->format('Y-m-d');
                $staffed = count(array_filter($activeEmployees, static fn (array $employee): bool => empty($employee['hire_date']) || $employee['hire_date'] <= $date));
                $present = (int) ($attendanceByDate[$date] ?? 0);
                $attendanceWeek[] = ['label' => $day->format('D'), 'date' => $day->format('M j'), 'present' => $present, 'absent' => max(0, $staffed - $present)];
            }
            $attendanceMonth = [];
            $monthDays = (int) $now->format('j');
            for ($startDay = 1; $startDay <= $monthDays; $startDay += 7) {
                $endDay = min($monthDays, $startDay + 6);
                $presentTotal = 0;
                $absentTotal = 0;
                for ($dayNumber = $startDay; $dayNumber <= $endDay; $dayNumber++) {
                    $day = $monthStart->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber);
                    $date = $day->format('Y-m-d');
                    $staffed = count(array_filter($activeEmployees, static fn (array $employee): bool => empty($employee['hire_date']) || $employee['hire_date'] <= $date));
                    $present = (int) ($attendanceByDate[$date] ?? 0);
                    $presentTotal += $present;
                    $absentTotal += max(0, $staffed - $present);
                }
                $attendanceMonth[] = ['label' => $startDay . '–' . $endDay, 'date' => $now->format('M'), 'present' => $presentTotal, 'absent' => $absentTotal];
            }
            $data['attendanceWeekSeries'] = $attendanceWeek;
            $data['attendanceMonthSeries'] = $attendanceMonth;

            $payrollSixMonths = [];
            foreach ($grossByMonth as $monthKey => $gross) {
                $monthDate = DateTimeImmutable::createFromFormat('!Y-m', $monthKey, new DateTimeZone('Asia/Manila'));
                $deductions = (float) ($deductionsByMonth[$monthKey] ?? 0);
                $payrollSixMonths[] = [
                    'label' => $monthDate ? $monthDate->format('M') : $monthKey,
                    'gross' => round($gross, 2), 'deductions' => round($deductions, 2),
                    'net' => round(max(0, $gross - $deductions), 2),
                ];
            }
            $payrollCurrentMonth = [];
            for ($startDay = 1; $startDay <= $monthDays; $startDay += 7) {
                $endDay = min($monthDays, $startDay + 6);
                $gross = 0.0;
                $deductions = 0.0;
                for ($dayNumber = $startDay; $dayNumber <= $endDay; $dayNumber++) {
                    $date = $monthStart->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber)->format('Y-m-d');
                    $gross += (float) ($grossByDate[$date] ?? 0);
                    $deductions += (float) ($deductionsByDate[$date] ?? 0);
                }
                $payrollCurrentMonth[] = [
                    'label' => $startDay . '–' . $endDay,
                    'gross' => round($gross, 2), 'deductions' => round($deductions, 2),
                    'net' => round(max(0, $gross - $deductions), 2),
                ];
            }
            $currentMonthGross = (float) ($grossByMonth[$monthStart->format('Y-m')] ?? 0);
            $currentMonthDeductions = (float) ($deductionsByMonth[$monthStart->format('Y-m')] ?? 0);
            $data['dashboardPayrollGross'] = round($currentMonthGross, 2);
            $data['dashboardPayrollDeductions'] = round($currentMonthDeductions, 2);
            $data['dashboardPayrollNet'] = round(max(0, $currentMonthGross - $currentMonthDeductions), 2);
            $data['payrollCurrentMonthSeries'] = $payrollCurrentMonth;
            $data['payrollSixMonthSeries'] = $payrollSixMonths;

            $recentTransactions = [];
            $transactions = db_connect()->table('employee_transactions transactions')
                ->select('transactions.transaction_type, transactions.description, transactions.amount, transactions.transaction_date, transactions.status, employees.full_name')
                ->join('employees', 'employees.id = transactions.employee_id')->orderBy('transactions.transaction_date', 'DESC')
                ->orderBy('transactions.id', 'DESC')->limit(12)->get()->getResultArray();
            foreach ($transactions as $transaction) {
                $recentTransactions[] = [
                    'type' => ucfirst(str_replace('_', ' ', $transaction['transaction_type'])),
                    'description' => $transaction['full_name'] . ' · ' . $transaction['description'],
                    'amount' => strtolower((string) $transaction['transaction_type']) === 'deduction' ? -abs((float) $transaction['amount']) : (float) $transaction['amount'], 'date' => $transaction['transaction_date'],
                    'status' => $transaction['status'], 'timestamp' => strtotime($transaction['transaction_date']),
                ];
            }
            $recentRepayments = db_connect()->table('salary_advance_repayments repayments')
                ->select('repayments.amount, repayments.created_at, employees.full_name')
                ->join('employees', 'employees.id = repayments.employee_id')->orderBy('repayments.created_at', 'DESC')->limit(12)->get()->getResultArray();
            foreach ($recentRepayments as $repayment) {
                $recentTransactions[] = [
                    'type' => 'Advance repayment', 'description' => $repayment['full_name'] . ' · Salary deduction',
                    'amount' => -(float) $repayment['amount'], 'date' => $repayment['created_at'],
                    'status' => 'processed', 'timestamp' => strtotime($repayment['created_at']),
                ];
            }
            $approvedRequests = db_connect()->table('salary_advance_requests requests')
                ->select('requests.request_type, requests.amount, requests.requested_at, requests.reviewed_at, employees.full_name')
                ->join('employees', 'employees.id = requests.employee_id')->where('requests.status', 'approved')
                ->orderBy('requests.reviewed_at', 'DESC')->limit(12)->get()->getResultArray();
            foreach ($approvedRequests as $request) {
                $isAdvance = ($request['request_type'] ?? 'advance') === 'advance';
                $date = $request['reviewed_at'] ?: $request['requested_at'];
                $recentTransactions[] = [
                    'type' => $isAdvance ? 'Salary advance' : 'Salary payout',
                    'description' => $request['full_name'] . ($isAdvance ? ' · Approved advance request' : ' · Approved computed pay request'),
                    'amount' => (float) $request['amount'], 'date' => $date,
                    'status' => 'approved', 'timestamp' => strtotime($date),
                ];
            }
            usort($recentTransactions, static fn (array $left, array $right): int => $right['timestamp'] <=> $left['timestamp']);
            $data['dashboardRecentTransactions'] = array_slice($recentTransactions, 0, 8);
        }
        if ($module === 'employees') {
            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
            $today = $now->format('Y-m-d');
            $clock = $now->format('H:i:s');
            $data['employees'] = model(EmployeeModel::class)->where('status', 'active')->orderBy('full_name')->findAll();
            $todayRecords = model(AttendanceModel::class)->where('attendance_date', $today)->findAll();
            $data['attendanceByEmployee'] = [];
            foreach ($todayRecords as $record) {
                $data['attendanceByEmployee'][(int) $record['employee_id']] = $record;
            }
            $data['todayLabel'] = $now->format('l, M j, Y');
            $data['canTimeIn'] = $clock >= '07:00:00' && $clock < '19:00:00';
            $data['canTimeOut'] = $clock < '19:00:00';
            $employeeIds = array_map(static fn (array $employee): int => (int) $employee['id'], $data['employees']);
            $data['attendanceSummary'] = [];
            foreach ($employeeIds as $employeeId) {
                $data['attendanceSummary'][$employeeId] = ['todayHours' => 0.0, 'todayPay' => 0.0, 'monthHours' => 0.0, 'monthPay' => 0.0, 'monthDeduction' => 0.0, 'advanceBalance' => 0.0];
            }
            if ($employeeIds !== []) {
                $monthRecords = model(AttendanceModel::class)->whereIn('employee_id', $employeeIds)
                    ->where('attendance_date >=', $now->format('Y-m-01'))->where('attendance_date <=', $today)->findAll();
                $rateByEmployee = [];
                foreach ($data['employees'] as $employee) $rateByEmployee[(int) $employee['id']] = (float) ($employee['hourly_rate'] ?? 60);
                foreach ($monthRecords as $record) {
                    $employeeId = (int) $record['employee_id'];
                    if (empty($record['time_in']) || ! isset($data['attendanceSummary'][$employeeId])) continue;
                    $hours = AttendanceService::hours($record, $now);
                    $pay = AttendanceService::earnings($record, $rateByEmployee[$employeeId] ?? 60, $now);
                    $data['attendanceSummary'][$employeeId]['monthHours'] += $hours;
                    $data['attendanceSummary'][$employeeId]['monthPay'] += $pay;
                    if ($today === $record['attendance_date']) {
                        $data['attendanceSummary'][$employeeId]['todayHours'] = $hours;
                        $data['attendanceSummary'][$employeeId]['todayPay'] = $pay;
                    }
                }
                $repaymentTotals = db_connect()->table('salary_advance_repayments')->select('employee_id, SUM(amount) AS total', false)
                    ->whereIn('employee_id', $employeeIds)->where('salary_period_start', $now->format('Y-m-01'))
                    ->groupBy('employee_id')->get()->getResultArray();
                foreach ($repaymentTotals as $repayment) {
                    $data['attendanceSummary'][(int) $repayment['employee_id']]['monthDeduction'] = (float) $repayment['total'];
                }
                $advanceTotals = db_connect()->table('salary_advance_requests')->select('employee_id, SUM(GREATEST(amount - repaid_amount, 0)) AS outstanding', false)
                    ->whereIn('employee_id', $employeeIds)->where('request_type', 'advance')->where('status', 'approved')
                    ->groupBy('employee_id')->get()->getResultArray();
                foreach ($advanceTotals as $advance) {
                    $data['attendanceSummary'][(int) $advance['employee_id']]['advanceBalance'] = (float) $advance['outstanding'];
                }
                foreach ($data['attendanceSummary'] as &$summary) {
                    $summary['monthHours'] = round($summary['monthHours'], 2);
                    $summary['monthPay'] = round($summary['monthPay'], 2);
                    $summary['monthNetPay'] = round(max(0, $summary['monthPay'] - $summary['monthDeduction']), 2);
                }
                unset($summary);
            }
        }
        if ($module === 'salary') {
            $data['salaryRequests'] = db_connect()->table('salary_advance_requests requests')
                ->select('requests.*, employees.full_name, employees.employee_code')
                ->join('employees', 'employees.id = requests.employee_id')
                ->orderBy('requests.requested_at', 'DESC')->get()->getResultArray();
            $data['pendingSalaryRequests'] = count(array_filter($data['salaryRequests'], static fn (array $request): bool => $request['status'] === 'pending'));
            $data['pendingSalaryRequestAmount'] = array_sum(array_map(static fn (array $request): float => $request['status'] === 'pending' ? (float) $request['amount'] : 0.0, $data['salaryRequests']));
        }
        if ($module === 'reports') {
            $data = $this->buildAdminReportsData();
        }
        if ($module === 'settings') {
            $data['account'] = model(UserModel::class)->find((int) session()->get('user_id'));
            $data['archivedEmployees'] = model(EmployeeModel::class)->where('status', 'archived')->where('archived_at IS NOT NULL', null, false)->orderBy('archived_at', 'DESC')->findAll();
            $data['archivedProducts'] = model(ProductModel::class)->where('archived_at IS NOT NULL', null, false)->orderBy('archived_at', 'DESC')->findAll();
            $data['archivedApplicants'] = model(ApplicantModel::class)->where('archived_at IS NOT NULL', null, false)->orderBy('archived_at', 'DESC')->findAll();
            foreach ($data['archivedApplicants'] as &$applicant) {
                $applicant['photo_url'] = ! empty($applicant['photo_path']) ? base_url($applicant['photo_path']) : '';
            }
            unset($applicant);
        }

        $viewName = match ($module) {
            'salary' => 'salary_requests',
            'attendance' => 'attendance_calendar',
            'reports' => 'reports_dashboard',
            default => $module,
        };
        return view('admin/' . $viewName, $data);
    }

    private function buildAdminReportsData(): array
    {
        $timezone = new DateTimeZone('Asia/Manila');
        $now = new DateTimeImmutable('now', $timezone);
        $today = $now->format('Y-m-d');
        $monthStart = $now->modify('first day of this month')->setTime(0, 0);
        $employees = model(EmployeeModel::class)->orderBy('full_name')->findAll();
        $employeeById = [];
        $summaries = [];
        foreach ($employees as $employee) {
            $id = (int) $employee['id'];
            $employeeById[$id] = $employee;
            if (($employee['status'] ?? '') === 'active' && empty($employee['archived_at'])) {
                $summaries[$id] = $this->newReportStaffSummary($employee);
            }
        }

        $records = model(AttendanceModel::class)
            ->where('attendance_date >=', $monthStart->format('Y-m-d'))
            ->where('attendance_date <=', $today)
            ->orderBy('attendance_date', 'DESC')->findAll();
        $recordsByDate = [];
        foreach ($records as $record) {
            $employeeId = (int) $record['employee_id'];
            if (! isset($employeeById[$employeeId])) continue;
            $recordsByDate[$record['attendance_date']][$employeeId] = $record;
            if (! isset($summaries[$employeeId])) $summaries[$employeeId] = $this->newReportStaffSummary($employeeById[$employeeId]);
        }

        $attendanceRows = [];
        $dailyTotals = [];
        $dayCount = (int) $now->format('j');
        for ($dayNumber = 1; $dayNumber <= $dayCount; $dayNumber++) {
            $date = $monthStart->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber)->format('Y-m-d');
            $dailyTotals[$date] = ['present' => 0, 'absent' => 0, 'gross' => 0.0, 'deductions' => 0.0];
            foreach ($employeeById as $employeeId => $employee) {
                $record = $recordsByDate[$date][$employeeId] ?? null;
                $active = ($employee['status'] ?? '') === 'active' && empty($employee['archived_at']);
                if (! $active && $record === null) continue;
                if (! empty($employee['hire_date']) && $employee['hire_date'] > $date) continue;

                if ($record !== null && ($record['status'] ?? '') === 'present' && ! empty($record['time_in'])) {
                    $status = 'present';
                } elseif ($record !== null || $date < $today || ($date === $today && $now->format('H:i:s') >= '19:00:00')) {
                    $status = 'absent';
                } else {
                    $status = 'not-recorded';
                }

                $hours = $status === 'present' ? AttendanceService::hours($record, $now) : 0.0;
                $rate = (float) ($employee['hourly_rate'] ?? EmployeeModel::hourlyRateForPosition((string) ($employee['position'] ?? '')));
                $pay = $status === 'present' ? AttendanceService::earnings($record, $rate, $now) : 0.0;
                $attendanceRows[] = [
                    'name' => (string) $employee['full_name'],
                    'position' => (string) $employee['position'],
                    'date' => $date,
                    'status' => $status,
                    'timeIn' => ! empty($record['time_in']) ? date('g:i A', strtotime($record['time_in'])) : '—',
                    'timeOut' => ! empty($record['time_out']) ? date('g:i A', strtotime($record['time_out'])) : '—',
                    'hours' => round($hours, 2),
                    'pay' => round($pay, 2),
                ];

                if (! isset($summaries[$employeeId])) continue;
                if ($record !== null) $summaries[$employeeId]['records']++;
                if ($status === 'present') {
                    $summaries[$employeeId]['present']++;
                    $summaries[$employeeId]['hours'] += $hours;
                    $summaries[$employeeId]['gross'] += $pay;
                    $dailyTotals[$date]['present']++;
                    $dailyTotals[$date]['gross'] += $pay;
                } elseif ($status === 'absent') {
                    $summaries[$employeeId]['absent']++;
                    $dailyTotals[$date]['absent']++;
                }
            }
        }

        $repayments = db_connect()->table('salary_advance_repayments')
            ->select('employee_id, amount, created_at')
            ->where('salary_period_start', $monthStart->format('Y-m-d'))
            ->get()->getResultArray();
        foreach ($repayments as $repayment) {
            $employeeId = (int) $repayment['employee_id'];
            $amount = (float) $repayment['amount'];
            if (isset($summaries[$employeeId])) $summaries[$employeeId]['deductions'] += $amount;
            $repaymentDate = substr((string) ($repayment['created_at'] ?? ''), 0, 10);
            if (isset($dailyTotals[$repaymentDate])) $dailyTotals[$repaymentDate]['deductions'] += $amount;
        }

        foreach ($summaries as &$summary) {
            $summary['hours'] = round($summary['hours'], 2);
            $summary['gross'] = round($summary['gross'], 2);
            $summary['deductions'] = round($summary['deductions'], 2);
            $summary['net'] = round(max(0, $summary['gross'] - $summary['deductions']), 2);
        }
        unset($summary);
        usort($attendanceRows, static function (array $a, array $b): int {
            $dateOrder = strcmp($b['date'], $a['date']);
            return $dateOrder !== 0 ? $dateOrder : strcasecmp($a['name'], $b['name']);
        });

        $attendanceWeek = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $now->modify('-' . $daysAgo . ' days')->format('Y-m-d');
            $total = $dailyTotals[$date] ?? ['present' => 0, 'absent' => 0];
            $attendanceWeek[] = ['label' => date('D', strtotime($date)), 'date' => date('M j', strtotime($date)), 'present' => $total['present'], 'absent' => $total['absent']];
        }

        $attendanceMonth = [];
        $payrollMonth = [];
        for ($startDay = 1; $startDay <= $dayCount; $startDay += 7) {
            $endDay = min($dayCount, $startDay + 6);
            $present = $absent = 0;
            $gross = $deductions = 0.0;
            for ($dayNumber = $startDay; $dayNumber <= $endDay; $dayNumber++) {
                $date = $monthStart->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber)->format('Y-m-d');
                $present += (int) ($dailyTotals[$date]['present'] ?? 0);
                $absent += (int) ($dailyTotals[$date]['absent'] ?? 0);
                $gross += (float) ($dailyTotals[$date]['gross'] ?? 0);
                $deductions += (float) ($dailyTotals[$date]['deductions'] ?? 0);
            }
            $label = $startDay . '–' . $endDay;
            $attendanceMonth[] = ['label' => $label, 'date' => $now->format('M'), 'present' => $present, 'absent' => $absent];
            $payrollMonth[] = ['label' => $label, 'gross' => round($gross, 2), 'deductions' => round($deductions, 2), 'net' => round(max(0, $gross - $deductions), 2)];
        }

        $summaries = array_values($summaries);
        return [
            'reportMonthLabel' => $monthStart->format('F Y'),
            'reportAttendanceRows' => $attendanceRows,
            'reportStaffSummaries' => $summaries,
            'reportAttendanceRecordCount' => array_sum(array_column($summaries, 'records')),
            'reportPresentCount' => array_sum(array_column($summaries, 'present')),
            'reportAbsentCount' => array_sum(array_column($summaries, 'absent')),
            'reportHoursTotal' => round(array_sum(array_column($summaries, 'hours')), 2),
            'reportGrossTotal' => round(array_sum(array_column($summaries, 'gross')), 2),
            'reportDeductionTotal' => round(array_sum(array_column($summaries, 'deductions')), 2),
            'reportNetTotal' => round(array_sum(array_column($summaries, 'net')), 2),
            'reportAttendanceWeekSeries' => $attendanceWeek,
            'reportAttendanceMonthSeries' => $attendanceMonth,
            'reportPayrollMonthSeries' => $payrollMonth,
        ];
    }

    private function newReportStaffSummary(array $employee): array
    {
        return [
            'employeeId' => (int) $employee['id'],
            'name' => (string) $employee['full_name'],
            'position' => (string) $employee['position'],
            'records' => 0,
            'present' => 0,
            'absent' => 0,
            'hours' => 0.0,
            'gross' => 0.0,
            'deductions' => 0.0,
            'net' => 0.0,
        ];
    }

    public function staffView(string $module): string|\CodeIgniter\HTTP\ResponseInterface
    {
        if (session()->get('role') !== 'staff' || session()->get('password_setup_required')) {
            return $this->response->setStatusCode(403)->setBody('Staff sign-in required.');
        }
        if (session()->get('role') !== 'staff') {
            return $this->response->setStatusCode(403)->setBody('Staff sign-in required.');
        }
        $allowedModules = ['overview', 'transactions', 'attendance', 'salary', 'settings'];

        if (! in_array($module, $allowedModules, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $employee = SalaryAdvances::currentEmployee();
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        if ($employee !== null && in_array($module, ['attendance', 'salary', 'overview'], true)) {
            AttendanceService::closeExpiredShifts($now);
        }
        $data = ['todayLabel' => $now->format('l, F j, Y'), 'todayDate' => $now->format('Y-m-d')];
        if ($employee !== null && in_array($module, ['attendance', 'salary', 'overview'], true)) {
            $data['employee'] = $employee;
            $today = $now->format('Y-m-d');
            $data['todayRecord'] = model(AttendanceModel::class)
                ->where('employee_id', $employee['id'])->where('attendance_date', $today)->first();
            $currentMonthStart = $now->format('Y-m-01');
            $attendanceHistory = model(AttendanceModel::class)
                ->where('employee_id', $employee['id'])->where('attendance_date <=', $today)
                ->orderBy('attendance_date', 'DESC')->findAll();
            $data['monthHours'] = 0.0;
            $data['monthEarnings'] = 0.0;
            $data['presentDays'] = 0;
            $rate = (float) ($employee['hourly_rate'] ?? 60);
            foreach ($attendanceHistory as &$record) {
                $hours = AttendanceService::hours($record, $now);
                $record['hours_worked'] = $hours;
                $record['daily_earnings'] = AttendanceService::earnings($record, $rate, $now);
                if ($record['attendance_date'] >= $currentMonthStart) {
                    if ($record['status'] === 'present' && ! empty($record['time_in'])) $data['presentDays']++;
                    $data['monthHours'] += $hours;
                    $data['monthEarnings'] += $record['daily_earnings'];
                }
            }
            unset($record);
            $data['attendanceRecords'] = $attendanceHistory;
            if ($module === 'overview') {
                $recordsByDate = [];
                foreach ($attendanceHistory as $record) {
                    $recordsByDate[$record['attendance_date']] = $record;
                }
                $attendanceTrend = [];
                $monthDayCount = (int) $now->format('j');
                $hireDate = (string) ($employee['hire_date'] ?? '');
                for ($dayNumber = 1; $dayNumber <= $monthDayCount; $dayNumber++) {
                    $day = $now->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber);
                    $date = $day->format('Y-m-d');
                    if ($hireDate !== '' && $date < $hireDate) continue;
                    $record = $recordsByDate[$date] ?? null;
                    $isPresent = $record !== null && $record['status'] === 'present' && ! empty($record['time_in']);
                    if ($date === $now->format('Y-m-d') && ! $isPresent && $now < $now->setTime(19, 0)) continue;
                    $attendanceTrend[] = [
                        'label' => $day->format('j'),
                        'date' => $day->format('M j'),
                        'present' => $isPresent ? 1 : 0,
                        'absent' => $isPresent ? 0 : 1,
                    ];
                }
                $data['staffAttendanceSeries'] = $attendanceTrend;
                $data['staffAttendanceMonthLabel'] = $now->format('F Y');

                $today = $now->format('Y-m-d');
                $currentMonthStartDate = $now->modify('first day of this month')->setTime(0, 0);
                $sixMonthStart = $currentMonthStartDate->modify('-5 months');
                $dailyPayByDate = [];
                $monthlyGrossByPeriod = [];
                for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
                    $monthStart = $currentMonthStartDate->modify('-' . $monthOffset . ' months');
                    $monthKey = $monthStart->format('Y-m');
                    if ($hireDate !== '' && $monthStart->modify('last day of this month')->format('Y-m-d') < $hireDate) continue;
                    $monthlyGrossByPeriod[$monthKey] = 0.0;
                }
                foreach ($attendanceHistory as $record) {
                    $date = $record['attendance_date'];
                    if ($date > $today || $record['status'] !== 'present' || empty($record['time_in'])) continue;
                    $pay = round((float) ($record['daily_earnings'] ?? 0), 2);
                    if (substr($date, 0, 7) === $now->format('Y-m')) $dailyPayByDate[$date] = $pay;
                    $monthKey = substr($date, 0, 7);
                    if (array_key_exists($monthKey, $monthlyGrossByPeriod)) $monthlyGrossByPeriod[$monthKey] += $pay;
                }
                $dailyPaySeries = [];
                for ($dayNumber = 1; $dayNumber <= (int) $now->format('j'); $dayNumber++) {
                    $day = $now->setDate((int) $now->format('Y'), (int) $now->format('n'), $dayNumber);
                    $date = $day->format('Y-m-d');
                    if ($hireDate !== '' && $date < $hireDate) continue;
                    $dailyPaySeries[] = [
                        'label' => $day->format('j'),
                        'date' => $day->format('M j'),
                        'amount' => (float) ($dailyPayByDate[$date] ?? 0),
                    ];
                }
                $repaymentTotalsByPeriod = [];
                $repaymentRows = db_connect()->table('salary_advance_repayments')
                    ->select('salary_period_start, COALESCE(SUM(amount), 0) AS total', false)
                    ->where('employee_id', (int) $employee['id'])
                    ->where('salary_period_start >=', $sixMonthStart->format('Y-m-d'))
                    ->where('salary_period_start <=', $currentMonthStartDate->format('Y-m-d'))
                    ->groupBy('salary_period_start')->get()->getResultArray();
                foreach ($repaymentRows as $repaymentRow) {
                    $repaymentTotalsByPeriod[substr($repaymentRow['salary_period_start'], 0, 7)] = (float) $repaymentRow['total'];
                }
                $monthlyPaySeries = [];
                foreach ($monthlyGrossByPeriod as $monthKey => $gross) {
                    $monthDate = DateTimeImmutable::createFromFormat('!Y-m', $monthKey, new DateTimeZone('Asia/Manila'));
                    $deductions = (float) ($repaymentTotalsByPeriod[$monthKey] ?? 0);
                    $monthlyPaySeries[] = [
                        'label' => $monthDate->format('M'),
                        'date' => $monthDate->format('F Y'),
                        'gross' => round($gross, 2),
                        'deductions' => round($deductions, 2),
                        'net' => round(max(0, $gross - $deductions), 2),
                    ];
                }
                $data['staffDailyPaySeries'] = $dailyPaySeries;
                $data['staffMonthlyPaySeries'] = $monthlyPaySeries;
            }
            $data['monthAttendanceRecords'] = array_values(array_filter(
                $attendanceHistory,
                static fn (array $record): bool => $record['attendance_date'] >= $currentMonthStart,
            ));
            $data['monthAttendanceRecords'] = array_values(array_filter(
                $attendanceHistory,
                static fn (array $record): bool => $record['attendance_date'] >= $currentMonthStart,
            ));
            $data['monthHours'] = round($data['monthHours'], 2);
            $data['monthEarnings'] = round($data['monthEarnings'], 2);
            $data['hourlyRate'] = $rate;
            $data['todayHours'] = 0.0;
            if ($data['todayRecord'] !== null) {
                $data['todayHours'] = AttendanceService::hours($data['todayRecord'], $now);
            }
            $data['todayEarnings'] = round($data['todayHours'] * $rate, 2);
            $monthRepayments = db_connect()->table('salary_advance_repayments')->select('COALESCE(SUM(amount), 0) AS total', false)
                ->where('employee_id', (int) $employee['id'])->where('salary_period_start', $currentMonthStart)->get()->getRowArray();
            $data['monthDeductions'] = round((float) ($monthRepayments['total'] ?? 0), 2);
            $data['monthNetEarnings'] = round(max(0, $data['monthEarnings'] - $data['monthDeductions']), 2);
            $data['advanceOutstanding'] = SalaryAdvances::outstanding((int) $employee['id']);
            $data['advanceAvailable'] = min(7999.99, max(0, 8000 - $data['advanceOutstanding']));
            $data['advanceEligible'] = $data['presentDays'] >= 5 && $data['monthEarnings'] > 0;
            $data['salaryRequests'] = model(SalaryAdvanceRequestModel::class)
                ->where('employee_id', $employee['id'])->orderBy('requested_at', 'DESC')->findAll(10);
            $claimedSalary = db_connect()->table('salary_advance_requests')
                ->select('COALESCE(SUM(amount), 0) AS claimed', false)
                ->where('employee_id', (int) $employee['id'])->where('request_type', 'salary')
                ->where('period_start', $currentMonthStart)->whereIn('status', ['pending', 'approved'])
                ->get()->getRowArray();
            $data['salaryClaimable'] = round(max(0, $data['monthNetEarnings'] - (float) ($claimedSalary['claimed'] ?? 0)), 2);
        }
        if ($employee !== null && $module === 'transactions') {
            $transactions = db_connect()->table('employee_transactions')->where('employee_id', (int) $employee['id'])
                ->orderBy('transaction_date', 'DESC')->get()->getResultArray();
            $items = [];
            foreach ($transactions as $transaction) {
                $items[] = [
                    'type' => $transaction['transaction_type'], 'description' => $transaction['description'],
                    'date' => $transaction['transaction_date'], 'amount' => (float) $transaction['amount'],
                    'status' => $transaction['status'], 'receipt' => null, 'timestamp' => strtotime($transaction['transaction_date']),
                ];
            }
            $repayments = db_connect()->table('salary_advance_repayments repayments')
                ->select('repayments.*, requests.amount AS advance_amount')
                ->join('salary_advance_requests requests', 'requests.id = repayments.advance_request_id')
                ->where('repayments.employee_id', (int) $employee['id'])->orderBy('repayments.created_at', 'DESC')->get()->getResultArray();
            $currentMonthDeduction = 0.0;
            foreach ($repayments as $repayment) {
                $receiptNumber = 'ADV-RCP-' . str_pad((string) $repayment['id'], 6, '0', STR_PAD_LEFT);
                $items[] = [
                    'type' => 'deduction', 'description' => 'Salary advance repayment · ' . $receiptNumber,
                    'date' => $repayment['created_at'], 'amount' => (float) $repayment['amount'],
                    'status' => 'processed', 'timestamp' => strtotime($repayment['created_at']),
                    'receipt' => [
                        'number' => $receiptNumber, 'amount' => (float) $repayment['amount'],
                        'balanceBefore' => (float) $repayment['balance_before'], 'balanceAfter' => (float) $repayment['balance_after'],
                        'salaryPeriod' => date('F Y', strtotime($repayment['salary_period_start'])),
                        'date' => date('M j, Y g:i A', strtotime($repayment['created_at'])),
                    ],
                ];
                if ($repayment['salary_period_start'] === $now->format('Y-m-01')) $currentMonthDeduction += (float) $repayment['amount'];
            }
            usort($items, static fn (array $left, array $right): int => $right['timestamp'] <=> $left['timestamp']);
            $data['transactions'] = $items;
            $data['transactionDeductionsThisMonth'] = round($currentMonthDeduction, 2);
            $paidClaims = db_connect()->table('salary_advance_requests')->select('COALESCE(SUM(amount), 0) AS total', false)
                ->where('employee_id', (int) $employee['id'])->where('request_type', 'salary')->where('period_start', $now->format('Y-m-01'))
                ->where('status', 'approved')->get()->getRowArray();
            $data['transactionSalaryPaidThisMonth'] = (float) ($paidClaims['total'] ?? 0);
            $data['transactionAdvanceOutstanding'] = SalaryAdvances::outstanding((int) $employee['id']);
        }
        if ($module === 'settings') {
            $data['employee'] = $employee;
        }
        return view('staff/' . $module, $data);
    }

    private function todayLabel(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('l, F j, Y');
    }
}

