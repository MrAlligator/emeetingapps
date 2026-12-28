<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\PositionModel;
use CodeIgniter\HTTP\ResponseInterface;

class PositionController extends BaseController
{
    protected PositionModel $positionModel;

    public function __construct()
    {
        $this->positionModel = new PositionModel();
    }

    /**
     * Master Positions view
     */
    public function index()
    {
        if (!can_access_action('read', 'master/position')) {
            return $this->show403(t('error_403_note', 'Anda tidak memiliki wewenang untuk mengakses menu Master Jabatan.'));
        }

        $data = [
            'positions'    => $this->positionModel->getAllPositions(false),
            'page_title'   => t('positions_title', 'Kelola Master Jabatan'),
            'current_user' => $this->currentUser,
        ];

        return view('master/position/index', $data);
    }

    /**
     * AJAX endpoint for DataTables
     */
    public function get_data(): ResponseInterface
    {
        if (!can_access_action('read', 'master/position')) {
            return $this->show403(t('error_403_note', 'Akses ditolak: Anda tidak memiliki wewenang untuk melihat data Master Jabatan.'));
        }

        $positions = $this->positionModel->getAllPositions(false);
        return $this->response->setStatusCode(200)->setJSON([
            'status' => 'success',
            'data'   => $positions,
        ]);
    }

    /**
     * Save Position (Create / Update)
     */
    public function save(): ResponseInterface
    {
        $id     = $this->request->getPost('id');
        $action = empty($id) ? 'create' : 'update';

        if (!can_access_action($action, 'master/position')) {
            return $this->show403(t('error_403_note'));
        }

        $name        = trim((string) $this->request->getPost('name'));
        $level       = (int) $this->request->getPost('level');
        $description = trim((string) $this->request->getPost('description'));
        $isActive    = (bool) $this->request->getPost('is_active');

        if (empty($name)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_position_1'),
            ]);
        }

        if ($level < 1 || $level > 10) {
            $level = 1;
        }

        if ($this->positionModel->isNameExists($name, $id ? (int) $id : null)) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => t('alert_position_2'),
            ]);
        }

        if (!empty($id)) {
            $existing = $this->positionModel->find((int) $id);
            if (!$existing) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => t('data_not_found', 'Data yang dicari tidak ditemukan.'),
                ]);
            }
            if (!can_access_action('delete', 'master/position')) {
                $isActive = ($existing['is_active'] === true || $existing['is_active'] === 't' || $existing['is_active'] === 'true' || $existing['is_active'] == 1);
            }
            if (!$isActive) {
                if ($err = $this->activeUsageError((int) $id)) {
                    return $this->response->setStatusCode(409)->setJSON([
                        'status'  => 'error',
                        'message' => $err,
                    ]);
                }
            }
        }

        $data = [
            'name'        => $name,
            'level'       => $level,
            'description' => $description,
            'is_active'   => $isActive,
        ];

        $savedId = $this->positionModel->savePosition($data, $id ? (int) $id : null);

        if ($savedId) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => $id ? t('alert_position_3') : t('alert_position_4'),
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
        if (!can_access_action('delete', 'master/position')) {
            return $this->show403(t('error_403_note'));
        }

        if (!$this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => t('request_method_alert'),
            ]);
        }

        $pos = $this->positionModel->find((int) $id);
        $isCurrentlyActive = $pos && ($pos['is_active'] === true || $pos['is_active'] === 't' || $pos['is_active'] === 'true' || $pos['is_active'] == 1);
        if ($isCurrentlyActive && ($err = $this->activeUsageError((int) $id))) {
            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => $err,
            ]);
        }

        $res = $this->positionModel->toggleActive((int) $id);
        if ($res) {
            return $this->response->setStatusCode(200)->setJSON([
                'status'  => 'success',
                'message' => t('alert_position_5'),
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => t('alert_position_6')
        ]);
    }

    private function activeUsageError(int $posId): ?string
    {
        $db    = \Config\Database::connect();
        $users = $db->table('users')->where('position_id', $posId)->where('is_active', 1)->countAllResults();
        if ($users > 0) {
            return str_replace('___', (string) $users, t('position_in_use_error', 'Jabatan tidak dapat dinonaktifkan karena masih digunakan oleh ___ pengguna aktif. Pindahkan pengguna terlebih dahulu.'));
        }
        return null;
    }
}
