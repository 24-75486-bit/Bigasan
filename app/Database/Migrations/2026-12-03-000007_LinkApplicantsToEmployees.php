<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class LinkApplicantsToEmployees extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'contact_number'],
        ]);
        $this->forge->addColumn('job_applicants', [
            'employee_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'reviewed_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('job_applicants', 'employee_id');
        $this->forge->dropColumn('employees', 'photo_path');
    }
}
