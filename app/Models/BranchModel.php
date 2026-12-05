<?php

namespace App\Models;

use CodeIgniter\Model;

class BranchModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'branches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'code', 'city', 'address', 'is_active'];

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
     * Get all branches with active room count
     */
    public function getAllBranches(bool $activeOnly = false): array
    {
        $builder = $this->select("branches.*, (SELECT COUNT(r.id) FROM rooms r WHERE r.branch_id = branches.id AND r.is_active = 1) AS room_count", false)
            ->orderBy('branches.name', 'ASC');

        if ($activeOnly) {
            $builder->where('branches.is_active', true);
        }

        $branches = $builder->findAll();

        foreach ($branches as &$b) {
            $b['is_active'] = ($b['is_active'] === true || $b['is_active'] === 't' || $b['is_active'] === 'true' || $b['is_active'] == 1);
            $b['room_count'] = (int) ($b['room_count'] ?? 0);
        }

        return $branches;
    }

    /**
     * Get single branch by ID
     */
    public function getBranchById(int $id): ?array
    {
        $branch = $this->find($id);
        if (!$branch) {
            return null;
        }

        $branch['is_active'] = ($branch['is_active'] === true || $branch['is_active'] === 't' || $branch['is_active'] === 'true' || $branch['is_active'] == 1);
        return $branch;
    }

    /**
     * Save branch (Create / Update)
     */
    public function saveBranch(array $data, ?int $id = null)
    {
        if ($id) {
            $this->update($id, $data);
            return (int) $id;
        }

        return $this->insert($data, true);
    }

    /**
     * Toggle active state
     */
    public function toggleActive(int $id): bool
    {
        $branch = $this->find($id);
        if (!$branch) {
            return false;
        }

        $currentStatus = ($branch['is_active'] === true || $branch['is_active'] === 't' || $branch['is_active'] === 'true' || $branch['is_active'] == 1);
        $newStatus     = !$currentStatus;

        return (bool) $this->update($id, ['is_active' => $newStatus]);
    }

    /**
     * Check if branch code exists
     */
    public function isCodeExists(string $code, ?int $excludeId = null): bool
    {
        $builder = $this->where('UPPER(code)', strtoupper(trim($code)));
        if (!empty($excludeId)) {
            $builder->where('id !=', (int) $excludeId);
        }

        return $builder->countAllResults() > 0;
    }
}
