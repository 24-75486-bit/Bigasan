<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantEmployeeForeignKey extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `job_applicants` ADD INDEX `idx_job_applicants_employee_id` (`employee_id`)');
        $this->db->query('ALTER TABLE `job_applicants` ADD CONSTRAINT `fk_job_applicants_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `job_applicants` DROP FOREIGN KEY `fk_job_applicants_employee`');
        $this->db->query('ALTER TABLE `job_applicants` DROP INDEX `idx_job_applicants_employee_id`');
    }
}
