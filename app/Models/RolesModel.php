<?php

namespace App\Models;

use CodeIgniter\Model;

class RolesModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'user_role';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id',
        'role',
        'name',
    ];

    // Dates
    protected $useTimestamps = false;

    public function getAllRoles(): array
    {
        $roles = $this->select(
            "user_role.*, (SELECT COUNT(u.id) FROM users u WHERE u.is_active = 1 AND (CAST(u.role AS NVARCHAR(50)) = CAST(user_role.id AS NVARCHAR(50)) OR CAST(u.role AS NVARCHAR(50)) = user_role.role)) AS user_count",
            false
        )
            ->orderBy('user_role.id', 'ASC')
            ->findAll();

        foreach ($roles as &$r) {
            $r['id']         = (int) $r['id'];
            $r['user_count'] = (int) ($r['user_count'] ?? 0);
        }

        return $roles;
    }
}
