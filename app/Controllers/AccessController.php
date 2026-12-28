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
            'is_demo_lock'     => ! class_exists(\App\Enterprise\AccessManager::class),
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

        if (class_exists(\App\Enterprise\AccessManager::class)) {
            $actorId = (int) ($this->currentUser['id'] ?? session('user_id') ?? 1);
            return (new \App\Enterprise\AccessManager())->saveMatrix($this->request, $this->response, $this->rolesModel, $actorId);
        }

        return $this->response->setStatusCode(403)->setJSON([
            'status'  => 'error',
            'message' => t('demo_lock_access_save', 'Dynamic Role & Permission Matrix Editor dikunci pada Edisi Demo Portofolio.'),
        ]);
    }

    public function saveRole(): ResponseInterface
    {
        $id     = $this->request->getPost('id');
        $roleId = (! empty($id) && is_numeric($id)) ? (int) $id : null;
        if ($denied = $this->ensureSuperadmin($roleId ? 'update' : 'create')) {
            return $denied;
        }

        if (class_exists(\App\Enterprise\AccessManager::class)) {
            return (new \App\Enterprise\AccessManager())->saveRole($this->request, $this->response, $this->rolesModel, $roleId);
        }

        return $this->response->setStatusCode(403)->setJSON([
            'status'  => 'error',
            'message' => t('demo_lock_access_save', 'Dynamic Role & Permission Matrix Editor dikunci pada Edisi Demo Portofolio.'),
        ]);
    }

    public function deleteRole(int $id): ResponseInterface
    {
        if ($denied = $this->ensureSuperadmin('delete')) {
            return $denied;
        }

        if (class_exists(\App\Enterprise\AccessManager::class)) {
            return (new \App\Enterprise\AccessManager())->deleteRole($this->response, $this->rolesModel, $id);
        }

        return $this->response->setStatusCode(403)->setJSON([
            'status'  => 'error',
            'message' => t('demo_lock_access_save', 'Dynamic Role & Permission Matrix Editor dikunci pada Edisi Demo Portofolio.'),
        ]);
    }
}
