<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class NormalizeProductPricesPerKilo extends Migration
{
    public function up()
    {
        $this->db->query("UPDATE products SET price = price / 25, unit = 'kg' WHERE unit = 'sack'");
    }

    public function down()
    {
        // The former per-sack prices cannot be reconstructed after conversion.
    }
}
