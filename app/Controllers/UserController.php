<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\DivisionModel;
use App\Models\PositionModel;
use App\Models\BranchModel;
use App\Models\RolesModel;
use CodeIgniter\HTTP\ResponseInterface;

class UserController extends BaseController
{
    protected UserModel $userModel;
    protected DivisionModel $divisionModel;
    protected PositionModel $positionModel;
    protected BranchModel $branchModel;
    protected RolesModel $rolesModel;

    public function __construct()
    {
        $this->userModel     = new UserModel();
        $this->divisionModel = new DivisionModel();
        $this->positionModel = new PositionModel();
        $this->branchModel   = new BranchModel();
        $this->rolesModel    = new RolesModel();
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
            'roles'        => $this->rolesModel->getAllRoles(true),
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
            $actText = ($action === 'create' ? t('create') : t('update'));
            $actNote = str_replace('___', $actText, t('error_403_note_2'));
            return $this->show403($actNote);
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
        $role         = (int) $this->request->getPost('role');
        $isActive     = (bool) $this->request->getPost('is_active');

        if (empty($username) || empty($email) || empty($fullName)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_required_user'),
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('not_valid_email'),
            ]);
        }

        $validRoleIds = array_map('intval', array_column($this->rolesModel->findAll(), 'id'));
        if (!in_array($role, $validRoleIds, true)) {
            $role = 2;
        }

        $currentUserId     = (int) ($this->currentUser['id'] ?? session('user_id'));
        $actorIsSuperadmin = is_superadmin_role();

        // Kunci hierarki: Non-Superadmin dilarang menetapkan role Superadmin (1)
        if (!$actorIsSuperadmin && is_superadmin_role($role)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('superadmin_assign_denied', 'Akses ditolak: Hanya Superadmin yang dapat menetapkan hak akses Superadmin.'),
            ]);
        }

        $targetUser = $id ? $this->userModel->find((int) $id) : null;
        if ($id && !$targetUser) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('user_not_found', 'Pengguna tidak ditemukan.'),
            ]);
        }

        // Kunci hierarki: Non-Superadmin dilarang mengubah akun milik Superadmin
        if ($targetUser && !$actorIsSuperadmin && is_superadmin_role($targetUser['role'] ?? null)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('superadmin_edit_denied', 'Akses ditolak: Anda tidak memiliki wewenang untuk mengubah akun Superadmin.'),
            ]);
        }

        // Jika tidak punya hak 'delete' (nonaktifkan), pertahankan status aktif lama saat edit
        if ($targetUser && !can_access_action('delete', 'master/user')) {
            $isActive = ($targetUser['is_active'] === true || $targetUser['is_active'] === 't' || $targetUser['is_active'] === 'true' || $targetUser['is_active'] == 1);
        }

        // Prevent self-lockout or changing own role
        if ($targetUser && (int) $id === $currentUserId) {
            if (!$isActive) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => t('deactive_own_user'),
                ]);
            }
            if ($role !== (int) $targetUser['role']) {
                return $this->response->setStatusCode(400)->setJSON([
                    'status'  => 'error',
                    'message' => t('downgrade_own_user'),
                ]);
            }
        }

        if ($this->userModel->isUsernameExists($username, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Username '{$username}': " . t('alert_user_1'),
            ]);
        }

        if ($this->userModel->isEmailExists($email, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => "Email '{$email}': " . t('alert_user_2'),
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
                    'message' => t('alert_must_newpw'),
                ]);
            }
            $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
        } else {
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    return $this->response->setStatusCode(400)->setJSON([
                        'status'  => 'error',
                        'message' => t('alert_must_newpw'),
                    ]);
                }
                $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
            }
        }

        $savedId = $this->userModel->saveUser($data, $id ? (int) $id : null);

        if ($savedId) {
            if (isset($data['password_hash']) && (int) $savedId === $currentUserId) {
                session()->set('password_fp', $this->userModel->passwordFingerprint($currentUserId));
            }
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => $id ? t('alert_user_4') : t('alert_user_3'),
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => t('failed_save'),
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
                'message' => t('request_method_alert'),
            ]);
        }

        if (!can_access_action('delete', 'master/user')) {
            return $this->show403(t('error_403_note_3'));
        }

        $id = (int) $id;
        $currentUserId = (int) ($this->currentUser['id'] ?? session('user_id'));

        if ($id === $currentUserId) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('deactive_own_user'),
            ]);
        }

        $targetUser = $this->userModel->find($id);
        if ($targetUser && !is_superadmin_role() && is_superadmin_role($targetUser['role'] ?? null)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('superadmin_toggle_denied', 'Akses ditolak: Anda tidak memiliki wewenang untuk menonaktifkan akun Superadmin.'),
            ]);
        }

        $res = $this->userModel->toggleActive($id);
        if ($res) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => t('alert_user_4'),
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => t('status_fail'),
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
                'message' => t('request_method_alert'),
            ]);
        }

        if (!can_access_action('update', 'master/user')) {
            return $this->show403(t('error_403_note_4'));
        }

        $id          = (int) $this->request->getPost('id');
        $newPassword = (string) $this->request->getPost('new_password');

        if (empty($id) || empty($newPassword) || strlen($newPassword) < 6) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_must_newpw'),
            ]);
        }

        $targetUser = $this->userModel->find($id);
        if ($targetUser && !is_superadmin_role() && is_superadmin_role($targetUser['role'] ?? null)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('superadmin_reset_denied', 'Akses ditolak: Anda tidak memiliki wewenang untuk mereset password akun Superadmin.'),
            ]);
        }

        $res = $this->userModel->resetPassword($id, $newPassword);
        if ($res) {
            if ($id === (int) session('user_id')) {
                session()->set('password_fp', $this->userModel->passwordFingerprint($id));
            }
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => t('password_reset_succes'),
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => t('password_reset_failed'),
        ]);
    }
}
