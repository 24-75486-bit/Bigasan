<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['name', 'category', 'description', 'price', 'unit', 'photo', 'archived_at'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
