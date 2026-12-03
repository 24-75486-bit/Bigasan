<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantAndEmployeeAddress extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true, 'after' => 'contact_number'],
        ]);
        $this->forge->addColumn('employees', [
            'address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true, 'after' => 'contact_number'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('employees', 'address');
        $this->forge->dropColumn('job_applicants', 'address');
    }
}
