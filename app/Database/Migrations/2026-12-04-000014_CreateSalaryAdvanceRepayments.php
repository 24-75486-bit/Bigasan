<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSalaryAdvanceRepayments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'advance_request_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'salary_period_start' => ['type' => 'DATE'],
            'balance_before' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'balance_after' => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'recorded_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'receipt_email_sent_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['employee_id', 'salary_period_start']);
        $this->forge->addKey('advance_request_id');
        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('advance_request_id', 'salary_advance_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('recorded_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('salary_advance_repayments', true);
    }

    public function down()
    {
        $this->forge->dropTable('salary_advance_repayments', true);
    }
}
