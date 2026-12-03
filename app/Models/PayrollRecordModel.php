<?php

namespace App\Models;

use CodeIgniter\Model;

class PayrollRecordModel extends Model
{
    protected $table = 'payroll_records';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'period_start', 'period_end', 'basic_salary', 'allowances', 'overtime_pay', 'deductions', 'net_pay', 'status', 'paid_at'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
