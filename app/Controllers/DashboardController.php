<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\BookingModel;
use App\Models\DivisionModel;
use App\Models\UserModel;
use App\Services\RoomService;
use App\Services\BookingService;

class DashboardController extends BaseController
{
    protected BranchModel $branchModel;
    protected BookingModel $bookingModel;
    protected DivisionModel $divisionModel;
    protected UserModel $userModel;
    protected RoomService $roomService;
    protected BookingService $bookingService;

    public function __construct()
    {
        $this->branchModel   = new BranchModel();
        $this->bookingModel  = new BookingModel();
        $this->roomService   = new RoomService();
        $this->divisionModel = new DivisionModel();
        $this->userModel     = new UserModel();
        $this->bookingService = new BookingService();
    }

    public function index(): \CodeIgniter\HTTP\ResponseInterface|string
    {
        if (!can_access_action('read', 'dashboard')) {
            return $this->show403(t('error_403_note'));
        }

        $branches  = $this->branchModel->where('is_active', true)->findAll();
        $branch_id = $this->request->getGet('branch_id');
        if ($branch_id === null) {
            // Default ke cabang user yang login jika cabang tersebut masih aktif; fallback semua cabang
            $userBranchId    = (int) ($this->currentUser['branch_id'] ?? session('branch_id') ?? 0);
            $activeBranchIds = array_map('intval', array_column($branches, 'id'));
            $branch_filter   = ($userBranchId > 0 && in_array($userBranchId, $activeBranchIds, true)) ? $userBranchId : null;
        } else {
            $branch_filter = (is_numeric($branch_id) && (int) $branch_id > 0) ? (int) $branch_id : null;
        }
        $dashboardStatus = $this->build_dashboard_status($branch_filter);
        $all_rooms = $this->roomService->getRooms(true);
        $departments = $this->divisionModel->getAllDepartments();
        $currentUser = $this->currentUser;
        $users       = $this->userModel->getAllUsers(true);
        $today = date('Y-m-d');
        $now_time = date('H:i:s');
        $user_id = (int) ($this->currentUser['id'] ?? session('user_id'));

        // Opsional Auto-Close rapat lewat tenggat (modul Enterprise AutomationManager)
        if (class_exists(\App\Enterprise\AutomationManager::class)) {
            (new \App\Enterprise\AutomationManager())->sweepAutoClose($this->bookingModel);
        }

        $count_my_today_meetings   = $this->bookingModel->countUserActiveTodayMeetings($user_id, $today, $now_time);
        $canCloseOwnMeetings       = can_access_action('update', 'my-bookings') || can_access_action('update', 'dashboard') || can_access_action('update', 'all-meetings');
        $unclosed_creator_meetings = $canCloseOwnMeetings
            ? $this->bookingModel->getCreatorUnclosedMeetings($user_id, 10, $today, $now_time)
            : [];

        if (!empty($unclosed_creator_meetings)) {
            try {
                (new \App\Services\NotificationService())->notifyUnclosedMeetingsReminder($user_id, $unclosed_creator_meetings);
            } catch (\Throwable $e) {
                log_message('error', 'Unclosed meeting reminder failed: ' . $e->getMessage());
            }
        }

        $data = [
            'branches'                  => $branches,
            'selected_branch_id'        => $branch_filter,
            'all_rooms'                 => $all_rooms,
            'departments'               => $departments,
            'users'                     => $users,
            'current_user'              => $currentUser,
            'count_my_today_meetings'   => $count_my_today_meetings,
            'unclosed_creator_meetings' => $unclosed_creator_meetings,
            'check_in_minutes'          => $this->bookingService->checkInMinutes(),
        ];
        $data = array_merge($data, $dashboardStatus);

        return view('dashboard/index', $data);
    }

    protected function build_dashboard_status(?int $branch_filter = null): array
    {
        $this->bookingService->releaseNoShows();
        $rooms    = $this->roomService->getRooms(true, $branch_filter);
        $today    = date('Y-m-d');
        $now_time = date('H:i:s');
        $today_meetings = $this->bookingModel->getCalendarEvents($today, $today, null, $branch_filter);
        $rooms_status   = [];
        $occupied_count = 0;
        $currentUserId = (int) (session('user_id') ?? 0);
        $canManageAll  = can_access_action('update', 'all-meetings');
        $canFinishOwn  = can_access_action('update', 'my-bookings') || can_access_action('update', 'dashboard');
        $checkInMins   = $this->bookingService->checkInMinutes();
        $invitedIds    = $checkInMins > 0 ? $this->bookingModel->getInvitedBookingIds(array_column($today_meetings, 'id'), $currentUserId) : [];
        foreach ($today_meetings as &$tm) {
            $allowed = $canManageAll || (int) $tm['user_id'] === $currentUserId || in_array((int) $tm['id'], $invitedIds, true);
            $tm += $this->bookingService->checkInStatus($tm, $allowed, $checkInMins);
        }
        unset($tm);
        foreach ($rooms as $r) {
            $rid             = (int) $r['id'];
            $is_occupied     = false;
            $current_meeting = null;
            $next_meeting    = null;
            $room_meetings = array_filter($today_meetings, function ($m) use ($rid) {
                return (int)$m['room_id'] === $rid;
            });
            foreach ($room_meetings as $m) {
                if ($m['status'] === 'confirmed') {
                    if ($m['start_time'] <= $now_time && $m['end_time'] > $now_time) {
                        $is_occupied          = true;
                        $m_copy               = $m;
                        $isHost               = ((int)($m['user_id'] ?? 0) === $currentUserId);
                        $m_copy['can_finish'] = ($canManageAll || ($isHost && $canFinishOwn));
                        $current_meeting      = $m_copy;
                        break;
                    } elseif ($m['start_time'] > $now_time) {
                        if ($next_meeting === null || $m['start_time'] < $next_meeting['start_time']) {
                            $next_meeting = $m;
                        }
                    }
                }
            }
            if ($is_occupied) {
                $occupied_count++;
            }
            $rooms_status[] = [
                'room'            => $r,
                'is_occupied'     => $is_occupied,
                'current_meeting' => $current_meeting,
                'next_meeting'    => $next_meeting,
            ];
        }
        return [
            'server_time'           => $now_time,
            'rooms'                 => $rooms,
            'today_meetings'        => $today_meetings,
            'count_today_meetings'  => count($today_meetings),
            'rooms_status'          => $rooms_status,
            'occupied_rooms_count'  => $occupied_count,
            'total_active_rooms'    => count($rooms),
            'available_rooms_count' => max(0, count($rooms) - $occupied_count),
        ];
    }

    /**
     * AJAX endpoint untuk FullCalendar events
     */
    public function events()
    {
        if (!can_access_action('read', 'dashboard')) {
            return $this->show403(t('error_403_note'));
        }

        $start     = $this->request->getGet('start');
        $end       = $this->request->getGet('end');
        $room_id   = $this->request->getGet('room_id');
        $branch_id = $this->request->getGet('branch_id');

        $startTs    = is_string($start) ? strtotime(substr($start, 0, 10)) : false;
        $endTs      = is_string($end) ? strtotime(substr($end, 0, 10)) : false;
        $start_date = date('Y-m-d', $startTs ?: time());
        $end_date   = date('Y-m-d', $endTs ?: strtotime('+30 days'));

        $branch_filter = (!empty($branch_id) && is_numeric($branch_id)) ? (int)$branch_id : null;
        $room_filter   = (!empty($room_id) && is_numeric($room_id)) ? (int)$room_id : null;

        $events = $this->bookingService->getCalendarEvents($start_date, $end_date, $room_filter, $branch_filter);
        return $this->response->setJSON($events);
    }

    /**
     * AJAX endpoint for real-time live polling (auto-updates dashboard without full refresh)
     */
    public function realtimeStatus()
    {
        if (!can_access_action('read', 'dashboard')) {
            return $this->show403(t('error_403_note'));
        }

        $branch_id = $this->request->getGet('branch_id');
        $branch_filter = (!empty($branch_id) && is_numeric($branch_id)) ? (int)$branch_id : null;

        $status = $this->build_dashboard_status($branch_filter);

        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $status,
        ]);
    }

    /**
     * AJAX endpoint to finish an ongoing meeting early
     */
    public function finishEarly()
    {
        if (!can_access_action('update', 'my-bookings') && !can_access_action('update', 'dashboard') && !can_access_action('update', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $bookingId = (int) $this->request->getPost('booking_id');
        if (empty($bookingId)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('meeting_id_invalid'),
            ]);
        }

        $userId  = (int) (session('user_id') ?? 0);
        $isAdmin = can_access_action('update', 'all-meetings');

        $result = $this->bookingService->finishBookingEarly($bookingId, $userId, $isAdmin);

        if ($result['success']) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => $result['message'],
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => $result['message'],
        ]);
    }

    /**
     * AJAX endpoint to check room availability / slot collision
     */
    public function checkSlot(): \CodeIgniter\HTTP\ResponseInterface
    {
        $roomId          = (int) $this->request->getPost('room_id');
        $meetingDate     = (string) $this->request->getPost('meeting_date');
        $startTime       = (string) $this->request->getPost('start_time');
        $endTime         = (string) $this->request->getPost('end_time');
        $excludeId       = $this->request->getPost('exclude_id') ? (int) $this->request->getPost('exclude_id') : null;
        $recurrenceType  = (string) ($this->request->getPost('recurrence_type') ?? 'none');
        $recurrenceUntil = (string) ($this->request->getPost('recurrence_until') ?? '');

        if (empty($roomId) || empty($meetingDate) || empty($startTime) || empty($endTime)) {
            return $this->response->setJSON([
                'has_conflict' => false,
                'message'      => t('book_alerting'),
            ]);
        }

        $check = $this->bookingService->checkAvailability($roomId, $meetingDate, $startTime, $endTime, $excludeId, $recurrenceType, $recurrenceUntil);

        return $this->response->setJSON($check);
    }

    /**
     * AJAX endpoint to create a new booking
     */
    public function book(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!can_access_action('create', 'my-bookings') && !can_access_action('create', 'dashboard')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) (session('user_id') ?? 0);
        if (empty($userId)) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => t('alert_session'),
            ]);
        }

        // Rate limiting multi-lapis untuk menangkal bot & spam massal
        $throttler = service('throttler');
        $ip        = $this->request->getIPAddress();

        // Layer 1: Batas IP (20 booking/menit per IP) - tangkal bot yang merotasi banyak akun dari 1 koneksi
        $ipThrottleKey = md5('book_ip_' . $ip);
        if ($throttler->check($ipThrottleKey, 20, MINUTE) === false) {
            $seconds = $throttler->getTokentime();
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => str_replace('___', (string) $seconds, t('throttle_booking_ip', 'Terlalu banyak aktivitas pemesanan dari jaringan ini. Silakan tunggu ___ detik.')),
            ]);
        }

        // Layer 2: Batas Akun (5 booking/menit per user) - cegah spam klik dari akun tunggal
        $throttleKey = md5('book_user_' . $userId);
        if ($throttler->check($throttleKey, 5, MINUTE) === false) {
            $seconds = $throttler->getTokentime();
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => str_replace('___', (string) $seconds, t('throttle_booking_user', 'Terlalu banyak permintaan pemesanan. Silakan tunggu ___ detik.')),
            ]);
        }

        $roomId         = (int) $this->request->getPost('room_id');
        $title          = (string) $this->request->getPost('title');
        $agenda         = (string) $this->request->getPost('agenda');
        $meetingDate    = (string) $this->request->getPost('meeting_date');
        $startTime      = (string) $this->request->getPost('start_time');
        $endTime        = (string) $this->request->getPost('end_time');
        $participants   = (array) ($this->request->getPost('participants') ?? []);
        $thingsToBring  = $this->request->getPost('things_to_bring');

        // Upload attachment if provided (Opsional) - CodeIgniter 4 UploadedFile
        $uploadResult = $this->handleBookingAttachmentUpload();
        if ($uploadResult['error_response'] !== null) {
            return $uploadResult['error_response'];
        }

        $payload = [
            'room_id'          => $roomId,
            'title'            => $title,
            'agenda'           => $agenda,
            'meeting_date'     => $meetingDate,
            'start_time'       => $startTime,
            'end_time'         => $endTime,
            'recurrence_type'  => (string) ($this->request->getPost('recurrence_type') ?? 'none'),
            'recurrence_until' => (string) ($this->request->getPost('recurrence_until') ?? ''),
            'things_to_bring'  => !empty($thingsToBring) ? trim($thingsToBring) : null,
            'attachment_file'  => $uploadResult['attachment_file'],
            'attachment_name'  => $uploadResult['attachment_name'],
        ];

        $result = $this->bookingService->createBooking(
            $userId,
            $payload,
            $participants
        );

        if ($result['success']) {
            return $this->response->setStatusCode(201)->setJSON($result);
        }

        if (!empty($uploadResult['attachment_file'])) {
            $this->deleteBookingAttachmentFile($uploadResult['attachment_file']);
        }

        return $this->response->setStatusCode(409)->setJSON($result);
    }

    /**
     * AJAX endpoint to update / reschedule an existing booking
     */
    public function updateBooking(): \CodeIgniter\HTTP\ResponseInterface
    {
        $canUpdateOwn = can_access_action('update', 'my-bookings') || can_access_action('update', 'dashboard');
        $canUpdateAll = can_access_action('update', 'all-meetings');

        if (!$canUpdateOwn && !$canUpdateAll) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) (session('user_id') ?? 0);
        if (empty($userId)) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => t('alert_session'),
            ]);
        }

        $bookingId = (int) $this->request->getPost('booking_id');
        if ($bookingId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => t('booking_not_found'),
            ]);
        }

        $throttler     = service('throttler');
        $ip            = $this->request->getIPAddress();
        $ipThrottleKey = md5('book_ip_' . $ip);
        if ($throttler->check($ipThrottleKey, 20, MINUTE) === false) {
            $seconds = $throttler->getTokentime();
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => str_replace('___', (string) $seconds, t('throttle_booking_ip', 'Terlalu banyak aktivitas pemesanan dari jaringan ini. Silakan tunggu ___ detik.')),
            ]);
        }

        $throttleKey = md5('book_user_' . $userId);
        if ($throttler->check($throttleKey, 10, MINUTE) === false) {
            $seconds = $throttler->getTokentime();
            return $this->response->setStatusCode(429)->setJSON([
                'success' => false,
                'message' => str_replace('___', (string) $seconds, t('throttle_booking_user', 'Terlalu banyak permintaan pemesanan. Silakan tunggu ___ detik.')),
            ]);
        }

        $existing = $this->bookingModel->find($bookingId);
        if (!$existing) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => t('booking_not_found'),
            ]);
        }

        if (!$canUpdateAll && (int) ($existing['user_id'] ?? 0) !== $userId) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => t('booking_edit_denied', 'Akses ditolak: Hanya penyelenggara rapat atau Admin yang dapat mengubah jadwal rapat ini.'),
            ]);
        }

        $uploadResult = $this->handleBookingAttachmentUpload();
        if ($uploadResult['error_response'] !== null) {
            return $uploadResult['error_response'];
        }

        $thingsToBring    = $this->request->getPost('things_to_bring');
        $removeAttachment = $this->request->getPost('remove_attachment') === '1';

        $payload = [
            'room_id'         => (int) $this->request->getPost('room_id'),
            'title'           => (string) $this->request->getPost('title'),
            'agenda'          => (string) $this->request->getPost('agenda'),
            'meeting_date'    => (string) $this->request->getPost('meeting_date'),
            'start_time'      => (string) $this->request->getPost('start_time'),
            'end_time'        => (string) $this->request->getPost('end_time'),
            'things_to_bring' => !empty($thingsToBring) ? trim((string) $thingsToBring) : null,
        ];

        $oldFileToCleanup = null;
        if (!empty($uploadResult['attachment_file'])) {
            $payload['attachment_file'] = $uploadResult['attachment_file'];
            $payload['attachment_name'] = $uploadResult['attachment_name'];
            $oldFileToCleanup = $existing['attachment_file'] ?? null;
        } elseif ($removeAttachment) {
            $payload['attachment_file'] = null;
            $payload['attachment_name'] = null;
            $oldFileToCleanup = $existing['attachment_file'] ?? null;
        }

        $participants = (array) ($this->request->getPost('participants') ?? []);
        $result       = $this->bookingService->updateBooking(
            $bookingId,
            $userId,
            $payload,
            $participants,
            $canUpdateAll
        );

        if ($result['success']) {
            if (!empty($oldFileToCleanup)) {
                $this->deleteBookingAttachmentFile((string) $oldFileToCleanup);
            }
            return $this->response->setStatusCode(200)->setJSON($result);
        }

        if (!empty($uploadResult['attachment_file'])) {
            $this->deleteBookingAttachmentFile($uploadResult['attachment_file']);
        }

        return $this->response->setStatusCode(409)->setJSON($result);
    }

    /**
     * Validasi & simpan lampiran dokumen rapat (dipakai oleh book & updateBooking)
     */
    private function handleBookingAttachmentUpload(): array
    {
        $file = $this->request->getFile('attachment_file');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return [
                'attachment_file' => null,
                'attachment_name' => null,
                'error_response'  => null,
            ];
        }

        if (!$file->isValid() || $file->hasMoved()) {
            return [
                'attachment_file' => null,
                'attachment_name' => null,
                'error_response'  => $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => t('upload_failed') . ' ' . $file->getErrorString(),
                ]),
            ];
        }

        $allowedAttachExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'png', 'jpg', 'jpeg'];
        $validationRule    = [
            'attachment_file' => [
                'label' => t('attachment'),
                'rules' => 'max_size[attachment_file,20480]|ext_in[attachment_file,' . implode(',', $allowedAttachExts) . ']',
            ],
        ];

        if (!$this->validate($validationRule)) {
            return [
                'attachment_file' => null,
                'attachment_name' => null,
                'error_response'  => $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => t('upload_failed') . ' ' . implode(', ', $this->validator->getErrors()),
                ]),
            ];
        }

        $attachExt = strtolower($file->getClientExtension());
        if (!is_safe_upload_file($file->getTempName(), $attachExt, (string) $file->getMimeType(), $allowedAttachExts)) {
            return [
                'attachment_file' => null,
                'attachment_name' => null,
                'error_response'  => $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => t('upload_failed') . ' ' . t('unsupported_format'),
                ]),
            ];
        }

        $uploadPath = WRITEPATH . 'uploads/meeting_attachments/';
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $cleanClientName = preg_replace('/[\x00-\x1F\x7F]/u', '', basename((string) $file->getClientName()));
        $attachmentName  = mb_substr($cleanClientName ?: ('attachment.' . $attachExt), 0, 255);
        $attachmentFile  = bin2hex(random_bytes(16)) . '.' . $attachExt;
        $file->move($uploadPath, $attachmentFile);

        return [
            'attachment_file' => $attachmentFile,
            'attachment_name' => $attachmentName,
            'error_response'  => null,
        ];
    }

    private function deleteBookingAttachmentFile(string $filename): void
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            return;
        }
        // Jangan hapus file fisik bila masih dipakai sesi lain dalam rangkaian rapat rutin
        if ($this->bookingModel->where('attachment_file', $safeName)->countAllResults() > 0) {
            return;
        }
        $fullPath = $this->bookingService->attachmentPath($safeName);
        if ($fullPath !== null) {
            @unlink($fullPath);
        }
    }

    /**
     * AJAX endpoint to get booking detail by ID
     */
    public function detail(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $booking = $this->bookingModel->getBookingById($id);
        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => t('meeting_not_found'),
            ]);
        }

        $currentUserId = (int) (session('user_id') ?? 0);
        $isHost        = ($currentUserId > 0 && (int) ($booking['user_id'] ?? 0) === $currentUserId);
        $canUpdateOwn  = can_access_action('update', 'my-bookings') || can_access_action('update', 'dashboard');
        $canUpdateAll  = can_access_action('update', 'all-meetings');
        $isEditableNow = ($booking['status'] === 'confirmed')
            && (($booking['meeting_date'] . ' ' . $booking['end_time']) > date('Y-m-d H:i:s'));

        $canViewPrivate = $this->bookingService->canViewPrivateDetails($booking, $currentUserId);
        if (!$canViewPrivate) {
            $booking = $this->bookingService->redactPrivateDetails($booking);
        }

        $booking['can_view_private'] = $canViewPrivate;
        $booking['can_edit'] = $isEditableNow && (($isHost && $canUpdateOwn) || $canUpdateAll);

        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $booking,
        ]);
    }

    /**
     * AJAX endpoint to submit meeting notulensi
     */
    public function submitNotulensi(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (!can_access_action('update', 'my-bookings') && !can_access_action('update', 'dashboard') && !can_access_action('update', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $bookingId = (int) $this->request->getPost('booking_id');
        $notulensi = (string) $this->request->getPost('notulensi');

        if (empty($bookingId) || empty(trim($notulensi))) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => t('alert_submit_minutes'),
            ]);
        }

        $userId  = (int) (session('user_id') ?? 0);
        $isAdmin = can_access_action('update', 'all-meetings');

        $result = $this->bookingService->submitNotulensi($bookingId, $notulensi, $userId, $isAdmin);

        if ($result['success']) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => $result['message'],
            ]);
        }

        return $this->response->setStatusCode(400)->setJSON([
            'status'  => 'error',
            'message' => $result['message'],
        ]);
    }
}
