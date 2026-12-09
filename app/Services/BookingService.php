<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\RoomModel;
use App\Models\UserModel;
use App\Services\NotificationService;

class BookingService
{
    protected BookingModel $bookingModel;
    protected RoomModel $roomModel;
    protected UserModel $userModel;
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->bookingModel        = new BookingModel();
        $this->roomModel           = new RoomModel();
        $this->userModel           = new UserModel();
        $this->notificationService = new NotificationService();
    }

    /**
     * Memeriksa ketersediaan slot ruangan dan deteksi bentrok jadwal
     */
    public function checkAvailability(int $roomId, string $meetingDate, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        // Standarisasi format jam ke H:i:s
        $startTime = substr($startTime, 0, 5) . ':00';
        $endTime   = substr($endTime, 0, 5) . ':00';
        $existingBooking = !empty($excludeId) ? $this->bookingModel->find($excludeId) : null;

        if ($timeError = $this->validateBookingTimeWindow($meetingDate, $startTime, $endTime, $existingBooking)) {
            return [
                'has_conflict' => true,
                'conflicts'    => [],
                'message'      => $timeError,
            ];
        }

        $conflicts = $this->bookingModel->findConflicts($roomId, $meetingDate, $startTime, $endTime, $excludeId);

        if (!empty($conflicts)) {
            $first = $conflicts[0];
            $msg   = sprintf(
                t('booking_conflict_detail', 'Jadwal bentrok dengan "%s" oleh %s (%s - %s).'),
                $first['title'],
                $first['host_name'] ?? t('other_organizer', 'Penyelenggara lain'),
                substr($first['start_time'], 0, 5),
                substr($first['end_time'], 0, 5)
            );
            return [
                'has_conflict' => true,
                'conflicts'    => $conflicts,
                'message'      => $msg,
            ];
        }

        return [
            'has_conflict' => false,
            'conflicts'    => [],
            'message'      => t('booking_alert_avail'),
        ];
    }

    /**
     * Membuat pemesanan ruangan baru
     */
    public function createBooking(int $userId, array $data, array $participantIds = []): array
    {
        $roomId      = (int) ($data['room_id'] ?? 0);
        $title       = trim($data['title'] ?? '');
        $agenda      = trim($data['agenda'] ?? '');
        $meetingDate = trim($data['meeting_date'] ?? '');
        $startTime   = trim($data['start_time'] ?? '');
        $endTime     = trim($data['end_time'] ?? '');

        // 1. Validasi dasar
        if (empty($roomId) || empty($title) || empty($meetingDate) || empty($startTime) || empty($endTime)) {
            return [
                'success' => false,
                'message' => t('required_all'),
            ];
        }

        $startTime = substr($startTime, 0, 5) . ':00';
        $endTime   = substr($endTime, 0, 5) . ':00';

        // 2. Validasi rentang waktu & kebijakan advance booking dari system_settings
        if ($timeError = $this->validateBookingTimeWindow($meetingDate, $startTime, $endTime)) {
            return [
                'success' => false,
                'message' => $timeError,
            ];
        }

        // 3. Verifikasi ruangan aktif
        $room = $this->roomModel->find($roomId);
        if (!$room || empty($room['is_active'])) {
            return [
                'success' => false,
                'message' => t('room_not_found'),
            ];
        }

        // 4. Generate kode booking unik: BK-YYYYMMDD-XXXX
        $bookingCode = 'BK-' . date('Ymd', strtotime($meetingDate)) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $bookingPayload = [
            'booking_code' => $bookingCode,
            'room_id'      => $roomId,
            'user_id'      => $userId,
            'title'        => $title,
            'agenda'       => $agenda,
            'meeting_date' => $meetingDate,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
            'status'       => 'confirmed',
        ];

        if (isset($data['things_to_bring'])) {
            $bookingPayload['things_to_bring'] = trim($data['things_to_bring']);
        }
        if (!empty($data['attachment_file'])) {
            $bookingPayload['attachment_file'] = $data['attachment_file'];
        }
        if (!empty($data['attachment_name'])) {
            $bookingPayload['attachment_name'] = $data['attachment_name'];
        }

        // 5. Atomic collision check & create via model
        $result = $this->bookingModel->createBooking($bookingPayload, $participantIds);

        if (!$result['success']) {
            if (!empty($result['conflicts'])) {
                $c = $result['conflicts'][0];
                return [
                    'success'   => false,
                    'conflicts' => $result['conflicts'],
                    'message'   => sprintf(
                        t('alert_booking_failed'),
                        $c['title'],
                        $c['host_name'] ?? 'Penyelenggara lain',
                        substr($c['start_time'], 0, 5),
                        substr($c['end_time'], 0, 5)
                    ),
                ];
            }
            return [
                'success' => false,
                'message' => t('failed_connection'),
            ];
        }

        // 6. Kirim notifikasi undangan ke partisipan (kecualikan host pembuat rapat)
        $inviteeIds = array_diff($participantIds, [$userId]);
        if (!empty($inviteeIds)) {
            try {
                $this->notificationService->notifyMeetingInvite(
                    (int) $result['booking_id'],
                    $inviteeIds,
                    [
                        'title'        => $title,
                        'room_name'    => $room['name'] ?? 'Ruang Rapat',
                        'meeting_date' => $meetingDate,
                        'start_time'   => $startTime,
                        'end_time'     => $endTime,
                    ]
                );
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_send') . ' ' . $e->getMessage());
            }
        }

        return [
            'success'      => true,
            'booking_id'   => $result['booking_id'],
            'booking_code' => $bookingCode,
            'message'      => t('alert_booking_success'),
        ];
    }

    /**
     * Memperbarui / menjadwalkan ulang rapat tanpa harus membatalkan & membuat ulang
     */
    public function updateBooking(int $bookingId, int $actorUserId, array $data, array $participantIds = [], bool $isAdmin = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        $hostUserId = (int) ($booking['user_id'] ?? 0);
        if (!$isAdmin && $hostUserId !== $actorUserId) {
            return [
                'success' => false,
                'message' => t('booking_edit_denied', 'Akses ditolak: Hanya penyelenggara rapat atau Admin yang dapat mengubah jadwal rapat ini.'),
            ];
        }

        $existingEndTs = strtotime($booking['meeting_date'] . ' ' . $booking['end_time']);
        if (in_array($booking['status'], ['cancelled', 'completed'], true) || ($existingEndTs !== false && $existingEndTs <= time())) {
            return [
                'success' => false,
                'message' => t('booking_edit_locked_state', 'Rapat yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.'),
            ];
        }

        $roomId      = (int) ($data['room_id'] ?? 0);
        $title       = trim($data['title'] ?? '');
        $agenda      = trim($data['agenda'] ?? '');
        $meetingDate = trim($data['meeting_date'] ?? '');
        $startTime   = trim($data['start_time'] ?? '');
        $endTime     = trim($data['end_time'] ?? '');

        if (empty($roomId) || empty($title) || empty($meetingDate) || empty($startTime) || empty($endTime)) {
            return [
                'success' => false,
                'message' => t('required_all'),
            ];
        }

        $startTime = substr($startTime, 0, 5) . ':00';
        $endTime   = substr($endTime, 0, 5) . ':00';

        if ($timeError = $this->validateBookingTimeWindow($meetingDate, $startTime, $endTime, $booking)) {
            return [
                'success' => false,
                'message' => $timeError,
            ];
        }

        $room = $this->roomModel->find($roomId);
        $roomChanged = ((int) $booking['room_id'] !== $roomId);
        if (!$room || ($roomChanged && empty($room['is_active']))) {
            return [
                'success' => false,
                'message' => t('room_not_found'),
            ];
        }

        $updatePayload = [
            'room_id'         => $roomId,
            'title'           => $title,
            'agenda'          => $agenda,
            'meeting_date'    => $meetingDate,
            'start_time'      => $startTime,
            'end_time'        => $endTime,
            'things_to_bring' => array_key_exists('things_to_bring', $data) && $data['things_to_bring'] !== null
                ? trim((string) $data['things_to_bring'])
                : null,
        ];

        if (array_key_exists('attachment_file', $data)) {
            $updatePayload['attachment_file'] = $data['attachment_file'];
            $updatePayload['attachment_name'] = $data['attachment_name'] ?? null;
        }

        $oldSlot = [
            'room_id'      => (int) $booking['room_id'],
            'meeting_date' => (string) $booking['meeting_date'],
        ];

        $result = $this->bookingModel->updateBooking($bookingId, $updatePayload, $participantIds, $oldSlot);

        if (!$result['success']) {
            if (!empty($result['conflicts'])) {
                $c = $result['conflicts'][0];
                return [
                    'success'   => false,
                    'conflicts' => $result['conflicts'],
                    'message'   => sprintf(
                        t('alert_booking_failed'),
                        $c['title'],
                        $c['host_name'] ?? t('other_organizer', 'Penyelenggara lain'),
                        substr($c['start_time'], 0, 5),
                        substr($c['end_time'], 0, 5)
                    ),
                ];
            }
            return [
                'success' => false,
                'message' => $result['message'] ?? t('failed_connection'),
            ];
        }

        $notifData = [
            'title'        => $title,
            'room_name'    => $room['name'] ?? ($booking['room_name'] ?? t('rooms_title', 'Ruang Rapat')),
            'meeting_date' => $meetingDate,
            'start_time'   => $startTime,
            'end_time'     => $endTime,
        ];

        // 1. Notifikasi undangan baru untuk peserta yang baru ditambahkan
        $newInvitees = array_diff($result['added_ids'] ?? [], [$actorUserId]);
        if (!empty($newInvitees)) {
            try {
                $this->notificationService->notifyMeetingInvite($bookingId, $newInvitees, $notifData);
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_send') . ' ' . $e->getMessage());
            }
        }

        // 2. Notifikasi perubahan jadwal/ruangan untuk peserta lama (+ host jika diubah oleh Admin)
        $oldStart = substr((string) $booking['start_time'], 0, 5) . ':00';
        $oldEnd   = substr((string) $booking['end_time'], 0, 5) . ':00';
        $scheduleOrRoomChanged = $roomChanged
            || ((string) $booking['meeting_date'] !== $meetingDate)
            || ($oldStart !== $startTime)
            || ($oldEnd !== $endTime);

        if ($scheduleOrRoomChanged) {
            $recipients = $result['kept_ids'] ?? [];
            if ($hostUserId > 0) {
                $recipients[] = $hostUserId;
            }
            $recipients = array_values(array_unique(array_diff($recipients, [$actorUserId])));
            if (!empty($recipients)) {
                try {
                    $this->notificationService->notifyMeetingUpdated($bookingId, $recipients, $notifData);
                } catch (\Throwable $e) {
                    log_message('error', t('alert_notification_send') . ' ' . $e->getMessage());
                }
            }
        }

        return [
            'success'      => true,
            'booking_id'   => $bookingId,
            'booking_code' => $booking['booking_code'],
            'message'      => t('booking_updated_success', 'Jadwal dan detail rapat berhasil diperbarui.'),
        ];
    }

    /**
     * Membatalkan pemesanan rapat dengan pemeriksaan otorisasi
     */
    public function cancelBooking(int $bookingId, int $requestingUserId, string $reason = '', bool $isAdmin = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        if ($booking['status'] === 'cancelled') {
            return ['success' => false, 'message' => t('booking_alrd_cancel')];
        }

        // Otorisasi: hanya Host atau Admin yang dapat membatalkan
        if (!$isAdmin && (int)$booking['user_id'] !== $requestingUserId) {
            return [
                'success' => false,
                'message' => t('access_denied_delete'),
            ];
        }

        $ok = $this->bookingModel->cancelBooking($bookingId, $reason);
        if ($ok) {
            // Kirim notifikasi pembatalan rapat ke seluruh partisipan
            try {
                $pIds = array_column($booking['participants'] ?? [], 'user_id');
                // Masukkan host jika pembatalan dilakukan oleh admin
                if ((int)$booking['user_id'] !== $requestingUserId) {
                    $pIds[] = (int)$booking['user_id'];
                }
                $pIds = array_diff($pIds, [$requestingUserId]);
                if (!empty($pIds)) {
                    $this->notificationService->notifyMeetingCancelled(
                        $bookingId,
                        $pIds,
                        $booking['title'],
                        $reason
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_cancel') . ' ' . $e->getMessage());
            }

            return ['success' => true, 'message' => t('meeting_status_cancelled')];
        }
        return ['success' => false, 'message' => t('failed_connection')];
    }

    /**
     * Menyelesaikan rapat lebih awal agar ruangan segera bebas
     */
    public function finishBookingEarly(int $bookingId, int $userId, bool $isAdmin = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        // Otorisasi: Host atau Admin
        if ((int)$booking['user_id'] !== $userId && !$isAdmin) {
            return [
                'success' => false,
                'message' => t('only_host_can_cancel'),
            ];
        }

        if ($booking['status'] === 'cancelled') {
            return ['success' => false, 'message' => t('booking_alrd_cancel')];
        }

        if ($booking['status'] === 'completed') {
            return ['success' => false, 'message' => t('meeting_status_completed')];
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');

        if ($booking['meeting_date'] > $today) {
            return ['success' => false, 'message' => t('in_progress')];
        }

        $newEndTime = null;

        if ($booking['meeting_date'] === $today) {
            if ($nowTime < $booking['start_time']) {
                return [
                    'success' => false,
                    'message' => t('meeting_not_started'),
                ];
            }

            if ($nowTime >= $booking['start_time'] && $nowTime < $booking['end_time']) {
                $minEnd     = date('H:i:s', strtotime($booking['start_time'] . ' + 1 minute'));
                $newEndTime = ($nowTime > $minEnd) ? $nowTime : $minEnd;
                if ($newEndTime >= $booking['end_time']) {
                    $newEndTime = null;
                }
            }
        }

        $ok = $this->bookingModel->finishBooking($bookingId, $newEndTime);
        if ($ok) {
            return [
                'success' => true,
                'message' => t('meeting_finished_early'),
            ];
        }

        return ['success' => false, 'message' => t('failed_connection')];
    }

    /**
     * Menyimpan notulensi dan menandai rapat selesai
     */
    public function submitNotulensi(int $bookingId, string $notulensi, int $userId, bool $isAdmin = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        // Cek izin: Host, peserta rapat, atau Admin
        $isHost = ((int)$booking['user_id'] === $userId);
        $isPart = false;
        if (!empty($booking['participants'])) {
            foreach ($booking['participants'] as $p) {
                if ((int)$p['user_id'] === $userId) {
                    $isPart = true;
                    break;
                }
            }
        }

        if (!$isHost && !$isPart && !$isAdmin) {
            return [
                'success' => false,
                'message' => t('only_host_can_minutes'),
            ];
        }

        if ($booking['status'] === 'cancelled') {
            return ['success' => false, 'message' => t('booking_alrd_cancel')];
        }

        $notulensi = trim($notulensi);
        if (empty($notulensi) || strlen($notulensi) < 5) {
            return ['success' => false, 'message' => t('min_five_char')];
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');

        if ($booking['meeting_date'] > $today) {
            return ['success' => false, 'message' => t('meeting_is_upcoming')];
        }

        $newEndTime = null;

        if ($booking['meeting_date'] === $today) {
            if ($nowTime < $booking['start_time']) {
                return [
                    'success' => false,
                    'message' => t('meeting_minutes_alert'),
                ];
            }

            if ($nowTime >= $booking['start_time'] && $nowTime < $booking['end_time']) {
                $minEnd     = date('H:i:s', strtotime($booking['start_time'] . ' + 1 minute'));
                $newEndTime = ($nowTime > $minEnd) ? $nowTime : $minEnd;
                if ($newEndTime >= $booking['end_time']) {
                    $newEndTime = null;
                }
            }
        }

        $ok = $this->bookingModel->submitNotulensi($bookingId, $notulensi, $userId, $newEndTime);
        if ($ok) {
            // Kirim notifikasi rilis notulensi ke partisipan rapat
            try {
                $pIds = array_column($booking['participants'] ?? [], 'user_id');
                // Masukkan host jika bukan host yang submit notulensi
                if ((int)$booking['user_id'] !== $userId && !in_array((int)$booking['user_id'], $pIds, true)) {
                    $pIds[] = (int)$booking['user_id'];
                }
                // Kecualikan pembuat notulensi itu sendiri
                $pIds = array_diff($pIds, [$userId]);
                if (!empty($pIds)) {
                    $this->notificationService->notifyNotulensiPublished($bookingId, $pIds, $booking['title']);
                }
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_minutes') . ' ' . $e->getMessage());
            }

            return [
                'success' => true,
                'message' => t('success_save_notulen'),
            ];
        }

        return ['success' => false, 'message' => t('failed_save_notulen')];
    }

    /**
     * Format data event untuk FullCalendar
     */
    public function getCalendarEvents(string $startDate, string $endDate, ?int $roomId = null, ?int $branchId = null): array
    {
        $rawEvents = $this->bookingModel->getCalendarEvents($startDate, $endDate, $roomId, $branchId);
        $formatted = [];

        foreach ($rawEvents as $event) {
            $isCompleted = ($event['status'] === 'completed');
            $color       = !empty($event['room_color']) ? $event['room_color'] : '#2563eb';

            $formatted[] = [
                'id'              => (int) $event['id'],
                'title'           => ($isCompleted ? '✓ ' : '') . $event['title'],
                'start'           => $event['meeting_date'] . 'T' . $event['start_time'],
                'end'             => $event['meeting_date'] . 'T' . $event['end_time'],
                'backgroundColor' => $isCompleted ? '#64748b' : $color,
                'borderColor'     => $isCompleted ? '#475569' : $color,
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'status'       => $event['status'],
                    'booking_code' => $event['booking_code'],
                    'room_name'    => $event['room_name'] ?? '',
                    'branch_name'  => $event['branch_name'] ?? '',
                    'host_name'    => $event['host_name'] ?? '',
                    'department'   => $event['host_department'] ?? '',
                    'agenda'       => $event['agenda'] ?? '',
                    'start_time'   => substr($event['start_time'], 0, 5),
                    'end_time'     => substr($event['end_time'], 0, 5),
                    'date'         => $event['meeting_date'],
                ],
            ];
        }

        return $formatted;
    }

    /**
     * Validasi aturan jam selesai, waktu lampau, min advance menit, dan max advance hari
     */
    private function validateBookingTimeWindow(string $meetingDate, string $startTime, string $endTime, ?array $existingBooking = null): ?string
    {
        if ($endTime <= $startTime) {
            return t('booking_alert_time');
        }

        $meetingStartTs = strtotime($meetingDate . ' ' . $startTime);
        $meetingEndTs   = strtotime($meetingDate . ' ' . $endTime);
        if ($meetingStartTs === false || $meetingEndTs === false) {
            return t('invalid_time');
        }

        $currentTs = time();
        $unchangedStartSlot = false;
        if (!empty($existingBooking['meeting_date']) && !empty($existingBooking['start_time'])) {
            $existingStartNorm = substr((string) $existingBooking['start_time'], 0, 5) . ':00';
            $unchangedStartSlot = ((string) $existingBooking['meeting_date'] === $meetingDate && $existingStartNorm === $startTime);
        }

        if ($unchangedStartSlot) {
            if ($meetingEndTs <= $currentTs) {
                return t('booking_alert_pasttime');
            }
        } else {
            if ($meetingStartTs < ($currentTs - 60)) {
                return t('booking_alert_pasttime');
            }

            $minAdvanceMins  = max(0, (int) app_setting('booking_min_advance_minutes', '15'));
            $currentMinuteTs = strtotime(date('Y-m-d H:i:00', $currentTs));
            if ($minAdvanceMins > 0 && $meetingStartTs < ($currentMinuteTs + ($minAdvanceMins * 60))) {
                return str_replace('___', (string) $minAdvanceMins, t('booking_min_advance_error', 'Pemesanan minimal dilakukan ___ menit sebelum rapat dimulai.'));
            }
        }

        $maxAdvanceDays = max(1, (int) app_setting('booking_max_advance_days', '30'));
        $maxAllowedDate = date('Y-m-d', strtotime("+{$maxAdvanceDays} days", $currentTs));
        if (date('Y-m-d', $meetingStartTs) > $maxAllowedDate) {
            return str_replace('___', (string) $maxAdvanceDays, t('booking_max_advance_error', 'Pemesanan maksimal dilakukan ___ hari ke depan.'));
        }

        return null;
    }

    // --- ALIAS SNAKE_CASE UNTUK KOMPATIBILITAS KODE LAMA ---
    public function check_availability($roomId, $meetingDate, $startTime, $endTime, $excludeId = null)
    {
        return $this->checkAvailability((int)$roomId, (string)$meetingDate, (string)$startTime, (string)$endTime, $excludeId ? (int)$excludeId : null);
    }

    public function create_booking($userId, $data, $participantIds = [])
    {
        return $this->createBooking((int)$userId, (array)$data, (array)$participantIds);
    }

    public function update_booking($bookingId, $actorUserId, $data, $participantIds = [], $isAdmin = false)
    {
        return $this->updateBooking((int)$bookingId, (int)$actorUserId, (array)$data, (array)$participantIds, (bool)$isAdmin);
    }

    public function cancel_booking($bookingId, $requestingUserId, $reason = '', $isAdmin = false)
    {
        return $this->cancelBooking((int)$bookingId, (int)$requestingUserId, (string)$reason, (bool)$isAdmin);
    }

    public function finish_booking_early($bookingId, $userId, $isAdmin = false)
    {
        return $this->finishBookingEarly((int)$bookingId, (int)$userId, (bool)$isAdmin);
    }

    public function submit_notulensi($bookingId, $notulensi, $userId, $isAdmin = false)
    {
        return $this->submitNotulensi((int)$bookingId, (string)$notulensi, (int)$userId, (bool)$isAdmin);
    }

    public function get_calendar_events($startDate, $endDate, $roomId = null, $branchId = null)
    {
        return $this->getCalendarEvents((string)$startDate, (string)$endDate, $roomId ? (int)$roomId : null, $branchId ? (int)$branchId : null);
    }
}
