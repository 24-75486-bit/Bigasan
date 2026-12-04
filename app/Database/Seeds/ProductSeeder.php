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
            ['name' => 'Regular Milagrosa', 'category' => 'Regular', 'description' => 'A classic Filipino rice choice with a soft, tender bite and mild flavor that pairs well with everyday dishes.', 'price' => 42, 'unit' => 'kg', 'photo' => 'photo-1586201375761-83865001e31c', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Well Milled Rice', 'category' => 'Well Milled', 'description' => 'Carefully milled white rice with a clean appearance, soft texture, and dependable quality for everyday cooking.', 'price' => 46, 'unit' => 'kg', 'photo' => 'photo-1592997571659-0b21ff64313b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Premium Rice', 'category' => 'Premium', 'description' => 'A carefully selected premium rice with a tender texture and pleasing aroma for special meals or everyday dining.', 'price' => 52, 'unit' => 'kg', 'photo' => 'photo-1536304993881-ff6e9eefa2a6', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sinandomeng', 'category' => 'Regular', 'description' => 'A familiar Filipino rice variety with soft, slightly sticky grains and a clean, mild flavor. A versatile choice for everyday meals.', 'price' => 44, 'unit' => 'kg', 'photo' => 'photo-1574323347407-f5e1ad6d020b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Jasmine Rice', 'category' => 'Premium', 'description' => 'Fragrant long-grain rice with a naturally delicate aroma and a soft, fluffy texture when cooked.', 'price' => 48, 'unit' => 'kg', 'photo' => 'photo-1516684732162-798a0062be99', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Brown Rice', 'category' => 'Well Milled', 'description' => 'A wholesome whole-grain rice with a nutty flavor and pleasantly chewy texture.', 'price' => 56, 'unit' => 'kg', 'photo' => 'photo-1586201375761-83865001e31c', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dinorado Rice', 'category' => 'Premium', 'description' => 'A popular aromatic rice with tender grains and a rich, satisfying taste for daily meals.', 'price' => 50, 'unit' => 'kg', 'photo' => 'photo-1592997571659-0b21ff64313b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Long Grain Rice', 'category' => 'Regular', 'description' => 'Long, separate grains that cook light and fluffy, making them a good match for a wide range of dishes.', 'price' => 40, 'unit' => 'kg', 'photo' => 'photo-1536304993881-ff6e9eefa2a6', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
