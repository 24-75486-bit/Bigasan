<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemTables extends Migration
{
    public function up()
    {
        $this->createUsers();
        $this->createEmployees();
        $this->createPasswordResets();
        $this->createApplicants();
        $this->createAttendance();
        $this->createPayrollRecords();
        $this->createTransactions();
        $this->createAdvanceRequests();
    }

    private function createUsers(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'role' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'staff'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey(['role', 'status']);
        $this->forge->createTable('users', true);
    }

    private function createEmployees(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'employee_code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'birthday' => ['type' => 'DATE', 'null' => true],
            'position' => ['type' => 'VARCHAR', 'constraint' => 100],
            'basic_salary' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'allowance' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'hire_date' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('employee_code');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('employees', true);
    }

    private function createPasswordResets(): void
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => ['type' => 'DATETIME'],
            'used_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('password_reset_tokens', true);
    }

    private function createApplicants(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'birthday' => ['type' => 'DATE', 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 254],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'position' => ['type' => 'VARCHAR', 'constraint' => 100],
            'message' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'submitted_at' => ['type' => 'DATETIME'],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'submitted_at']);
        $this->forge->addForeignKey('reviewed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('job_applicants', true);
    }

    private function createAttendance(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'attendance_date' => ['type' => 'DATE'],
            'time_in' => ['type' => 'TIME', 'null' => true],
            'time_out' => ['type' => 'TIME', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'present'],
            'note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['employee_id', 'attendance_date']);
        $this->forge->addKey('attendance_date');
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('attendance_records', true);
    }

    private function createPayrollRecords(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'period_start' => ['type' => 'DATE'],
            'period_end' => ['type' => 'DATE'],
            'basic_salary' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'allowances' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'overtime_pay' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'deductions' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'net_pay' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'paid_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['employee_id', 'period_start', 'period_end']);
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payroll_records', true);
    }

    private function createTransactions(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'payroll_record_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'transaction_type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'transaction_date' => ['type' => 'DATE'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'completed'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['employee_id', 'transaction_date']);
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('payroll_record_id', 'payroll_records', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('employee_transactions', true);
    }

    private function createAdvanceRequests(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'requested_at' => ['type' => 'DATETIME'],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'review_note' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['employee_id', 'status']);
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('reviewed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('salary_advance_requests', true);
    }

    public function down()
    {
        $this->forge->dropTable('salary_advance_requests', true);
        $this->forge->dropTable('employee_transactions', true);
        $this->forge->dropTable('payroll_records', true);
        $this->forge->dropTable('attendance_records', true);
        $this->forge->dropTable('job_applicants', true);
        $this->forge->dropTable('password_reset_tokens', true);
        $this->forge->dropTable('employees', true);
        $this->forge->dropTable('users', true);
    }
}
