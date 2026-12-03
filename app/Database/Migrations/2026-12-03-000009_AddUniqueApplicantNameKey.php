<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUniqueApplicantNameKey extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_applicants', [
            'full_name_key' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'full_name'],
        ]);
        $rows = $this->db->table('job_applicants')->select('id, full_name')->orderBy('id')->get()->getResultArray();
        $seen = [];
        foreach ($rows as $row) {
            $normalized = preg_replace('/\s+/u', ' ', trim((string) $row['full_name'])) ?? trim((string) $row['full_name']);
            $key = mb_strtolower($normalized, 'UTF-8');
            if (isset($seen[$key])) {
                $key = mb_substr($key, 0, 130, 'UTF-8') . '#' . $row['id'];
            } else {
                $seen[$key] = true;
            }
            $this->db->table('job_applicants')->where('id', $row['id'])->update(['full_name_key' => $key]);
        }
        $this->db->query('ALTER TABLE `job_applicants` ADD UNIQUE INDEX `uq_job_applicants_full_name_key` (`full_name_key`)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `job_applicants` DROP INDEX `uq_job_applicants_full_name_key`');
        $this->forge->dropColumn('job_applicants', 'full_name_key');
    }
}
