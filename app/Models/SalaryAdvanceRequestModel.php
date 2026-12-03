<?php

namespace App\Models;

use CodeIgniter\Model;

class SalaryAdvanceRequestModel extends Model
{
    protected $table = 'salary_advance_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'request_type', 'period_start', 'amount', 'repaid_amount', 'reason', 'status', 'requested_at', 'reviewed_by', 'reviewed_at', 'review_note'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
