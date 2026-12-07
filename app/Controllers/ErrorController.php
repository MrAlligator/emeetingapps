<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class ErrorController extends BaseController
{
    /**
     * Menangani rute yang tidak ditemukan (HTTP 404)
     *
     * @param string|null $message Pesan exception dari router
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show404(?string $message = null)
    {
        if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 404,
                'error'   => 404,
                'message' => t('route_not_found', 'Endpoint atau rute tidak ditemukan.'),
            ]);
        }

        if (!session()->get('isLoggedIn')) {
            return redirect()->to(base_url('/'));
        }

        $data = [
            'title' => t('page_not_found', 'Halaman Tidak Ditemukan'),
        ];

        return $this->response
            ->setStatusCode(404)
            ->setBody(view('errors/app_404', $data));
    }

    /**
     * Menangani akses tidak diizinkan / forbidden (HTTP 403)
     *
     * @param string|null $message Pesan khusus hak akses
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show403(?string $message = null): \CodeIgniter\HTTP\ResponseInterface
    {
        if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 403,
                'error'   => 403,
                'message' => $message,
            ]);
        }

        if (!session()->get('isLoggedIn')) {
            return redirect()->to(base_url('/'));
        }

        $data = [
            'title'   => t('access_denied'),
            'message' => t('error_403_note'),
        ];

        return $this->response
            ->setStatusCode(403)
            ->setBody(view('errors/app_403', $data));
    }
}
