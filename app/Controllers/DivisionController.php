<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\DivisionModel;
use CodeIgniter\HTTP\ResponseInterface;

class DivisionController extends BaseController
{
    protected DivisionModel $divisionModel;

    public function __construct()
    {
        $this->divisionModel = new DivisionModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'master/division')) {
            return $this->show403(t('error_403_note'));
        }

        $data = [
            'departments'  => $this->divisionModel->getAllDepartments(),
            'page_title'   => t('nav_master_departments', 'Kelola Master Divisi / Departemen'),
            'current_user' => $this->currentUser,
        ];

        return view('master/division/index', $data);
    }

    /**
     * AJAX endpoint for DataTables
     */
    public function get_data()
    {
        if (!can_access_action('read', 'master/division')) {
            return $this->show403(t('error_403_note'));
        }

        $departments = $this->divisionModel->getAllDepartments();
        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $departments
        ]);
    }

    /**
     * Save Department (Create / Update)
     */
    public function save(): ResponseInterface
    {
        $id     = $this->request->getPost('id');
        $action = empty($id) ? 'create' : 'update';

        if (!can_access_action($action, 'master/division')) {
            return $this->show403(t('error_403_note'));
        }

        $code        = strtoupper(trim((string) $this->request->getPost('code')));
        $name        = trim((string) $this->request->getPost('name'));
        $description = trim((string) $this->request->getPost('description'));
        $isActive    = (bool) $this->request->getPost('is_active');

        if (empty($code) || empty($name)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_division_1')
            ]);
        }

        if ($this->divisionModel->isCodeExists($code, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => t('alert_division_2')
            ]);
        }

        if (!empty($id)) {
            $existing = $this->divisionModel->find((int) $id);
            if (!$existing) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => t('data_not_found', 'Data yang dicari tidak ditemukan.'),
                ]);
            }
            if (!can_access_action('delete', 'master/division')) {
                $isActive = ($existing['is_active'] === true || $existing['is_active'] === 't' || $existing['is_active'] === 'true' || $existing['is_active'] == 1);
            }
            if (!$isActive) {
                if ($err = $this->activeUsageError((int) $id)) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'status'  => 'error',
                        'message' => $err
                    ]);
                }
            }
        }

        $data = [
            'code'        => $code,
            'name'        => $name,
            'description' => $description,
            'is_active'   => $isActive
        ];

        $savedId = $this->divisionModel->saveDepartment($data, $id ? (int) $id : null);

        if ($savedId) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => $id ? t('alert_division_3') : t('alert_division_4')
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => t('failed_save')
        ]);
    }

    /**
     * Toggle active state
     */
    public function toggle($id): ResponseInterface
    {
        if (!can_access_action('delete', 'master/division')) {
            return $this->show403(t('error_403_note'));
        }

        if (!$this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => t('request_method_alert')
            ]);
        }

        $dept = $this->divisionModel->find((int) $id);
        $isCurrentlyActive = $dept && ($dept['is_active'] === true || $dept['is_active'] === 't' || $dept['is_active'] === 'true' || $dept['is_active'] == 1);
        if ($isCurrentlyActive && ($err = $this->activeUsageError((int) $id))) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $err
            ]);
        }

        $res = $this->divisionModel->toggleActive((int) $id);
        if ($res) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => t('status_updated')
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => t('status_fail')
        ]);
    }

    private function activeUsageError(int $deptId): ?string
    {
        $db    = \Config\Database::connect();
        $users = $db->table('users')->where('department_id', $deptId)->where('is_active', 1)->countAllResults();
        if ($users > 0) {
            return str_replace('___', (string) $users, t('division_in_use_error', 'Divisi tidak dapat dinonaktifkan karena masih digunakan oleh ___ pengguna aktif. Pindahkan pengguna terlebih dahulu.'));
        }
        return null;
    }
}
