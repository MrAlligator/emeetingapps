<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'username',
        'email',
        'password_hash',
        'full_name',
        'department',
        'role',
        'is_active',
        'department_id',
        'position_id',
        'employee_id',
        'phone',
        'branch_id',
        'avatar',
        'bio',
        'last_login_at',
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

    // =========================================================================
    // QUERY & RETRIEVAL METHODS
    // =========================================================================

    /**
     * Cari pengguna berdasarkan username atau email (case-insensitive)
     * Dapat mengembalikan data user dasar atau data lengkap dengan relasi
     */
    public function findByIdentity(string $identity, bool $withDetails = false, bool $activeOnly = false)
    {
        $identity = strtolower(trim($identity));

        $builder = $this->groupStart()
            ->where('LOWER(users.username)', $identity)
            ->orWhere('LOWER(users.email)', $identity)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('users.is_active', true);
        }

        if ($withDetails) {
            $builder->select('
                    users.*,
                    dp.name AS department_name, dp.code AS department_code,
                    ps.name AS position_name, ps.level AS position_level,
                    br.name AS branch_name, br.city AS branch_city
                ')
                ->join('departments dp', 'dp.id = users.department_id', 'left')
                ->join('positions ps', 'ps.id = users.position_id', 'left')
                ->join('branches br', 'br.id = users.branch_id', 'left');
        }

        $row = $builder->first();
        if ($row && isset($row['is_active'])) {
            $row['is_active'] = ($row['is_active'] === true || $row['is_active'] === 't' || $row['is_active'] === 'true' || $row['is_active'] == 1);
        }

        return $row;
    }

    /**
     * Ambil detail lengkap satu pengguna dengan relasi (Department, Position, Branch)
     */
    public function getUserDetailById(int $id)
    {
        $user = $this->select('
                users.id, users.employee_id, users.full_name, users.email, users.username,
                users.role, users.is_active, users.phone, users.avatar, users.bio, users.department,
                users.department_id, dp.name AS department_name, dp.code AS department_code,
                users.position_id, ps.name AS position_name, ps.level AS position_level,
                users.branch_id, br.name AS branch_name, br.city AS branch_city,
                users.created_at, users.updated_at, users.last_login_at
            ')
            ->join('departments dp', 'dp.id = users.department_id', 'left')
            ->join('positions ps', 'ps.id = users.position_id', 'left')
            ->join('branches br', 'br.id = users.branch_id', 'left')
            ->where('users.id', $id)
            ->first();

        if ($user && isset($user['is_active'])) {
            $user['is_active'] = ($user['is_active'] === true || $user['is_active'] === 't' || $user['is_active'] === 'true' || $user['is_active'] == 1);
        }

        return $user;
    }

    /**
     * Ambil daftar karyawan aktif untuk pilihan peserta rapat/tugas
     */
    public function getActiveUsers(?int $excludeId = null): array
    {
        $builder = $this->select('
                users.id, users.username, users.email, users.full_name, users.employee_id,
                users.phone, users.avatar, users.role, users.department,
                users.department_id, dp.name AS department_name,
                users.position_id, ps.name AS position_name,
                users.branch_id, br.name AS branch_name
            ')
            ->join('departments dp', 'dp.id = users.department_id', 'left')
            ->join('positions ps', 'ps.id = users.position_id', 'left')
            ->join('branches br', 'br.id = users.branch_id', 'left')
            ->where('users.is_active', true)
            ->orderBy('users.full_name', 'ASC');

        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('users.id !=', $excludeId);
        }

        $rows = $builder->findAll();
        foreach ($rows as &$r) {
            $r['is_active'] = true;
        }

        return $rows;
    }

    /**
     * Ambil semua pengguna dengan filter (cocok untuk halaman Master/Superadmin).
     * Mendukung pemanggilan fleksibel: getAllUsers(true) atau getAllUsers($deptId, $posId, $role, $activeOnly)
     */
    public function getAllUsers($departmentIdOrActiveOnly = null, ?int $positionId = null, ?string $role = null, bool $activeOnly = false): array
    {
        if (is_bool($departmentIdOrActiveOnly)) {
            $activeOnly   = $departmentIdOrActiveOnly;
            $departmentId = null;
        } else {
            $departmentId = $departmentIdOrActiveOnly !== null ? (int) $departmentIdOrActiveOnly : null;
        }

        $builder = $this->select('
                users.id, users.username, users.email, users.full_name, users.employee_id,
                users.phone, users.avatar, users.department, users.department_id, users.position_id,
                users.role, users.is_active, users.created_at, users.updated_at, users.last_login_at,
                dp.name AS department_name, dp.code AS department_code,
                ps.name AS position_name, ps.level AS position_level,
                users.branch_id, br.name AS branch_name
            ')
            ->join('departments dp', 'dp.id = users.department_id', 'left')
            ->join('positions ps', 'ps.id = users.position_id', 'left')
            ->join('branches br', 'br.id = users.branch_id', 'left')
            ->orderBy('users.full_name', 'ASC');

        if ($activeOnly) {
            $builder->where('users.is_active', true);
        }
        if (!empty($departmentId)) {
            $builder->where('users.department_id', $departmentId);
        }
        if (!empty($positionId)) {
            $builder->where('users.position_id', (int) $positionId);
        }
        if (!empty($role)) {
            $builder->where('users.role', $role);
        }

        $rows = $builder->findAll();
        foreach ($rows as &$r) {
            if (isset($r['is_active'])) {
                $r['is_active'] = ($r['is_active'] === true || $r['is_active'] === 't' || $r['is_active'] === 'true' || $r['is_active'] == 1);
            }
        }

        return $rows;
    }

    /**
     * Ambil statistik aktivitas pengguna (rapat & tugas) untuk profil
     */
    public function getUserStats(int $userId): array
    {
        $uid = (int) $userId;

        // 1. Total meetings created by user (yang tidak dibatalkan)
        $createdCount = (int) $this->db->table('bookings')
            ->where('user_id', $uid)
            ->where('status !=', 'cancelled')
            ->countAllResults();

        // 2. Total meetings attended (sebagai host atau peserta)
        $attendedSql = "SELECT COUNT(DISTINCT b.id) AS total 
                        FROM bookings b 
                        LEFT JOIN booking_participants bp ON bp.booking_id = b.id 
                        WHERE (b.user_id = ? OR bp.user_id = ?) 
                          AND b.status != 'cancelled'";
        $attendedRes   = $this->db->query($attendedSql, [$uid, $uid])->getRowArray();
        $attendedCount = (int) ($attendedRes['total'] ?? 0);

        // 3. Task completion stats
        $taskSql = "SELECT 
                        COUNT(*) AS total_tasks,
                        COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_tasks,
                        COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) AS in_progress_tasks,
                        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_tasks
                    FROM meeting_tasks 
                    WHERE assigned_to = ?";
        $taskRes        = $this->db->query($taskSql, [$uid])->getRowArray();
        $totalTasks     = (int) ($taskRes['total_tasks'] ?? 0);
        $completedTasks = (int) ($taskRes['completed_tasks'] ?? 0);

        // 4. Upcoming meetings (limit 4)
        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');
        $upcomingMeetings = $this->db->table('bookings b')
            ->select('b.id, b.title, b.meeting_date, b.start_time, b.end_time, b.status, r.name AS room_name, r.color_code AS room_color, br.name AS branch_name')
            ->join('rooms r', 'r.id = b.room_id')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('booking_participants bp', 'bp.booking_id = b.id', 'left')
            ->groupStart()
                ->where('b.user_id', $uid)
                ->orWhere('bp.user_id', $uid)
            ->groupEnd()
            ->groupStart()
                ->where('b.meeting_date >', $today)
                ->orGroupStart()
                    ->where('b.meeting_date', $today)
                    ->where('b.end_time >=', $nowTime)
                ->groupEnd()
            ->groupEnd()
            ->where('b.status !=', 'cancelled')
            ->groupBy('b.id, b.title, b.meeting_date, b.start_time, b.end_time, b.status, r.name, r.color_code, br.name')
            ->orderBy('b.meeting_date', 'ASC')
            ->orderBy('b.start_time', 'ASC')
            ->limit(4)
            ->get()
            ->getResultArray();

        // 5. Active assigned tasks (limit 5)
        $recentTasks = $this->db->table('meeting_tasks t')
            ->select('t.id, t.title, t.status, t.due_date, b.title AS meeting_title')
            ->join('bookings b', 'b.id = t.booking_id')
            ->where('t.assigned_to', $uid)
            ->orderBy("CASE WHEN t.status = 'completed' THEN 2 ELSE 1 END", 'ASC', false)
            ->orderBy("CASE WHEN t.due_date IS NULL THEN 1 ELSE 0 END", 'ASC', false)
            ->orderBy('t.due_date', 'ASC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return [
            'meetings_created'  => $createdCount,
            'meetings_attended' => $attendedCount,
            'total_tasks'       => $totalTasks,
            'completed_tasks'   => $completedTasks,
            'upcoming_meetings' => $upcomingMeetings,
            'recent_tasks'      => $recentTasks,
        ];
    }

    // =========================================================================
    // MANAGEMENT & MUTATION METHODS
    // =========================================================================

    /**
     * Simpan user (Create / Update) dengan sinkronisasi dual-write ke kolom legacy 'department'
     */
    public function saveUser(array $data, ?int $id = null)
    {
        // Auto-hash password jika dioper 'password' biasa
        if (isset($data['password']) && empty($data['password_hash'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
            unset($data['password']);
        }

        // Dual-write: sinkronisasi nama departemen jika department_id diinputkan
        if (array_key_exists('department_id', $data)) {
            if (!empty($data['department_id'])) {
                $dept = $this->db->table('departments')
                    ->select('name')
                    ->where('id', (int) $data['department_id'])
                    ->get()
                    ->getRowArray();
                $data['department'] = $dept['name'] ?? null;
            } else {
                $data['department'] = null;
            }
        }

        if ($id !== null && $id > 0) {
            if ($this->update($id, $data)) {
                if (isset($data['password_hash']) || (array_key_exists('is_active', $data) && !$data['is_active'])) {
                    $this->revokeTokens($id);
                }
                return (int) $id;
            }
            return false;
        }

        $insertId = $this->insert($data, true);
        return $insertId ? (int) $insertId : false;
    }

    /**
     * Ubah status aktif/nonaktif user
     */
    public function toggleActive(int $id): bool
    {
        $user = $this->find($id);
        if (!$user) {
            return false;
        }

        $currentStatus = $user['is_active'];
        $isActive = ($currentStatus === true || $currentStatus === 't' || $currentStatus === 1 || $currentStatus === '1');
        $newStatus = $isActive ? false : true;

        $ok = (bool) $this->update($id, ['is_active' => $newStatus]);
        if ($ok && !$newStatus) {
            $this->revokeTokens($id);
        }

        return $ok;
    }

    /**
     * Sidik password saat ini. Disimpan di session agar session lama gugur ketika password berubah
     */
    public function passwordFingerprint(int $id): string
    {
        $row = $this->db->table('users')->select('password_hash')->where('id', $id)->get()->getRowArray();

        return hash('sha256', (string) ($row['password_hash'] ?? ''));
    }

    /**
     * Cabut seluruh token Remember-Me & API milik pengguna
     */
    public function revokeTokens(int $id): void
    {
        $this->db->table('api_tokens')->where('user_id', $id)->delete();
    }

    /**
     * Reset password user dengan BCRYPT
     */
    public function resetPassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $ok   = (bool) $this->update($id, ['password_hash' => $hash]);
        if ($ok) {
            $this->revokeTokens($id);
        }

        return $ok;
    }

    /**
     * Cek apakah username sudah digunakan (case-insensitive)
     */
    public function isUsernameExists(string $username, ?int $excludeId = null): bool
    {
        $builder = $this->where('LOWER(username)', strtolower(trim($username)));
        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    /**
     * Cek apakah email sudah digunakan (case-insensitive)
     */
    public function isEmailExists(string $email, ?int $excludeId = null): bool
    {
        $builder = $this->where('LOWER(email)', strtolower(trim($email)));
        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }
}
