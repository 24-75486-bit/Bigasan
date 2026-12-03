<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run()
    {
        $table = $this->db->table('products');
        if ($table->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $table->insertBatch([
            ['name' => 'Regular Milagrosa', 'category' => 'Regular', 'price' => 42, 'unit' => 'kg', 'photo' => 'photo-1586201375761-83865001e31c', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Well Milled Rice', 'category' => 'Well Milled', 'price' => 46, 'unit' => 'kg', 'photo' => 'photo-1592997571659-0b21ff64313b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Premium Rice', 'category' => 'Premium', 'price' => 52, 'unit' => 'kg', 'photo' => 'photo-1536304993881-ff6e9eefa2a6', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sinandomeng', 'category' => 'Regular', 'price' => 44, 'unit' => 'kg', 'photo' => 'photo-1574323347407-f5e1ad6d020b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Jasmine Rice', 'category' => 'Premium', 'price' => 48, 'unit' => 'kg', 'photo' => 'photo-1516684732162-798a0062be99', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Brown Rice', 'category' => 'Well Milled', 'price' => 56, 'unit' => 'kg', 'photo' => 'photo-1586201375761-83865001e31c', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dinorado Rice', 'category' => 'Premium', 'price' => 50, 'unit' => 'kg', 'photo' => 'photo-1592997571659-0b21ff64313b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Long Grain Rice', 'category' => 'Regular', 'price' => 40, 'unit' => 'kg', 'photo' => 'photo-1536304993881-ff6e9eefa2a6', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
