<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SetDeliveryHourlyRate extends Migration
{
    public function up()
    {
        $this->db->query("UPDATE employees SET hourly_rate = CASE WHEN LOWER(position) LIKE '%delivery%' THEN 80.00 ELSE 60.00 END");
    }

    public function down()
    {
        $this->db->query("UPDATE employees SET hourly_rate = 60.00 WHERE LOWER(position) LIKE '%delivery%'");
    }
}
