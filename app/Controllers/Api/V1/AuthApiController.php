<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\HTTP\ResponseInterface;

class AuthApiController extends BaseApiController
{
    public function login(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\AuthHandler::class, 'login');
    }

    public function me(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\AuthHandler::class, 'me');
    }

    public function logout(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\AuthHandler::class, 'logout');
    }
}
