<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class ProfileController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        if (!can_access_action('read', 'profile')) {
            return $this->show403(t('error_403_note'));
        }

        $user   = $this->currentUser;
        $userId = (int) ($user['id'] ?? session('user_id'));
        $stats  = $this->userModel->getUserStats($userId);

        $data = [
            'user'  => $user,
            'stats' => $stats,
        ];

        return view('profile/index', $data);
    }

    /**
     * Upload dan perbarui foto profil pengguna
     */
    public function uploadAvatar(): ResponseInterface
    {
        if (!can_access_action('update', 'profile')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => t('error_403_note'),
            ]);
        }

        $userId = (int) ($this->currentUser['id'] ?? session('user_id'));
        if ($userId <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('session_invalid'),
            ]);
        }

        $file = $this->request->getFile('avatar_file');
        $isValidFile = false;
        if ($file) {
            if ($file->isValid() && ! $file->hasMoved()) {
                $isValidFile = true;
            } elseif (file_exists($file->getTempName())) {
                $isValidFile = true;
            }
        }

        if (! $isValidFile) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('file_photo_notfound'),
            ]);
        }

        // Validasi format & isi biner foto (dukung juga kamera HP tanpa ekstensi nama file)
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $clientExt   = strtolower($file->getClientExtension());
        if ($clientExt !== '' && ! in_array($clientExt, $allowedExts, true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('unsupported_format'),
            ]);
        }
        $ext = $clientExt !== '' ? $clientExt : strtolower((string) $file->guessExtension());
        if (! is_safe_upload_file($file->getTempName(), $ext, (string) $file->getMimeType(), $allowedExts)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('unsupported_format'),
            ]);
        }

        // Validasi ukuran maksimal 10MB
        if ($file->getSizeByUnit('kb') > 10240) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_file_10mb'),
            ]);
        }

        $uploadPath = FCPATH . 'uploads/avatars/';
        if (! is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $user = $this->userModel->find($userId);

        // Simpan foto baru dengan nama acak aman & ekstensi tervalidasi
        $newFileName = bin2hex(random_bytes(16)) . '.' . $ext;
        if ($file->isValid() && ! $file->hasMoved()) {
            $file->move($uploadPath, $newFileName);
        } else {
            copy($file->getTempName(), $uploadPath . $newFileName);
        }

        $saved = is_file($uploadPath . $newFileName) && $this->userModel->update($userId, [
            'avatar'     => $newFileName,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (! $saved) {
            @unlink($uploadPath . $newFileName);

            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => t('profile_upload_failed', 'Gagal mengunggah foto profil.'),
            ]);
        }

        // Foto lama baru dihapus setelah foto baru tersimpan
        if (! empty($user['avatar'])) {
            $oldFilePath = $uploadPath . basename((string) $user['avatar']);
            if (is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }
        }

        refresh_user_session($userId);

        return $this->response->setJSON([
            'success'    => true,
            'message'    => t('profile_updated_photo'),
            'avatar'     => $newFileName,
            'avatar_url' => base_url('uploads/avatars/' . $newFileName),
        ]);
    }

    /**
     * Hapus foto profil dan kembalikan ke inisial
     */
    public function removeAvatar(): ResponseInterface
    {
        if (!can_access_action('update', 'profile')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => t('error_403_note'),
            ]);
        }

        $userId = (int) ($this->currentUser['id'] ?? session('user_id'));
        if ($userId <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('session_invalid'),
            ]);
        }

        $user = $this->userModel->find($userId);
        if ($user && ! empty($user['avatar'])) {
            $uploadPath  = FCPATH . 'uploads/avatars/';
            $oldFilePath = $uploadPath . basename((string) $user['avatar']);
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                @unlink($oldFilePath);
            }

            $this->userModel->update($userId, [
                'avatar'     => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            refresh_user_session($userId);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => t('profile_deleted_photo'),
        ]);
    }

    /**
     * Perbarui data profil (kontak telepon, bio, dan nama jika berhak)
     */
    public function updateInfo(): ResponseInterface
    {
        if (!can_access_action('update', 'profile')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => t('error_403_note'),
            ]);
        }

        $userId = (int) ($this->currentUser['id'] ?? session('user_id'));
        if ($userId <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('session_invalid'),
            ]);
        }

        $phone = trim((string) $this->request->getPost('phone'));
        $bio   = trim((string) $this->request->getPost('bio'));

        if (empty($phone)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_phone'),
            ]);
        }

        $updateData = [
            'phone'      => $phone,
            'bio'        => $bio,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        // Superadmin atau role dengan akses update master/user dapat mengubah nama lengkap
        if (is_superadmin_role() || can_access_action('update', 'master/user')) {
            $fullName = trim((string) $this->request->getPost('full_name'));
            if (! empty($fullName)) {
                $updateData['full_name'] = $fullName;
            }
        }

        $this->userModel->update($userId, $updateData);
        refresh_user_session($userId);

        return $this->response->setJSON([
            'success' => true,
            'message' => t('profile_updated'),
        ]);
    }

    /**
     * Ganti kata sandi akun pengguna
     */
    public function changePassword(): ResponseInterface
    {
        if (!can_access_action('update', 'profile')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => t('error_403_note'),
            ]);
        }

        $userId = (int) ($this->currentUser['id'] ?? session('user_id'));
        if ($userId <= 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('session_invalid'),
            ]);
        }

        $currentPass = (string) $this->request->getPost('current_password');
        $newPass     = (string) $this->request->getPost('new_password');
        $confirmPass = (string) $this->request->getPost('confirm_password');

        if (empty($currentPass) || empty($newPass)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_must_password'),
            ]);
        }

        if (strlen($newPass) < 6) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_must_newpw'),
            ]);
        }

        if ($newPass !== $confirmPass) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_confirm_pass'),
            ]);
        }

        $user = $this->userModel->find($userId);
        if (! $user || ! password_verify($currentPass, $user['password_hash'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => t('alert_current_pass'),
            ]);
        }

        $this->userModel->update($userId, [
            'password_hash' => password_hash($newPass, PASSWORD_BCRYPT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // Revoke semua sesi token aktif pengguna saat password diubah
        $db = \Config\Database::connect();
        $db->table('api_tokens')->where('user_id', $userId)->delete();

        // Session ini tetap login, session di perangkat lain gugur
        session()->set('password_fp', $this->userModel->passwordFingerprint($userId));

        return $this->response->setJSON([
            'success' => true,
            'message' => t('alert_success_pass'),
        ]);
    }
}
