<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table = 'employees';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['user_id', 'employee_code', 'full_name', 'email', 'contact_number', 'address', 'photo_path', 'birthday', 'position', 'basic_salary', 'hourly_rate', 'allowance', 'hire_date', 'status', 'archived_at', 'archived_status', 'archived_user_status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    public static function hourlyRateForPosition(string $position): float
    {
        return str_contains(mb_strtolower(trim($position), 'UTF-8'), 'delivery') ? 80.0 : 60.0;
    }
}
