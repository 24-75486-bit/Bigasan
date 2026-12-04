<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductDescriptions extends Migration
{
    public function up()
    {
        $this->forge->addColumn('products', [
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 1000,
                'default'    => '',
            ],
        ]);

        $this->db->query("UPDATE products SET description = CASE
            WHEN LOWER(name) LIKE '%sinandomeng%' THEN 'A familiar Filipino rice variety with soft, slightly sticky grains and a clean, mild flavor. A versatile choice for everyday meals.'
            WHEN LOWER(name) LIKE '%jasmine%' THEN 'Fragrant long-grain rice with a naturally delicate aroma and a soft, fluffy texture when cooked.'
            WHEN LOWER(name) LIKE '%brown%' THEN 'A wholesome whole-grain rice with a nutty flavor and pleasantly chewy texture.'
            WHEN LOWER(name) LIKE '%dinorado%' THEN 'A popular aromatic rice with tender grains and a rich, satisfying taste for daily meals.'
            WHEN LOWER(name) LIKE '%well milled%' THEN 'Carefully milled white rice with a clean appearance, soft texture, and dependable quality for everyday cooking.'
            WHEN LOWER(name) LIKE '%long grain%' THEN 'Long, separate grains that cook light and fluffy, making them a good match for a wide range of dishes.'
            WHEN LOWER(name) LIKE '%premium%' THEN 'A carefully selected premium rice with a tender texture and pleasing aroma for special meals or everyday dining.'
            WHEN LOWER(name) LIKE '%milagrosa%' THEN 'A classic Filipino rice choice with a soft, tender bite and mild flavor that pairs well with everyday dishes.'
            ELSE CONCAT('Quality ', name, ' rice, selected for dependable cooking and a satisfying texture. A versatile choice for family meals.')
        END WHERE description = '' OR description IS NULL");
    }

    public function down()
    {
        $this->forge->dropColumn('products', 'description');
    }
}
