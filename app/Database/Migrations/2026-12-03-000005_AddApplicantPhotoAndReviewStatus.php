<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantPhotoAndReviewStatus extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'photo_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'message',
            ],
        ]);
        $this->db->query("UPDATE job_applicants SET status = 'for_review' WHERE status = 'pending'");
    }

    public function down()
    {
        $this->forge->dropColumn('job_applicants', 'photo_path');
    }
}
