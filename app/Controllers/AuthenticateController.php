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
        return view('authenticate/index');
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
        $isPasswordValid = ($user && password_verify($password, $user['password_hash']));

        // Layer 2: Proteksi Brute-Force HANYA membatasi tebakan password yang SALAH.
        // Jika password BENAR, pemilik asli akun tidak akan pernah terblokir oleh ulah user lain.
        if (! $isPasswordValid) {
            if (! empty($identity)) {
                $failKey = md5($ip . '_' . strtolower($identity) . '_failed_attempts');
                if ($throttler->check($failKey, 5, MINUTE) === false) {
                    $seconds = $throttler->getTokentime();
                    $d = str_replace('__', $seconds, t('alert_trhotle_password'));
                    session()->setFlashdata('error', $d);
                    return redirect()->back()->withInput();
                }
            }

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
            'isLoggedIn'      => true,
        ]);

        if ($remember) {
            $rawToken    = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $rawToken);
            $expiresAt   = date('Y-m-d H:i:s', strtotime('+30 days'));
            $userAgent   = substr($this->request->getUserAgent()->getAgentString(), 0, 100);
            $this->tokenModel->insertToken($userdata['id'], $hashedToken, $userAgent, $expiresAt);

            $isSecure = $this->request->isSecure();
            set_cookie('remember_token', $rawToken, 3600 * 24 * 30, '', '', '', $isSecure, true);
        }
        return redirect()->to(base_url('dashboard'));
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
        return redirect()->to(base_url('/'));
    }
}
