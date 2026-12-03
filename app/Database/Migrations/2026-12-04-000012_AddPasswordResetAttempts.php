<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordResetAttempts extends Migration
{
    public function up()
    {
        $this->forge->addColumn('password_reset_tokens', [
            'attempts' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 0, 'after' => 'used_at'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('password_reset_tokens', 'attempts');
    }
}
