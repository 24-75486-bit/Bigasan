<?php

namespace App\Libraries;

use App\Models\AttendanceModel;
use DateTimeImmutable;
use DateTimeZone;

final class AttendanceService
{
    private const TIMEZONE = 'Asia/Manila';
    private const SHIFT_END = '19:00:00';

    public static function closeExpiredShifts(?DateTimeImmutable $now = null): int
    {
        $zone = new DateTimeZone(self::TIMEZONE);
        $now ??= new DateTimeImmutable('now', $zone);
        $endOfShiftReached = $now->format('H:i:s') >= self::SHIFT_END;

        $query = db_connect()->table('attendance_records')
            ->where('status', 'present')
            ->where('time_in IS NOT NULL', null, false)
            ->where('time_out', null);
        if ($endOfShiftReached) {
            $query->where('attendance_date <=', $now->format('Y-m-d'));
        } else {
            $query->where('attendance_date <', $now->format('Y-m-d'));
        }
        $openRecords = $query->get()->getResultArray();
        if ($openRecords === []) return 0;

        $attendance = model(AttendanceModel::class);
        $closed = 0;
        foreach ($openRecords as $record) {
            if ($attendance->update((int) $record['id'], ['time_out' => self::SHIFT_END])) {
                $closed++;
                continue;
            }

            log_message('error', 'Could not automatically close attendance record {id}.', ['id' => $record['id']]);
        }

        return $closed;
    }

    public static function hours(array $record, ?DateTimeImmutable $now = null): float
    {
        if (($record['status'] ?? '') !== 'present' || empty($record['time_in']) || empty($record['attendance_date'])) {
            return 0.0;
        }

        if (! empty($record['time_out']) && array_key_exists('hours_worked', $record)) {
            return max(0.0, (float) $record['hours_worked']);
        }

        $zone = new DateTimeZone(self::TIMEZONE);
        $date = (string) $record['attendance_date'];
        $timeIn = substr((string) $record['time_in'], 0, 8);
        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $timeIn, $zone);
        if ($start === false) return 0.0;

        if (! empty($record['time_out'])) {
            $timeOut = substr((string) $record['time_out'], 0, 8);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $timeOut, $zone);
        } elseif ($now !== null && $date === $now->format('Y-m-d')) {
            $shiftEnd = new DateTimeImmutable($date . ' ' . self::SHIFT_END, $zone);
            $end = $now < $shiftEnd ? $now : $shiftEnd;
        } else {
            return 0.0;
        }

        if ($end === false || $end <= $start) return 0.0;
        return round(($end->getTimestamp() - $start->getTimestamp()) / 3600, 2);
    }

    public static function earnings(array $record, float $hourlyRate, ?DateTimeImmutable $now = null): float
    {
        if (! empty($record['time_out']) && array_key_exists('daily_earnings', $record)) {
            return max(0.0, (float) $record['daily_earnings']);
        }

        return round(self::hours($record, $now) * $hourlyRate, 2);
    }
}
