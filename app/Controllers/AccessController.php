<?php

namespace App\Controllers;

use App\Models\RolesModel;
use CodeIgniter\HTTP\ResponseInterface;

class AccessController extends BaseController
{
    protected RolesModel $rolesModel;

    public function __construct()
    {
        $this->rolesModel = new RolesModel();
    }

    private function ensureSuperadmin(string $action = 'read'): ?ResponseInterface
    {
        if (! is_superadmin_role() || ! can_access_action($action, 'master/access')) {
            return $this->show403(t('error_403_note', 'Akses ditolak: Halaman ini khusus Superadmin.'));
        }
        return null;
    }

    public function index()
    {
        if ($denied = $this->ensureSuperadmin()) {
            return $denied;
        }

        $roles          = $this->rolesModel->getAllRoles();
        $selectedRoleId = (int) ($this->request->getGet('role_id') ?: ($roles[0]['id'] ?? 1));
        $roleIds        = array_column($roles, 'id');
        if (! in_array($selectedRoleId, $roleIds, true)) {
            $selectedRoleId = (int) ($roles[0]['id'] ?? 1);
        }

        return view('master/access/index', [
            'page_title'       => t('access_page_title', 'Manajemen Role & Hak Akses'),
            'roles'            => $roles,
            'selected_role_id' => $selectedRoleId,
            'matrix_groups'    => $this->rolesModel->getAccessMatrix($selectedRoleId),
            'current_user'     => $this->currentUser,
        ]);
    }

    public function matrix(int $roleId): ResponseInterface
    {
        if ($denied = $this->ensureSuperadmin()) {
            return $denied;
        }

        $role = $this->rolesModel->find($roleId);
        if (! $role) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('access_role_not_found', 'Role tidak ditemukan.'),
            ]);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'role'   => [
                'id'   => (int) $role['id'],
                'role' => (string) $role['role'],
                'name' => (string) $role['name'],
            ],
            'groups' => $this->rolesModel->getAccessMatrix($roleId),
        ]);
    }

    public function saveMatrix(): ResponseInterface
    {
        if ($denied = $this->ensureSuperadmin('update')) {
            return $denied;
        }

        $roleId      = (int) $this->request->getPost('role_id');
        $permissions = (array) ($this->request->getPost('permissions') ?? []);

        if ($roleId <= 0 || ! $this->rolesModel->find($roleId)) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('access_role_not_found', 'Role tidak ditemukan.'),
            ]);
        }

        $actorId = (int) ($this->currentUser['id'] ?? session('user_id') ?? 1);
        $ok      = $this->rolesModel->saveAccessMatrix($roleId, $permissions, $actorId);

        if (! $ok) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => t('failed_save', 'Gagal menyimpan matriks hak akses.'),
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => t('access_matrix_saved', 'Hak akses role berhasil diperbarui.'),
            'groups'  => $this->rolesModel->getAccessMatrix($roleId),
        ]);
    }

    public function saveRole(): ResponseInterface
    {
        $id       = $this->request->getPost('id');
        $roleId   = (! empty($id) && is_numeric($id)) ? (int) $id : null;
        if ($denied = $this->ensureSuperadmin($roleId ? 'update' : 'create')) {
            return $denied;
        }
        $name     = trim((string) $this->request->getPost('name'));
        $roleCode = $this->request->getPost('role');

        if ($name === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('access_role_name_required', 'Nama role wajib diisi.'),
            ]);
        }

        $res = $this->rolesModel->saveRole($roleId, $name, $roleCode !== null ? (string) $roleCode : null);
        if (! $res['success']) {
            return $this->response->setStatusCode($res['status'] ?? 400)->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'id'      => $res['id'],
            'roles'   => $this->rolesModel->getAllRoles(),
            'message' => $res['message'],
        ]);
    }

    public function deleteRole(int $id): ResponseInterface
    {
        if ($denied = $this->ensureSuperadmin('delete')) {
            return $denied;
        }

        $res = $this->rolesModel->deleteRole($id);
        if (! $res['success']) {
            return $this->response->setStatusCode($res['status'] ?? 400)->setJSON([
                'status'  => 'error',
                'message' => $res['message'],
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'roles'   => $this->rolesModel->getAllRoles(),
            'message' => $res['message'],
        ]);
    }
}
