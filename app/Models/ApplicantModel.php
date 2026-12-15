<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplicantModel extends Model
{
    protected $table = 'job_applicants';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = ['full_name', 'full_name_key', 'birthday', 'email', 'contact_number', 'address', 'position', 'message', 'photo_path', 'status', 'interview_date', 'interview_time', 'interview_email_status', 'interview_email_sent_at', 'archived_at', 'submitted_at', 'reviewed_by', 'reviewed_at', 'employee_id'];
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
}
