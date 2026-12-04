<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class IntegrainDemoSeeder extends Seeder
{
    public function run()
    {
        $employeesTable = $this->db->table('employees');
        if ($employeesTable->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $employeesTable->insertBatch([
            ['employee_code' => 'EMP-001', 'full_name' => 'Maria Reyes', 'email' => 'maria@example.com', 'contact_number' => '09123456781', 'position' => 'Store Staff', 'basic_salary' => 12000, 'hourly_rate' => 60, 'allowance' => 2000, 'hire_date' => '2024-01-15', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['employee_code' => 'EMP-002', 'full_name' => 'Juan Santos', 'email' => 'juan@example.com', 'contact_number' => '09123456782', 'position' => 'Cashier', 'basic_salary' => 13500, 'hourly_rate' => 60, 'allowance' => 1500, 'hire_date' => '2024-04-01', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['employee_code' => 'EMP-003', 'full_name' => 'Ana Cruz', 'email' => 'ana@example.com', 'contact_number' => '09123456783', 'position' => 'Delivery Staff', 'basic_salary' => 12500, 'hourly_rate' => 80, 'allowance' => 1000, 'hire_date' => '2025-02-10', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $employees = $this->db->table('employees')->select('id, employee_code')->whereIn('employee_code', ['EMP-001', 'EMP-002', 'EMP-003'])->get()->getResultArray();
        $ids = [];
        foreach ($employees as $employee) {
            $ids[$employee['employee_code']] = (int) $employee['id'];
        }

        $this->db->table('attendance_records')->insertBatch([
            ['employee_id' => $ids['EMP-001'], 'attendance_date' => '2026-10-04', 'time_in' => '07:58:00', 'time_out' => null, 'status' => 'present', 'created_at' => $now, 'updated_at' => $now],
            ['employee_id' => $ids['EMP-002'], 'attendance_date' => '2026-10-04', 'time_in' => '08:04:00', 'time_out' => null, 'status' => 'present', 'created_at' => $now, 'updated_at' => $now],
            ['employee_id' => $ids['EMP-003'], 'attendance_date' => '2026-10-04', 'time_in' => null, 'time_out' => null, 'status' => 'absent', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $payrollRows = [];
        foreach ([
            ['EMP-001', 12000, 2000, 0, 0, 14000],
            ['EMP-002', 13500, 1500, 0, 0, 15000],
            ['EMP-003', 12500, 1000, 0, 0, 13500],
        ] as [$code, $basic, $allowance, $overtime, $deductions, $net]) {
            $payrollRows[] = [
                'employee_id' => $ids[$code], 'period_start' => '2026-09-01', 'period_end' => '2026-09-30',
                'basic_salary' => $basic, 'allowances' => $allowance, 'overtime_pay' => $overtime,
                'deductions' => $deductions, 'net_pay' => $net, 'status' => 'paid',
                'paid_at' => '2026-09-30 09:00:00', 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        $this->db->table('payroll_records')->insertBatch($payrollRows);

        $this->db->table('employee_transactions')->insertBatch([
            ['employee_id' => $ids['EMP-001'], 'transaction_type' => 'salary', 'description' => 'September salary', 'amount' => 12000, 'transaction_date' => '2026-09-12', 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
            ['employee_id' => $ids['EMP-001'], 'transaction_type' => 'bonus', 'description' => 'Attendance bonus', 'amount' => 1000, 'transaction_date' => '2026-09-10', 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
            ['employee_id' => $ids['EMP-001'], 'transaction_type' => 'deduction', 'description' => 'Uniform installment', 'amount' => 500, 'transaction_date' => '2026-09-08', 'status' => 'completed', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('salary_advance_requests')->insert([
            'employee_id' => $ids['EMP-001'], 'amount' => 2000, 'reason' => 'Demo request', 'status' => 'pending',
            'requested_at' => '2026-09-28 10:00:00', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->db->table('job_applicants')->insertBatch([
            ['full_name' => 'Carlo Mendoza', 'email' => 'carlo@example.com', 'contact_number' => '09123456784', 'position' => 'Store Staff', 'status' => 'pending', 'submitted_at' => '2026-10-03 09:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['full_name' => 'Lea Garcia', 'email' => 'lea@example.com', 'contact_number' => '09123456785', 'position' => 'Cashier', 'status' => 'pending', 'submitted_at' => '2026-10-02 09:00:00', 'created_at' => $now, 'updated_at' => $now],
            ['full_name' => 'Ramon Dela Cruz', 'email' => 'ramon@example.com', 'contact_number' => '09123456786', 'position' => 'Delivery Staff', 'status' => 'pending', 'submitted_at' => '2026-10-01 09:00:00', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
