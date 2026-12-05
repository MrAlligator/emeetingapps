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

        return $this->respondError('Modul REST API Mobile v1 dikunci pada Edisi Demo Portofolio.', 403);
    }

    /**
     * Respon error standar (HTTP 400, 422, dll.)
     *
     * @param string      $message
     * @param int         $statusCode
     * @param mixed       $errors
     * @return ResponseInterface
     */
    protected function respondError(string $message = 'Terjadi kesalahan', int $statusCode = 400, $errors = null): ResponseInterface
    {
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
    protected function respondUnauthorized(string $message = 'Akses tidak diizinkan. Silakan login kembali.'): ResponseInterface
    {
        return $this->respondError($message, 401);
    }

    /**
     * Respon Forbidden (HTTP 403)
     */
    protected function respondForbidden(string $message = 'Anda tidak memiliki hak akses untuk tindakan ini.'): ResponseInterface
    {
        return $this->respondError($message, 403);
    }

    /**
     * Respon Not Found (HTTP 404)
     */
    protected function respondNotFound(string $message = 'Data yang dicari tidak ditemukan.'): ResponseInterface
    {
        return $this->respondError($message, 404);
    }
}
