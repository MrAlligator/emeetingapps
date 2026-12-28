<?php

namespace App\Models;

use CodeIgniter\Model;

class DivisionModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'departments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'name',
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
     * Ambil semua departemen / divisi beserta jumlah anggota aktif
     *
     * @param bool $activeOnly
     * @return array
     */
    public function getAllDepartments(bool $activeOnly = false): array
    {
        $builder = $this->select("departments.*, (SELECT COUNT(u.id) FROM users u WHERE u.department_id = departments.id AND u.is_active = 1) AS user_count", false)
            ->orderBy('departments.name', 'ASC');

        if ($activeOnly) {
            $builder->where('departments.is_active', true);
        }

        $departments = $builder->findAll();

        foreach ($departments as &$d) {
            $d['is_active']  = ($d['is_active'] === true || $d['is_active'] === 't' || $d['is_active'] === 'true' || $d['is_active'] == 1);
            $d['user_count'] = (int) ($d['user_count'] ?? 0);
        }

        return $departments;
    }

    /**
     * Ambil departemen / divisi berdasarkan ID
     *
     * @param int $id
     * @return array|null
     */
    public function getDepartmentById(int $id): ?array
    {
        $dept = $this->find($id);
        if (!$dept) {
            return null;
        }

        $dept['is_active'] = ($dept['is_active'] === true || $dept['is_active'] === 't' || $dept['is_active'] === 'true' || $dept['is_active'] == 1);
        return $dept;
    }

    /**
     * Simpan data departemen / divisi (Insert baru atau Update)
     *
     * @param array $data
     * @param int|null $id
     * @return int|false
     */
    public function saveDepartment(array $data, ?int $id = null): int|false
    {
        if (isset($data['is_active'])) {
            $data['is_active'] = ($data['is_active'] === true || $data['is_active'] === 't' || $data['is_active'] === 'true' || $data['is_active'] == 1);
        }

        if (!empty($id)) {
            $updated = $this->update($id, $data);
            if ($updated && !empty($data['name'])) {
                // Sinkronisasi kolom teks legacy 'department' di tabel users
                $this->db->table('users')
                    ->where('department_id', (int) $id)
                    ->update(['department' => trim($data['name'])]);
            }
            return $updated ? (int) $id : false;
        }

        $newId = $this->insert($data, true);
        return $newId ? (int) $newId : false;
    }

    /**
     * Toggle status aktif departemen (true <-> false)
     *
     * @param int $id
     * @return bool
     */
    public function toggleActive(int $id): bool
    {
        $dept = $this->find($id);
        if (!$dept) {
            return false;
        }

        $currentStatus = ($dept['is_active'] === true || $dept['is_active'] === 't' || $dept['is_active'] === 'true' || $dept['is_active'] == 1);
        $newStatus     = !$currentStatus;

        return (bool) $this->update($id, ['is_active' => $newStatus]);
    }

    /**
     * Cek apakah kode departemen / divisi sudah digunakan
     *
     * @param string $code
     * @param int|null $excludeId ID yang dikecualikan (saat edit)
     * @return bool
     */
    public function isCodeExists(string $code, ?int $excludeId = null): bool
    {
        $builder = $this->where('code', strtoupper(trim($code)));
        if (!empty($excludeId)) {
            $builder->where('id !=', (int) $excludeId);
        }
        return $builder->countAllResults() > 0;
    }
}
