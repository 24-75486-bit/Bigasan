<?php

namespace App\Controllers;

use App\Models\ApplicantModel;
use App\Models\AttendanceModel;
use App\Models\EmployeeModel;
use App\Models\SalaryAdvanceRequestModel;
use App\Models\UserModel;
use DateTimeImmutable;
use DateTimeZone;

class Home extends BaseController
{
    public function index(): string
    {
        $pendingApplicantCount = model(ApplicantModel::class)
            ->where('status', 'for_review')
            ->countAllResults();

        return view('home', [
            'todayLabel'            => $this->todayLabel(),
            'pendingApplicantCount' => $pendingApplicantCount,
        ]);
    }

    public function adminView(string $module): string|\CodeIgniter\HTTP\ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        $allowedModules = ['dashboard', 'employees', 'attendance', 'applicants', 'salary', 'reports', 'settings'];

        if (! in_array($module, $allowedModules, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [];
        if ($module === 'dashboard') {
            $data['pendingApplicantCount'] = model(ApplicantModel::class)
                ->where('status', 'for_review')
                ->countAllResults();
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
            $data['canTimeOut'] = $clock >= '19:00:00';
        }
        if ($module === 'salary') {
            $data['salaryRequests'] = db_connect()->table('salary_advance_requests requests')
                ->select('requests.*, employees.full_name, employees.employee_code')
                ->join('employees', 'employees.id = requests.employee_id')
                ->orderBy('requests.requested_at', 'DESC')->get()->getResultArray();
            $data['pendingSalaryRequests'] = count(array_filter($data['salaryRequests'], static fn (array $request): bool => $request['status'] === 'pending'));
            $data['pendingSalaryRequestAmount'] = array_sum(array_map(static fn (array $request): float => $request['status'] === 'pending' ? (float) $request['amount'] : 0.0, $data['salaryRequests']));
        }
        if ($module === 'settings') {
            $data['account'] = model(UserModel::class)->find((int) session()->get('user_id'));
        }

        return view('admin/' . ($module === 'salary' ? 'salary_requests' : $module), $data);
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
        $data = ['todayLabel' => $now->format('l, F j, Y'), 'todayDate' => $now->format('Y-m-d')];
        if ($employee !== null && in_array($module, ['attendance', 'salary', 'overview'], true)) {
            $data['employee'] = $employee;
            $today = $now->format('Y-m-d');
            $data['todayRecord'] = model(AttendanceModel::class)
                ->where('employee_id', $employee['id'])->where('attendance_date', $today)->first();
            $currentMonthStart = $now->format('Y-m-01');
            $currentMonthRecords = model(AttendanceModel::class)
                ->where('employee_id', $employee['id'])->where('attendance_date >=', $currentMonthStart)
                ->where('attendance_date <=', $today)->orderBy('attendance_date', 'DESC')->findAll();
            $data['attendanceRecords'] = $currentMonthRecords;
            $data['monthHours'] = 0.0;
            $data['monthEarnings'] = 0.0;
            $data['presentDays'] = count(array_filter($currentMonthRecords, static fn (array $record): bool => $record['status'] === 'present' && ! empty($record['time_in'])));
            $rate = (float) ($employee['hourly_rate'] ?? 60);
            foreach ($currentMonthRecords as &$record) {
                $hours = Attendance::hours($record['time_in'], $record['time_out'], $today === $record['attendance_date'] ? $now->format('Y-m-d H:i:s') : null);
                $record['hours_worked'] = $hours;
                $record['daily_earnings'] = round($hours * $rate, 2);
                $data['monthHours'] += $hours;
                $data['monthEarnings'] += $record['daily_earnings'];
            }
            unset($record);
            $data['monthHours'] = round($data['monthHours'], 2);
            $data['monthEarnings'] = round($data['monthEarnings'], 2);
            $data['hourlyRate'] = $rate;
            $data['todayHours'] = 0.0;
            if ($data['todayRecord'] !== null) {
                $data['todayHours'] = Attendance::hours($data['todayRecord']['time_in'], $data['todayRecord']['time_out'], $now->format('Y-m-d H:i:s'));
            }
            $data['todayEarnings'] = round($data['todayHours'] * $rate, 2);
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
            $data['salaryClaimable'] = round(max(0, $data['monthEarnings'] - (float) ($claimedSalary['claimed'] ?? 0)), 2);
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

