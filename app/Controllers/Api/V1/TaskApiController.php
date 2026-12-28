<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\HTTP\ResponseInterface;

class TaskApiController extends BaseApiController
{
    public function myTasks(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\TaskHandler::class, 'myTasks');
    }

    public function byBooking(int $bookingId): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\TaskHandler::class, 'byBooking', [$bookingId]);
    }

    public function store(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\TaskHandler::class, 'store');
    }

    public function updateStatus(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\TaskHandler::class, 'updateStatus');
    }
}
