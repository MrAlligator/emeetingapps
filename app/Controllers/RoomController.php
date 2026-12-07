<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\RoomModel;
use App\Models\BranchModel;
use App\Services\RoomService;

class RoomController extends BaseController
{
    protected RoomModel $roomModel;
    protected BranchModel $branchModel;
    protected RoomService $roomService;

    public function __construct()
    {
        $this->roomModel   = new RoomModel();
        $this->branchModel = new BranchModel();
        $this->roomService = new RoomService();
    }

    public function index()
    {
        if (!can_access_action('read', 'master/room')) {
            return $this->show403(t('error_403_note'));
        }

        $branch_id = $this->request->getGet('branch_id');
        $branch_filter = (!empty($branch_id) && is_numeric($branch_id)) ? (int)$branch_id : null;

        $data = [
            'branches'           => $this->branchModel->getAllBranches(),
            'rooms'              => $this->roomModel->getAllRooms(false, $branch_filter),
            'selected_branch_id' => $branch_filter,
            'page_title'         => t('rooms_title', 'Kelola Master Ruang Rapat'),
            'current_user'       => $this->currentUser
        ];

        return view('master/room/index', $data);
    }

    /**
     * AJAX endpoint to fetch rooms data for DataTables
     */
    public function get_data()
    {
        if (!can_access_action('read', 'master/room')) {
            return $this->show403(t('error_403_note'));
        }

        $branch_id = $this->request->getGet('branch_id');
        $branch_filter = (!empty($branch_id) && is_numeric($branch_id)) ? (int)$branch_id : null;

        $rooms = $this->roomModel->getAllRooms(false, $branch_filter);
        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $rooms
        ]);
    }

    public function save()
    {
        $id          = $this->request->getVar('id');
        $action      = !empty($id) ? 'update' : 'create';
        if (!can_access_action($action, 'master/room')) {
            return $this->show403(t('error_403_note'));
        }

        $branch_id   = $this->request->getVar('branch_id');
        $name        = trim((string) $this->request->getVar('name'));
        $code        = strtoupper(trim((string) $this->request->getVar('code')));
        $floor       = trim((string) $this->request->getVar('floor'));
        $capacity    = (int) $this->request->getVar('capacity');
        $description = trim((string) $this->request->getVar('description'));
        $color_code  = trim((string) $this->request->getVar('color_code'));
        $is_active   = (bool) $this->request->getVar('is_active');

        $facilities_input = $this->request->getVar('facilities');
        $facilities = [];
        if (!empty($facilities_input) && is_array($facilities_input)) {
            foreach ($facilities_input as $item) {
                if (!empty($item['name'])) {
                    $facilities[] = [
                        'name'     => trim($item['name']),
                        'quantity' => (int) ($item['quantity'] ?? 1)
                    ];
                }
            }
        }

        if (!empty($id) && !can_access_action('delete', 'master/room')) {
            $existing = $this->roomModel->find((int) $id);
            if ($existing) {
                $is_active = ($existing['is_active'] === true || $existing['is_active'] === 't' || $existing['is_active'] === 'true' || $existing['is_active'] == 1);
            }
        }

        $payload = [
            'branch_id'   => (!empty($branch_id) && is_numeric($branch_id)) ? (int) $branch_id : null,
            'name'        => $name,
            'code'        => $code,
            'floor'       => $floor,
            'capacity'    => $capacity,
            'description' => $description,
            'color_code'  => $color_code,
            'is_active'   => $is_active
        ];

        if (!empty($id)) {
            $result = $this->roomService->updateRoom((int) $id, $payload, $facilities);
        } else {
            $result = $this->roomService->createRoom($payload, $facilities);
        }

        if ($this->request->isAJAX() || $this->request->getVar('format') === 'json') {
            return $this->response
                ->setStatusCode($result['success'] ? 200 : 400)
                ->setJSON($result);
        }

        if ($result['success']) {
            session()->setFlashdata('success', $result['message']);
        } else {
            session()->setFlashdata('error', $result['message']);
        }

        return redirect()->to(site_url('master/room'));
    }

    /**
     * Toggle status aktif ruangan
     */
    public function toggle($id)
    {
        if (!can_access_action('delete', 'master/room')) {
            return $this->show403(t('error_403_note'));
        }

        if (!$this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'  => 'error',
                'message' => t('request_method_alert', 'Metode request tidak diizinkan.')
            ]);
        }

        $result = $this->roomService->toggleStatus((int) $id);

        return $this->response->setJSON([
            'status'  => $result['success'] ? 'success' : 'error',
            'success' => $result['success'],
            'message' => $result['message']
        ]);
    }
}
