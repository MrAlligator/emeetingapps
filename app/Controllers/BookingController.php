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

        return $this->formatMeetingsResponse(false, can_access_action('print', 'my-bookings'));
    }

    public function get_all_data(): ResponseInterface
    {
        if (!can_access_action('read', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $canPrint = can_access_action('print', 'all-meetings') || can_access_action('print', 'my-bookings');

        return $this->formatMeetingsResponse(true, $canPrint);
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

    /**
     * Check-in rapat (host, peserta, atau pemegang akses update all-meetings)
     */
    public function checkIn(): ResponseInterface
    {
        $result = $this->bookingService->checkIn(
            (int) $this->request->getPost('booking_id'),
            (int) session('user_id'),
            can_access_action('update', 'all-meetings')
        );

        return $this->response
            ->setStatusCode($result['success'] ? 200 : 400)
            ->setJSON($result);
    }

    /**
     * Unduh lampiran rapat (hanya host, peserta, atau pemegang akses all-meetings)
     */
    public function attachment(int $id): ResponseInterface
    {
        $booking = $this->bookingModel->getBookingById($id);
        if (!$booking || !$this->bookingService->canViewPrivateDetails($booking, (int) session('user_id'))) {
            return $this->show403(t('error_403_note'));
        }

        $path = $this->bookingService->attachmentPath($booking['attachment_file'] ?? null);
        if ($path === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($path, null)->setFileName($booking['attachment_name'] ?: basename($path));
    }

    public function printSlip(int $id): ResponseInterface|string
    {
        if (!can_access_action('print', 'my-bookings') && !can_access_action('print', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $booking = $this->bookingModel->getBookingById($id);
        if ($booking && !$this->bookingService->canViewPrivateDetails($booking, (int) session('user_id'))) {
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

    private function formatMeetingsResponse(bool $allMeetings, bool $canPrint): ResponseInterface
    {
        $text = function (string $key): string {
            $value = $this->request->getGet($key);

            return is_string($value) ? $value : '';
        };
        $this->bookingService->releaseNoShows();
        $search = $this->request->getGet('search');
        $order  = $this->request->getGet('order');
        $page   = $this->bookingModel->getMeetingsPage((int) session('user_id'), $allMeetings, [
            'timing'    => $text('timing') ?: 'all',
            'role'      => $text('role') ?: 'all',
            'room'      => $text('room') ?: 'all',
            'search'    => is_array($search) && is_string($search['value'] ?? null) ? $search['value'] : '',
            'order_col' => is_array($order) && is_numeric($order[0]['column'] ?? null) ? (int) $order[0]['column'] : -1,
            'order_dir' => is_array($order) && is_string($order[0]['dir'] ?? null) ? $order[0]['dir'] : 'asc',
            'start'     => (int) $text('start'),
            'length'    => (int) ($text('length') ?: 10),
        ]);
        $meetings = $page['rows'];

        $canUpdateOwn = can_access_action('update', 'my-bookings');
        $canCancelOwn = can_access_action('delete', 'my-bookings');
        $canUpdateAll = can_access_action('update', 'all-meetings');
        $canCancelAll = can_access_action('delete', 'all-meetings');
        $now          = date('Y-m-d H:i:s');
        $checkInMins  = $this->bookingService->checkInMinutes();

        foreach ($meetings as &$m) {
            $m += $this->bookingService->checkInStatus($m, $m['user_role'] !== 'other' || $canUpdateAll, $checkInMins);
            $meetingEnd   = $m['meeting_date'] . ' ' . $m['end_time'];
            $meetingStart = $m['meeting_date'] . ' ' . $m['start_time'];
            $isHost       = ($m['user_role'] === 'host');
            $canEdit      = ($isHost && $canUpdateOwn) || $canUpdateAll;
            $canCancel    = ($isHost && $canCancelOwn) || $canCancelAll;

            if ($m['status'] === 'cancelled') {
                $m['timing_state']          = 'cancelled';
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            } elseif ($m['status'] === 'completed') {
                $m['timing_state']          = 'completed';
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            } elseif ($meetingEnd < $now) {
                $m['timing_state']          = 'pending_minutes';
                $m['can_edit']              = false;
                $m['can_cancel']            = false;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = $canEdit;
            } elseif ($meetingStart <= $now && $meetingEnd >= $now) {
                $m['timing_state']          = 'ongoing';
                $m['can_edit']              = $canEdit;
                $m['can_cancel']            = false;
                $m['can_finish']            = $canEdit;
                $m['can_submit_notulensi']  = $canEdit;
            } else {
                $m['timing_state']          = 'upcoming';
                $m['can_edit']              = $canEdit;
                $m['can_cancel']            = $canCancel;
                $m['can_finish']            = false;
                $m['can_submit_notulensi']  = false;
            }
        }
        unset($m);

        return $this->response->setJSON([
            'status'          => 'success',
            'draw'            => (int) $text('draw'),
            'recordsTotal'    => $page['counts']['all'],
            'recordsFiltered' => $page['filtered'],
            'counts'          => $page['counts'],
            'rooms'           => $page['rooms'],
            'can_print'       => $canPrint,
            'data'            => $meetings,
        ]);
    }
}
