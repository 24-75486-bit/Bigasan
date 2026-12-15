<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantInterviewTime extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'interview_time' => ['type' => 'TIME', 'null' => true, 'after' => 'interview_date'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('job_applicants', 'interview_time');
    }
}
