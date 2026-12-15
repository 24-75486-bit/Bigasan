<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;

class EmployeeArchives extends BaseController
{
    public function archive(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $employees = model(EmployeeModel::class);
        $employee = $employees->find($id);
        if ($employee === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Employee record not found.']);
        if (! empty($employee['archived_at']) || $employee['status'] === 'archived') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This employee is already archived.']);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $user = ! empty($employee['user_id']) ? model(UserModel::class)->find((int) $employee['user_id']) : null;
            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Manila'));
            $saved = $employees->update($id, [
                'archived_at' => $now->format('Y-m-d H:i:s'),
                'archived_status' => $employee['status'],
                'archived_user_status' => $user['status'] ?? null,
                'status' => 'archived',
            ]);
            if (! $saved) throw new \RuntimeException('Employee archive could not be saved.');
            if ($user !== null && ! model(UserModel::class)->update((int) $user['id'], ['status' => 'archived'])) {
                throw new \RuntimeException('Employee login could not be archived.');
            }
            if ($db->transStatus() === false) throw new \RuntimeException('Employee archive could not be completed.');
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not archive employee {id}: {error}', ['id' => $id, 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not archive this employee. Please try again.']);
        }

        return $this->response->setJSON(['message' => 'Employee archived. Their attendance and payroll history are preserved.']);
    }

    public function restore(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }
        $employees = model(EmployeeModel::class);
        $employee = $employees->find($id);
        if ($employee === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Employee record not found.']);
        if (empty($employee['archived_at']) || $employee['status'] !== 'archived') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'This employee is not archived.']);
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $restoredStatus = $employee['archived_status'] ?: 'active';
            if ($restoredStatus === 'archived') $restoredStatus = 'active';
            if (! $employees->update($id, [
                'status' => $restoredStatus,
                'archived_at' => null,
                'archived_status' => null,
                'archived_user_status' => null,
            ])) throw new \RuntimeException('Employee record could not be restored.');

            if (! empty($employee['user_id'])) {
                $user = model(UserModel::class)->find((int) $employee['user_id']);
                if ($user !== null) {
                    $userStatus = $employee['archived_user_status'] ?: 'active';
                    if ($userStatus === 'archived') $userStatus = 'active';
                    if (! model(UserModel::class)->update((int) $user['id'], ['status' => $userStatus])) {
                        throw new \RuntimeException('Employee login could not be restored.');
                    }
                }
            }
            if ($db->transStatus() === false) throw new \RuntimeException('Employee restore could not be completed.');
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not restore employee {id}: {error}', ['id' => $id, 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not restore this employee. Please try again.']);
        }

        return $this->response->setJSON(['message' => 'Employee restored with their original profile and linked account. Existing attendance and payroll history remains connected.']);
    }

    public function permanentDelete(int $id): ResponseInterface
    {
        if (session()->get('role') !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Admin sign-in required.']);
        }

        $employees = model(EmployeeModel::class);
        $employee = $employees->find($id);
        if ($employee === null) return $this->response->setStatusCode(404)->setJSON(['message' => 'Employee not found.']);
        if (empty($employee['archived_at']) || $employee['status'] !== 'archived') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Archive this employee before permanently deleting them.']);
        }

        $photoPath = (string) ($employee['photo_path'] ?? '');
        $db = db_connect();
        $db->transBegin();
        try {
            if (! $employees->delete($id)) throw new \RuntimeException('Employee record could not be deleted.');
            if (! empty($employee['user_id'])) {
                $user = model(UserModel::class)->find((int) $employee['user_id']);
                if ($user !== null && ! model(UserModel::class)->delete((int) $user['id'])) {
                    throw new \RuntimeException('Employee login could not be deleted.');
                }
            }
            if ($db->transStatus() === false) throw new \RuntimeException('Employee data could not be deleted.');
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            log_message('error', 'Could not permanently delete employee {id}: {error}', ['id' => $id, 'error' => $error->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Could not permanently delete this employee and linked login. Please try again.']);
        }

        $photoUsedByApplicant = $photoPath !== '' && $db->table('job_applicants')->where('photo_path', $photoPath)->countAllResults() > 0;
        if (! $photoUsedByApplicant) $this->removeEmployeePhoto($photoPath);
        return $this->response->setJSON(['message' => 'Employee, linked login, attendance, and payroll history permanently deleted.']);
    }

    private function removeEmployeePhoto(string $photoPath): void
    {
        $prefix = 'uploads/applicants/';
        $photoPath = str_replace('\\', '/', $photoPath);
        if (! str_starts_with($photoPath, $prefix)) return;

        $uploadRoot = realpath(FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'applicants');
        $filePath = realpath(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $photoPath));
        if ($uploadRoot === false || $filePath === false || ! is_file($filePath)) return;
        if (! str_starts_with($filePath, $uploadRoot . DIRECTORY_SEPARATOR)) return;
        @unlink($filePath);
    }
}
