<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Services\BookingService;
use App\Models\UserModel;
use App\Models\BookingModel;

class BookingController extends BaseController
{
    protected BookingService $bookingService;
    protected UserModel $userModel;
    protected BookingModel $bookingModel;

    public function __construct()
    {
        $this->bookingService = new BookingService();
        $this->userModel  = new UserModel();
        $this->bookingModel = new BookingModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'my-bookings')) {
            return $this->show403(t('error_403_note'));
        }

        $data = [
            'page_title'      => t('nav_my_bookings'),
            'page_subtitle'   => t('meetings_subtitle', 'Kelola jadwal, kehadiran, dan notulensi rapat Anda'),
            'current_user'    => $this->currentUser,
            'can_print'       => can_access_action('print', 'my-bookings'),
            'ajax_url'        => site_url('my-bookings/get_data'),
            'is_all_meetings' => false,
            'meetings'        => array()
        ];

        return view('bookings/index', $data);
    }

    /**
     * Menampilkan seluruh rapat perusahaan (All Meetings)
     */
    public function all()
    {
        if (!can_access_action('read', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $data = [
            'page_title'      => t('meetings_title_all', 'Semua Rapat'),
            'page_subtitle'   => t('meetings_subtitle_all', 'Daftar seluruh agenda dan riwayat reservasi rapat perusahaan'),
            'current_user'    => $this->currentUser,
            'can_print'       => can_access_action('print', 'my-bookings'),
            'ajax_url'        => site_url('all-meetings/get_data'),
            'is_all_meetings' => true,
            'meetings'        => array()
        ];

        return view('bookings/index', $data);
    }

    public function get_data()
    {
        if (!can_access_action('read', 'my-bookings')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) session('user_id');
        $is_admin = in_array((string) session('role'), ['admin', 'superadmin', 'admin_ga', 'admin.ga'], true);
        $now = date('Y-m-d H:i:s');
        $meetings = $this->bookingModel->get_user_meetings($userId, 50);

        $counts = array(
            'all'             => count($meetings),
            'upcoming'        => 0,
            'completed'       => 0,
            'pending_minutes' => 0,
            'cancelled'       => 0
        );

        $rooms = array();

        foreach ($meetings as &$m) {
            $meeting_end   = $m['meeting_date'] . ' ' . $m['end_time'];
            $meeting_start = $m['meeting_date'] . ' ' . $m['start_time'];

            $is_host = ($m['user_role'] === 'host');
            $can_edit = ($is_host || $is_admin);

            if ($m['status'] === 'cancelled') {
                $m['timing_state'] = 'cancelled';
                $counts['cancelled']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            } elseif ($m['status'] === 'completed') {
                $m['timing_state'] = 'completed'; // Selesai & Ada Notulensi
                $counts['completed']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            } elseif ($meeting_end < $now) {
                // Jam sudah terlewat tapi belum diisi notulensi
                $m['timing_state'] = 'pending_minutes'; // Menunggu Notulensi
                $counts['pending_minutes']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = $can_edit;
            } elseif ($meeting_start <= $now && $meeting_end >= $now) {
                // Sedang berlangsung
                $m['timing_state'] = 'ongoing';
                $counts['upcoming']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = $can_edit;
                $m['can_submit_notulensi'] = $can_edit;
            } else {
                // Jadwal mendatang
                $m['timing_state'] = 'upcoming';
                $counts['upcoming']++;
                $m['can_cancel'] = $can_edit;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            }

            if (!empty($m['room_name']) && !in_array($m['room_name'], $rooms)) {
                $rooms[] = $m['room_name'];
            }
        }
        sort($rooms);

        return $this->response->setJSON([
            'status'    => 'success',
            'counts'    => $counts,
            'rooms'     => $rooms,
            'can_print' => can_access_action('print', 'my-bookings'),
            'data'      => $meetings
        ]);
    }

    /**
     * Mengambil JSON seluruh rapat (All Meetings)
     */
    public function get_all_data()
    {
        if (!can_access_action('read', 'all-meetings')) {
            return $this->show403(t('error_403_note'));
        }

        $userId = (int) session('user_id');
        $is_admin = in_array((string) session('role'), ['admin', 'superadmin', 'admin_ga', 'admin.ga'], true);
        $now = date('Y-m-d H:i:s');
        $meetings = $this->bookingModel->getAllMeetings($userId, 100);

        $counts = array(
            'all'             => count($meetings),
            'upcoming'        => 0,
            'completed'       => 0,
            'pending_minutes' => 0,
            'cancelled'       => 0
        );

        $rooms = array();

        foreach ($meetings as &$m) {
            $meeting_end   = $m['meeting_date'] . ' ' . $m['end_time'];
            $meeting_start = $m['meeting_date'] . ' ' . $m['start_time'];

            $is_host = ($m['user_role'] === 'host');
            $can_edit = ($is_host || $is_admin);

            if ($m['status'] === 'cancelled') {
                $m['timing_state'] = 'cancelled';
                $counts['cancelled']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            } elseif ($m['status'] === 'completed') {
                $m['timing_state'] = 'completed'; // Selesai & Ada Notulensi
                $counts['completed']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            } elseif ($meeting_end < $now) {
                // Jam sudah terlewat tapi belum diisi notulensi
                $m['timing_state'] = 'pending_minutes'; // Menunggu Notulensi
                $counts['pending_minutes']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = $can_edit;
            } elseif ($meeting_start <= $now && $meeting_end >= $now) {
                // Sedang berlangsung
                $m['timing_state'] = 'ongoing';
                $counts['upcoming']++;
                $m['can_cancel'] = false;
                $m['can_finish'] = $can_edit;
                $m['can_submit_notulensi'] = $can_edit;
            } else {
                // Jadwal mendatang
                $m['timing_state'] = 'upcoming';
                $counts['upcoming']++;
                $m['can_cancel'] = $can_edit;
                $m['can_finish'] = false;
                $m['can_submit_notulensi'] = false;
            }

            if (!empty($m['room_name']) && !in_array($m['room_name'], $rooms)) {
                $rooms[] = $m['room_name'];
            }
        }
        sort($rooms);

        return $this->response->setJSON([
            'status'    => 'success',
            'counts'    => $counts,
            'rooms'     => $rooms,
            'can_print' => can_access_action('print', 'my-bookings'),
            'data'      => $meetings
        ]);
    }

    /**
     * Menampilkan slip cetak ukuran kecil / sticky note untuk dipasang di pintu ruang rapat
     *
     * @param int $id ID Reservasi Rapat
     * @return \CodeIgniter\HTTP\ResponseInterface|string
     */
    public function printSlip(int $id): \CodeIgniter\HTTP\ResponseInterface|string
    {
        // Keamanan: Hanya role yang memiliki hak akses 'print' pada menu my-bookings (Admin GA / Superadmin) yang diizinkan
        if (!can_access_action('print', 'my-bookings')) {
            return $this->show403(t('error_403_note'));
        }

        if (class_exists(\App\Enterprise\PrintSlipManager::class)) {
            return (new \App\Enterprise\PrintSlipManager())->renderSlip($id);
        }

        return $this->response->setStatusCode(403)->setBody(view('errors/demo_locked', [
            'feature_title' => 'Cetak Slip Pintu Thermal & QR Pass',
            'feature_desc'  => 'Modul cetak tiket konfirmasi pintu 80mm ber-QR Code dikunci pada Edisi Demo Portofolio.',
        ]));
    }
}
