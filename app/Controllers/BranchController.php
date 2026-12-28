<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BranchModel;

class BranchController extends BaseController
{

    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->branchModel = new BranchModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'master/branch')) {
            return $this->show403(t('error_403_note'));
        }

        $data = [
            'branches'     => $this->branchModel->getAllBranches(),
            'page_title'   => t('branches_title', 'Kelola Master Cabang'),
            'current_user' => $this->currentUser
        ];

        return view('master/branch/index', $data);
    }

    /**
     * AJAX endpoint for DataTables
     */
    public function get_data()
    {
        if (!can_access_action('read', 'master/branch')) {
            return $this->show403(t('error_403_note'));
        }

        $branches = $this->branchModel->getAllBranches(false);
        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $branches
        ]);
    }

    /**
     * Save Branch (Create / Update)
     */
    public function save()
    {
        $id        = $this->request->getPost('id');
        $action    = empty($id) ? 'create' : 'update';
        if (!can_access_action($action, 'master/branch')) {
            return $this->show403(t('error_403_note'));
        }

        if (empty($id) && !class_exists(\App\Enterprise\BranchManager::class) && $this->branchModel->countAllResults() >= 1) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('demo_lock_multi_branch', 'Multi-Branch Management (lebih dari 1 cabang) dikunci pada Edisi Demo Portofolio.'),
            ]);
        }

        $code      = strtoupper(trim((string) $this->request->getPost('code')));
        $name      = trim((string) $this->request->getPost('name'));
        $city      = trim((string) $this->request->getPost('city'));
        $address   = trim((string) $this->request->getPost('address'));
        $is_active = (bool) $this->request->getPost('is_active');

        if (empty($code) || empty($name)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_branch_1')
            ]);
        }

        if ($this->branchModel->isCodeExists($code, $id ? (int) $id : null)) {
            $errMsg = t('alert_branch_2');
            $errMsg = str_replace('_____', $code, $errMsg);
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $errMsg
            ]);
        }

        if (!empty($id)) {
            $existing = $this->branchModel->find((int) $id);
            if (!$existing) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => t('data_not_found', 'Data yang dicari tidak ditemukan.'),
                ]);
            }
            if (!can_access_action('delete', 'master/branch')) {
                $is_active = ($existing['is_active'] === true || $existing['is_active'] === 't' || $existing['is_active'] === 'true' || $existing['is_active'] == 1);
            }
            if (!$is_active) {
                if ($err = $this->activeUsageError((int) $id)) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'status'  => 'error',
                        'message' => $err
                    ]);
                }
            }
        }

        $data = [
            'code'      => $code,
            'name'      => $name,
            'city'      => $city,
            'address'   => $address,
            'is_active' => $is_active
        ];

        $saved_id = $this->branchModel->saveBranch($data, $id ? (int) $id : null);

        if ($saved_id) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => t('alert_branch_3')
            ]);
        }

        return $this->response->setStatusCode(500)->setJSON([
            'status'  => 'error',
            'message' => t('alert_branch_4')
        ]);
    }

    /**
     * Toggle active state
     */
    public function toggle($id)
    {
        if (!can_access_action('delete', 'master/branch')) {
            return $this->show403(t('error_403_note'));
        }

        if (!$this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => t('request_method_alert')
            ]);
        }

        $branch = $this->branchModel->find((int) $id);
        $isCurrentlyActive = $branch && ($branch['is_active'] === true || $branch['is_active'] === 't' || $branch['is_active'] === 'true' || $branch['is_active'] == 1);
        if ($isCurrentlyActive && ($err = $this->activeUsageError((int) $id))) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $err
            ]);
        }

        $res = $this->branchModel->toggleActive((int) $id);
        if ($res) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => t('alert_branch_5')
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => t('alert_branch_6')
        ]);
    }

    private function activeUsageError(int $branchId): ?string
    {
        $db    = \Config\Database::connect();
        $users = $db->table('users')->where('branch_id', $branchId)->where('is_active', 1)->countAllResults();
        $rooms = $db->table('rooms')->where('branch_id', $branchId)->where('is_active', 1)->countAllResults();

        $parts = [];
        if ($users > 0) $parts[] = $users . ' ' . t('active_users_unit', 'pengguna aktif');
        if ($rooms > 0) $parts[] = $rooms . ' ' . t('rooms_active', 'ruangan aktif');

        if (!empty($parts)) {
            $conj = ' ' . t('word_and', 'dan') . ' ';
            return str_replace('___', implode($conj, $parts), t('branch_in_use_error', 'Cabang tidak dapat dinonaktifkan karena masih digunakan oleh ___. Pindahkan atau nonaktifkan terlebih dahulu.'));
        }
        return null;
    }
}
