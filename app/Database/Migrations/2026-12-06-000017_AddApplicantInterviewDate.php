<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantInterviewDate extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'interview_date' => ['type' => 'DATE', 'null' => true, 'after' => 'status'],
        ]);
        $this->db->query("ALTER TABLE `job_applicants` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'for_review'");
    }

    public function down()
    {
        $this->db->query("UPDATE `job_applicants` SET `status` = 'for_review', `interview_date` = NULL WHERE `status` = 'interview_scheduled'");
        $this->db->query("ALTER TABLE `job_applicants` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'for_review'");
        $this->forge->dropColumn('job_applicants', 'interview_date');
    }
}
