<?php

namespace App\Models;

use CodeIgniter\Model;

class MenuModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'menus';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [];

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

    // Function
    public function getParentMenu()
    {
        return $this->select('id, text_key')->where('parentid', 0)->findAll();
    }

    public function getMenuByRole(string $role, ?int $parentId = null): array
    {
        $builder = $this->select('
                ua.roles,
                menus.id,
                menus.parentid,
                menus.code,
                menus.text_key,
                menus.routes,
                menus.icon
            ')
            ->join('user_access ua', 'ua.menu_id = menus.id', 'inner')
            ->where('ua.roles', $role)
            ->where('ua.read', 1)
            ->where('menus.parentid', $parentId)
            ->where('menus.is_active', 1)
            ->orderBy('menus.id', 'ASC', true);
        return $builder->findAll();
    }
}
