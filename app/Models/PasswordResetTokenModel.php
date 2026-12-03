<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetTokenModel extends Model
{
    protected $table = 'password_reset_tokens';
    protected $primaryKey = 'user_id';
    protected $returnType = 'array';
    protected $allowedFields = ['user_id', 'token_hash', 'expires_at', 'used_at', 'attempts', 'created_at'];
    protected $useTimestamps = false;
}
