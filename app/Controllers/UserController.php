<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\DivisionModel;
use App\Models\PositionModel;
use App\Models\BranchModel;
use CodeIgniter\HTTP\ResponseInterface;

class UserController extends BaseController
{
    protected UserModel $userModel;
    protected DivisionModel $divisionModel;
    protected PositionModel $positionModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->userModel     = new UserModel();
        $this->divisionModel = new DivisionModel();
        $this->positionModel = new PositionModel();
        $this->branchModel   = new BranchModel();
    }

    /**
     * Master Users view
     */
    public function index()
    {
        if (!can_access_action('read', 'master/user')) {
            return $this->show403(t('error_403_note', 'Anda tidak memiliki wewenang untuk mengakses menu Master Pengguna.'));
        }

        $data = [
            'departments'  => $this->divisionModel->getAllDepartments(true),
            'positions'    => $this->positionModel->getAllPositions(true),
            'branches'     => $this->branchModel->getAllBranches(true),
            'page_title'   => t('users_title', 'Manajemen Pengguna & Akun'),
            'current_user' => $this->currentUser,
        ];

        return view('master/user/index', $data);
    }

    /**
     * AJAX endpoint for DataTables
     */
    public function get_data(): ResponseInterface
    {
        if (!can_access_action('read', 'master/user')) {
            return $this->show403(t('error_403_note', 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data Master Pengguna.'));
        }

        $departmentId = $this->request->getGet('department_id');
        $positionId   = $this->request->getGet('position_id');
        $role         = $this->request->getGet('role');

        $users = $this->userModel->getAllUsers(
            !empty($departmentId) ? (int) $departmentId : null,
            !empty($positionId) ? (int) $positionId : null,
            !empty($role) ? trim((string) $role) : null,
            false
        );

        return $this->response->setStatusCode(200)->setJSON([
            'status' => 'success',
            'data'   => $users,
        ]);
    }

    /**
     * Save user (Create / Update)
     */
    public function save(): ResponseInterface
    {
        $id     = $this->request->getPost('id');
        $action = empty($id) ? 'create' : 'update';

        if (!can_access_action($action, 'master/user')) {
            return $this->show403('Akses ditolak: Anda tidak memiliki wewenang untuk ' . ($action === 'create' ? 'menambah' : 'mengubah') . ' pengguna.');
        }

        $username     = strtolower(trim((string) $this->request->getPost('username')));
        $email        = strtolower(trim((string) $this->request->getPost('email')));
        $fullName     = trim((string) $this->request->getPost('full_name'));
        $password     = (string) $this->request->getPost('password');
        $departmentId = $this->request->getPost('department_id') ? (int) $this->request->getPost('department_id') : null;
        $positionId   = $this->request->getPost('position_id') ? (int) $this->request->getPost('position_id') : null;
        $branchId     = $this->request->getPost('branch_id') ? (int) $this->request->getPost('branch_id') : null;
        $employeeId   = trim((string) $this->request->getPost('employee_id'));
        $phone        = trim((string) $this->request->getPost('phone'));
        $role         = trim((string) $this->request->getPost('role'));
        $isActive     = (bool) $this->request->getPost('is_active');

        if (empty($username) || empty($email) || empty($fullName)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Username, email, dan nama lengkap wajib diisi.',
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Format email tidak valid.',
            ]);
        }

        if (!in_array($role, ['superadmin', 'admin_ga', 'employee'], true)) {
            $role = 'employee';
        }

        $currentUserId = (int) ($this->currentUser['id'] ?? session('user_id'));

        // Prevent self-lockout or demoting oneself
        if ($id && (int) $id === $currentUserId) {
            if (!$isActive) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ]);
            }
            if ($role !== 'superadmin') {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Anda tidak dapat menurunkan hak akses Superadmin pada akun Anda sendiri.',
                ]);
            }
        }

        if ($this->userModel->isUsernameExists($username, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Username '{$username}' sudah digunakan oleh akun lain.",
            ]);
        }

        if ($this->userModel->isEmailExists($email, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Alamat email '{$email}' sudah terdaftar.",
            ]);
        }

        $data = [
            'username'      => $username,
            'email'         => $email,
            'full_name'     => $fullName,
            'employee_id'   => !empty($employeeId) ? $employeeId : null,
            'phone'         => !empty($phone) ? preg_replace('/[^0-9+]/', '', $phone) : null,
            'branch_id'     => $branchId,
            'department_id' => $departmentId,
            'position_id'   => $positionId,
            'role'          => $role,
            'is_active'     => $isActive,
        ];

        if (!$id) {
            if (empty($password) || strlen($password) < 6) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => 'Password baru minimal 6 karakter.',
                ]);
            }
            $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        } else {
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status'  => 'error',
                        'message' => 'Password minimal 6 karakter.',
                    ]);
                }
                $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
            }
        }

        $savedId = $this->userModel->saveUser($data, $id ? (int) $id : null);

        if ($savedId) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => $id ? 'Data pengguna berhasil diperbarui.' : 'Pengguna baru berhasil ditambahkan.',
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal menyimpan data pengguna.',
        ]);
    }

    /**
     * Toggle active state
     */
    public function toggle($id): ResponseInterface
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => 'Metode request tidak diizinkan.',
            ]);
        }

        if (!can_access_action('update', 'master/user')) {
            return $this->show403('Akses ditolak: Anda tidak memiliki wewenang untuk mengubah status akun pengguna.');
        }

        $id = (int) $id;
        $currentUserId = (int) ($this->currentUser['id'] ?? session('user_id'));

        if ($id === $currentUserId) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $res = $this->userModel->toggleActive($id);
        if ($res) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Status akun pengguna berhasil diubah.',
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal mengubah status akun pengguna.',
        ]);
    }

    /**
     * Reset password endpoint
     */
    public function reset_password(): ResponseInterface
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => 'Metode request tidak diizinkan.',
            ]);
        }

        if (!can_access_action('update', 'master/user')) {
            return $this->show403('Akses ditolak: Anda tidak memiliki wewenang untuk mereset password pengguna.');
        }

        $id          = (int) $this->request->getPost('id');
        $newPassword = (string) $this->request->getPost('new_password');

        if (empty($id) || empty($newPassword) || strlen($newPassword) < 6) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Password baru minimal 6 karakter.',
            ]);
        }

        $res = $this->userModel->resetPassword($id, $newPassword);
        if ($res) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => 'Password berhasil direset.',
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => 'Gagal mereset password pengguna.',
        ]);
    }
}
