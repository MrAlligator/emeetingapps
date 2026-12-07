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
            $lang = (string) (session()->get('lang') ?? 'id');
            $currentLang = in_array($lang, ['id', 'en'], true) ? $lang : 'id';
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

if (! function_exists('jt')) {
    /**
     * Mengembalikan string terjemahan t() yang sudah di-encode JSON secara aman untuk blok <script> JS
     */
    function jt(string $key, ?string $default = null): string
    {
        return (string) json_encode(t($key, $default), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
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

if (! function_exists('is_superadmin_role')) {
    /**
     * Memeriksa apakah role pengguna adalah Superadmin (ID 1 atau kode 'superadmin')
     */
    function is_superadmin_role($role = null): bool
    {
        $r = strtolower(trim((string) ($role ?? session('role'))));
        return in_array($r, ['1', 'superadmin'], true);
    }
}

if (! function_exists('can_access_action')) {
    /**
     * Memeriksa hak akses aksi (create, read, update, delete, print) langsung dari tabel user_access (1 query per request)
     *
     * @param string $action 'create' | 'read' | 'update' | 'delete' | 'print'
     * @param string|int $menuIdentifier Route string (misal 'my-bookings') atau menu ID
     * @param string|int|null $role Role user (default: session('role'))
     * @return bool
     */
    function can_access_action(string $action, $menuIdentifier = 'my-bookings', $role = null): bool
    {
        static $roleMatrix = [];

        if (! in_array($action, ['create', 'read', 'update', 'delete', 'print'], true)) {
            return false;
        }

        $currentRole = trim((string) ($role ?? session('role')));
        if ($currentRole === '') {
            return false;
        }

        if (! isset($roleMatrix[$currentRole])) {
            $db   = \Config\Database::connect('default');
            $rows = $db->table('user_access ua')
                ->select('ua.menu_id, m.routes, ua.create, ua.read, ua.update, ua.delete, ua.print')
                ->join('menus m', 'm.id = ua.menu_id', 'inner')
                ->where('ua.roles', $currentRole)
                ->where('m.is_active', 1)
                ->get()
                ->getResultArray();

            $byId    = [];
            $byRoute = [];
            foreach ($rows as $r) {
                $mid = (int) $r['menu_id'];
                $rt  = trim((string) ($r['routes'] ?? ''), '/');
                $byId[$mid] = $r;
                if ($rt !== '') {
                    $byRoute[$rt] = $r;
                }
            }
            $roleMatrix[$currentRole] = ['byId' => $byId, 'byRoute' => $byRoute];
        }

        if (is_numeric($menuIdentifier)) {
            $row = $roleMatrix[$currentRole]['byId'][(int) $menuIdentifier] ?? null;
        } else {
            $key = trim((string) $menuIdentifier, '/');
            $row = $roleMatrix[$currentRole]['byRoute'][$key] ?? null;
        }

        if (! $row || ! array_key_exists($action, $row)) {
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

if (! function_exists('is_safe_upload_file')) {
    /**
     * Validasi keamanan isi file upload (ekstensi, MIME, dan magic header) tanpa memblokir dokumen Office/ZIP/foto valid.
     */
    function is_safe_upload_file(string $tmpPath, string $clientExt, string $detectedMime, array $allowedExts): bool
    {
        $ext  = strtolower(trim($clientExt, ". \t\n\r\0\x0B"));
        $mime = strtolower(trim($detectedMime));

        if ($ext === '' || ! in_array($ext, $allowedExts, true) || ! is_file($tmpPath) || filesize($tmpPath) === 0) {
            return false;
        }

        $head = (string) @file_get_contents($tmpPath, false, null, 0, 4096);
        if ($head === '') {
            return false;
        }

        // Tolak executable binary (PE MZ, ELF, Shebang) & injeksi skrip PHP
        if (
            str_starts_with($head, 'MZ')
            || str_starts_with($head, "\x7FELF")
            || str_starts_with($head, '#!')
            || stripos($head, '<?php') !== false
            || str_starts_with(ltrim($head), '<?=')
        ) {
            return false;
        }

        $blockedMimes = [
            'text/x-php', 'application/x-httpd-php', 'application/x-php', 'text/php',
            'text/html', 'application/xhtml+xml',
            'text/javascript', 'application/javascript', 'application/x-javascript',
            'application/x-msdownload', 'application/x-dosexec', 'application/x-executable',
            'application/x-sh', 'application/x-bat', 'application/x-csh',
        ];
        if (in_array($mime, $blockedMimes, true) || ($ext !== 'svg' && $mime === 'image/svg+xml')) {
            return false;
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $imgMimes = ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/x-png', 'image/webp'];
            if (! in_array($mime, $imgMimes, true)) {
                return false;
            }
            $info = @getimagesize($tmpPath);
            return is_array($info)
                && $info[0] > 0
                && $info[1] > 0
                && in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
        }

        if ($ext === 'ico') {
            return str_starts_with($head, "\x00\x00\x01\x00")
                || str_starts_with($head, "\x89PNG\r\n\x1a\n")
                || @getimagesize($tmpPath) !== false;
        }

        if ($ext === 'svg') {
            if (! in_array($mime, ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'], true)) {
                return false;
            }
            $svg = (string) @file_get_contents($tmpPath);
            return stripos($svg, '<svg') !== false
                && ! preg_match('/<\s*(?:script|iframe|object|embed|foreignObject)\b|\bon\w+\s*=|(?:javascript|vbscript|data\s*:\s*text\/html)\s*:/i', $svg);
        }

        if ($ext === 'pdf') {
            return strpos(substr($head, 0, 1024), '%PDF-') !== false;
        }

        if ($ext === 'zip') {
            return str_starts_with($head, "PK\x03\x04")
                || str_starts_with($head, "PK\x05\x06")
                || str_starts_with($head, "PK\x07\x08");
        }

        if (in_array($ext, ['docx', 'xlsx', 'pptx'], true)) {
            return str_starts_with($head, "PK\x03\x04")
                || str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        }

        if (in_array($ext, ['doc', 'xls', 'ppt'], true)) {
            if (preg_match('/<\s*(?:script|!doctype\s+html|html|iframe|svg)\b/i', $head)) {
                return false;
            }
            return str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")
                || str_starts_with($head, '{\\rtf')
                || str_starts_with(ltrim($head), '<?xml')
                || str_starts_with($head, "PK\x03\x04");
        }

        return false;
    }
}
