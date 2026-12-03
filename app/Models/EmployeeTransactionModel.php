<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeTransactionModel extends Model
{
    protected $table = 'employee_transactions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'payroll_record_id', 'transaction_type', 'description', 'amount', 'transaction_date', 'status'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
