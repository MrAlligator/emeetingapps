<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\NotificationService;
use CodeIgniter\HTTP\ResponseInterface;

class NotificationController extends BaseController
{
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    /**
     * Halaman Penuh Kotak Masuk (/inbox)
     */
    public function index(): string
    {
        $userId = (int) session('user_id');
        $filter = $this->request->getGet('filter'); // 'unread', 'meeting_invite', 'task_assigned', etc.

        // Jalankan pembersihan otomatis untuk notifikasi usang > 30 hari secara berkala (probabilitas 1:10)
        if (mt_rand(1, 10) === 1) {
            try {
                $this->notificationService->purgeExpiredNotifications(30);
            } catch (\Throwable $e) {
                log_message('error', 'Purge notifications error: ' . $e->getMessage());
            }
        }

        $notifications = $this->notificationService->getAll($userId, $filter, 50);
        $unreadCount   = $this->notificationService->getUnreadCount($userId);

        $data = [
            'title'         => t('nav_inbox', 'Kotak Masuk'),
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
            'currentFilter' => $filter ?? 'all',
        ];

        return view('inbox/index', $data);
    }

    /**
     * AJAX: Dapatkan jumlah belum dibaca
     */
    public function unreadCount(): ResponseInterface
    {
        $userId = (int) session('user_id');
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $count = $this->notificationService->getUnreadCount($userId);

        return $this->response->setJSON([
            'status' => 'success',
            'count'  => $count,
        ]);
    }

    /**
     * AJAX: Ambil 5 notifikasi terbaru untuk dropdown topbar
     */
    public function latest(): ResponseInterface
    {
        $userId = (int) session('user_id');
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $items       = $this->notificationService->getLatest($userId, 5);
        $unreadCount = $this->notificationService->getUnreadCount($userId);

        return $this->response->setJSON([
            'status'       => 'success',
            'items'        => $items,
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * AJAX: Tandai satu notifikasi sebagai dibaca
     */
    public function markRead(int $id): ResponseInterface
    {
        $userId = (int) session('user_id');
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $success = $this->notificationService->markAsRead($id, $userId);
        $unreadCount = $this->notificationService->getUnreadCount($userId);

        return $this->response->setJSON([
            'status'       => $success ? 'success' : 'error',
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * AJAX: Tandai seluruh notifikasi pengguna sebagai dibaca
     */
    public function markAllRead(): ResponseInterface
    {
        $userId = (int) session('user_id');
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $this->notificationService->markAllAsRead($userId);

        return $this->response->setJSON([
            'status'       => 'success',
            'unread_count' => 0,
        ]);
    }

    /**
     * AJAX: Hapus satu notifikasi
     */
    public function delete(int $id): ResponseInterface
    {
        $userId = (int) session('user_id');
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['status' => 'error', 'message' => 'Unauthorized']);
        }

        $success = $this->notificationService->deleteNotification($id, $userId);
        $unreadCount = $this->notificationService->getUnreadCount($userId);

        return $this->response->setJSON([
            'status'       => $success ? 'success' : 'error',
            'unread_count' => $unreadCount,
        ]);
    }
}
