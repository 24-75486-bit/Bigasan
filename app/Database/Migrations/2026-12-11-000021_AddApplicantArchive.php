<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantArchive extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'archived_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'interview_email_sent_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('job_applicants', 'archived_at');
    }
}
