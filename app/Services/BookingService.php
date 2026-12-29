<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\RoomModel;
use App\Models\SettingModel;
use App\Models\UserModel;
use App\Services\NotificationService;

class BookingService
{
    public const MAX_RECURRING_OCCURRENCES = 24;
    public const MAX_TITLE_LENGTH          = 150; // bookings.title NVARCHAR(150)
    public const CHECK_IN_EARLY_MINUTES    = 10;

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
     * Memeriksa ketersediaan slot ruangan dan deteksi bentrok jadwal (mendukung rapat tunggal maupun rutin)
     */
    public function checkAvailability(
        int $roomId,
        string $meetingDate,
        string $startTime,
        string $endTime,
        ?int $excludeId = null,
        string $recurrenceType = 'none',
        ?string $recurrenceUntil = null
    ): array {
        $this->releaseNoShows();

        // Standarisasi format jam ke H:i:s
        $startTime       = substr($startTime, 0, 5) . ':00';
        $endTime         = substr($endTime, 0, 5) . ':00';
        $existingBooking = !empty($excludeId) ? $this->bookingModel->find($excludeId) : null;
        $recurrenceType  = strtolower(trim($recurrenceType));
        $isRecurring     = (empty($excludeId) && $recurrenceType !== '' && $recurrenceType !== 'none');

        if ($isRecurring) {
            $expanded = $this->expandRecurrenceDates($meetingDate, $recurrenceType, (string) $recurrenceUntil);
            if (!$expanded['ok']) {
                return [
                    'has_conflict' => true,
                    'conflicts'    => [],
                    'message'      => $expanded['message'],
                ];
            }

            $dates = $expanded['dates'];
            if ($timeError = $this->validateBookingTimeWindow($dates[0], $startTime, $endTime, null, true)) {
                return ['has_conflict' => true, 'conflicts' => [], 'message' => $timeError];
            }
            $lastDate = (string) end($dates);
            if ($timeError = $this->validateBookingTimeWindow($lastDate, $startTime, $endTime, null, true)) {
                return ['has_conflict' => true, 'conflicts' => [], 'message' => $timeError];
            }

            $conflicts = $this->bookingModel->findConflictsForDates($roomId, $dates, $startTime, $endTime);
            if (!empty($conflicts)) {
                $first = $conflicts[0];
                return [
                    'has_conflict' => true,
                    'conflicts'    => $conflicts,
                    'message'      => sprintf(
                        t('recurring_conflict_on_date', 'Bentrok pada %s dengan "%s" oleh %s (%s - %s).'),
                        $first['meeting_date'],
                        $first['title'],
                        $first['host_name'] ?? t('other_organizer', 'Penyelenggara lain'),
                        substr($first['start_time'], 0, 5),
                        substr($first['end_time'], 0, 5)
                    ),
                ];
            }

            return [
                'has_conflict'     => false,
                'conflicts'        => [],
                'occurrence_count' => count($dates),
                'message'          => sprintf(
                    t('recurring_avail_summary', 'Ruangan tersedia untuk seluruh %d sesi rapat rutin (%s s/d %s).'),
                    count($dates),
                    $dates[0],
                    $lastDate
                ),
            ];
        }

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
     * Membuat pemesanan ruangan baru (tunggal maupun rangkaian rapat rutin)
     */
    public function createBooking(int $userId, array $data, array $participantIds = []): array
    {
        $roomId          = (int) ($data['room_id'] ?? 0);
        $title           = trim($data['title'] ?? '');
        $agenda          = trim($data['agenda'] ?? '');
        $meetingDate     = trim($data['meeting_date'] ?? '');
        $startTime       = trim($data['start_time'] ?? '');
        $endTime         = trim($data['end_time'] ?? '');
        $recurrenceType  = strtolower(trim((string) ($data['recurrence_type'] ?? 'none')));
        $recurrenceUntil = trim((string) ($data['recurrence_until'] ?? ''));
        $isRecurring     = ($recurrenceType !== '' && $recurrenceType !== 'none');

        // 1. Validasi dasar
        if (empty($roomId) || empty($title) || empty($meetingDate) || empty($startTime) || empty($endTime)) {
            return [
                'success' => false,
                'message' => t('required_all'),
            ];
        }

        if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
            return [
                'success' => false,
                'message' => t('booking_title_too_long', 'Judul rapat maksimal 150 karakter.'),
            ];
        }

        $startTime = substr($startTime, 0, 5) . ':00';
        $endTime   = substr($endTime, 0, 5) . ':00';

        // 2. Ekspansi tanggal & validasi rentang waktu
        $dates = [$meetingDate];
        if ($isRecurring) {
            $expanded = $this->expandRecurrenceDates($meetingDate, $recurrenceType, $recurrenceUntil);
            if (!$expanded['ok']) {
                return [
                    'success' => false,
                    'message' => $expanded['message'],
                ];
            }
            $dates = $expanded['dates'];
        }

        if ($timeError = $this->validateBookingTimeWindow($dates[0], $startTime, $endTime, null, $isRecurring)) {
            return [
                'success' => false,
                'message' => $timeError,
            ];
        }
        if ($isRecurring) {
            $lastDate = (string) end($dates);
            if ($timeError = $this->validateBookingTimeWindow($lastDate, $startTime, $endTime, null, true)) {
                return [
                    'success' => false,
                    'message' => $timeError,
                ];
            }
        }

        // 3. Verifikasi ruangan aktif
        $room = $this->roomModel->find($roomId);
        if (!$room || empty($room['is_active'])) {
            return [
                'success' => false,
                'message' => t('room_not_found'),
            ];
        }

        // 4. Susun payload sesi rapat (1 atau N sesi)
        $recurrenceGroupId = $isRecurring
            ? ('REC-' . date('Ymd', strtotime($dates[0])) . '-' . strtoupper(bin2hex(random_bytes(3))))
            : null;
        $payloads     = [];
        $firstCode    = '';
        $thingsVal    = isset($data['things_to_bring']) ? trim((string) $data['things_to_bring']) : null;
        $attachFile   = !empty($data['attachment_file']) ? $data['attachment_file'] : null;
        $attachName   = !empty($data['attachment_name']) ? $data['attachment_name'] : null;

        foreach ($dates as $idx => $d) {
            $code = 'BK-' . date('Ymd', strtotime($d)) . '-' . strtoupper(bin2hex(random_bytes(4)));
            if ($idx === 0) {
                $firstCode = $code;
            }
            $rowPayload = [
                'booking_code'        => $code,
                'room_id'             => $roomId,
                'user_id'             => $userId,
                'title'               => $title,
                'agenda'              => $agenda,
                'meeting_date'        => $d,
                'start_time'          => $startTime,
                'end_time'            => $endTime,
                'status'              => 'confirmed',
                'recurrence_group_id' => $recurrenceGroupId,
                'recurrence_rule'     => $isRecurring ? $recurrenceType : null,
            ];
            if ($thingsVal !== null) {
                $rowPayload['things_to_bring'] = $thingsVal;
            }
            if ($attachFile !== null) {
                $rowPayload['attachment_file'] = $attachFile;
            }
            if ($attachName !== null) {
                $rowPayload['attachment_name'] = $attachName;
            }
            $payloads[] = $rowPayload;
        }

        // 5. Atomic collision check & batch create via model
        $this->releaseNoShows();
        $result = $this->bookingModel->createBookingsBatch($payloads, $participantIds);

        if (!$result['success']) {
            if (!empty($result['conflicts'])) {
                $c = $result['conflicts'][0];
                $msg = $isRecurring && !empty($result['conflict_date'])
                    ? sprintf(
                        t('recurring_conflict_on_date', 'Bentrok pada %s dengan "%s" oleh %s (%s - %s).'),
                        $result['conflict_date'],
                        $c['title'],
                        $c['host_name'] ?? t('other_organizer', 'Penyelenggara lain'),
                        substr($c['start_time'], 0, 5),
                        substr($c['end_time'], 0, 5)
                    )
                    : sprintf(
                        t('alert_booking_failed'),
                        $c['title'],
                        $c['host_name'] ?? 'Penyelenggara lain',
                        substr($c['start_time'], 0, 5),
                        substr($c['end_time'], 0, 5)
                    );

                return [
                    'success'   => false,
                    'conflicts' => $result['conflicts'],
                    'message'   => $msg,
                ];
            }
            return [
                'success' => false,
                'message' => $result['message'] ?? t('failed_connection'),
            ];
        }

        // 6. Kirim notifikasi undangan ke partisipan (1 notifikasi tergabung untuk rapat rutin)
        $inviteeIds = array_diff($participantIds, [$userId]);
        if (!empty($inviteeIds)) {
            try {
                if ($isRecurring && count($dates) > 1) {
                    $this->notificationService->notifyRecurringMeetingInvite(
                        (int) $result['booking_id'],
                        $inviteeIds,
                        [
                            'title'            => $title,
                            'room_name'        => $room['name'] ?? 'Ruang Rapat',
                            'first_date'       => $dates[0],
                            'last_date'        => (string) end($dates),
                            'occurrence_count' => count($dates),
                            'recurrence_rule'  => $recurrenceType,
                            'start_time'       => $startTime,
                            'end_time'         => $endTime,
                        ]
                    );
                } else {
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
                }
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_send') . ' ' . $e->getMessage());
            }
        }

        return [
            'success'             => true,
            'booking_id'          => $result['booking_id'],
            'booking_ids'         => $result['booking_ids'] ?? [$result['booking_id']],
            'booking_code'        => $firstCode,
            'occurrence_count'    => count($dates),
            'recurrence_group_id' => $recurrenceGroupId,
            'message'             => $isRecurring
                ? sprintf(t('recurring_booking_success', 'Berhasil menjadwalkan %d sesi rapat rutin.'), count($dates))
                : t('alert_booking_success'),
        ];
    }

    /**
     * Memperbarui / menjadwalkan ulang rapat tanpa harus membatalkan & membuat ulang
     */
    public function updateBooking(int $bookingId, int $actorUserId, array $data, array $participantIds = [], bool $isAdmin = false): array
    {
        $this->releaseNoShows();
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

        if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
            return [
                'success' => false,
                'message' => t('booking_title_too_long', 'Judul rapat maksimal 150 karakter.'),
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

        // Check-in berlaku untuk jam mulai saat itu. Pindah ruangan tidak menghapusnya, agar rapat yang berjalan tidak dilepas
        if ((string) $booking['meeting_date'] !== $meetingDate || substr((string) $booking['start_time'], 0, 5) !== substr($startTime, 0, 5)) {
            $updatePayload['checked_in_at'] = null;
            $updatePayload['checked_in_by'] = null;
        }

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

        // 1b. Notifikasi pencabutan undangan untuk peserta yang dicoret dari rapat
        $removedInvitees = array_diff($result['removed_ids'] ?? [], [$actorUserId]);
        if (!empty($removedInvitees)) {
            try {
                $this->notificationService->notifyParticipantRemoved($bookingId, $removedInvitees, $notifData);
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
     * Membatalkan pemesanan rapat (satu sesi atau seluruh rangkaian rapat rutin mendatang)
     */
    public function cancelBooking(int $bookingId, int $requestingUserId, string $reason = '', bool $isAdmin = false, bool $cancelSeries = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        if ($booking['status'] === 'cancelled') {
            return ['success' => false, 'message' => t('booking_alrd_cancel')];
        }

        if ($booking['status'] === 'completed') {
            return ['success' => false, 'message' => t('cancel_locked_completed', 'Rapat yang sudah selesai tidak dapat dibatalkan.')];
        }

        $bookingStartTs = strtotime($booking['meeting_date'] . ' ' . $booking['start_time']);
        if ($bookingStartTs !== false && $bookingStartTs <= time()) {
            return ['success' => false, 'message' => t('cancel_locked_started', 'Rapat yang sedang berlangsung atau sudah lewat tidak dapat dibatalkan.')];
        }

        // Otorisasi: hanya Host atau Admin yang dapat membatalkan
        if (!$isAdmin && (int)$booking['user_id'] !== $requestingUserId) {
            return [
                'success' => false,
                'message' => t('access_denied_delete'),
            ];
        }

        $cancelledCount = 0;
        $participantPool = array_map('intval', array_column($booking['participants'] ?? [], 'user_id'));

        if ($cancelSeries && !empty($booking['recurrence_group_id'])) {
            if (!class_exists(\App\Enterprise\RecurrenceManager::class)) {
                return [
                    'success' => false,
                    'message' => t('demo_lock_recurring', 'Fitur Rapat Rutin / Berulang dikunci pada Edisi Demo Portofolio.'),
                ];
            }
            $seriesRes = (new \App\Enterprise\RecurrenceManager())->cancelSeries($this->bookingModel, (string) $booking['recurrence_group_id'], $reason, $bookingId);
            $cancelledCount = (int) ($seriesRes['count'] ?? 0);
            if (!empty($seriesRes['participant_ids'])) {
                $participantPool = array_values(array_unique(array_merge($participantPool, $seriesRes['participant_ids'])));
            }
        } else {
            if ($this->bookingModel->cancelBooking($bookingId, $reason)) {
                $cancelledCount = 1;
            }
        }

        if ($cancelledCount > 0) {
            // Kirim notifikasi pembatalan rapat ke seluruh partisipan yang terdampak
            try {
                $pIds = $participantPool;
                if ((int)$booking['user_id'] !== $requestingUserId) {
                    $pIds[] = (int)$booking['user_id'];
                }
                $pIds = array_values(array_unique(array_diff($pIds, [$requestingUserId])));
                if (!empty($pIds)) {
                    $notifTitle = $cancelledCount > 1
                        ? ($booking['title'] . ' (' . $cancelledCount . ' ' . t('recurring_sessions_unit', 'sesi') . ')')
                        : $booking['title'];
                    $this->notificationService->notifyMeetingCancelled(
                        $bookingId,
                        $pIds,
                        $notifTitle,
                        $reason
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', t('alert_notification_cancel') . ' ' . $e->getMessage());
            }

            return [
                'success'         => true,
                'cancelled_count' => $cancelledCount,
                'message'         => $cancelledCount > 1
                    ? sprintf(t('recurring_cancelled_success', '%d jadwal rapat rutin mendatang berhasil dibatalkan.'), $cancelledCount)
                    : t('meeting_status_cancelled'),
            ];
        }
        return ['success' => false, 'message' => t('failed_connection')];
    }

    /**
     * Batas check-in dalam menit setelah rapat mulai (0 = fitur mati)
     */
    public function checkInMinutes(): int
    {
        return max(0, (int) app_setting('booking_checkin_minutes', '0'));
    }

    /**
     * Apakah tombol check-in tampil, dan sampai jam berapa sebelum ruangan dilepas
     *
     * @return array{can_check_in:bool, check_in_until:?string}
     */
    public function checkInStatus(array $booking, bool $allowed, int $grace, ?int $now = null): array
    {
        $now ??= time();
        $start = strtotime($booking['meeting_date'] . ' ' . $booking['start_time']);
        $end   = strtotime($booking['meeting_date'] . ' ' . $booking['end_time']);
        $open  = $allowed && $grace > 0 && $booking['status'] === 'confirmed' && empty($booking['checked_in_at'])
            && $now >= $start - self::CHECK_IN_EARLY_MINUTES * 60 && $now < $end;
        $deadline = $start + $grace * 60;

        return [
            'can_check_in'   => $open,
            'check_in_until' => $open && $now < $deadline && $deadline < $end ? date('H:i', $deadline) : null,
        ];
    }

    /**
     * Check-in oleh penyelenggara, peserta, atau Admin
     */
    public function checkIn(int $bookingId, int $userId, bool $isAdmin = false): array
    {
        $booking = $this->bookingModel->getBookingById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => t('booking_not_found')];
        }

        $memberIds = array_map('intval', array_merge([$booking['user_id']], array_column($booking['participants'], 'user_id')));
        if (!$isAdmin && !in_array($userId, $memberIds, true)) {
            return ['success' => false, 'message' => t('checkin_denied', 'Hanya penyelenggara atau peserta rapat yang dapat check-in.')];
        }

        if (!$this->checkInStatus($booking, true, $this->checkInMinutes())['can_check_in'] || !$this->bookingModel->checkIn($bookingId, $userId)) {
            return ['success' => false, 'message' => t('checkin_unavailable', 'Check-in belum dibuka, sudah dilakukan, atau rapat sudah ditutup.')];
        }

        return ['success' => true, 'message' => t('checkin_success', 'Check-in berhasil. Ruangan tetap untuk rapat Anda.')];
    }

    /**
     * Lepas ruangan yang tidak dipakai dan beri tahu penyelenggara serta peserta. Kegagalan tidak menghentikan halaman.
     */
    public function releaseNoShows(): void
    {
        $grace = $this->checkInMinutes();
        if ($grace === 0) {
            return;
        }

        try {
            $setting = model(SettingModel::class)->where('setting_key', 'booking_checkin_minutes')->first();
            foreach ($this->bookingModel->releaseNoShows($grace, (string) ($setting['updated_at'] ?? '')) as $id) {
                $booking = $this->bookingModel->getBookingById($id);
                $userIds = array_map('intval', array_merge([$booking['user_id']], array_column($booking['participants'], 'user_id')));
                $this->notificationService->notifyMeetingCancelled($id, array_values(array_unique($userIds)), $booking['title'], $booking['cancel_reason']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Pelepasan ruangan tanpa check-in gagal: ' . $e->getMessage());
        }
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

        // Cek izin: hanya Host atau Admin, karena submit juga menutup rapat dan melepas ruangan
        if ((int)$booking['user_id'] !== $userId && !$isAdmin) {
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
     * Apakah pengguna boleh melihat isi privat rapat (notulensi, lampiran, peserta, tugas):
     * host, peserta, atau role dengan akses all-meetings
     */
    public function canViewPrivateDetails(array $booking, int $userId, $role = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ((int) ($booking['user_id'] ?? 0) === $userId) {
            return true;
        }

        if (in_array($userId, array_map('intval', array_column($booking['participants'] ?? [], 'user_id')), true)) {
            return true;
        }

        return can_access_action('read', 'all-meetings', $role) || can_access_action('update', 'all-meetings', $role);
    }

    /**
     * Sisakan hanya info jadwal umum untuk pengguna di luar rapat
     */
    public function redactPrivateDetails(array $booking): array
    {
        $public = [
            'id', 'booking_code', 'room_id', 'user_id', 'title', 'agenda', 'meeting_date', 'start_time', 'end_time',
            'status', 'recurrence_group_id', 'recurrence_rule', 'room_name', 'room_code', 'room_floor', 'capacity',
            'color_code', 'branch_id', 'branch_name', 'branch_city', 'host_name', 'host_department', 'host_position',
        ];

        return array_intersect_key($booking, array_flip($public)) + ['participants' => [], 'tasks' => []];
    }

    /**
     * Lokasi fisik lampiran: folder privat, atau folder publik lama untuk file sebelum pemindahan
     */
    public function attachmentPath(?string $filename): ?string
    {
        $safeName = basename((string) $filename);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return null;
        }

        foreach ([WRITEPATH, FCPATH] as $base) {
            $path = $base . 'uploads/meeting_attachments/' . $safeName;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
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
                'title'           => ($isCompleted ? '✓ ' : (!empty($event['recurrence_group_id']) ? '↻ ' : '')) . $event['title'],
                'start'           => $event['meeting_date'] . 'T' . $event['start_time'],
                'end'             => $event['meeting_date'] . 'T' . $event['end_time'],
                'backgroundColor' => $isCompleted ? '#64748b' : $color,
                'borderColor'     => $isCompleted ? '#475569' : $color,
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'status'          => $event['status'],
                    'booking_code'    => $event['booking_code'],
                    'room_name'       => $event['room_name'] ?? '',
                    'branch_name'     => $event['branch_name'] ?? '',
                    'host_name'       => $event['host_name'] ?? '',
                    'department'      => $event['host_department'] ?? '',
                    'agenda'          => $event['agenda'] ?? '',
                    'start_time'      => substr($event['start_time'], 0, 5),
                    'end_time'        => substr($event['end_time'], 0, 5),
                    'date'            => $event['meeting_date'],
                    'is_recurring'    => !empty($event['recurrence_group_id']),
                    'recurrence_rule' => $event['recurrence_rule'] ?? null,
                ],
            ];
        }

        return $formatted;
    }

    /**
     * Ekspansi daftar tanggal rapat rutin (didelegasikan ke modul Enterprise RecurrenceManager)
     */
    public function expandRecurrenceDates(string $startDate, string $recurrenceType, string $recurrenceUntil): array
    {
        $recurrenceType = strtolower(trim($recurrenceType));
        if ($recurrenceType === '' || $recurrenceType === 'none') {
            return ['ok' => true, 'dates' => [$startDate]];
        }

        if (class_exists(\App\Enterprise\RecurrenceManager::class)) {
            return (new \App\Enterprise\RecurrenceManager())->expandDates(
                $startDate,
                $recurrenceType,
                $recurrenceUntil,
                self::MAX_RECURRING_OCCURRENCES
            );
        }

        return [
            'ok'      => false,
            'message' => t('demo_lock_recurring', 'Fitur Rapat Rutin / Berulang dikunci pada Edisi Demo Portofolio.'),
        ];
    }

    /**
     * Validasi aturan jam selesai, waktu lampau, min advance menit, dan max advance hari
     */
    private function validateBookingTimeWindow(string $meetingDate, string $startTime, string $endTime, ?array $existingBooking = null, bool $isRecurringSeries = false): ?string
    {
        // Format wajib baku: nama kunci ruangan dibentuk dari tanggal, format lain akan lolos dari kunci yang sama
        $dateObj = \DateTimeImmutable::createFromFormat('!Y-m-d', $meetingDate);
        if (
            !$dateObj || $dateObj->format('Y-m-d') !== $meetingDate
            || !preg_match('/^([01]\d|2[0-3]):[0-5]\d:00$/', $startTime)
            || !preg_match('/^([01]\d|2[0-3]):[0-5]\d:00$/', $endTime)
        ) {
            return t('invalid_time');
        }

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

        $singleMaxDays       = max(1, (int) app_setting('booking_max_advance_days', '30'));
        $useRecurringHorizon = $isRecurringSeries || !empty($existingBooking['recurrence_group_id']);
        $maxAdvanceDays      = $useRecurringHorizon
            ? max($singleMaxDays, (int) app_setting('booking_max_recurring_days', '90'))
            : $singleMaxDays;
        $maxAllowedDate = date('Y-m-d', strtotime("+{$maxAdvanceDays} days", $currentTs));
        if (!empty($existingBooking['meeting_date']) && (string) $existingBooking['meeting_date'] > $maxAllowedDate) {
            $maxAllowedDate = (string) $existingBooking['meeting_date'];
        }
        if (date('Y-m-d', $meetingStartTs) > $maxAllowedDate) {
            return str_replace('___', (string) $maxAdvanceDays, t('booking_max_advance_error', 'Pemesanan maksimal dilakukan ___ hari ke depan.'));
        }

        return null;
    }
}
