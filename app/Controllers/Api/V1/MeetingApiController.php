<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\HTTP\ResponseInterface;

class MeetingApiController extends BaseApiController
{
    public function events(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'events');
    }

    public function today(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'today');
    }

    public function myBookings(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'myBookings');
    }

    public function detail(int $id): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'detail', [$id]);
    }

    public function attachment(int $id): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'attachment', [$id]);
    }

    public function checkSlot(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'checkSlot');
    }

    public function book(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'book');
    }

    public function checkIn(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'checkIn');
    }

    public function finishEarly(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'finishEarly');
    }

    public function submitNotulensi(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\MeetingHandler::class, 'submitNotulensi');
    }
}
