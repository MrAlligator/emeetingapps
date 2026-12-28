<?php

namespace App\Models;

use CodeIgniter\Model;

class PositionModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'positions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'level',
        'description',
        'is_active',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    /**
     * Ambil semua data jabatan / posisi beserta jumlah anggota aktif
     *
     * @param bool $activeOnly
     * @return array
     */
    public function getAllPositions(bool $activeOnly = false): array
    {
        $builder = $this->select("positions.*, (SELECT COUNT(u.id) FROM users u WHERE u.position_id = positions.id AND u.is_active = 1) AS user_count", false)
            ->orderBy('positions.level', 'ASC')
            ->orderBy('positions.name', 'ASC');

        if ($activeOnly) {
            $builder->where('positions.is_active', true);
        }

        $positions = $builder->findAll();

        foreach ($positions as &$p) {
            $p['is_active']  = ($p['is_active'] === true || $p['is_active'] === 't' || $p['is_active'] === 'true' || $p['is_active'] == 1);
            $p['user_count'] = (int) ($p['user_count'] ?? 0);
            $p['level']      = (int) ($p['level'] ?? 0);
        }

        return $positions;
    }

    /**
     * Ambil data jabatan berdasarkan ID
     *
     * @param int $id
     * @return array|null
     */
    public function getPositionById(int $id): ?array
    {
        $pos = $this->find($id);
        if (!$pos) {
            return null;
        }

        $pos['is_active']  = ($pos['is_active'] === true || $pos['is_active'] === 't' || $pos['is_active'] === 'true' || $pos['is_active'] == 1);
        $pos['level']      = (int) ($pos['level'] ?? 0);
        $pos['user_count'] = (int) ($pos['user_count'] ?? 0);

        return $pos;
    }

    /**
     * Simpan data jabatan (Insert baru atau Update)
     *
     * @param array $data
     * @param int|null $id
     * @return int|false
     */
    public function savePosition(array $data, ?int $id = null): int|false
    {
        if (isset($data['is_active'])) {
            $data['is_active'] = ($data['is_active'] === true || $data['is_active'] === 't' || $data['is_active'] === 'true' || $data['is_active'] == 1);
        }

        if (isset($data['level'])) {
            $data['level'] = (int) $data['level'];
        }

        if (!empty($id)) {
            $updated = $this->update($id, $data);
            if ($updated && !empty($data['name'])) {
                // Sinkronisasi kolom teks legacy 'position' di tabel users jika kolom tersebut ada
                if ($this->db->fieldExists('position', 'users')) {
                    $this->db->table('users')
                        ->where('position_id', (int) $id)
                        ->update(['position' => trim($data['name'])]);
                }
            }
            return $updated ? (int) $id : false;
        }

        $newId = $this->insert($data, true);
        return $newId ? (int) $newId : false;
    }

    /**
     * Toggle status aktif jabatan (true <-> false)
     *
     * @param int $id
     * @return bool
     */
    public function toggleActive(int $id): bool
    {
        $pos = $this->find($id);
        if (!$pos) {
            return false;
        }

        $currentStatus = ($pos['is_active'] === true || $pos['is_active'] === 't' || $pos['is_active'] === 'true' || $pos['is_active'] == 1);
        $newStatus     = !$currentStatus;

        return (bool) $this->update($id, ['is_active' => $newStatus]);
    }

    /**
     * Cek apakah nama jabatan sudah digunakan
     *
     * @param string $name
     * @param int|null $excludeId ID yang dikecualikan (saat edit)
     * @return bool
     */
    public function isNameExists(string $name, ?int $excludeId = null): bool
    {
        $builder = $this->where('LOWER(name)', strtolower(trim($name)));
        if (!empty($excludeId)) {
            $builder->where('id !=', (int) $excludeId);
        }
        return $builder->countAllResults() > 0;
    }
}
