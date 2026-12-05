<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeAndProductArchives extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'archived_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'status'],
            'archived_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'archived_at'],
            'archived_user_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'archived_status'],
        ]);
        $this->forge->addColumn('products', [
            'archived_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'updated_at'],
        ]);
        $this->db->query('CREATE INDEX `idx_employees_archived_at` ON `employees` (`archived_at`)');
        $this->db->query('CREATE INDEX `idx_products_archived_at` ON `products` (`archived_at`)');
    }

    public function down()
    {
        $this->db->query('DROP INDEX `idx_employees_archived_at` ON `employees`');
        $this->db->query('DROP INDEX `idx_products_archived_at` ON `products`');
        $this->forge->dropColumn('employees', ['archived_user_status', 'archived_status', 'archived_at']);
        $this->forge->dropColumn('products', 'archived_at');
    }
}
