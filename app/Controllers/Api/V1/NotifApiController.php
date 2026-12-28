<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\HTTP\ResponseInterface;

class NotifApiController extends BaseApiController
{
    public function unreadCount(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\NotifHandler::class, 'unreadCount');
    }

    public function latest(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\NotifHandler::class, 'latest');
    }

    public function markRead(int $id): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\NotifHandler::class, 'markRead', [$id]);
    }

    public function markAllRead(): ResponseInterface
    {
        return $this->delegateEnterprise(\App\Enterprise\Api\V1\NotifHandler::class, 'markAllRead');
    }
}
