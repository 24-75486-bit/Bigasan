<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSalaryPayoutRequests extends Migration
{
    public function up()
    {
        $this->forge->addColumn('salary_advance_requests', [
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'advance', 'after' => 'employee_id'],
            'period_start' => ['type' => 'DATE', 'null' => true, 'after' => 'request_type'],
        ]);
        $this->db->query("UPDATE salary_advance_requests SET request_type = 'advance' WHERE request_type IS NULL OR request_type = ''");
        $this->db->query('CREATE INDEX idx_salary_requests_type_period ON salary_advance_requests (request_type, period_start, status)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX idx_salary_requests_type_period ON salary_advance_requests');
        $this->forge->dropColumn('salary_advance_requests', ['request_type', 'period_start']);
    }
}
