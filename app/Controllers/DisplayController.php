<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class DisplayController extends BaseController
{
    public function index(): ResponseInterface|string
    {
        if (class_exists(\App\Enterprise\DisplayManager::class)) {
            return (new \App\Enterprise\DisplayManager())->renderIndex();
        }

        return $this->response->setStatusCode(403)->setBody(view('errors/demo_locked', [
            'feature_title' => 'Digital Door Kiosk Display',
            'feature_desc'  => t('demo_lock_display_desc', 'Modul layar tablet/TV real-time di depan pintu ruang rapat dikunci pada Edisi Demo Portofolio.'),
        ]));
    }

    public function room(int $roomId): ResponseInterface|string
    {
        if (class_exists(\App\Enterprise\DisplayManager::class)) {
            return (new \App\Enterprise\DisplayManager())->renderRoom($roomId);
        }

        return $this->response->setStatusCode(403)->setBody(view('errors/demo_locked', [
            'feature_title' => 'Digital Door Kiosk Display',
            'feature_desc'  => t('demo_lock_display_desc', 'Modul layar tablet/TV real-time di depan pintu ruang rapat dikunci pada Edisi Demo Portofolio.'),
        ]));
    }

    public function roomStatus(int $roomId): ResponseInterface
    {
        if (class_exists(\App\Enterprise\DisplayManager::class)) {
            return (new \App\Enterprise\DisplayManager())->roomStatus($roomId, $this->response);
        }

        return $this->response->setStatusCode(403)->setJSON([
            'status'  => 'error',
            'message' => 'Fitur Digital Door Kiosk Display dikunci pada Edisi Demo Portofolio.',
        ]);
    }
}
