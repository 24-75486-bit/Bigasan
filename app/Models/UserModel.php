<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['full_name', 'email', 'password_hash', 'role', 'status', 'email_verified_at'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
