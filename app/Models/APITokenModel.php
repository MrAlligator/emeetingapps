<?php

namespace App\Models;

use CodeIgniter\Model;

class APITokenModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'api_tokens';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'token_hash',
        'device_name',
        'expires_at',
        'created_at',
        'last_used_at',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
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

    public function insertToken(int $userId, string $hashedToken, ?string $deviceName, string $expiresAt)
    {
        // Token kedaluwarsa tidak pernah dipakai lagi: dibersihkan saat pemiliknya login
        $this->where('user_id', $userId)->where('expires_at <', date('Y-m-d H:i:s'))->delete();

        return $this->insert([
            'user_id'     => $userId,
            'token_hash'  => $hashedToken,
            'device_name' => $deviceName,
            'expires_at'  => $expiresAt,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function deleteToken(string $rawToken)
    {
        return $this->where('token_hash', hash('sha256', $rawToken))->delete();
    }
}
