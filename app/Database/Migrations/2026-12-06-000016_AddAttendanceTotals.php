<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use DateTimeImmutable;
use DateTimeZone;

class AddAttendanceTotals extends Migration
{
    public function up()
    {
        $this->forge->addColumn('attendance_records', [
            'hours_worked' => ['type' => 'DECIMAL', 'constraint' => '7,2', 'default' => 0, 'after' => 'time_out'],
            'daily_earnings' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'hours_worked'],
        ]);

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        $closeThrough = $now->format('H:i:s') >= '19:00:00' ? '<=' : '<';
        $this->db->query(
            "UPDATE attendance_records
             SET time_out = '19:00:00'
             WHERE status = 'present' AND time_in IS NOT NULL AND time_out IS NULL
               AND time_in < '19:00:00' AND attendance_date {$closeThrough} ?",
            [$now->format('Y-m-d')],
        );

        $this->db->query("UPDATE attendance_records AS attendance
            LEFT JOIN employees AS employee ON employee.id = attendance.employee_id
            SET attendance.hours_worked = CASE
                    WHEN attendance.status = 'present' AND attendance.time_in IS NOT NULL AND attendance.time_out IS NOT NULL
                    THEN ROUND(GREATEST(0, TIMESTAMPDIFF(SECOND,
                        TIMESTAMP(attendance.attendance_date, attendance.time_in),
                        TIMESTAMP(attendance.attendance_date, attendance.time_out)
                    )) / 3600, 2)
                    ELSE 0
                END,
                attendance.daily_earnings = CASE
                    WHEN attendance.status = 'present' AND attendance.time_in IS NOT NULL AND attendance.time_out IS NOT NULL
                    THEN ROUND(GREATEST(0, TIMESTAMPDIFF(SECOND,
                        TIMESTAMP(attendance.attendance_date, attendance.time_in),
                        TIMESTAMP(attendance.attendance_date, attendance.time_out)
                    )) / 3600 * COALESCE(employee.hourly_rate, 60), 2)
                    ELSE 0
                END");

        $this->db->query("CREATE TRIGGER trg_attendance_totals_before_insert
            BEFORE INSERT ON attendance_records FOR EACH ROW
            BEGIN
                DECLARE employee_hourly_rate DECIMAL(8,2) DEFAULT 60.00;
                SELECT COALESCE(MAX(hourly_rate), 60.00) INTO employee_hourly_rate
                FROM employees WHERE id = NEW.employee_id;
                IF NEW.status = 'present' AND NEW.time_in IS NOT NULL AND NEW.time_out IS NOT NULL THEN
                    SET NEW.hours_worked = ROUND(GREATEST(0, TIMESTAMPDIFF(SECOND,
                        TIMESTAMP(NEW.attendance_date, NEW.time_in),
                        TIMESTAMP(NEW.attendance_date, NEW.time_out)
                    )) / 3600, 2);
                    SET NEW.daily_earnings = ROUND(NEW.hours_worked * employee_hourly_rate, 2);
                ELSE
                    SET NEW.hours_worked = 0;
                    SET NEW.daily_earnings = 0;
                END IF;
            END");

        $this->db->query("CREATE TRIGGER trg_attendance_totals_before_update
            BEFORE UPDATE ON attendance_records FOR EACH ROW
            BEGIN
                DECLARE employee_hourly_rate DECIMAL(8,2) DEFAULT 60.00;
                SELECT COALESCE(MAX(hourly_rate), 60.00) INTO employee_hourly_rate
                FROM employees WHERE id = NEW.employee_id;
                IF NEW.status = 'present' AND NEW.time_in IS NOT NULL AND NEW.time_out IS NOT NULL THEN
                    SET NEW.hours_worked = ROUND(GREATEST(0, TIMESTAMPDIFF(SECOND,
                        TIMESTAMP(NEW.attendance_date, NEW.time_in),
                        TIMESTAMP(NEW.attendance_date, NEW.time_out)
                    )) / 3600, 2);
                    SET NEW.daily_earnings = ROUND(NEW.hours_worked * employee_hourly_rate, 2);
                ELSE
                    SET NEW.hours_worked = 0;
                    SET NEW.daily_earnings = 0;
                END IF;
            END");
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS trg_attendance_totals_before_update');
        $this->db->query('DROP TRIGGER IF EXISTS trg_attendance_totals_before_insert');
        $this->forge->dropColumn('attendance_records', 'daily_earnings');
        $this->forge->dropColumn('attendance_records', 'hours_worked');
    }
}
