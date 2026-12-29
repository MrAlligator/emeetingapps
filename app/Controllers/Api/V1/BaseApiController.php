<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class BaseApiController extends BaseController
{
    /**
     * Mengambil data user yang terotentikasi dari ApiAuthFilter
     *
     * @return array|null
     */
    protected function user(): ?array
    {
        return $this->request->apiUser ?? null;
    }

    /**
     * Mengambil ID user yang sedang login
     *
     * @return int
     */
    protected function userId(): int
    {
        return (int) ($this->request->apiUser['id'] ?? 0);
    }

    /**
     * Hak akses menu yang sama dengan web: cukup salah satu menu yang mengizinkan
     */
    protected function can(string $action, string ...$menus): bool
    {
        foreach ($menus as $menu) {
            if (can_access_action($action, $menu, $this->user()['role'] ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengambil payload JSON request atau fallback ke POST data
     *
     * @return array
     */
    protected function getJsonBody(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        return $this->request->getPost() ?? [];
    }

    /**
     * Respon sukses standar (HTTP 200, 201, dll.)
     *
     * @param mixed       $data
     * @param string      $message
     * @param int         $statusCode
     * @return ResponseInterface
     */
    protected function respondSuccess($data = null, string $message = 'Success', int $statusCode = 200): ResponseInterface
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'success' => true,
            'status'  => $statusCode,
            'message' => $message,
            'data'    => $data,
        ]);
    }

    protected function delegateEnterprise(string $handlerClass, string $method, array $args = []): ResponseInterface
    {
        if (class_exists($handlerClass)) {
            $handler = new $handlerClass();
            $handler->initController($this->request, $this->response, $this->logger);
            return $handler->{$method}(...$args);
        }

        return $this->respondError(t('demo_lock_api_desc', 'Modul REST API Mobile v1 dikunci pada Edisi Demo Portofolio.'), 403);
    }

    /**
     * Respon error standar (HTTP 400, 422, dll.)
     *
     * @param string      $message
     * @param int         $statusCode
     * @param mixed       $errors
     * @return ResponseInterface
     */
    protected function respondError(?string $message = null, int $statusCode = 400, $errors = null): ResponseInterface
    {
        $message ??= t('failed', 'Terjadi kesalahan');
        $payload = [
            'success' => false,
            'status'  => $statusCode,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }

    /**
     * Respon Unauthorized (HTTP 401)
     */
    protected function respondUnauthorized(?string $message = null): ResponseInterface
    {
        return $this->respondError($message ?? t('session_invalid', 'Akses tidak diizinkan. Silakan login kembali.'), 401);
    }

    /**
     * Respon Forbidden (HTTP 403)
     */
    protected function respondForbidden(?string $message = null): ResponseInterface
    {
        return $this->respondError($message ?? t('error_403_note', 'Anda tidak memiliki hak akses untuk tindakan ini.'), 403);
    }

    /**
     * Respon Not Found (HTTP 404)
     */
    protected function respondNotFound(?string $message = null): ResponseInterface
    {
        return $this->respondError($message ?? t('data_not_found', 'Data yang dicari tidak ditemukan.'), 404);
    }
}
