<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHourlyRateAndAdvanceRepayment extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'hourly_rate' => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 60, 'after' => 'basic_salary'],
        ]);
        $this->forge->addColumn('salary_advance_requests', [
            'repaid_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0, 'after' => 'amount'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('salary_advance_requests', 'repaid_amount');
        $this->forge->dropColumn('employees', 'hourly_rate');
    }
}
