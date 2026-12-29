<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'bookings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_code',
        'room_id',
        'user_id',
        'title',
        'agenda',
        'meeting_date',
        'start_time',
        'end_time',
        'status',
        'cancelled_at',
        'cancel_reason',
        'checked_in_at',
        'checked_in_by',
        'notulensi',
        'notulensi_submitted_at',
        'notulensi_submitted_by',
        'things_to_bring',
        'attachment_file',
        'attachment_name',
        'recurrence_group_id',
        'recurrence_rule',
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

    public function getCalendarEvents(string $startDate, string $endDate, ?int $roomId = null, ?int $branchId = null): array
    {
        $builder = $this->select('
                bookings.id, bookings.booking_code, bookings.room_id, bookings.user_id,
                bookings.title, bookings.agenda, bookings.meeting_date,
                bookings.start_time, bookings.end_time, bookings.status, bookings.checked_in_at,
                bookings.recurrence_group_id, bookings.recurrence_rule,
                rooms.name AS room_name, 
                rooms.code AS room_code, 
                rooms.color_code AS room_color, 
                rooms.branch_id,
                users.full_name as host_name
            ')
            ->join('rooms', 'rooms.id = bookings.room_id', 'left')
            ->join('users', 'users.id = bookings.user_id', 'left')
            ->where('bookings.meeting_date >=', $startDate)
            ->where('bookings.meeting_date <=', $endDate)
            ->where('bookings.status !=', 'cancelled');

        if (!empty($roomId)) {
            $builder->where('bookings.room_id', $roomId);
        }

        if (!empty($branchId)) {
            $builder->where('rooms.branch_id', $branchId);
        }

        return $builder->orderBy('bookings.start_time', 'ASC')->findAll();
    }

    /**
     * Hitung jumlah rapat aktif pengguna hari ini yang belum selesai
     */
    public function countUserActiveTodayMeetings(int $userId, ?string $today = null, ?string $nowTime = null): int
    {
        $today   = $today ?? date('Y-m-d');
        $nowTime = $nowTime ?? date('H:i:s');
        $uid     = (int) $userId;

        return (int) $this->where('bookings.meeting_date', $today)
            ->where('bookings.status', 'confirmed')
            ->where('bookings.end_time >', $nowTime)
            ->where("(bookings.user_id = {$uid} OR EXISTS (SELECT 1 FROM booking_participants bp WHERE bp.booking_id = bookings.id AND bp.user_id = {$uid}))", null, false)
            ->countAllResults();
    }

    /**
     * Ambil daftar rapat milik creator yang jam selesainya sudah lewat namun belum ditutup (status masih confirmed)
     */
    public function getCreatorUnclosedMeetings(int $userId, int $limit = 10, ?string $today = null, ?string $nowTime = null): array
    {
        $today   = $today ?? date('Y-m-d');
        $nowTime = $nowTime ?? date('H:i:s');

        return $this->select('bookings.id, bookings.booking_code, bookings.title, bookings.meeting_date, bookings.start_time, bookings.end_time, r.name AS room_name')
            ->join('rooms r', 'r.id = bookings.room_id', 'left')
            ->where('bookings.user_id', $userId)
            ->where('bookings.status', 'confirmed')
            ->groupStart()
                ->where('bookings.meeting_date <', $today)
                ->orGroupStart()
                    ->where('bookings.meeting_date', $today)
                    ->where('bookings.end_time <', $nowTime)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('bookings.meeting_date', 'DESC')
            ->orderBy('bookings.end_time', 'DESC')
            ->findAll($limit);
    }

    /**
     * Tutup otomatis rapat berstatus confirmed yang sudah melewati batas jam auto-close (opsional via system_settings)
     */
    public function autoCloseOverdueBookings(int $autoCloseHours, ?int $nowTimestamp = null): int
    {
        if ($autoCloseHours <= 0) {
            return 0;
        }

        $nowTs      = $nowTimestamp ?? time();
        $cutoffTs   = $nowTs - ($autoCloseHours * 3600);
        $cutoffDate = date('Y-m-d', $cutoffTs);
        $cutoffTime = date('H:i:s', $cutoffTs);
        $nowStr     = date('Y-m-d H:i:s', $nowTs);

        $rows = $this->select('id')
            ->where('status', 'confirmed')
            ->groupStart()
                ->where('meeting_date <', $cutoffDate)
                ->orGroupStart()
                    ->where('meeting_date', $cutoffDate)
                    ->where('end_time <=', $cutoffTime)
                ->groupEnd()
            ->groupEnd()
            ->findAll();

        if (empty($rows)) {
            return 0;
        }

        $ids = array_map('intval', array_column($rows, 'id'));
        $db  = \Config\Database::connect();
        $db->table($this->table)
            ->whereIn('id', $ids)
            ->update([
                'status'     => 'completed',
                'updated_at' => $nowStr,
            ]);

        return count($ids);
    }

    /**
     * Get user's meetings (organized by user OR user invited), prioritizing today, pending minutes, and nearest upcoming sessions
     */
    public function getUserMeetings(int $userId, int $limit = 300): array
    {
        $uid   = (int) $userId;
        $today = date('Y-m-d');
        $caseRole = "(CASE WHEN bookings.user_id = {$uid} THEN 'host' ELSE 'participant' END) AS user_role";
        $priorityOrder = "
            CASE
                WHEN bookings.status = 'confirmed' AND bookings.meeting_date = '{$today}' THEN 0
                WHEN bookings.status = 'confirmed' AND bookings.meeting_date < '{$today}' AND (bookings.notulensi IS NULL OR DATALENGTH(bookings.notulensi) = 0) THEN 1
                WHEN bookings.status = 'confirmed' AND bookings.meeting_date > '{$today}' THEN 2
                ELSE 3
            END ASC,
            CASE WHEN bookings.status = 'confirmed' AND bookings.meeting_date >= '{$today}' THEN DATEDIFF(day, '{$today}', bookings.meeting_date) ELSE 999999 END ASC,
            bookings.meeting_date DESC,
            bookings.start_time ASC
        ";

        return $this->select('
                bookings.id, bookings.booking_code, bookings.title, bookings.agenda, bookings.meeting_date, 
                bookings.start_time, bookings.end_time, bookings.status, bookings.cancelled_at, bookings.cancel_reason,
                bookings.notulensi, bookings.notulensi_submitted_at,
                bookings.things_to_bring, bookings.attachment_file, bookings.attachment_name,
                bookings.recurrence_group_id, bookings.recurrence_rule, bookings.checked_in_at,
                r.name AS room_name, r.floor, r.color_code, r.branch_id,
                br.name AS branch_name, br.city AS branch_city,
                u.id AS host_id, u.full_name AS host_name, u.department AS host_department,
                ' . $caseRole, false)
            ->join('rooms r', 'r.id = bookings.room_id', 'inner')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('users u', 'u.id = bookings.user_id', 'inner')
            ->where("(bookings.user_id = {$uid} OR EXISTS (SELECT 1 FROM booking_participants bp WHERE bp.booking_id = bookings.id AND bp.user_id = {$uid}))", null, false)
            ->orderBy($priorityOrder, '', false)
            ->findAll($limit);
    }

    /**
     * Ambil rapat milik/diikuti pengguna pada satu tanggal (tidak termasuk yang dibatalkan)
     */
    public function getUserMeetingsByDate(string $date, int $userId): array
    {
        return $this->select("
                bookings.id, bookings.booking_code, bookings.title, bookings.agenda, bookings.meeting_date,
                bookings.start_time, bookings.end_time, bookings.status,
                r.name AS room_name, r.floor, r.color_code, r.branch_id,
                br.name AS branch_name, u.id AS host_id, u.full_name AS host_name,
                (CASE WHEN bookings.user_id = {$userId} THEN 'host' ELSE 'participant' END) AS user_role", false)
            ->join('rooms r', 'r.id = bookings.room_id', 'inner')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('users u', 'u.id = bookings.user_id', 'inner')
            ->where('bookings.meeting_date', $date)
            ->where('bookings.status !=', 'cancelled')
            ->where("(bookings.user_id = {$userId} OR EXISTS (SELECT 1 FROM booking_participants bp WHERE bp.booking_id = bookings.id AND bp.user_id = {$userId}))", null, false)
            ->orderBy('bookings.start_time', 'ASC')
            ->findAll();
    }

    /**
     * Daftar rapat per halaman untuk DataTables server-side (milik pengguna atau seluruh rapat),
     * beserta hitungan status dan daftar ruangan dari seluruh data, bukan hanya halaman aktif
     *
     * @param array{timing?:string, role?:string, room?:string, search?:string, order_col?:int, order_dir?:string, start?:int, length?:int} $filters
     *
     * @return array{rows:array, filtered:int, counts:array<string,int>, rooms:string[]}
     */
    public function getMeetingsPage(int $userId, bool $allMeetings, array $filters): array
    {
        $today = date('Y-m-d');
        $now   = date('H:i:s');
        $isPart = "EXISTS (SELECT 1 FROM booking_participants bp WHERE bp.booking_id = bookings.id AND bp.user_id = {$userId})";
        $past  = "(bookings.meeting_date < '{$today}' OR (bookings.meeting_date = '{$today}' AND bookings.end_time < '{$now}'))";
        $open  = "bookings.status NOT IN ('cancelled', 'completed')";

        $timingSql = [
            'cancelled'       => "bookings.status = 'cancelled'",
            'completed'       => "bookings.status = 'completed'",
            'pending_minutes' => "{$open} AND {$past}",
            'upcoming'        => "{$open} AND NOT {$past}",
        ];

        $base = function () use ($userId, $allMeetings, $isPart) {
            $builder = $this->db->table('bookings')
                ->join('rooms r', 'r.id = bookings.room_id', 'inner')
                ->join('branches br', 'br.id = r.branch_id', 'left')
                ->join('users u', 'u.id = bookings.user_id', 'inner');
            if (! $allMeetings) {
                $builder->where("(bookings.user_id = {$userId} OR {$isPart})", null, false);
            }

            return $builder;
        };

        $sums = ['COUNT(*) AS total'];
        foreach ($timingSql as $key => $sql) {
            $sums[] = "SUM(CASE WHEN {$sql} THEN 1 ELSE 0 END) AS {$key}";
        }
        $countRow = $base()->select(implode(', ', $sums), false)->get()->getRowArray() ?? [];
        $counts   = ['all' => (int) ($countRow['total'] ?? 0)];
        foreach (array_keys($timingSql) as $key) {
            $counts[$key] = (int) ($countRow[$key] ?? 0);
        }

        $rooms = array_column($base()->select('r.name')->distinct()->orderBy('r.name', 'ASC')->get()->getResultArray(), 'name');

        $applyFilters = static function ($builder) use ($filters, $timingSql, $userId, $isPart) {
            $timing = $filters['timing'] ?? 'all';
            if (isset($timingSql[$timing])) {
                $builder->where("({$timingSql[$timing]})", null, false);
            }

            $role = $filters['role'] ?? 'all';
            if ($role === 'host') {
                $builder->where('bookings.user_id', $userId);
            } elseif ($role === 'participant') {
                $builder->where("(bookings.user_id <> {$userId} AND {$isPart})", null, false);
            }

            $room = $filters['room'] ?? 'all';
            if ($room !== '' && $room !== 'all') {
                $builder->where('r.name', $room);
            }

            $search = trim($filters['search'] ?? '');
            if ($search !== '') {
                $builder->groupStart();
                foreach (['bookings.booking_code', 'bookings.title', 'bookings.agenda', 'r.name', 'br.name', 'u.full_name', 'u.department'] as $column) {
                    $builder->orLike($column, $search);
                }
                $builder->groupEnd();
            }

            return $builder;
        };

        $filtered = $applyFilters($base())->countAllResults();

        $roleSql = "(CASE WHEN bookings.user_id = {$userId} THEN 'host' WHEN {$isPart} THEN 'participant' ELSE 'other' END)";
        $query   = $applyFilters($base())->select("
                bookings.id, bookings.booking_code, bookings.title, bookings.agenda, bookings.meeting_date,
                bookings.start_time, bookings.end_time, bookings.status, bookings.cancelled_at, bookings.cancel_reason,
                bookings.notulensi, bookings.notulensi_submitted_at,
                bookings.things_to_bring, bookings.attachment_file, bookings.attachment_name,
                bookings.recurrence_group_id, bookings.recurrence_rule, bookings.checked_in_at,
                r.name AS room_name, r.floor, r.color_code, r.branch_id,
                br.name AS branch_name, br.city AS branch_city,
                u.id AS host_id, u.full_name AS host_name, u.department AS host_department,
                {$roleSql} AS user_role", false);

        $sortable = [
            0 => 'bookings.meeting_date',
            1 => 'bookings.start_time',
            2 => 'r.name',
            3 => 'bookings.title',
            4 => $roleSql,
            5 => 'bookings.status',
        ];
        $orderCol = $filters['order_col'] ?? -1;
        if (isset($sortable[$orderCol])) {
            $dir = strtolower($filters['order_dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
            $query->orderBy("{$sortable[$orderCol]} {$dir}", '', false);
        } else {
            // Bawaan: hari ini, lalu yang menunggu notulensi, lalu mendatang terdekat, lalu riwayat
            $query->orderBy("
                CASE
                    WHEN bookings.status = 'confirmed' AND bookings.meeting_date = '{$today}' THEN 0
                    WHEN bookings.status = 'confirmed' AND bookings.meeting_date < '{$today}' THEN 1
                    WHEN bookings.status = 'confirmed' THEN 2
                    ELSE 3
                END ASC,
                CASE WHEN bookings.status = 'confirmed' AND bookings.meeting_date >= '{$today}' THEN DATEDIFF(day, '{$today}', bookings.meeting_date) ELSE 999999 END ASC", '', false);
            $query->orderBy('bookings.meeting_date DESC, bookings.start_time ASC', '', false);
        }
        // Penentu urutan unik agar baris tidak dobel/hilang antar halaman
        $query->orderBy('bookings.id DESC', '', false);

        $length = max(1, min(1000, (int) ($filters['length'] ?? 10)));
        $start  = max(0, (int) ($filters['start'] ?? 0));

        return [
            'rows'     => $query->limit($length, $start)->get()->getResultArray(),
            'filtered' => $filtered,
            'counts'   => $counts,
            'rooms'    => $rooms,
        ];
    }

    public function get_user_meetings(int $userId, int $limit = 300): array
    {
        return $this->getUserMeetings($userId, $limit);
    }

    /**
     * Cari bentrok jadwal ruangan untuk satu tanggal
     */
    public function findConflicts(int $roomId, string $meetingDate, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        return $this->findConflictsForDates($roomId, [$meetingDate], $startTime, $endTime, $excludeId);
    }

    /**
     * Cari bentrok jadwal ruangan untuk satu atau banyak tanggal sekaligus (mencegah N+1 query pada rapat rutin)
     */
    public function findConflictsForDates(int $roomId, array $meetingDates, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        $cleanDates = array_values(array_unique(array_filter($meetingDates)));
        if (empty($cleanDates)) {
            return [];
        }

        $builder = $this->select('bookings.id, bookings.title, bookings.meeting_date, bookings.start_time, bookings.end_time, u.full_name AS host_name')
            ->join('users u', 'u.id = bookings.user_id', 'left')
            ->where('bookings.room_id', $roomId)
            ->whereIn('bookings.meeting_date', $cleanDates)
            ->where('bookings.status !=', 'cancelled')
            ->where('bookings.start_time <', $endTime)
            ->where('bookings.end_time >', $startTime)
            ->orderBy('bookings.meeting_date', 'ASC')
            ->orderBy('bookings.start_time', 'ASC');

        if (!empty($excludeId)) {
            $builder->where('bookings.id !=', $excludeId);
        }

        return $builder->findAll();
    }

    /**
     * Ambil data booking lengkap berdasarkan ID beserta daftar peserta
     */
    public function getBookingById(int $id): ?array
    {
        $booking = $this->select('bookings.*, r.name AS room_name, r.code AS room_code, r.floor AS room_floor, r.capacity, r.color_code, r.branch_id, br.name AS branch_name, br.city AS branch_city, u.full_name AS host_name, u.email AS host_email, u.department AS host_department, hp.name AS host_position, un.full_name AS notulis_name')
            ->join('rooms r', 'r.id = bookings.room_id', 'left')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('users u', 'u.id = bookings.user_id', 'left')
            ->join('positions hp', 'hp.id = u.position_id', 'left')
            ->join('users un', 'un.id = bookings.notulensi_submitted_by', 'left')
            ->where('bookings.id', $id)
            ->first();

        if (!$booking) {
            return null;
        }

        $db = \Config\Database::connect();

        // Fetch participants with position and department
        $booking['participants'] = $db->table('booking_participants bp')
            ->select('bp.id, bp.user_id, bp.status, u.full_name, u.email, u.department, d.name AS department_name, p.name AS position_name')
            ->join('users u', 'u.id = bp.user_id', 'left')
            ->join('departments d', 'd.id = u.department_id', 'left')
            ->join('positions p', 'p.id = u.position_id', 'left')
            ->where('bp.booking_id', $id)
            ->orderBy('u.full_name', 'ASC')
            ->get()
            ->getResultArray();

        // Fetch action items / tasks for this meeting
        $booking['tasks'] = $db->table('meeting_tasks t')
            ->select('t.*, u.full_name AS assignee_name, u.email AS assignee_email, u.department AS assignee_dept, p.name AS assignee_position, c.full_name AS creator_name')
            ->join('users u', 'u.id = t.assigned_to', 'left')
            ->join('positions p', 'p.id = u.position_id', 'left')
            ->join('users c', 'c.id = t.created_by', 'left')
            ->where('t.booking_id', $id)
            ->orderBy('t.id', 'ASC')
            ->get()
            ->getResultArray();

        return $booking;
    }

    /**
     * Ambil kunci aplikasi SQL Server untuk seluruh resource. sp_getapplock tidak melempar error saat
     * timeout/deadlock (mengembalikan nilai negatif), sehingga return code wajib diperiksa.
     */
    protected function acquireRoomLocks(\CodeIgniter\Database\BaseConnection $db, array $resources): bool
    {
        foreach ($resources as $res) {
            $query = $db->query(
                "DECLARE @lock_result INT; EXEC @lock_result = sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 5000; SELECT @lock_result AS lock_result;",
                [$res]
            );
            $row = is_object($query) ? $query->getRowArray() : null;
            if (!isset($row['lock_result']) || (int) $row['lock_result'] < 0) {
                log_message('error', 'sp_getapplock gagal untuk ' . $res . ' (kode: ' . ($row['lock_result'] ?? 'tidak ada') . ')');
                return false;
            }
        }

        return true;
    }

    /**
     * Simpan satu atau rangkaian rapat rutin secara atomik (all-or-nothing dengan kunci sp_getapplock terurut)
     */
    public function createBookingsBatch(array $payloads, array $participantIds = []): array
    {
        if (empty($payloads)) {
            return ['success' => false, 'message' => t('failed_save', 'Gagal menyimpan data rapat.')];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $lockResources = [];
        foreach ($payloads as $p) {
            $lockResources[] = 'lock_room_' . (int) $p['room_id'] . '_' . str_replace('-', '', (string) ($p['meeting_date'] ?? ''));
        }
        $lockResources = array_values(array_unique($lockResources));
        sort($lockResources);

        if (!$this->acquireRoomLocks($db, $lockResources)) {
            $db->transRollback();
            return ['success' => false, 'message' => t('booking_lock_busy', 'Jadwal ruangan sedang diproses pengguna lain. Silakan coba lagi.')];
        }

        // Optimasi batch: bila semua sesi berada di ruangan & jam yang sama, cukup 1 query WHERE IN
        $firstSlot = $payloads[0];
        $uniformSlot = true;
        foreach ($payloads as $p) {
            if ((int) $p['room_id'] !== (int) $firstSlot['room_id'] || $p['start_time'] !== $firstSlot['start_time'] || $p['end_time'] !== $firstSlot['end_time']) {
                $uniformSlot = false;
                break;
            }
        }

        if ($uniformSlot) {
            $allDates  = array_column($payloads, 'meeting_date');
            $conflicts = $this->findConflictsForDates((int) $firstSlot['room_id'], $allDates, $firstSlot['start_time'], $firstSlot['end_time']);
            if (!empty($conflicts)) {
                $db->transRollback();
                return [
                    'success'       => false,
                    'conflicts'     => $conflicts,
                    'conflict_date' => $conflicts[0]['meeting_date'] ?? $firstSlot['meeting_date'],
                ];
            }
        } else {
            foreach ($payloads as $p) {
                $conflicts = $this->findConflicts((int) $p['room_id'], $p['meeting_date'], $p['start_time'], $p['end_time']);
                if (!empty($conflicts)) {
                    $db->transRollback();
                    return [
                        'success'       => false,
                        'conflicts'     => $conflicts,
                        'conflict_date' => $p['meeting_date'],
                    ];
                }
            }
        }

        $cleanParticipants = array_values(array_unique(array_filter(array_map('intval', $participantIds))));
        $now               = date('Y-m-d H:i:s');
        $bookingIds        = [];
        $participantsData  = [];

        foreach ($payloads as $p) {
            $bId = (int) $this->insert($p, true);
            $bookingIds[] = $bId;

            foreach ($cleanParticipants as $pId) {
                $participantsData[] = [
                    'booking_id' => $bId,
                    'user_id'    => $pId,
                    'created_at' => $now,
                ];
            }
        }

        if (!empty($participantsData)) {
            $db->table('booking_participants')->insertBatch($participantsData);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['success' => false, 'message' => t('failed_save', 'Gagal menyimpan data rapat.')];
        }

        return [
            'success'     => true,
            'booking_id'  => $bookingIds[0],
            'booking_ids' => $bookingIds,
        ];
    }

    /**
     * Perbarui jadwal/detail rapat beserta daftar peserta secara atomik dengan kunci konkurensi
     */
    public function updateBooking(int $bookingId, array $payload, array $participantIds = [], ?array $oldSlot = null): array
    {
        $db = \Config\Database::connect();
        $db->transStart();

        $lockResources = [
            'lock_room_' . (int) $payload['room_id'] . '_' . str_replace('-', '', (string) ($payload['meeting_date'] ?? '')),
        ];
        if (!empty($oldSlot['room_id']) && !empty($oldSlot['meeting_date'])) {
            $lockResources[] = 'lock_room_' . (int) $oldSlot['room_id'] . '_' . str_replace('-', '', (string) $oldSlot['meeting_date']);
        }
        $lockResources = array_values(array_unique($lockResources));
        sort($lockResources);

        if (!$this->acquireRoomLocks($db, $lockResources)) {
            $db->transRollback();
            return ['success' => false, 'message' => t('booking_lock_busy', 'Jadwal ruangan sedang diproses pengguna lain. Silakan coba lagi.')];
        }

        $conflicts = $this->findConflicts(
            (int) $payload['room_id'],
            $payload['meeting_date'],
            $payload['start_time'],
            $payload['end_time'],
            $bookingId
        );

        if (!empty($conflicts)) {
            $db->transRollback();
            return ['success' => false, 'conflicts' => $conflicts];
        }

        $this->update($bookingId, $payload);

        $newIds = array_values(array_unique(array_filter(array_map('intval', $participantIds))));
        $existingRows = $db->table('booking_participants')
            ->select('user_id')
            ->where('booking_id', $bookingId)
            ->get()
            ->getResultArray();
        $oldIds = array_values(array_unique(array_filter(array_map('intval', array_column($existingRows, 'user_id')))));

        $removedIds = array_values(array_diff($oldIds, $newIds));
        $addedIds   = array_values(array_diff($newIds, $oldIds));
        $keptIds    = array_values(array_intersect($oldIds, $newIds));

        if (!empty($removedIds)) {
            $db->table('booking_participants')
                ->where('booking_id', $bookingId)
                ->whereIn('user_id', $removedIds)
                ->delete();
        }

        if (!empty($addedIds)) {
            $now = date('Y-m-d H:i:s');
            $participantsData = [];
            foreach ($addedIds as $pId) {
                $participantsData[] = [
                    'booking_id' => $bookingId,
                    'user_id'    => $pId,
                    'created_at' => $now,
                ];
            }
            $db->table('booking_participants')->insertBatch($participantsData);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['success' => false, 'message' => t('failed_save', 'Gagal menyimpan data rapat.')];
        }

        return [
            'success'    => true,
            'booking_id' => $bookingId,
            'added_ids'  => $addedIds,
            'kept_ids'   => $keptIds,
            'removed_ids'=> $removedIds,
        ];
    }

    /**
     * Batalkan rapat
     */
    public function cancelBooking(int $id, string $reason = ''): bool
    {
        return (bool) $this->update($id, [
            'status'        => 'cancelled',
            'cancelled_at'  => date('Y-m-d H:i:s'),
            'cancel_reason' => $reason,
        ]);
    }

    /**
     * Catat check-in. False bila rapat sudah check-in, dilepas, atau ditutup
     */
    public function checkIn(int $id, int $userId): bool
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table($this->table)
            ->where(['id' => $id, 'status' => 'confirmed', 'checked_in_at' => null])
            ->update(['checked_in_at' => $now, 'checked_in_by' => $userId, 'updated_at' => $now]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * Lepas rapat berjalan yang belum check-in setelah batas waktu
     *
     * @param string $enabledSince rapat yang mulai sebelum waktu ini tidak disentuh
     *
     * @return int[] ID rapat yang dilepas
     */
    public function releaseNoShows(int $graceMinutes, string $enabledSince, ?int $nowTimestamp = null): array
    {
        $nowTs    = $nowTimestamp ?? time();
        $today    = date('Y-m-d', $nowTs);
        $cutoffTs = $nowTs - $graceMinutes * 60;
        if ($graceMinutes <= 0 || date('Y-m-d', $cutoffTs) !== $today || substr($enabledSince, 0, 10) > $today) {
            return [];
        }

        $rows = $this->select('id, start_time')
            ->where(['status' => 'confirmed', 'checked_in_at' => null, 'meeting_date' => $today])
            ->where('start_time <=', date('H:i:s', $cutoffTs))
            ->where('start_time >=', substr($enabledSince, 0, 10) === $today ? substr($enabledSince, 11, 8) : '00:00:00')
            ->where('end_time >', date('H:i:s', $nowTs))
            ->findAll();

        $released = [];
        foreach ($rows as $row) {
            // Syarat diulang agar check-in atau ubah jadwal yang terjadi bersamaan tidak tertimpa
            $this->db->table($this->table)
                ->where(['id' => $row['id'], 'status' => 'confirmed', 'checked_in_at' => null, 'meeting_date' => $today, 'start_time' => $row['start_time']])
                ->update([
                    'status'        => 'cancelled',
                    'cancelled_at'  => date('Y-m-d H:i:s', $nowTs),
                    'cancel_reason' => t('checkin_release_reason', 'Tidak ada check-in'),
                    'updated_at'    => date('Y-m-d H:i:s', $nowTs),
                ]);
            if ($this->db->affectedRows() > 0) {
                $released[] = (int) $row['id'];
            }
        }

        return $released;
    }

    /**
     * Dari daftar rapat, ambil ID yang mengundang pengguna sebagai peserta
     */
    public function getInvitedBookingIds(array $bookingIds, int $userId): array
    {
        if ($bookingIds === []) {
            return [];
        }

        return array_map('intval', array_column($this->db->table('booking_participants')
            ->select('booking_id')
            ->where('user_id', $userId)
            ->whereIn('booking_id', $bookingIds)
            ->get()
            ->getResultArray(), 'booking_id'));
    }

    /**
     * Batalkan seluruh jadwal mendatang dalam satu rangkaian rapat rutin (recurrence_group_id)
     *
     * @return array{count:int, booking_ids:int[], participant_ids:int[]}
     */
    public function cancelUpcomingSeries(string $recurrenceGroupId, string $reason = '', ?int $includeBookingId = null): array
    {
        if ($recurrenceGroupId === '') {
            return ['count' => 0, 'booking_ids' => [], 'participant_ids' => []];
        }

        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');
        $now     = date('Y-m-d H:i:s');
        $db      = \Config\Database::connect();

        $db->transStart();

        $builder = $this->select('id')
            ->where('recurrence_group_id', $recurrenceGroupId)
            ->where('status', 'confirmed')
            ->groupStart()
                ->where('meeting_date >', $today)
                ->orGroupStart()
                    ->where('meeting_date', $today)
                    ->where('start_time >', $nowTime)
                ->groupEnd();

        if (!empty($includeBookingId)) {
            $builder->orWhere('id', (int) $includeBookingId);
        }

        $rows = $builder->groupEnd()->findAll();

        if (empty($rows)) {
            $db->transComplete();
            return ['count' => 0, 'booking_ids' => [], 'participant_ids' => []];
        }

        $ids = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));

        $partRows = $db->table('booking_participants')
            ->distinct()
            ->select('user_id')
            ->whereIn('booking_id', $ids)
            ->get()
            ->getResultArray();
        $participantIds = array_values(array_unique(array_filter(array_map('intval', array_column($partRows, 'user_id')))));

        $db->table($this->table)
            ->whereIn('id', $ids)
            ->update([
                'status'        => 'cancelled',
                'cancelled_at'  => $now,
                'cancel_reason' => $reason,
                'updated_at'    => $now,
            ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['count' => 0, 'booking_ids' => [], 'participant_ids' => []];
        }

        return [
            'count'           => count($ids),
            'booking_ids'     => $ids,
            'participant_ids' => $participantIds,
        ];
    }

    /**
     * Selesaikan rapat lebih awal
     */
    public function finishBooking(int $id, ?string $newEndTime = null): bool
    {
        $data = ['status' => 'completed'];
        if (!empty($newEndTime)) {
            $data['end_time'] = $newEndTime;
        }
        return (bool) $this->update($id, $data);
    }

    /**
     * Simpan notulensi rapat
     */
    public function submitNotulensi(int $id, string $notulensi, int $userId, ?string $newEndTime = null): bool
    {
        $data = [
            'status'                 => 'completed',
            'notulensi'              => $notulensi,
            'notulensi_submitted_at' => date('Y-m-d H:i:s'),
            'notulensi_submitted_by' => $userId,
        ];
        if (!empty($newEndTime)) {
            $data['end_time'] = $newEndTime;
        }
        return (bool) $this->update($id, $data);
    }
}
