<?php

namespace App\Models;

use CodeIgniter\Model;

class SalaryAdvanceRepaymentModel extends Model
{
    protected $table = 'salary_advance_repayments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'employee_id', 'advance_request_id', 'amount', 'salary_period_start',
        'balance_before', 'balance_after', 'recorded_by', 'receipt_email_sent_at',
    ];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
