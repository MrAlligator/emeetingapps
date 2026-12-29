<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\TaskModel;
use App\Services\BookingService;
use App\Services\NotificationService;
use CodeIgniter\HTTP\ResponseInterface;

class TaskController extends BaseController
{
    protected TaskModel $taskModel;
    protected BookingModel $bookingModel;
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->taskModel           = new TaskModel();
        $this->bookingModel        = new BookingModel();
        $this->notificationService = new NotificationService();
    }

    public function index()
    {
        if (!can_access_action('read', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $data = [
            'page_title' => t('tasks_page_title', 'Task & Action Items Saya'),
            'current_user' => $this->currentUser,
            'counts' => $this->taskModel->getUserTaskCounts($this->currentUser['id']),
        ];

        return view('tasks/index', $data);
    }

    /**
     * AJAX endpoint untuk menampilkan tugas user yang login
     */
    public function getMyTasks()
    {
        if (!can_access_action('read', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $status = $this->request->getGet('status');
        $tasks  = $this->taskModel->getTasksByUser($this->currentUser['id'], $status);
        $counts = $this->taskModel->getUserTaskCounts($this->currentUser['id']);

        return $this->response->setStatusCode(200)->setJSON([
            'status' => 'success',
            'counts' => $counts,
            'data'   => $tasks
        ]);
    }

    /**
     * Menyimpan Action Item / Tugas baru untuk suatu rapat
     */
    public function store(): ResponseInterface
    {
        if (!can_access_action('create', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) (session('user_id') ?? 0);
        if (empty($userId)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => t('alert_session', 'Sesi login telah berakhir. Silakan login kembali.'),
            ]);
        }

        $bookingId   = (int) $this->request->getPost('booking_id');
        $assignedTo  = (int) $this->request->getPost('assigned_to');
        $title       = trim((string) $this->request->getPost('title'));
        $description = trim((string) $this->request->getPost('description'));
        $dueDate     = trim((string) $this->request->getPost('due_date'));

        if (empty($bookingId) || empty($assignedTo) || empty($title)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('task_required_fields', 'Rapat, PIC yang ditugaskan, dan judul tugas wajib diisi.'),
            ]);
        }

        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('booking_not_found', 'Rapat tidak ditemukan.'),
            ]);
        }

        // Cek otorisasi: User memiliki update all-meetings, host rapat, atau peserta rapat
        $isAdmin  = can_access_action('update', 'all-meetings');
        $isHost   = ((int) $booking['user_id'] === $userId);
        $isPart   = false;

        if (!empty($booking['participants'])) {
            foreach ($booking['participants'] as $p) {
                if ((int) $p['user_id'] === $userId) {
                    $isPart = true;
                    break;
                }
            }
        }

        if (!$isAdmin && !$isHost && !$isPart) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('task_no_meeting_access', 'Anda tidak memiliki akses pada rapat ini.'),
            ]);
        }

        $dueObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
        if ($dueDate !== '' && (!$dueObj || $dueObj->format('Y-m-d') !== $dueDate)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => t('task_invalid_due_date', 'Tanggal tenggat tidak valid.'),
            ]);
        }

        $assignee = (new \App\Models\UserModel())->getUserDetailById($assignedTo);
        if (!$assignee || empty($assignee['is_active'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => t('user_not_found', 'Pengguna tidak ditemukan.'),
            ]);
        }

        if (mb_strlen($title) > 255) {
            $title = mb_substr($title, 0, 255);
        }

        $insertData = [
            'booking_id'  => $bookingId,
            'assigned_to' => $assignedTo,
            'title'       => $title,
            'description' => !empty($description) ? $description : null,
            'due_date'    => !empty($dueDate) ? $dueDate : null,
            'status'      => 'pending',
            'created_by'  => $userId,
        ];

        $taskId = $this->taskModel->insert($insertData);
        if (!$taskId) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => t('task_add_failed', 'Gagal menyimpan tugas.'),
            ]);
        }
        $task = $this->taskModel->getTaskById((int) $taskId);

        // Kirim notifikasi ke penanggung jawab tugas
        if (!empty($assignedTo)) {
            try {
                $this->notificationService->notifyTaskAssigned(
                    (int) $taskId,
                    $assignedTo,
                    $title,
                    !empty($dueDate) ? $dueDate : null,
                    $booking['title'],
                    $bookingId
                );
            } catch (\Throwable $e) {
                log_message('error', 'Gagal mengirim notifikasi tugas: ' . $e->getMessage());
            }
        }

        return $this->response->setStatusCode(201)->setJSON([
            'status'  => 'success',
            'message' => t('added_task', 'Action item / task berhasil ditambahkan.'),
            'data'    => $task,
        ]);
    }

    /**
     * Memperbarui status tugas (pending -> in_progress -> completed)
     */
    public function updateStatus(): ResponseInterface
    {
        if (!can_access_action('update', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) (session('user_id') ?? 0);
        if (empty($userId)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => t('alert_session', 'Sesi login telah berakhir.'),
            ]);
        }

        $taskId = (int) $this->request->getPost('task_id');
        $status = (string) $this->request->getPost('status');

        if (empty($taskId) || !in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('task_invalid_params', 'Parameter task tidak valid.'),
            ]);
        }

        $task = $this->taskModel->find($taskId);
        if (!$task) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('task_not_found', 'Tugas tidak ditemukan.'),
            ]);
        }

        // Cek otorisasi BOLA/IDOR: Pengelola semua rapat, penanggung jawab (assignee), atau pembuat tugas (creator)
        $isAdmin    = can_access_action('update', 'all-meetings');
        $isAssigned = ((int) $task['assigned_to'] === $userId);
        $isCreator  = ((int) $task['created_by'] === $userId);

        if (!$isAdmin && !$isAssigned && !$isCreator) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('task_forbidden_update', 'Anda tidak memiliki hak akses untuk memperbarui status tugas ini.'),
            ]);
        }

        $updateData = ['status' => $status];
        if ($status === 'completed') {
            $updateData['completed_at'] = date('Y-m-d H:i:s');
        } else {
            $updateData['completed_at'] = null;
        }

        if (!$this->taskModel->update($taskId, $updateData)) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => t('failed_save', 'Gagal menyimpan data.'),
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => t('task_status_updated', 'Status tugas berhasil diperbarui.'),
            'task'    => $this->taskModel->getTaskById($taskId),
        ]);
    }

    /**
     * Menghapus tugas
     */
    public function delete(?int $taskIdParam = null): ResponseInterface
    {
        if (!can_access_action('delete', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) (session('user_id') ?? 0);
        if (empty($userId)) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => t('alert_session', 'Sesi login telah berakhir.'),
            ]);
        }

        $taskId = $taskIdParam ?? (int) $this->request->getPost('task_id');
        $task   = $this->taskModel->find($taskId);

        if (!$task) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('task_not_found', 'Tugas tidak ditemukan.'),
            ]);
        }

        // Cek otorisasi: Penghapus semua rapat atau pembuat tugas (creator)
        $isAdmin   = can_access_action('delete', 'all-meetings') || can_access_action('update', 'all-meetings');
        $isCreator = ((int) $task['created_by'] === $userId);

        if (!$isAdmin && !$isCreator) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('task_forbidden_delete', 'Anda tidak memiliki hak akses untuk menghapus tugas ini.'),
            ]);
        }

        if (!$this->taskModel->delete($taskId)) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => t('failed_save', 'Gagal menyimpan data.'),
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => t('task_deleted_success', 'Tugas berhasil dihapus.'),
        ]);
    }

    /**
     * Mengambil daftar tugas berdasarkan ID rapat
     */
    public function byBooking(int $bookingId): ResponseInterface
    {
        if (!can_access_action('read', 'tasks')) {
            return $this->show403(t('error_403_note'));
        }

        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('booking_not_found', 'Data rapat tidak ditemukan.'),
            ]);
        }

        $userId    = (int) (session('user_id') ?? 0);
        if (!(new BookingService())->canViewPrivateDetails($booking, $userId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => t('task_no_meeting_access', 'Anda tidak memiliki akses pada rapat ini.'),
            ]);
        }

        $isAdmin   = can_access_action('update', 'all-meetings');
        $isHost    = ((int) $booking['user_id'] === $userId);
        $canManage = $isAdmin || $isHost;

        // Siapkan daftar PIC / Assignee: Host + Peserta rapat terlebih dahulu, kemudian user aktif lainnya
        $assignees    = [];
        $addedUserIds = [];

        // 1. Host Rapat
        if (!empty($booking['user_id'])) {
            $hostId = (int) $booking['user_id'];
            $assignees[] = [
                'id'         => $hostId,
                'full_name'  => ($booking['host_name'] ?? 'Host') . ' (Host)',
                'department' => $booking['host_department'] ?? '-',
            ];
            $addedUserIds[] = $hostId;
        }

        // 2. Peserta Rapat
        if (!empty($booking['participants']) && is_array($booking['participants'])) {
            foreach ($booking['participants'] as $p) {
                $pUid = (int) ($p['user_id'] ?? 0);
                if ($pUid > 0 && !in_array($pUid, $addedUserIds, true)) {
                    $assignees[] = [
                        'id'         => $pUid,
                        'full_name'  => $p['full_name'] ?? (t('meetings_role_participant', 'Peserta') . ' #' . $pUid),
                        'department' => $p['department'] ?? '-',
                    ];
                    $addedUserIds[] = $pUid;
                }
            }
        }

        // 3. User aktif lainnya sebagai opsi penugasan
        $db = \Config\Database::connect();
        $otherUsers = $db->table('users')
            ->select('id, full_name, department')
            ->where('is_active', true)
            ->orderBy('full_name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($otherUsers as $ou) {
            $ouId = (int) $ou['id'];
            if (!in_array($ouId, $addedUserIds, true)) {
                $assignees[] = [
                    'id'         => $ouId,
                    'full_name'  => $ou['full_name'],
                    'department' => $ou['department'] ?? '-',
                ];
                $addedUserIds[] = $ouId;
            }
        }

        $tasks = $this->taskModel->getTasksByBooking($bookingId);

        return $this->response->setJSON([
            'status'     => 'success',
            'booking'    => [
                'id'           => (int) $booking['id'],
                'title'        => $booking['title'],
                'meeting_date' => $booking['meeting_date'],
                'room_name'    => $booking['room_name'] ?? '-',
                'host_name'    => $booking['host_name'] ?? '-',
            ],
            'can_manage' => $canManage,
            'assignees'  => $assignees,
            'tasks'      => $tasks,
        ]);
    }
}
