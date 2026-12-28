<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\APITokenModel;

class AuthenticateController extends BaseController
{
    protected $userModel;
    protected $tokenModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->tokenModel = new APITokenModel();
    }

    public function index()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to(base_url('dashboard'));
        }

        // Token "ingat saya" diverifikasi oleh AuthFilter di dashboard; bila tidak valid, cookie dihapus di sana
        helper('cookie');
        if (get_cookie('remember_token')) {
            return redirect()->to(base_url('dashboard'));
        }

        return view('authenticate/index', $this->getPublicRoomStatusData());
    }

    /**
     * Ringkasan status ketersediaan ruang rapat saat ini untuk halaman login publik
     * (hanya nama ruangan, cabang, kapasitas, dan status tersedia/terpakai tanpa membocorkan detail agenda)
     */
    private function getPublicRoomStatusData(): array
    {
        $cacheKey = 'public_login_room_status';
        $cached   = cache($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $db = \Config\Database::connect();
            $rooms = $db->table('rooms r')
                ->select('r.id, r.name, r.floor, r.capacity, b.name AS branch_name')
                ->join('branches b', 'b.id = r.branch_id', 'left')
                ->where('r.is_active', true)
                ->orderBy('b.name', 'ASC')
                ->orderBy('r.floor', 'ASC')
                ->orderBy('r.name', 'ASC')
                ->get()
                ->getResultArray();

            $today   = date('Y-m-d');
            $nowTime = date('H:i:s');

            $todayBookings = $db->table('bookings')
                ->select('room_id, start_time, end_time')
                ->where('meeting_date', $today)
                ->where('status', 'confirmed')
                ->where('end_time >', $nowTime)
                ->orderBy('start_time', 'ASC')
                ->get()
                ->getResultArray();

            $roomMap = [];
            foreach ($todayBookings as $b) {
                $rid = (int) $b['room_id'];
                if (!isset($roomMap[$rid])) {
                    $roomMap[$rid] = ['occupied_until' => null, 'next_start' => null];
                }
                if ($b['start_time'] <= $nowTime && $b['end_time'] > $nowTime) {
                    $roomMap[$rid]['occupied_until'] = substr((string) $b['end_time'], 0, 5);
                } elseif ($b['start_time'] > $nowTime && $roomMap[$rid]['next_start'] === null) {
                    $roomMap[$rid]['next_start'] = substr((string) $b['start_time'], 0, 5);
                }
            }

            $roomStatuses   = [];
            $availableCount = 0;
            foreach ($rooms as $r) {
                $rid           = (int) $r['id'];
                $occupiedUntil = $roomMap[$rid]['occupied_until'] ?? null;
                $isOccupied    = ($occupiedUntil !== null);
                if (!$isOccupied) {
                    $availableCount++;
                }
                $roomStatuses[] = [
                    'id'             => $rid,
                    'name'           => $r['name'],
                    'floor'          => $r['floor'],
                    'capacity'       => (int) $r['capacity'],
                    'branch_name'    => $r['branch_name'] ?? '',
                    'is_occupied'    => $isOccupied,
                    'occupied_until' => $occupiedUntil,
                    'next_start'     => $roomMap[$rid]['next_start'] ?? null,
                ];
            }

            $result = [
                'room_statuses'        => $roomStatuses,
                'total_active_rooms'   => count($roomStatuses),
                'available_room_count' => $availableCount,
            ];
            cache()->save($cacheKey, $result, 15);
            return $result;
        } catch (\Throwable $e) {
            log_message('error', 'Failed to load public login room status: ' . $e->getMessage());
            return [
                'room_statuses'        => [],
                'total_active_rooms'   => 0,
                'available_room_count' => 0,
            ];
        }
    }

    public function processLogin()
    {
        helper('cookie');
        $identity = trim((string) $this->request->getPost('identity'));
        $password = (string) $this->request->getPost('password');
        $remember = $this->request->getPost('remember');

        $throttler = service('throttler');
        $ip = $this->request->getIPAddress();

        // Layer 1: Batas global request per IP (60x/menit) mencegah bot membanjiri server
        $ipKey = md5($ip . '_web_login_global');
        if ($throttler->check($ipKey, 60, MINUTE) === false) {
            $seconds = $throttler->getTokentime();
            $d = str_replace('__', $seconds, t('alert_throtle_network'));
            session()->setFlashdata('error', $d);
            return redirect()->back()->withInput();
        }

        $user = $this->userModel->findByIdentity($identity);

        // Layer 2: Proteksi Brute-Force per IP + akun. Kuota diperiksa SEBELUM password (cost 0),
        // agar tebakan yang benar pun ditolak saat kuota habis. Hanya password salah yang memakai kuota.
        $failKey = md5($ip . '_' . ($user ? 'uid_' . $user['id'] : strtolower($identity)) . '_failed_attempts');
        if ($throttler->check($failKey, 5, MINUTE, 0) === false) {
            $seconds = $throttler->getTokentime();
            $d = str_replace('__', (string) $seconds, t('alert_trhotle_password'));
            session()->setFlashdata('error', $d);
            return redirect()->back()->withInput();
        }

        $isPasswordValid = ($user && password_verify($password, $user['password_hash']));
        if (! $isPasswordValid) {
            $throttler->check($failKey, 5, MINUTE);

            session()->setFlashdata('error', t('alert_login'));
            return redirect()->back()->withInput();
        }

        if (!$user['is_active']) {
            session()->setFlashdata('error', t('account_disabled'));
            return redirect()->back();
        }

        $userdata = $this->userModel->getUserDetailById($user['id']);

        session()->regenerate(true);
        service('security')->generateHash();

        session()->set([
            // Standard / Full keys
            'id'              => $userdata['id'],
            'user_id'         => $userdata['id'],
            'employee_id'     => $userdata['employee_id'],
            'nik'             => $userdata['employee_id'],
            'full_name'       => $userdata['full_name'],
            'email'           => $userdata['email'],
            'username'        => $userdata['username'],
            'role'            => $userdata['role'],
            'is_active'       => $userdata['is_active'],
            'phone'           => $userdata['phone'],
            'avatar'          => $userdata['avatar'],
            'department_id'   => $userdata['department_id'],
            'department_name' => $userdata['department_name'],
            'deptid'          => $userdata['department_id'],
            'dept'            => $userdata['department_name'],
            'position_id'     => $userdata['position_id'],
            'position_name'   => $userdata['position_name'],
            'posid'           => $userdata['position_id'],
            'pos'             => $userdata['position_name'],
            'branch_id'       => $userdata['branch_id'],
            'branch_name'     => $userdata['branch_name'],
            'branchid'        => $userdata['branch_id'],
            'branch'          => $userdata['branch_name'],
            'branch_city'     => $userdata['branch_city'] ?? null,
            'created_at'      => $userdata['created_at'] ?? null,
            'user_detail'     => $userdata,
            'password_fp'     => hash('sha256', (string) $user['password_hash']),
            'isLoggedIn'      => true,
        ]);

        $this->userModel->update($userdata['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        if ($remember) {
            $rawToken    = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $rawToken);
            $expiresAt   = date('Y-m-d H:i:s', strtotime('+30 days'));
            $userAgent   = substr($this->request->getUserAgent()->getAgentString(), 0, 100);
            $this->tokenModel->insertToken($userdata['id'], $hashedToken, $userAgent, $expiresAt);

            $isSecure = $this->request->isSecure();
            set_cookie('remember_token', $rawToken, 3600 * 24 * 30, '', '/', '', $isSecure, true);
        }
        return redirect()->to(base_url('dashboard'))->withCookies();
    }

    public function logout()
    {
        helper('cookie');
        $rememberToken = get_cookie('remember_token');
        if ($rememberToken) {
            $this->tokenModel->deleteToken($rememberToken);
            delete_cookie('remember_token');
        }
        session()->destroy();
        return redirect()->to(base_url('/'))->withCookies();
    }
}
