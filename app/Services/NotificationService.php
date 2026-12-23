<?php

namespace App\Services;

use App\Models\NotificationModel;
use Config\Database;

class NotificationService
{
    protected NotificationModel $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Simpan notifikasi in-app, lalu kirim salinan email bila diaktifkan di Pengaturan Sistem
     */
    private function storeAndMail(array $rows): void
    {
        $this->notificationModel->insertBatch($rows);

        if (app_setting('enable_email_notification', 'false') !== 'true') {
            return;
        }

        if (config('Email')->fromEmail === '') {
            log_message('warning', 'Notifikasi email aktif, tetapi email.fromEmail di .env belum diisi. Email tidak dikirim.');
            return;
        }

        // Kegagalan email tidak boleh menggagalkan proses booking
        try {
            $recipients = Database::connect()->table('users')
                ->select('email')
                ->whereIn('id', array_values(array_unique(array_column($rows, 'user_id'))))
                ->where('is_active', 1)
                ->get()
                ->getResultArray();
            $addresses = array_values(array_filter(array_column($recipients, 'email')));
            if ($addresses === []) {
                return;
            }

            // Semua baris dalam satu pemanggilan memuat isi yang sama, cukup satu email BCC
            $first = $rows[0];
            $email = \Config\Services::email(null, false);
            $email->setTo(config('Email')->fromEmail);
            $email->setBCC($addresses);
            $email->setSubject(trim((string) preg_replace('/\s+/u', ' ', $first['title'])));
            $email->setMessage($first['message'] . "\n\n" . site_url(ltrim((string) $first['action_url'], '/')));
            if (! $email->send(false)) {
                log_message('error', 'Email notifikasi gagal dikirim: ' . strip_tags($email->printDebugger(['headers'])));
            }
        } catch (\Throwable $e) {
            log_message('error', 'Email notifikasi gagal dikirim: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi undangan rapat ke seluruh partisipan
     */
    public function notifyMeetingInvite(int $bookingId, array $participantUserIds, array $bookingData): int
    {
        if (empty($participantUserIds)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $title = t('notif_invite_title_prefix', 'Undangan Rapat:') . ' ' . ($bookingData['title'] ?? t('dash_create_meeting', 'Rapat Baru'));
        $message = sprintf(
            t('notif_invite_body_tpl', 'Anda diundang ke rapat "%s" pada %s jam %s di %s.'),
            $bookingData['title'] ?? 'Meeting',
            $bookingData['meeting_date'] ?? date('Y-m-d'),
            substr($bookingData['start_time'] ?? '00:00', 0, 5),
            $bookingData['room_name'] ?? t('rooms_title', 'Ruang Rapat')
        );

        $metadata = json_encode([
            'meeting_title' => $bookingData['title'] ?? 'Rapat',
            'room_name'     => $bookingData['room_name'] ?? 'Ruang Rapat',
            'meeting_date'  => $bookingData['meeting_date'] ?? date('Y-m-d'),
            'start_time'    => substr($bookingData['start_time'] ?? '00:00', 0, 5),
            'end_time'      => substr($bookingData['end_time'] ?? '00:00', 0, 5),
        ], JSON_UNESCAPED_UNICODE);

        $actionUrl = '/dashboard?booking_id=' . $bookingId;

        $rows = [];
        // Pastikan tidak ada ID duplikat
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $participantUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'meeting_invite',
                'title'        => $title,
                'message'      => $message,
                'reference_id' => $bookingId,
                'action_url'   => $actionUrl,
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim satu notifikasi undangan tergabung untuk rangkaian rapat rutin (tanpa membanjiri inbox)
     */
    public function notifyRecurringMeetingInvite(int $firstBookingId, array $participantUserIds, array $seriesData): int
    {
        if (empty($participantUserIds)) {
            return 0;
        }

        $now   = date('Y-m-d H:i:s');
        $count = (int) ($seriesData['occurrence_count'] ?? 2);
        $title = t('notif_recurring_title_prefix', 'Undangan Rapat Rutin:') . ' ' . ($seriesData['title'] ?? t('dash_create_meeting', 'Rapat Baru'));
        $message = sprintf(
            t('notif_recurring_body_tpl', 'Anda diundang ke rapat rutin "%s" (%d sesi, %s s/d %s jam %s di %s).'),
            $seriesData['title'] ?? 'Meeting',
            $count,
            $seriesData['first_date'] ?? date('Y-m-d'),
            $seriesData['last_date'] ?? date('Y-m-d'),
            substr($seriesData['start_time'] ?? '00:00', 0, 5),
            $seriesData['room_name'] ?? t('rooms_title', 'Ruang Rapat')
        );

        $metadata = json_encode([
            'meeting_title'    => $seriesData['title'] ?? 'Rapat',
            'room_name'        => $seriesData['room_name'] ?? 'Ruang Rapat',
            'meeting_date'     => $seriesData['first_date'] ?? date('Y-m-d'),
            'last_date'        => $seriesData['last_date'] ?? date('Y-m-d'),
            'occurrence_count' => $count,
            'recurrence_rule'  => $seriesData['recurrence_rule'] ?? '',
            'start_time'       => substr($seriesData['start_time'] ?? '00:00', 0, 5),
            'end_time'         => substr($seriesData['end_time'] ?? '00:00', 0, 5),
        ], JSON_UNESCAPED_UNICODE);

        $actionUrl = '/dashboard?booking_id=' . $firstBookingId;

        $rows = [];
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $participantUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'meeting_invite',
                'title'        => $title,
                'message'      => $message,
                'reference_id' => $firstBookingId,
                'action_url'   => $actionUrl,
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim notifikasi perubahan jadwal / ruangan rapat ke partisipan
     */
    public function notifyMeetingUpdated(int $bookingId, array $participantUserIds, array $bookingData): int
    {
        if (empty($participantUserIds)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $title = t('notif_update_title_prefix', 'Perubahan Jadwal Rapat:') . ' ' . ($bookingData['title'] ?? t('dash_create_meeting', 'Rapat'));
        $message = sprintf(
            t('notif_update_body_tpl', 'Jadwal rapat "%s" diperbarui menjadi %s jam %s - %s di %s.'),
            $bookingData['title'] ?? 'Meeting',
            $bookingData['meeting_date'] ?? date('Y-m-d'),
            substr($bookingData['start_time'] ?? '00:00', 0, 5),
            substr($bookingData['end_time'] ?? '00:00', 0, 5),
            $bookingData['room_name'] ?? t('rooms_title', 'Ruang Rapat')
        );

        $metadata = json_encode([
            'meeting_title' => $bookingData['title'] ?? 'Rapat',
            'room_name'     => $bookingData['room_name'] ?? 'Ruang Rapat',
            'meeting_date'  => $bookingData['meeting_date'] ?? date('Y-m-d'),
            'start_time'    => substr($bookingData['start_time'] ?? '00:00', 0, 5),
            'end_time'      => substr($bookingData['end_time'] ?? '00:00', 0, 5),
        ], JSON_UNESCAPED_UNICODE);

        $actionUrl = '/dashboard?booking_id=' . $bookingId;

        $rows = [];
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $participantUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'meeting_updated',
                'title'        => $title,
                'message'      => $message,
                'reference_id' => $bookingId,
                'action_url'   => $actionUrl,
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim notifikasi kepada peserta yang dihapus dari daftar undangan rapat saat jadwal diedit
     */
    public function notifyParticipantRemoved(int $bookingId, array $removedUserIds, array $bookingData): int
    {
        if (empty($removedUserIds)) {
            return 0;
        }

        $now   = date('Y-m-d H:i:s');
        $title = t('notif_removed_title_prefix', 'Undangan Rapat Dicabut:') . ' ' . ($bookingData['title'] ?? t('dash_create_meeting', 'Rapat'));
        $message = sprintf(
            t('notif_removed_body_tpl', 'Anda tidak lagi terdaftar sebagai peserta pada rapat "%s" tanggal %s.'),
            $bookingData['title'] ?? 'Meeting',
            $bookingData['meeting_date'] ?? date('Y-m-d')
        );

        $metadata = json_encode([
            'meeting_title' => $bookingData['title'] ?? 'Rapat',
            'room_name'     => $bookingData['room_name'] ?? 'Ruang Rapat',
            'meeting_date'  => $bookingData['meeting_date'] ?? date('Y-m-d'),
            'start_time'    => substr($bookingData['start_time'] ?? '00:00', 0, 5),
            'end_time'      => substr($bookingData['end_time'] ?? '00:00', 0, 5),
        ], JSON_UNESCAPED_UNICODE);

        $rows = [];
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $removedUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'meeting_cancelled',
                'title'        => $title,
                'message'      => $message,
                'reference_id' => $bookingId,
                'action_url'   => '/dashboard',
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim notifikasi pembatalan rapat ke partisipan
     */
    public function notifyMeetingCancelled(int $bookingId, array $participantUserIds, string $title, ?string $reason = null): int
    {
        if (empty($participantUserIds)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $notifTitle = t('notif_cancel_title_prefix', 'Rapat Dibatalkan:') . ' ' . $title;
        $message = sprintf(t('notif_cancel_body_tpl', 'Rapat "%s" telah dibatalkan.'), $title);
        if (!empty($reason)) {
            $message .= ' ' . t('reason', 'Alasan') . ': ' . $reason;
        }

        $metadata = json_encode([
            'meeting_title' => $title,
            'reason'        => $reason,
        ], JSON_UNESCAPED_UNICODE);

        $rows = [];
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $participantUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'meeting_cancelled',
                'title'        => $notifTitle,
                'message'      => $message,
                'reference_id' => $bookingId,
                'action_url'   => '/dashboard',
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim notifikasi pengingat 1x per rapat bagi creator yang belum menutup rapat lewat jam selesai
     */
    public function notifyUnclosedMeetingsReminder(int $creatorUserId, array $unclosedMeetings): int
    {
        if ($creatorUserId <= 0 || empty($unclosedMeetings)) {
            return 0;
        }

        $bookingIds = array_values(array_unique(array_filter(array_map(static fn ($m) => (int) ($m['id'] ?? 0), $unclosedMeetings))));
        if (empty($bookingIds)) {
            return 0;
        }

        $existing = $this->notificationModel
            ->select('reference_id')
            ->where('user_id', $creatorUserId)
            ->where('type', 'meeting_reminder')
            ->whereIn('reference_id', $bookingIds)
            ->findAll();
        $alreadyNotified = array_flip(array_map('intval', array_column($existing, 'reference_id')));

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($unclosedMeetings as $m) {
            $bid = (int) ($m['id'] ?? 0);
            if ($bid <= 0 || isset($alreadyNotified[$bid])) {
                continue;
            }
            $mTitle = (string) ($m['title'] ?? 'Meeting');
            $mDate  = (string) ($m['meeting_date'] ?? date('Y-m-d'));

            $rows[] = [
                'user_id'      => $creatorUserId,
                'type'         => 'meeting_reminder',
                'title'        => t('notif_reminder_title_prefix', 'Pengingat Tutup Rapat:') . ' ' . $mTitle,
                'message'      => sprintf(
                    t('notif_reminder_body_tpl', 'Rapat "%s" (%s) telah selesai. Mohon isi notulensi atau tandai selesai.'),
                    $mTitle,
                    $mDate
                ),
                'reference_id' => $bid,
                'action_url'   => '/dashboard?booking_id=' . $bid,
                'metadata'     => json_encode([
                    'meeting_title' => $mTitle,
                    'room_name'     => $m['room_name'] ?? '',
                    'meeting_date'  => $mDate,
                    'start_time'    => substr((string) ($m['start_time'] ?? '00:00'), 0, 5),
                    'end_time'      => substr((string) ($m['end_time'] ?? '00:00'), 0, 5),
                ], JSON_UNESCAPED_UNICODE),
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->notificationModel->insertBatch($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Kirim notifikasi penugasan tugas rapat (Task Assignment)
     */
    public function notifyTaskAssigned(int $taskId, int $assignedToUserId, string $taskTitle, ?string $dueDate, string $meetingTitle, int $bookingId): bool
    {
        $now = date('Y-m-d H:i:s');
        $title = t('new_task', 'Tugas Baru') . ': ' . $taskTitle;
        $dueStr = !empty($dueDate) ? ' (' . t('deadline', 'Tenggat') . ': ' . $dueDate . ')' : '';
        $message = sprintf(t('notif_task_body_tpl', 'Anda ditugaskan: "%s"%s dari rapat "%s".'), $taskTitle, $dueStr, $meetingTitle);

        $metadata = json_encode([
            'task_title'    => $taskTitle,
            'due_date'      => $dueDate,
            'meeting_title' => $meetingTitle,
            'booking_id'    => $bookingId,
            'task_id'       => $taskId,
        ], JSON_UNESCAPED_UNICODE);

        $this->storeAndMail([[
            'user_id'      => $assignedToUserId,
            'type'         => 'task_assigned',
            'title'        => $title,
            'message'      => $message,
            'reference_id' => $taskId,
            'action_url'   => '/inbox',
            'metadata'     => $metadata,
            'is_read'      => false,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]]);

        return true;
    }

    /**
     * Kirim notifikasi penerbitan notulensi rapat ke seluruh partisipan
     */
    public function notifyNotulensiPublished(int $bookingId, array $participantUserIds, string $meetingTitle): int
    {
        if (empty($participantUserIds)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $title = t('notif_minutes_title_prefix', 'Notulensi Diterbitkan:') . ' ' . $meetingTitle;
        $message = sprintf(t('notif_minutes_body_tpl', 'Hasil dan notulensi untuk rapat "%s" telah resmi diterbitkan.'), $meetingTitle);

        $metadata = json_encode([
            'meeting_title' => $meetingTitle,
            'booking_id'    => $bookingId,
        ], JSON_UNESCAPED_UNICODE);

        $actionUrl = '/dashboard?booking_id=' . $bookingId;

        $rows = [];
        $uniqueUserIds = array_unique(array_filter(array_map('intval', $participantUserIds)));
        foreach ($uniqueUserIds as $uid) {
            $rows[] = [
                'user_id'      => $uid,
                'type'         => 'notulensi_published',
                'title'        => $title,
                'message'      => $message,
                'reference_id' => $bookingId,
                'action_url'   => $actionUrl,
                'metadata'     => $metadata,
                'is_read'      => false,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (!empty($rows)) {
            $this->storeAndMail($rows);
            return count($rows);
        }

        return 0;
    }

    /**
     * Hitung total unread
     */
    public function getUnreadCount(int $userId): int
    {
        return $this->notificationModel->getUnreadCount($userId);
    }

    /**
     * Ambil 5 notifikasi terbaru
     */
    public function getLatest(int $userId, int $limit = 5): array
    {
        return $this->notificationModel->getLatest($userId, $limit);
    }

    /**
     * Ambil semua notifikasi untuk halaman inbox
     */
    public function getAll(int $userId, ?string $filter = null, int $limit = 30, int $offset = 0): array
    {
        return $this->notificationModel->getUserNotifications($userId, $filter, $limit, $offset);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        return $this->notificationModel
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->set([
                'is_read' => true,
                'read_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ])
            ->update();
    }

    /**
     * Tandai semua notifikasi pengguna sebagai dibaca
     */
    public function markAllAsRead(int $userId): bool
    {
        return $this->notificationModel
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->set([
                'is_read' => true,
                'read_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ])
            ->update();
    }

    /**
     * Hapus manual sebuah notifikasi
     */
    public function deleteNotification(int $notificationId, int $userId): bool
    {
        return $this->notificationModel
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * Pembersihan otomatis (Purge) notifikasi yang sudah dibaca dan usianya lebih dari N hari (default: 30 hari)
     */
    public function purgeExpiredNotifications(int $days = 30): int
    {
        $db = Database::connect();
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $builder = $db->table('user_notifications')
            ->where('is_read', true)
            ->where('created_at <', $cutoffDate);

        $builder->delete();
        return (int) $db->affectedRows();
    }
}
