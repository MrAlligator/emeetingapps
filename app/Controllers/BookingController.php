<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\UserModel;
use App\Services\BookingService;
use CodeIgniter\HTTP\ResponseInterface;

class BookingController extends BaseController
{
    protected BookingService $bookingService;
    protected UserModel $userModel;
    protected BookingModel $bookingModel;

    public function __construct()
    {
        $this->bookingService = new BookingService();
        $this->userModel      = new UserModel();
        $this->bookingModel   = new BookingModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'my-bookings')) {
            return $this->show403(t('error_403_note'));
        }

        return view('bookings/index', [
            'page_title'      => t('nav_my_bookings'),
            'page_subtitle'   => t('meetings_subtitle', 'Kelola jadwal, kehadiran, dan notulensi rapat Anda'),
            'current_user'    => $this->currentUser,
            'can_print'       => can_access_action('print', 'my-bookings'),
            'ajax_url'        => site_url('my-bookings/get_data'),
            'is_all_meetings' => false,
            'meetings'        => [],
        ]);
    }

    public function all()
    {
        if (!can_access_action('read', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        return view('bookings/index', [
            'page_title'      => t('meetings_title_all', 'Semua Rapat'),
            'page_subtitle'   => t('meetings_subtitle_all', 'Daftar seluruh agenda dan riwayat reservasi rapat perusahaan'),
            'current_user'    => $this->currentUser,
            'can_print'       => can_access_action('print', 'all-meetings') || can_access_action('print', 'my-bookings'),
            'ajax_url'        => site_url('all-meetings/get_data'),
            'is_all_meetings' => true,
            'meetings'        => [],
        ]);
    }

    public function get_data(): ResponseInterface
    {
        if (!can_access_action('read', 'my-bookings')) {
            return $this->show403(t('error_403_note'));
        }

        $userId   = (int) session('user_id');
        $meetings = $this->bookingModel->getUserMeetings($userId, 300);

        return $this->formatMeetingsResponse($meetings, can_access_action('print', 'my-bookings'));
    }

    public function get_all_data(): ResponseInterface
    {
        if (!can_access_action('read', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $userId   = (int) session('user_id');
        $meetings = $this->bookingModel->getAllMeetings($userId, 500);
        $canPrint = can_access_action('print', 'all-meetings') || can_access_action('print', 'my-bookings');

        return $this->formatMeetingsResponse($meetings, $canPrint);
    }

    /**
     * Membatalkan jadwal rapat mendatang (oleh Host atau pemegang akses delete all-meetings)
     */
    public function cancel(): ResponseInterface
    {
        if (!can_access_action('delete', 'my-bookings') && !can_access_action('delete', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $bookingId = (int) $this->request->getPost('booking_id');
        $reason    = trim((string) $this->request->getPost('reason'));
        $userId    = (int) (session('user_id') ?? 0);

        if ($bookingId <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => t('meeting_id_invalid', 'ID rapat tidak valid.'),
            ]);
        }

        $canCancelAll = can_access_action('delete', 'all-meetings');
        $cancelSeries = $this->request->getPost('cancel_series') === '1';
        $result       = $this->bookingService->cancelBooking($bookingId, $userId, $reason, $canCancelAll, $cancelSeries);

        return $this->response
            ->setStatusCode($result['success'] ? 200 : 400)
            ->setJSON($result);
    }

    public function printSlip(int $id): ResponseInterface|string
    {
        if (!can_access_action('print', 'my-bookings') && !can_access_action('print', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        if (class_exists(\App\Enterprise\PrintSlipManager::class)) {
            return (new \App\Enterprise\PrintSlipManager())->renderSlip($id);
        }

        return $this->response->setStatusCode(403)->setBody(view('errors/demo_locked', [
            'feature_title' => t('demo_lock_slip_title', 'Cetak Slip Pintu Thermal & QR Pass'),
            'feature_desc'  => t('demo_lock_slip_desc', 'Modul cetak tiket konfirmasi pintu 80mm ber-QR Code dikunci pada Edisi Demo Portofolio.'),
        ]));
    }

    private function formatMeetingsResponse(array $meetings, bool $canPrint): ResponseInterface
    {
        $canUpdateOwn = can_access_action('update', 'my-bookings');
        $canCancelOwn = can_access_action('delete', 'my-bookings');
        $canUpdateAll = can_access_action('update', 'all-meetings');
        $canCancelAll = can_access_action('delete', 'all-meetings');
        $now          = date('Y-m-d H:i:s');

        $counts = [
            'all'             => count($meetings),
            'upcoming'        => 0,
            'completed'       => 0,
            'pending_minutes' => 0,
            'cancelled'       => 0,
        ];
        $rooms = [];

        foreach ($meetings as &$m) {
            $meetingEnd   = $m['meeting_date'] . ' ' . $m['end_time'];
            $meetingStart = $m['meeting_date'] . ' ' . $m['start_time'];
            $isHost       = ($m['user_role'] === 'host');
            $canEdit      = ($isHost && $canUpdateOwn) || $canUpdateAll;
            $canCancel    = ($isHost && $canCancelOwn) || $canCancelAll;

            if ($m['status'] === 'cancelled') {
                $m['timing_state']          = 'cancelled';
                $counts['cancelled']++;
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            } elseif ($m['status'] === 'completed') {
                $m['timing_state']          = 'completed';
                $counts['completed']++;
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            } elseif ($meetingEnd < $now) {
                $m['timing_state']          = 'pending_minutes';
                $counts['pending_minutes']++;
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = $canEdit;
            } elseif ($meetingStart <= $now && $meetingEnd >= $now) {
                $m['timing_state']          = 'ongoing';
                $counts['upcoming']++;
                $m['can_edit']              = $canEdit;
                $m['can_cancel']            = false;
                $m['can_finish']            = $canEdit;
                $m['can_submit_notulensi']  = $canEdit;
            } else {
                $m['timing_state']          = 'upcoming';
                $counts['upcoming']++;
                $m['can_edit']              = $canEdit;
                $m['can_cancel']            = $canCancel;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            }

            if (!empty($m['room_name']) && !in_array($m['room_name'], $rooms, true)) {
                $rooms[] = $m['room_name'];
            }
        }
        unset($m);
        sort($rooms);

        return $this->response->setJSON([
            'status'    => 'success',
            'counts'    => $counts,
            'rooms'     => $rooms,
            'can_print' => $canPrint,
            'data'      => $meetings,
        ]);
    }
}
