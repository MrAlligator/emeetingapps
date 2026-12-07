<?php

namespace App\Controllers;

class SystemController extends BaseController
{
    public function execLanguange($locale = 'id')
    {
        if (in_array((string) $locale, ['en', 'id'], true)) {
            session()->set('lang', (string) $locale);
        }

        return redirect()->back();
    }
}
