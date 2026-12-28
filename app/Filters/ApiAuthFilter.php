<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiAuthFilter implements FilterInterface
{
    /**
     * Memverifikasi Bearer Token pada Header Authorization
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (empty($authHeader) || !preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'status'  => 401,
                    'message' => t('api_token_missing', 'Token otentikasi tidak ditemukan. Harap sertakan Bearer Token pada header Authorization.'),
                ]);
        }

        $rawToken  = trim($matches[1]);
        $tokenHash = hash('sha256', $rawToken);

        $db = \Config\Database::connect();
        $tokenRecord = $db->table('api_tokens')
            ->where('token_hash', $tokenHash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()
            ->getRow();

        if (!$tokenRecord) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'status'  => 401,
                    'message' => t('session_invalid', 'Sesi login mobile tidak valid atau telah kedaluwarsa. Silakan login kembali.'),
                ]);
        }

        $userModel = model(\App\Models\UserModel::class);
        $user = $userModel->getUserDetailById((int) $tokenRecord->user_id);

        $isActive = ($user && ($user['is_active'] === true || $user['is_active'] === 't' || $user['is_active'] === 'true' || $user['is_active'] == 1));
        if (!$user || !$isActive) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'status'  => 401,
                    'message' => t('api_user_inactive', 'Akun pengguna dinonaktifkan atau tidak ditemukan.'),
                ]);
        }

        // Perbarui timestamp aktivitas token
        $db->table('api_tokens')
            ->where('id', $tokenRecord->id)
            ->update(['last_used_at' => date('Y-m-d H:i:s')]);

        // Simpan data user ke dalam property request agar dapat diakses oleh Controller
        $request->apiUser  = $user;
        $request->apiToken = $tokenRecord;
    }

    /**
     * Memungkinkan penyesuaian response setelah controller dieksekusi
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return mixed
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if ($response instanceof \CodeIgniter\HTTP\DownloadResponse) {
            return;
        }

        // Pastikan header respon selalu application/json
        $response->setHeader('Content-Type', 'application/json');
    }
}
