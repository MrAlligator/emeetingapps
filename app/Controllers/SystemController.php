<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\SystemModel;

class SystemController extends BaseController
{
    public function index()
    {
        $model = new SystemModel();
        $data = $model->findAll();
        return view('system/index', $data);
    }

    public function execLanguange($locale = 'id')
    {
        if (in_array((string) $locale, ['en', 'id'], true)) {
            session()->set('lang', (string) $locale);
        }

        return redirect()->back();
    }
}
