<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\PasswordResetTokenModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class Auth extends BaseController
{
    public function sessionState(): ResponseInterface
    {
        $userId = session()->get('user_id');
        if (! is_numeric($userId)) {
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Sign in required.']);
        }

        $user = model(UserModel::class)->find((int) $userId);
        if ($user === null || ! in_array($user['status'], ['active', 'must_change_password'], true)) {
            session()->destroy();
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Your session has expired. Sign in again.']);
        }

        $profile = null;
        $employee = null;
        if ($user['role'] === 'staff') {
            $employee = model(EmployeeModel::class)->where('user_id', $userId)->where('status', 'active')->first();
            if ($employee === null) {
                session()->destroy();
                return $this->response->setStatusCode(401)->setJSON(['message' => 'Staff account is no longer linked to an active employee.']);
            }
            $profile = [
                'name' => $employee['full_name'],
                'email' => $employee['email'],
                'address' => $employee['address'] ?? '',
                'position' => $employee['position'],
                'photo' => $employee['photo_path'] ? base_url($employee['photo_path']) : '',
            ];
        }

        session()->set([
            'role' => $user['role'],
            'employee_id' => $employee === null ? null : (int) $employee['id'],
            'password_setup_required' => $user['status'] === 'must_change_password',
        ]);
        return $this->response->setJSON([
            'role' => $user['role'],
            'name' => $user['full_name'],
            'needsPasswordSetup' => $user['status'] === 'must_change_password',
            'profile' => $profile,
        ]);
    }

    public function login(): ResponseInterface
    {
        $data = $this->request->getJSON(true);
        $email = is_array($data) ? strtolower(trim((string) ($data['email'] ?? ''))) : '';
        $password = is_array($data) ? (string) ($data['password'] ?? '') : '';
        $user = model(UserModel::class)->where('email', $email)->first();

        if ($user === null || ! password_verify($password, $user['password_hash']) || ! in_array($user['status'], ['active', 'must_change_password'], true)) {
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Email or password is incorrect.']);
        }

        $employee = null;
        if ($user['role'] === 'staff') {
            $employee = model(EmployeeModel::class)->where('user_id', $user['id'])->where('status', 'active')->first();
            if ($employee === null) {
                return $this->response->setStatusCode(403)->setJSON(['message' => 'This staff account is not linked to an active employee record. Contact the administrator.']);
            }
        }

        session()->regenerate(true);
        session()->set([
            'user_id' => (int) $user['id'],
            'role' => $user['role'],
            'employee_id' => $employee === null ? null : (int) $employee['id'],
            'password_setup_required' => $user['status'] === 'must_change_password',
        ]);

        if ($user['status'] === 'must_change_password') {
            return $this->response->setJSON([
                'role' => $user['role'],
                'name' => $user['full_name'],
                'needsPasswordSetup' => true,
                'profile' => [
                    'name' => $employee['full_name'],
                    'email' => $employee['email'],
                    'address' => $employee['address'] ?? '',
                    'position' => $employee['position'],
                    'photo' => $employee['photo_path'] ? base_url($employee['photo_path']) : '',
                ],
            ]);
        }

        return $this->response->setJSON([
            'role' => $user['role'],
            'name' => $user['full_name'],
            'profile' => $employee === null ? null : [
                'name' => $employee['full_name'],
                'email' => $employee['email'],
                'address' => $employee['address'] ?? '',
                'position' => $employee['position'],
                'photo' => $employee['photo_path'] ? base_url($employee['photo_path']) : '',
            ],
        ]);
    }

    public function completePasswordSetup(): ResponseInterface
    {
        $userId = session()->get('user_id');
        if (! is_numeric($userId) || session()->get('role') !== 'staff') {
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Sign in with your temporary staff password first.']);
        }

        $userModel = model(UserModel::class);
        $user = $userModel->find((int) $userId);
        if ($user === null || $user['status'] !== 'must_change_password') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This account does not need password setup. Please sign in again.']);
        }

        $data = $this->request->getJSON(true);
        $password = is_array($data) ? (string) ($data['password'] ?? '') : '';
        $confirmation = is_array($data) ? (string) ($data['confirmation'] ?? '') : '';
        if (strlen($password) < 10) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Create a password with at least 10 characters.']);
        }
        if (! hash_equals($password, $confirmation)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The passwords do not match.']);
        }

        if (! $userModel->update((int) $userId, [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
        ])) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save your password. Try again.']);
        }

        session()->regenerate(true);
        session()->remove('password_setup_required');
        return $this->response->setJSON(['message' => 'Password saved.', 'role' => 'staff']);
    }

    public function requestPasswordReset(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        $email = is_array($payload) ? strtolower(trim((string) ($payload['email'] ?? ''))) : '';
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid email address.']);
        }

        $user = model(UserModel::class)->where('email', $email)
            ->whereIn('status', ['active', 'must_change_password'])->first();
        if ($user === null) {
            return $this->response->setJSON(['message' => 'If this email has an account, a reset code has been sent.']);
        }

        $mailerConfig = $this->passwordResetMailerConfig();
        if ($mailerConfig === null) {
            return $this->response->setStatusCode(503)->setJSON(['message' => 'Password reset emails are unavailable. Please try again later or contact the system administrator.']);
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        $code = (string) random_int(100000, 999999);
        $tokens = model(PasswordResetTokenModel::class);
        $tokenData = [
            'user_id' => (int) $user['id'],
            'token_hash' => hash('sha256', $code),
            'expires_at' => $now->modify('+10 minutes')->format('Y-m-d H:i:s'),
            'used_at' => null,
            'attempts' => 0,
            'created_at' => $now->format('Y-m-d H:i:s'),
        ];

        try {
            $existing = $tokens->find((int) $user['id']);
            $saved = $existing === null
                ? $tokens->insert($tokenData, false)
                : $tokens->update((int) $user['id'], $tokenData);
            if (! $saved) {
                throw new \RuntimeException('Could not store reset code.');
            }

            $mailer = service('email', $mailerConfig, false);
            $mailer->setFrom($mailerConfig['fromEmail'], $mailerConfig['fromName']);
            $mailer->setTo($email);
            $mailer->setSubject('Your password reset code');
            $mailer->setMailType('html');
            $mailer->setMessage(view('emails/password_reset_code', [
                'name' => $user['full_name'],
                'code' => $code,
            ]));
            if (! $mailer->send()) {
                $tokens->delete((int) $user['id']);
                // The SMTP transcript can contain the base64-encoded login
                // credentials. Classify it in memory only; never log it.
                $debug = $mailer->printDebugger(['headers']);
                if (preg_match('/\b535\b|failed to authenticate|authentication failed/i', $debug)) {
                    log_message('error', 'Password reset SMTP authentication was rejected for user {id}.', ['id' => $user['id']]);
                } elseif (preg_match('/timed out|connection refused|could not connect|unable to connect/i', $debug)) {
                    log_message('error', 'Password reset SMTP connection failed for user {id}.', ['id' => $user['id']]);
                } else {
                    log_message('error', 'Password reset email could not be sent for user {id}; SMTP details withheld.', ['id' => $user['id']]);
                }
                return $this->response->setStatusCode(503)->setJSON(['message' => 'We could not send a reset code. Please try again later or contact the system administrator.']);
            }
        } catch (\Throwable $error) {
            $tokens->delete((int) $user['id']);
            log_message('error', 'Password reset request failed for user {id}: {error}', ['id' => $user['id'], 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not send the reset code. Try again.']);
        }

        return $this->response->setJSON(['message' => 'If this email has an account, a reset code has been sent.']);
    }

    public function verifyPasswordResetCode(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        $email = is_array($payload) ? strtolower(trim((string) ($payload['email'] ?? ''))) : '';
        $code = is_array($payload) ? trim((string) ($payload['code'] ?? '')) : '';
        if (! preg_match('/^\d{6}$/', $code) || $this->findValidReset($email, $code) === null) {
            return $this->response->setStatusCode(422)->setJSON(['message' => $this->recordFailedCodeAttempt($email) ?? 'Wrong or expired code. Try again or request a new code.']);
        }
        return $this->response->setJSON(['message' => 'Code verified. You can now create a new password.']);
    }

    public function resetPassword(): ResponseInterface
    {
        $payload = $this->request->getJSON(true);
        $email = is_array($payload) ? strtolower(trim((string) ($payload['email'] ?? ''))) : '';
        $code = is_array($payload) ? trim((string) ($payload['code'] ?? '')) : '';
        $password = is_array($payload) ? (string) ($payload['password'] ?? '') : '';
        $confirmation = is_array($payload) ? (string) ($payload['confirmation'] ?? '') : '';

        if (strlen($password) < 10) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Create a password with at least 10 characters.']);
        }
        if (! hash_equals($password, $confirmation)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The passwords do not match.']);
        }
        $reset = $this->findValidReset($email, $code);
        if ($reset === null) {
            return $this->response->setStatusCode(422)->setJSON(['message' => $this->recordFailedCodeAttempt($email) ?? 'Wrong or expired code. Try again or request a new code.']);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $db->query('SELECT user_id FROM password_reset_tokens WHERE user_id = ? FOR UPDATE', [(int) $reset['user']['id']]);
            $reset = $this->findValidReset($email, $code);
            if ($reset === null) {
                $db->transRollback();
                return $this->response->setStatusCode(422)->setJSON(['message' => $this->recordFailedCodeAttempt($email) ?? 'Wrong or expired code. Try again or request a new code.']);
            }
            model(UserModel::class)->update((int) $reset['user']['id'], [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
            model(PasswordResetTokenModel::class)->update((int) $reset['user']['id'], [
                'used_at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Could not save the new password.');
            }
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Password reset could not be saved for user {id}: {error}', ['id' => $reset['user']['id'], 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not save your new password. Try again.']);
        }

        return $this->response->setJSON(['message' => 'Password changed. Sign in with your new password.']);
    }

    private function recordFailedCodeAttempt(string $email): ?string
    {
        $user = model(UserModel::class)->where('email', $email)->whereIn('status', ['active', 'must_change_password'])->first();
        if ($user === null) return null;
        $tokens = model(PasswordResetTokenModel::class);
        $token = $tokens->find((int) $user['id']);
        if ($token === null || $token['used_at'] !== null) return null;
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        if (new DateTimeImmutable($token['expires_at'], new DateTimeZone('Asia/Manila')) <= $now) {
            return 'This code expired. Request a new code.';
        }
        $attempts = (int) ($token['attempts'] ?? 0);
        if ($attempts >= 5) return 'Too many incorrect attempts. Request a new code.';
        $attempts++;
        $tokens->update((int) $user['id'], ['attempts' => $attempts]);
        return $attempts >= 5 ? 'Too many incorrect attempts. Request a new code.' : 'Wrong code. Try again.';
    }

    private function findValidReset(string $email, string $code): ?array
    {
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $user = model(UserModel::class)->where('email', $email)
            ->whereIn('status', ['active', 'must_change_password'])->first();
        if ($user === null) {
            return null;
        }
        $token = model(PasswordResetTokenModel::class)->find((int) $user['id']);
        if ($token === null || $token['used_at'] !== null || (int) ($token['attempts'] ?? 0) >= 5 || ! hash_equals($token['token_hash'], hash('sha256', $code))) {
            return null;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
        if (new DateTimeImmutable($token['expires_at'], new DateTimeZone('Asia/Manila')) <= $now) {
            return null;
        }
        return ['user' => $user, 'token' => $token];
    }

    private function passwordResetMailerConfig(): ?array
    {
        $host = trim((string) env('email.SMTPHost', ''));
        $user = trim((string) env('email.SMTPUser', ''));
        // Keep password reset on the same Gmail SMTP settings as the working
        // applicant hiring email. Older .env files sometimes put the Gmail
        // address itself in SMTPHost instead of smtp.gmail.com.
        if (str_ends_with(strtolower($user), '@gmail.com') && filter_var($host, FILTER_VALIDATE_EMAIL)) {
            $host = 'smtp.gmail.com';
        }
        $password = preg_replace('/\s+/', '', trim((string) env('email.SMTPPass', ''))) ?? '';
        $fromEmail = trim((string) env('email.fromEmail', $user));
        if (filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            $fromEmail = $user;
        }
        if ($host === '' || $user === '' || $password === '' || $fromEmail === '') {
            return null;
        }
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
            'fromEmail' => $fromEmail,
            'fromName' => (string) env('email.fromName', 'Jun & Bebot\'s Rice Retailer'),
        ];
    }

    public function logout(): ResponseInterface
    {
        session()->destroy();
        return $this->response->setJSON(['message' => 'Signed out.']);
    }
}
