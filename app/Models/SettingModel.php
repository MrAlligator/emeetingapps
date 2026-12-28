<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'system_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id',
        'setting_key',
        'setting_value',
        'description',
        'updated_at',
    ];

    // Dates
    protected $useTimestamps = false; // Kolom hanya updated_at
    protected $dateFormat    = 'datetime';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil semua baris data settings terurut
     */
    public function getAllSettings(): array
    {
        return $this->orderBy('id', 'ASC')->findAll();
    }

    /**
     * Ambil seluruh konfigurasi sebagai associative array (key => value)
     */
    public function getAllKeyValue(): array
    {
        $settings = $this->findAll();
        $map = [];
        foreach ($settings as $s) {
            $map[$s['setting_key']] = $s['setting_value'];
        }
        return $map;
    }

    /**
     * Ambil satu nilai setting berdasarkan key
     */
    public function getSetting(string $key, $default = null): ?string
    {
        $row = $this->where('setting_key', $key)->first();
        return $row ? (string) $row['setting_value'] : $default;
    }

    /**
     * Simpan atau perbarui nilai setting
     */
    public function setSetting(string $key, string $value, ?string $description = null): bool
    {
        $existing = $this->where('setting_key', $key)->first();
        $now = date('Y-m-d H:i:s');

        if ($existing) {
            $data = [
                'setting_value' => $value,
                'updated_at'    => $now,
            ];
            if ($description !== null) {
                $data['description'] = $description;
            }
            $ok = (bool) $this->update($existing['id'], $data);
        } else {
            $data = [
                'setting_key'   => $key,
                'setting_value' => $value,
                'description'   => $description ?? '',
                'updated_at'    => $now,
            ];
            $ok = (bool) $this->insert($data);
        }

        if ($ok) {
            cache()->delete('app_system_settings');
        }
        return $ok;
    }
}
