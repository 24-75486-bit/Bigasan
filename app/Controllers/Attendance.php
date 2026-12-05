<?php

namespace App\Controllers;

use App\Models\AttendanceModel;
use App\Models\EmployeeModel;
use App\Libraries\AttendanceService;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class Attendance extends BaseController
{
    private const TZ = 'Asia/Manila';
    private const SHIFT_START = '07:00:00';
    private const SHIFT_END = '19:00:00';

    public function adminAction(int $employeeId): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $employee = model(EmployeeModel::class)->where('status', 'active')->find($employeeId);
        if ($employee === null) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Active employee not found.']);
        }
        $payload = $this->request->getJSON(true);
        $action = is_array($payload) ? ($payload['action'] ?? '') : '';
        if (! in_array($action, ['time_in', 'time_out'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose time in or time out.']);
        }

        $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
        AttendanceService::closeExpiredShifts($now);
        $today = $now->format('Y-m-d');
        $clock = $now->format('H:i:s');
        $records = model(AttendanceModel::class);
        $record = $records->where('employee_id', $employeeId)->where('attendance_date', $today)->first();

        if ($action === 'time_in') {
            if ($clock < self::SHIFT_START || $clock >= self::SHIFT_END) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Time in is available from 7:00 AM until 7:00 PM Manila time.']);
            }
            if ($record !== null && ! empty($record['time_in'])) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'This employee already timed in today.']);
            }
            if ($record === null) {
                try {
                    $saved = $records->insert(['employee_id' => $employeeId, 'attendance_date' => $today, 'time_in' => $clock, 'status' => 'present']);
                } catch (\Throwable $error) {
                    log_message('error', 'Time in could not be saved for employee {id}: {error}', ['id' => $employeeId, 'error' => $error->getMessage()]);
                    $saved = false;
                }
            } else {
                try {
                    $saved = $records->update($record['id'], ['time_in' => $clock, 'status' => 'present']);
                } catch (\Throwable $error) {
                    log_message('error', 'Time in could not be updated for employee {id}: {error}', ['id' => $employeeId, 'error' => $error->getMessage()]);
                    $saved = false;
                }
            }
            if (! $saved) {
                return $this->response->setStatusCode(500)->setJSON(['message' => 'We could not save the time-in record. Please try again.']);
            }
            return $this->response->setJSON(['message' => 'Time in recorded.', 'time' => $now->format('g:i A')]);
        }

        if ($clock >= self::SHIFT_END) {
            if ($record !== null && ($record['time_out'] ?? null) === self::SHIFT_END) {
                return $this->response->setJSON(['message' => 'The shift was automatically closed at 7:00 PM.', 'time' => '7:00 PM']);
            }
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Time out closes automatically at 7:00 PM Manila time.']);
        }
        if ($record === null || empty($record['time_in'])) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Record a time in before timing out.']);
        }
        if (! empty($record['time_out'])) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This employee already timed out today.']);
        }
        try {
            $saved = $records->update($record['id'], ['time_out' => $clock]);
        } catch (\Throwable $error) {
            log_message('error', 'Time out could not be saved for employee {id}: {error}', ['id' => $employeeId, 'error' => $error->getMessage()]);
            $saved = false;
        }
        if (! $saved) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'We could not save the time-out record. Please try again.']);
        }

        $savedRecord = model(AttendanceModel::class)->find((int) $record['id']);
        return $this->response->setJSON([
            'message' => 'Time out recorded.',
            'time' => $now->format('g:i A'),
            'hours' => $savedRecord['hours_worked'] ?? 0,
            'earnings' => $savedRecord['daily_earnings'] ?? 0,
        ]);
    }
}
