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

    protected $useTimestamps = false;

    public function getAllRoles(): array
    {
        $roles = $this->select(
            "user_role.*,
            (SELECT COUNT(u.id) FROM users u WHERE u.is_active = 1 AND (CAST(u.role AS NVARCHAR(50)) = CAST(user_role.id AS NVARCHAR(50)) OR CAST(u.role AS NVARCHAR(50)) = user_role.role)) AS user_count,
            (SELECT COUNT(u2.id) FROM users u2 WHERE (CAST(u2.role AS NVARCHAR(50)) = CAST(user_role.id AS NVARCHAR(50)) OR CAST(u2.role AS NVARCHAR(50)) = user_role.role)) AS total_user_count",
            false
        )
            ->orderBy('user_role.id', 'ASC')
            ->findAll();

        foreach ($roles as &$r) {
            $r['id']               = (int) $r['id'];
            $r['user_count']       = (int) ($r['user_count'] ?? 0);
            $r['total_user_count'] = (int) ($r['total_user_count'] ?? 0);
        }

        return $roles;
    }

    /**
     * Simpan role baru atau perbarui nama role (aman untuk PK non-IDENTITY)
     */
    public function saveRole(?int $id, string $name, ?string $roleCode = null): array
    {
        $name = trim($name);
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9_]+/i', '_', $roleCode !== null && trim($roleCode) !== '' ? $roleCode : $name), '_'));
        if ($slug === '') {
            $slug = 'role_custom';
        }

        if ($id !== null && $id > 0) {
            $existing = $this->find($id);
            if (! $existing) {
                return ['success' => false, 'status' => 404, 'message' => t('access_role_not_found', 'Role tidak ditemukan.')];
            }

            $dupName = $this->where('LOWER(name)', strtolower($name))->where('id !=', $id)->first();
            if ($dupName) {
                return ['success' => false, 'status' => 409, 'message' => t('access_role_name_exists', 'Nama role sudah digunakan.')];
            }

            $updateData = ['name' => $name];
            // Role inti (1, 2, 3) kode internalnya dipertahankan
            if (! in_array($id, [1, 2, 3], true) && $roleCode !== null && trim($roleCode) !== '') {
                $dupCode = $this->where('LOWER(role)', $slug)->where('id !=', $id)->first();
                if ($dupCode) {
                    return ['success' => false, 'status' => 409, 'message' => t('access_role_code_exists', 'Kode role sudah digunakan.')];
                }
                $updateData['role'] = $slug;
            }

            $this->update($id, $updateData);
            return ['success' => true, 'id' => $id, 'message' => t('access_role_updated', 'Role berhasil diperbarui.')];
        }

        $dupName = $this->where('LOWER(name)', strtolower($name))->first();
        if ($dupName) {
            return ['success' => false, 'status' => 409, 'message' => t('access_role_name_exists', 'Nama role sudah digunakan.')];
        }

        $this->db->transStart();
        $maxRow = $this->db->table('user_role')->selectMax('id')->get()->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        if ($this->where('LOWER(role)', $slug)->first()) {
            $slug .= '_' . $nextId;
        }

        $this->insert([
            'id'   => $nextId,
            'role' => $slug,
            'name' => $name,
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'status' => 500, 'message' => t('failed_save', 'Gagal menyimpan data.')];
        }

        return ['success' => true, 'id' => $nextId, 'message' => t('access_role_created', 'Role baru berhasil ditambahkan.')];
    }

    /**
     * Hapus role kustom jika tidak dipakai pengguna dan bukan role inti (1, 2)
     */
    public function deleteRole(int $id): array
    {
        if (in_array($id, [1, 2], true)) {
            return ['success' => false, 'status' => 403, 'message' => t('access_role_core_locked', 'Role inti sistem tidak dapat dihapus.')];
        }

        $existing = $this->find($id);
        if (! $existing) {
            return ['success' => false, 'status' => 404, 'message' => t('access_role_not_found', 'Role tidak ditemukan.')];
        }

        $usedCount = (int) $this->db->table('users')
            ->groupStart()
                ->where('CAST(role AS NVARCHAR(50))', $this->db->escape((string) $id), false)
                ->orWhere('CAST(role AS NVARCHAR(50))', $this->db->escape((string) $existing['role']), false)
            ->groupEnd()
            ->countAllResults();

        if ($usedCount > 0) {
            return [
                'success' => false,
                'status'  => 409,
                'message' => str_replace('___', (string) $usedCount, t('access_role_in_use', 'Role tidak dapat dihapus karena masih digunakan oleh ___ akun pengguna.')),
            ];
        }

        $this->db->transStart();
        $this->db->table('user_access')->where('roles', $id)->delete();
        $this->delete($id);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'status' => 500, 'message' => t('failed_save', 'Gagal menghapus role.')];
        }

        return ['success' => true, 'message' => t('access_role_deleted', 'Role berhasil dihapus.')];
    }

    /**
     * Ambil struktur grup menu + matriks hak akses (create, read, update, delete, print) untuk 1 role
     */
    public function getAccessMatrix(int $roleId): array
    {
        $parents = $this->db->table('menus')
            ->select('id, name, text_key')
            ->where('parentid', 0)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $children = $this->db->table('menus m')
            ->select('m.id, m.code, m.name, m.text_key, m.parentid, m.routes, m.icon, ua.create, ua.read, ua.update, ua.delete, ua.print')
            ->join('user_access ua', 'ua.menu_id = m.id AND ua.roles = ' . (int) $roleId, 'left')
            ->where('m.parentid >', 0)
            ->where('m.is_active', 1)
            ->orderBy('m.parentid', 'ASC')
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();

        $toBoolInt = static fn($v): int => ($v === true || $v === 't' || $v === 'true' || $v == 1) ? 1 : 0;

        $groups = [];
        foreach ($parents as $p) {
            $pid = (int) $p['id'];
            $groups[$pid] = [
                'id'       => $pid,
                'label'    => t((string) $p['text_key'], (string) $p['name']),
                'text_key' => (string) $p['text_key'],
                'items'    => [],
            ];
        }

        foreach ($children as $c) {
            $pid     = (int) $c['parentid'];
            $route   = trim((string) ($c['routes'] ?? ''), '/');
            $locked  = ($roleId === 1 && in_array($route, ['master/access', 'master/user'], true));

            $item = [
                'menu_id'   => (int) $c['id'],
                'label'     => t((string) $c['text_key'], (string) $c['name']),
                'text_key'  => (string) $c['text_key'],
                'routes'    => $route,
                'icon'      => (string) ($c['icon'] ?: 'ti ti-circle'),
                'is_locked' => $locked,
                'read'      => $locked ? 1 : $toBoolInt($c['read']),
                'create'    => $locked ? 1 : $toBoolInt($c['create']),
                'update'    => $locked ? 1 : $toBoolInt($c['update']),
                'delete'    => $locked ? 1 : $toBoolInt($c['delete']),
                'print'     => $toBoolInt($c['print']),
            ];

            if (isset($groups[$pid])) {
                $groups[$pid]['items'][] = $item;
            }
        }

        return array_values(array_filter($groups, static fn(array $g): bool => ! empty($g['items'])));
    }

    /**
     * Simpan matriks user_access untuk 1 role secara transaksional (anti self-lockout Superadmin)
     */
    public function saveAccessMatrix(int $roleId, array $permissions, int $actorUserId): bool
    {
        $activeMenus = $this->db->table('menus')
            ->select('id, routes')
            ->where('parentid >', 0)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $this->db->transStart();

        $existingRows = $this->db->table('user_access')
            ->where('roles', $roleId)
            ->get()
            ->getResultArray();

        $existingByMenu = [];
        foreach ($existingRows as $er) {
            $existingByMenu[(int) $er['menu_id']] = (int) $er['id'];
        }

        $maxUaRow = $this->db->table('user_access')->selectMax('id')->get()->getRowArray();
        $nextUaId = (int) ($maxUaRow['id'] ?? 0) + 1;

        foreach ($activeMenus as $m) {
            $mid    = (int) $m['id'];
            $route  = trim((string) ($m['routes'] ?? ''), '/');
            $p      = (array) ($permissions[$mid] ?? []);
            $locked = ($roleId === 1 && in_array($route, ['master/access', 'master/user'], true));

            $read   = $locked ? 1 : (! empty($p['read']) ? 1 : 0);
            $create = $locked ? 1 : (! empty($p['create']) ? 1 : 0);
            $update = $locked ? 1 : (! empty($p['update']) ? 1 : 0);
            $delete = $locked ? 1 : (! empty($p['delete']) ? 1 : 0);
            $print  = ! empty($p['print']) ? 1 : 0;

            // Jika salah satu aksi aktif, pastikan 'read' aktif agar menu dapat dibuka
            if (($create || $update || $delete || $print) && ! $read) {
                $read = 1;
            }

            $hasAny = ($read || $create || $update || $delete || $print);

            if (isset($existingByMenu[$mid])) {
                if ($hasAny) {
                    $this->db->table('user_access')
                        ->where('id', $existingByMenu[$mid])
                        ->update([
                            'create' => $create,
                            'read'   => $read,
                            'update' => $update,
                            'delete' => $delete,
                            'print'  => $print,
                        ]);
                } else {
                    $this->db->table('user_access')
                        ->where('id', $existingByMenu[$mid])
                        ->delete();
                }
            } elseif ($hasAny) {
                $this->db->table('user_access')->insert([
                    'id'         => $nextUaId++,
                    'roles'      => $roleId,
                    'menu_id'    => $mid,
                    'created_by' => $actorUserId > 0 ? $actorUserId : 1,
                    'create'     => $create,
                    'read'       => $read,
                    'update'     => $update,
                    'delete'     => $delete,
                    'print'      => $print,
                ]);
            }
        }

        $this->db->transComplete();
        return $this->db->transStatus();
    }
}
