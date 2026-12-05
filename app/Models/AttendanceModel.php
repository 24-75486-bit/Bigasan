<?php

namespace App\Models;

use CodeIgniter\Model;

class AttendanceModel extends Model
{
    protected $table = 'attendance_records';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'attendance_date', 'time_in', 'time_out', 'hours_worked', 'daily_earnings', 'status', 'note'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
