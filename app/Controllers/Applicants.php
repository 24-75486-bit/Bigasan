<?php

namespace App\Controllers;

use App\Models\ApplicantModel;
use App\Models\EmployeeModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class Applicants extends BaseController
{
    private const POSITIONS = ['Store Staff', 'Cashier', 'Delivery Staff'];
    private const IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function create(): ResponseInterface
    {
        $name = trim((string) $this->request->getPost('fullName'));
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        $nameKey = $this->nameKey($name);
        $birthday = trim((string) $this->request->getPost('birthday'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $contactNumber = trim((string) $this->request->getPost('contactNumber'));
        $address = preg_replace('/\s+/u', ' ', trim((string) $this->request->getPost('address'))) ?? trim((string) $this->request->getPost('address'));
        $position = trim((string) $this->request->getPost('position'));

        if ($name === '' || mb_strlen($name) > 150) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter your full name.']);
        }
        $duplicate = false;
        foreach (model(ApplicantModel::class)->select('full_name')->findAll() as $existingApplicant) {
            if ($this->nameKey((string) $existingApplicant['full_name']) === $nameKey) {
                $duplicate = true;
                break;
            }
        }
        if (! $duplicate) {
            foreach (model(EmployeeModel::class)->select('full_name')->findAll() as $existingEmployee) {
                if ($this->nameKey((string) $existingEmployee['full_name']) === $nameKey) {
                    $duplicate = true;
                    break;
                }
            }
        }
        if ($duplicate) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This name already exists. Please check the name or contact the administrator.']);
        }
        $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($birthDate === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $birthDate->format('Y-m-d') !== $birthday) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid birthday.']);
        }
        if ($birthDate > new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'))) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Birthday cannot be in the future.']);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid email address.']);
        }
        if (! preg_match('/^[0-9+() .-]{7,30}$/', $contactNumber)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid contact number.']);
        }
        if ($address === '' || mb_strlen($address) > 500) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter your address (up to 500 characters).']);
        }
        if (! in_array($position, self::POSITIONS, true)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose one of the listed positions.']);
        }

        $photo = $this->request->getFile('photo');
        if ($photo === null || $photo->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Attach your picture to submit the application.']);
        }
        if (! $photo->isValid() || $photo->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The selected picture could not be uploaded.']);
        }
        if ($photo->getSize() > 2 * 1024 * 1024) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a picture smaller than 2 MB.']);
        }

        $mimeType = $photo->getMimeType();
        if (! isset(self::IMAGE_EXTENSIONS[$mimeType])) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Use a JPG, PNG, or WEBP picture.']);
        }

        $uploadDirectory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'applicants';
        if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not prepare picture storage.']);
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . self::IMAGE_EXTENSIONS[$mimeType];
        try {
            $photo->move($uploadDirectory, $fileName);
        } catch (\Throwable $error) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save your picture.']);
        }

        $photoPath = 'uploads/applicants/' . $fileName;
        $model = model(ApplicantModel::class);
        try {
            $applicantId = $model->insert([
                'full_name'     => $name,
                'full_name_key' => $nameKey,
                'birthday'      => $birthday,
                'email'         => $email,
                'contact_number'=> $contactNumber,
                'address'       => $address,
                'position'      => $position,
                'message'       => null,
                'photo_path'    => $photoPath,
                'status'        => 'for_review',
                'submitted_at'  => date('Y-m-d H:i:s'),
            ], true);
        } catch (\Throwable $error) {
            @unlink($uploadDirectory . DIRECTORY_SEPARATOR . $fileName);
            if ((int) $error->getCode() === 1062 || str_contains($error->getMessage(), 'uq_job_applicants_full_name_key')) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'This name already exists. Please check the name or contact the administrator.']);
            }
            log_message('error', 'Could not save application: {error}', ['error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save your application. Please try again.']);
        }

        if (! $applicantId) {
            @unlink($uploadDirectory . DIRECTORY_SEPARATOR . $fileName);
            $dbError = db_connect()->error();
            if ((int) ($dbError['code'] ?? 0) === 1062) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'This name already exists. Please check the name or contact the administrator.']);
            }
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save your application. Please try again.']);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'message' => 'Your application was submitted for review.',
            'id'      => $applicantId,
        ]);
    }

    public function updateStatus(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $applicantModel = model(ApplicantModel::class);
        $applicant = $applicantModel->find($id);
        if ($applicant === null) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Applicant not found.']);
        }

        $data = $this->request->getJSON(true);
        $status = is_array($data) ? ($data['status'] ?? '') : '';
        if ($status === 'interview_scheduled') {
            if (! in_array($applicant['status'], ['for_review', 'interview_scheduled'], true)) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'Only applications awaiting an interview can be scheduled.']);
            }
            $dateValue = trim((string) ($data['interviewDate'] ?? ''));
            $interviewDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue, new DateTimeZone('Asia/Manila'));
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($interviewDate === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $interviewDate->format('Y-m-d') !== $dateValue) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid interview date.']);
            }
            $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
            if ($interviewDate < $today) {
                return $this->response->setStatusCode(422)->setJSON(['message' => 'Interview date must be today or a future date.']);
            }
            $mailerConfig = $this->hiringMailerConfig();
            if ($mailerConfig === null) {
                return $this->response->setStatusCode(503)->setJSON(['message' => 'Interview notifications are unavailable. Contact the system administrator before scheduling.']);
            }
            $mailer = service('email', $mailerConfig, false);
            $mailer->setFrom($mailerConfig['fromEmail'], $mailerConfig['fromName']);
            $mailer->setTo($applicant['email']);
            $mailer->setSubject('Interview invitation - Jun\'s Bebot Bigasan');
            $mailer->setMailType('html');
            $mailer->setMessage(view('emails/interview_invitation', [
                'name' => $applicant['full_name'],
                'position' => $applicant['position'],
                'interviewDate' => $interviewDate->format('l, F j, Y'),
                'storeAddress' => 'Jun Ignacio, Brgy 2, Lian, Batangas',
                'storeName' => "Jun's Bebot Bigasan around Plaza",
            ]));
            if (! $mailer->send()) {
                log_message('error', 'Interview invitation could not be sent for applicant {id}; SMTP details withheld.', ['id' => $id]);
                return $this->response->setStatusCode(503)->setJSON(['message' => 'We could not email the interview details. Check the email settings and try again.']);
            }
            if (! $applicantModel->update($id, [
                'status' => 'interview_scheduled',
                'interview_date' => $dateValue,
            ])) {
                log_message('error', 'Interview date email sent but applicant {id} could not be updated.', ['id' => $id]);
                return $this->response->setStatusCode(500)->setJSON(['message' => 'The interview email was sent, but the application could not be updated. Refresh the page and check its status.']);
            }
            return $this->response->setJSON([
                'message' => 'Interview scheduled and details emailed to the applicant.',
                'status' => 'interview_scheduled',
                'interviewDate' => $interviewDate->format('M j, Y'),
            ]);
        }

        if (! in_array($status, ['accepted', 'rejected'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Schedule an interview before accepting or rejecting this application.']);
        }
        if ($applicant['status'] !== 'interview_scheduled') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Schedule and complete the interview before making a final decision.']);
        }
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
        if (empty($applicant['interview_date']) || new DateTimeImmutable($applicant['interview_date'], new DateTimeZone('Asia/Manila')) > $today) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'The interview date has not arrived yet. Make the final decision after the scheduled interview.']);
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        if ($status === 'rejected') {
            $mailerConfig = $this->hiringMailerConfig();
            if ($mailerConfig === null) {
                return $this->response->setStatusCode(503)->setJSON(['message' => 'Applicant email notifications are unavailable. Contact the system administrator before rejecting this application.']);
            }

            $mailer = service('email', $mailerConfig, false);
            $mailer->setFrom($mailerConfig['fromEmail'], $mailerConfig['fromName']);
            $mailer->setTo($applicant['email']);
            $mailer->setSubject('An update on your application - Jun & Bebot’s Rice Retailer');
            $mailer->setMailType('html');
            $mailer->setMessage(view('emails/application_rejected', [
                'name' => $applicant['full_name'],
                'position' => $applicant['position'],
            ]));
            if (! $mailer->send()) {
                // Never log SMTP debugger output: it can contain encoded credentials.
                log_message('error', 'Applicant update email could not be sent for applicant {id}; SMTP details withheld.', ['id' => $id]);
                return $this->response->setStatusCode(503)->setJSON(['message' => 'We could not email the applicant. Please try again later or contact the system administrator.']);
            }

            $applicantModel->update($id, [
                'status' => 'rejected',
                'reviewed_by' => session()->get('user_id'),
                'reviewed_at' => $now->format('Y-m-d H:i:s'),
            ]);
            return $this->response->setJSON(['message' => 'Applicant rejected and notified by email.', 'status' => 'rejected']);
        }

        $mailerConfig = $this->hiringMailerConfig();
        if ($mailerConfig === null) {
            return $this->response->setStatusCode(503)->setJSON(['message' => 'Hiring emails are unavailable. Contact the system administrator before accepting this application.']);
        }

        if (model(UserModel::class)->where('email', $applicant['email'])->first() !== null) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'An account already uses this applicant email. Resolve the duplicate email before hiring.']);
        }

        $temporaryPassword = $this->temporaryPassword();
        $db = db_connect();
        $db->transBegin();
        try {
            $userId = model(UserModel::class)->insert([
                'full_name' => $applicant['full_name'],
                'email' => $applicant['email'],
                'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                'role' => 'staff',
                'status' => 'must_change_password',
            ], true);
            if (! $userId) throw new \RuntimeException('Could not create the staff login.');

            $employeeCode = 'EMP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            $employeeId = model(EmployeeModel::class)->insert([
                'user_id' => $userId,
                'employee_code' => $employeeCode,
                'full_name' => $applicant['full_name'],
                'email' => $applicant['email'],
                'contact_number' => $applicant['contact_number'],
                'address' => $applicant['address'] ?? '',
                'birthday' => $applicant['birthday'],
                'photo_path' => $applicant['photo_path'],
                'position' => $applicant['position'],
                'basic_salary' => 0,
                'hourly_rate' => EmployeeModel::hourlyRateForPosition((string) $applicant['position']),
                'allowance' => 0,
                'hire_date' => $now->format('Y-m-d'),
                'status' => 'active',
            ], true);
            if (! $employeeId) throw new \RuntimeException('Could not create the employee record.');

            $mailer = service('email', $mailerConfig, false);
            $mailer->setFrom($mailerConfig['fromEmail'], $mailerConfig['fromName']);
            $mailer->setTo($applicant['email']);
            $mailer->setSubject('Congratulations - you have been hired');
            $mailer->setMailType('html');
            $mailer->setMessage(view('emails/hired', [
                'name' => $applicant['full_name'],
                'email' => $applicant['email'],
                'position' => $applicant['position'],
                'temporaryPassword' => $temporaryPassword,
                'loginUrl' => base_url(),
            ]));
            if (! $mailer->send()) {
                // CI's SMTP debug trace includes base64-encoded AUTH credentials.
                // Use it only in memory to classify 535; never write it to logs.
                $debug = $mailer->printDebugger(['headers']);
                if (preg_match('/Failed to auth[\s\S]{0,300}?\b(535)\b/i', $debug, $authFailure)) {
                    log_message('error', 'Hiring email authentication rejected by SMTP provider (535) for applicant {id}.', ['id' => $id]);
                    throw new \RuntimeException('SMTP_AUTH_REJECTED:' . $authFailure[1]);
                }
                log_message('error', 'Hiring email could not be sent for applicant {id}; SMTP debug details withheld.', ['id' => $id]);
                throw new \RuntimeException('Could not send hiring email. Check the SMTP settings in .env.');
            }

            $applicantModel->update($id, [
                'status' => 'accepted',
                'employee_id' => $employeeId,
                'reviewed_by' => session()->get('user_id'),
                'reviewed_at' => $now->format('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) throw new \RuntimeException('Could not finish the hiring record.');
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not hire applicant {id}: {error}', ['id' => $id, 'error' => $error->getMessage()]);
            $message = str_starts_with($error->getMessage(), 'SMTP_AUTH_REJECTED:')
                ? 'We could not send the hiring email. Please ask the system administrator to check the email account settings.'
                : (str_contains($error->getMessage(), 'hiring email')
                    ? 'We could not send the hiring email. Please try again later or contact the system administrator.'
                    : 'We could not complete this hiring decision. Please try again or contact the system administrator.');
            return $this->response->setStatusCode(503)->setJSON(['message' => $message]);
        }

        return $this->response->setJSON([
            'message' => 'Applicant accepted. A staff account and employee record were created, and the login details were emailed.',
            'status' => 'accepted',
        ]);
    }

    private function hiringMailerConfig(): ?array
    {
        $host = trim((string) env('email.SMTPHost', ''));
        $user = trim((string) env('email.SMTPUser', ''));
        // Google displays App Passwords in groups; remove pasted spaces before SMTP AUTH.
        $password = preg_replace('/\s+/', '', trim((string) env('email.SMTPPass', ''))) ?? '';
        $fromEmail = trim((string) env('email.fromEmail', $user));
        if ($host === '' || $user === '' || $password === '' || $fromEmail === '') return null;

        return [
            'protocol' => 'smtp',
            'SMTPHost' => $host,
            'SMTPUser' => $user,
            'SMTPPass' => $password,
            'SMTPAuthMethod' => 'login',
            'SMTPPort' => (int) env('email.SMTPPort', 587),
            'SMTPCrypto' => (string) env('email.SMTPCrypto', 'tls'),
            'SMTPTimeout' => 15,
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'fromEmail' => $fromEmail,
            'fromName' => (string) env('email.fromName', 'Jun & Bebot\'s Rice Retailer'),
        ];
    }

    private function temporaryPassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
        $password = '';
        for ($i = 0; $i < 16; $i++) $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        return $password;
    }

    private function nameKey(string $name): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);
        return mb_strtolower($normalized, 'UTF-8');
    }

    public function adminView(): string|\CodeIgniter\HTTP\ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setBody('Admin sign-in required.');
        }
        $applicants = model(ApplicantModel::class)->orderBy('submitted_at', 'DESC')->findAll();
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
        foreach ($applicants as &$applicant) {
            $applicant['age'] = $applicant['birthday']
                ? (new DateTimeImmutable($applicant['birthday']))->diff($today)->y
                : null;
            $applicant['photo_url'] = ! empty($applicant['photo_path']) ? base_url($applicant['photo_path']) : '';
        }
        unset($applicant);

        return view('admin/applicants', ['applicants' => $applicants]);
    }
}
