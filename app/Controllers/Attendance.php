<?php

namespace App\Controllers;

use App\Models\AttendanceModel;
use App\Models\EmployeeModel;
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
                $records->insert(['employee_id' => $employeeId, 'attendance_date' => $today, 'time_in' => $clock, 'status' => 'present']);
            } else {
                $records->update($record['id'], ['time_in' => $clock, 'status' => 'present']);
            }
            return $this->response->setJSON(['message' => 'Time in recorded.', 'time' => $now->format('g:i A')]);
        }

        if ($clock < self::SHIFT_END) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Time out becomes available at 7:00 PM Manila time.']);
        }
        if ($record === null || empty($record['time_in'])) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Record a time in before timing out.']);
        }
        if (! empty($record['time_out'])) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This employee already timed out today.']);
        }
        $records->update($record['id'], ['time_out' => $clock]);
        return $this->response->setJSON(['message' => 'Time out recorded.', 'time' => $now->format('g:i A')]);
    }

    public static function hours(?string $timeIn, ?string $timeOut, ?string $today = null): float
    {
        if (empty($timeIn)) return 0.0;
        $start = strtotime($timeIn);
        $end = ! empty($timeOut) ? strtotime($timeOut) : ($today !== null ? strtotime($today) : false);
        if ($start === false || $end === false || $end <= $start) return 0.0;
        return round(($end - $start) / 3600, 2);
    }
}
