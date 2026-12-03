<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// Allows saved uploads to use a relative public image path.
class ExpandProductPhotoPath extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('products', [
            'photo' => [
                'name'       => 'photo',
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('products', [
            'photo' => [
                'name'       => 'photo',
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
        ]);
    }
}
