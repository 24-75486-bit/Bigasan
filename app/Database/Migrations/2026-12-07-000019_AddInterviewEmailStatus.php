<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInterviewEmailStatus extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'interview_email_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'not_sent', 'after' => 'interview_date'],
            'interview_email_sent_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'interview_email_status'],
        ]);
        $this->db->query("UPDATE `job_applicants` SET `interview_email_status` = 'not_sent' WHERE `status` <> 'interview_scheduled'");
    }

    public function down()
    {
        $this->forge->dropColumn('job_applicants', ['interview_email_sent_at', 'interview_email_status']);
    }
}
