<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('cookie');

        if (!session()->get('isLoggedIn')) {
            $rememberToken = get_cookie('remember_token');
            if ($rememberToken) {
                $db = \Config\Database::connect();
                $tokenData = $db->table('api_tokens')
                    ->where('token_hash', hash('sha256', $rememberToken))
                    ->where('expires_at >', date('Y-m-d H:i:s'))
                    ->get()
                    ->getRow();

                if ($tokenData) {
                    $userData = refresh_user_session((int) $tokenData->user_id);
                    if ($userData && !empty($userData['is_active'])) {
                        session()->set('isLoggedIn', true);

                        // Perbarui waktu penggunaan token
                        $db->table('api_tokens')
                            ->where('id', $tokenData->id)
                            ->update(['last_used_at' => date('Y-m-d H:i:s')]);

                        return;
                    }
                }

                // Jika token tidak valid / user dinonaktifkan, bersihkan cookie usang
                delete_cookie('remember_token');
            }

            session()->setFlashdata('error_code', 401);
            session()->setFlashdata('error', t('unauthorized'));

            return redirect()->to(base_url('/'));
        }
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return mixed
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
