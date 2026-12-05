<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('t')) {
    /**
     * Mengambil terjemahan dari tabel app_translations sesuai session bahasa
     * 
     * @param string $key Contoh: 'dash_today_agenda'
     * @param string|null $default Nilai default jika key tidak ditemukan
     * @return string
     */
    function t(string $key, ?string $default = null): string
    {
        static $localTranslations = [];
        static $currentLang = null;

        if ($currentLang === null) {
            $currentLang = session()->get('lang') ?? 'id';
        }

        if (! isset($localTranslations[$currentLang])) {
            $cacheKey = "app_translations_{$currentLang}";
            $translations = cache($cacheKey);

            if ($translations === null) {
                $db = \Config\Database::connect('default');
                $rows = $db->table('app_translations')->select("text_key, {$currentLang}")->get()->getResultArray();
                $translations = [];
                foreach ($rows as $row) {
                    $translations[$row['text_key']] = $row[$currentLang];
                }
                cache()->save($cacheKey, $translations, 2592000);
            }

            $localTranslations[$currentLang] = $translations;
        }

        return $localTranslations[$currentLang][$key] ?? ($default ?? $key);
    }
}

if (! function_exists('config_item')) {
    /**
     * Returns the specified config item
     *
     * @param	string
     * @return	mixed
     */
    function config_item($item)
    {
        static $_config;

        if (empty($_config)) {
            // references cannot be directly assigned to static variables, so we use an array
            $_config[0] = &get_config();
        }

        return isset($_config[0][$item]) ? $_config[0][$item] : NULL;
    }
}

if (! function_exists('html_escape')) {
    /**
     * Returns HTML escaped variable.
     *
     * @param	mixed	$var		The input string or array of strings to be escaped.
     * @param	bool	$double_encode	$double_encode set to FALSE prevents escaping twice.
     * @return	mixed			The escaped string or array of strings as a result.
     */
    function html_escape($var, $double_encode = TRUE)
    {
        if (empty($var)) {
            return $var;
        }

        if (is_array($var)) {
            foreach (array_keys($var) as $key) {
                $var[$key] = html_escape($var[$key], $double_encode);
            }

            return $var;
        }

        return htmlspecialchars((string) $var, ENT_QUOTES, config('App')->charset ?? 'UTF-8', $double_encode);
    }
}

if (! function_exists('current_user')) {
    /**
     * Mengambil detail data user yang sedang login dari session.
     * Bebas kueri berulang (0 query) jika session sudah tersedia.
     * Dilengkapi auto-healing: jika session user belum lengkap (misal login sebelum migrasi),
     * akan otomatis mengambil 1 kali dari UserModel dan menyimpannya ke session.
     *
     * @param string|null $key Nama field yang ingin diambil (misal 'id', 'role', 'full_name', 'department_name'). Jika null, mengembalikan array lengkap.
     * @return mixed
     */
    function current_user(?string $key = null)
    {
        $session = session();
        $userId = (int) ($session->get('user_id') ?? $session->get('id') ?? 0);

        if ($userId <= 0) {
            return null;
        }

        $userDetail = $session->get('user_detail');

        // Jika data lengkap belum ada di session, lakukan auto-heal sekali dan simpan ke session
        if (empty($userDetail) || !is_array($userDetail)) {
            $userDetail = refresh_user_session($userId);
        }

        if ($key === null) {
            return $userDetail;
        }

        if (isset($userDetail[$key])) {
            return $userDetail[$key];
        }

        // Dukungan alias key untuk kompatibilitas kode lama
        $aliases = [
            'user_id' => 'id',
            'nik'     => 'employee_id',
            'deptid'  => 'department_id',
            'dept'    => 'department_name',
            'posid'   => 'position_id',
            'pos'     => 'position_name',
            'branchid' => 'branch_id',
            'branch'  => 'branch_name',
        ];

        if (isset($aliases[$key]) && isset($userDetail[$aliases[$key]])) {
            return $userDetail[$aliases[$key]];
        }

        return null;
    }
}

if (! function_exists('refresh_user_session')) {
    /**
     * Menyinkronkan ulang data user dari database ke dalam Session saat ini.
     * Berguna setelah update profil atau perubahan role/posisi.
     *
     * @param int|null $userId ID user yang ingin di-refresh (default: user login saat ini)
     * @return array|null
     */
    function refresh_user_session(?int $userId = null): ?array
    {
        $session = session();
        $targetId = $userId ?? (int) ($session->get('user_id') ?? $session->get('id') ?? 0);

        if ($targetId <= 0) {
            return null;
        }

        $userModel = model(\App\Models\UserModel::class);
        $freshData = $userModel->getUserDetailById($targetId);

        if ($freshData) {
            $session->set([
                'id'              => $freshData['id'],
                'user_id'         => $freshData['id'],
                'employee_id'     => $freshData['employee_id'],
                'nik'             => $freshData['employee_id'],
                'full_name'       => $freshData['full_name'],
                'email'           => $freshData['email'],
                'username'        => $freshData['username'],
                'role'            => $freshData['role'],
                'is_active'       => $freshData['is_active'],
                'phone'           => $freshData['phone'],
                'avatar'          => $freshData['avatar'],
                'department_id'   => $freshData['department_id'],
                'department_name' => $freshData['department_name'],
                'deptid'          => $freshData['department_id'],
                'dept'            => $freshData['department_name'],
                'position_id'     => $freshData['position_id'],
                'position_name'   => $freshData['position_name'],
                'posid'           => $freshData['position_id'],
                'pos'             => $freshData['position_name'],
                'branch_id'       => $freshData['branch_id'],
                'branch_name'     => $freshData['branch_name'],
                'branchid'        => $freshData['branch_id'],
                'branch'          => $freshData['branch_name'],
                'branch_city'     => $freshData['branch_city'] ?? null,
                'created_at'      => $freshData['created_at'] ?? null,
                'user_detail'     => $freshData,
            ]);

            return $freshData;
        }

        return null;
    }
}

if (! function_exists('can_access_action')) {
    /**
     * Memeriksa hak akses aksi (create, read, update, delete, print) dari tabel user_access
     *
     * @param string $action 'create' | 'read' | 'update' | 'delete' | 'print'
     * @param string|int $menuIdentifier Route string (misal 'my-bookings') atau menu ID
     * @param string|null $role Role user (default: session('role'))
     * @return bool
     */
    function can_access_action(string $action, $menuIdentifier = 'my-bookings', ?string $role = null): bool
    {
        $currentRole = $role ?? (string) session('role');
        if (empty($currentRole)) {
            return false;
        }

        if ($currentRole === 'superadmin') {
            return true;
        }

        $db = \Config\Database::connect('default');
        $builder = $db->table('user_access ua')
            ->join('menus m', 'm.id = ua.menu_id', 'inner')
            ->where('ua.roles', $currentRole);

        if (is_numeric($menuIdentifier)) {
            $builder->where('m.id', (int) $menuIdentifier);
        } else {
            $builder->where('m.routes', (string) $menuIdentifier);
        }

        $row = $builder->select('ua.' . $action)->get()->getRowArray();
        if (!$row || !isset($row[$action])) {
            return false;
        }

        $val = $row[$action];
        return ($val === true || $val === 't' || $val === 'true' || $val == 1);
    }
}

if (! function_exists('app_setting')) {
    /**
     * Ambil nilai pengaturan sistem dari cache/DB (0 query berulang)
     */
    function app_setting(string $key, ?string $default = null): ?string
    {
        static $settings = null;

        if ($settings === null) {
            $cached = cache('app_system_settings');
            if (is_array($cached)) {
                $settings = $cached;
            } else {
                $settings = model(\App\Models\SettingModel::class)->getAllKeyValue();
                cache()->save('app_system_settings', $settings, 3600);
            }
        }

        return isset($settings[$key]) && $settings[$key] !== '' ? (string) $settings[$key] : $default;
    }
}

if (! function_exists('company_asset_url')) {
    /**
     * Ambil URL logo/icon perusahaan hasil upload di Pengaturan Sistem, fallback ke aset default
     */
    function company_asset_url(string $settingKey, string $defaultRelativePath): string
    {
        $uploaded = app_setting($settingKey);
        if (!empty($uploaded)) {
            $filePath = FCPATH . 'uploads/branding/' . basename($uploaded);
            if (is_file($filePath)) {
                return base_url('uploads/branding/' . basename($uploaded)) . '?v=' . filemtime($filePath);
            }
        }

        if ($defaultRelativePath === '') {
            return '';
        }

        $defaultFull = FCPATH . ltrim($defaultRelativePath, '/');
        $ver = is_file($defaultFull) ? ('?v=' . filemtime($defaultFull)) : '';
        return base_url($defaultRelativePath) . $ver;
    }
}
