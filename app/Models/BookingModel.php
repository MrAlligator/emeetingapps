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
        'notulensi',
        'notulensi_submitted_at',
        'notulensi_submitted_by',
        'things_to_bring',
        'attachment_file',
        'attachment_name'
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
                bookings.*, 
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
     * Get user's meetings (organized by user OR user invited)
     */
    public function getUserMeetings(int $userId, int $limit = 50): array
    {
        $caseRole = "(CASE WHEN bookings.user_id = " . (int)$userId . " THEN 'host' ELSE 'participant' END) AS user_role";

        return $this->distinct()
            ->select('
                bookings.id, bookings.booking_code, bookings.title, bookings.agenda, bookings.meeting_date, 
                bookings.start_time, bookings.end_time, bookings.status, bookings.cancelled_at, bookings.cancel_reason,
                bookings.notulensi, bookings.notulensi_submitted_at,
                bookings.things_to_bring, bookings.attachment_file, bookings.attachment_name,
                r.name AS room_name, r.floor, r.color_code, r.branch_id,
                br.name AS branch_name, br.city AS branch_city,
                u.id AS host_id, u.full_name AS host_name, u.department AS host_department,
                ' . $caseRole, false)
            ->join('rooms r', 'r.id = bookings.room_id', 'inner')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('users u', 'u.id = bookings.user_id', 'inner')
            ->join('booking_participants bp', 'bp.booking_id = bookings.id', 'left')
            ->groupStart()
            ->where('bookings.user_id', $userId)
            ->orWhere('bp.user_id', $userId)
            ->groupEnd()
            ->orderBy('bookings.meeting_date', 'DESC')
            ->orderBy('bookings.start_time', 'DESC')
            ->findAll($limit);
    }

    /**
     * Get all meetings across all users
     *
     * @param int|null $currentUserId ID pengguna saat ini untuk identifikasi peran (host, participant, other)
     * @param int $limit Batas jumlah record
     * @return array
     */
    public function getAllMeetings(?int $currentUserId = null, int $limit = 100): array
    {
        $userId = $currentUserId ?? (int) session('user_id');
        $caseRole = "(CASE 
            WHEN bookings.user_id = " . (int)$userId . " THEN 'host' 
            WHEN bp.user_id IS NOT NULL THEN 'participant' 
            ELSE 'other' 
        END) AS user_role";

        return $this->distinct()
            ->select('
                bookings.id, bookings.booking_code, bookings.title, bookings.agenda, bookings.meeting_date, 
                bookings.start_time, bookings.end_time, bookings.status, bookings.cancelled_at, bookings.cancel_reason,
                bookings.notulensi, bookings.notulensi_submitted_at,
                bookings.things_to_bring, bookings.attachment_file, bookings.attachment_name,
                r.name AS room_name, r.floor, r.color_code, r.branch_id,
                br.name AS branch_name, br.city AS branch_city,
                u.id AS host_id, u.full_name AS host_name, u.department AS host_department,
                ' . $caseRole, false)
            ->join('rooms r', 'r.id = bookings.room_id', 'inner')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->join('users u', 'u.id = bookings.user_id', 'inner')
            ->join('booking_participants bp', 'bp.booking_id = bookings.id AND bp.user_id = ' . (int)$userId, 'left')
            ->orderBy('bookings.meeting_date', 'DESC')
            ->orderBy('bookings.start_time', 'DESC')
            ->findAll($limit);
    }

    public function get_all_meetings(?int $currentUserId = null, int $limit = 100): array
    {
        return $this->getAllMeetings($currentUserId, $limit);
    }

    public function get_user_meetings(int $userId, int $limit = 50): array
    {
        return $this->getUserMeetings($userId, $limit);
    }

    /**
     * Cari bentrok jadwal ruangan
     */
    public function findConflicts(int $roomId, string $meetingDate, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        $builder = $this->select('bookings.*, u.full_name AS host_name')
            ->join('users u', 'u.id = bookings.user_id', 'left')
            ->where('bookings.room_id', $roomId)
            ->where('bookings.meeting_date', $meetingDate)
            ->where('bookings.status !=', 'cancelled')
            ->where('bookings.start_time <', $endTime)
            ->where('bookings.end_time >', $startTime);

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
     * Simpan pemesanan rapat baru beserta peserta (dengan transaksi)
     */
    public function createBooking(array $payload, array $participantIds = []): array
    {
        $db = \Config\Database::connect();
        $db->transStart();

        // Mutex Concurrency Lock: Kunci ruangan dan tanggal ini di level SQL Server
        // Mencegah race condition ketika ribuan request mencoba booking slot yang sama persis
        $lockResource = 'lock_room_' . (int)$payload['room_id'] . '_' . str_replace('-', '', (string)($payload['meeting_date'] ?? ''));
        $db->query("EXEC sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 5000", [$lockResource]);

        $conflicts = $this->findConflicts(
            (int)$payload['room_id'],
            $payload['meeting_date'],
            $payload['start_time'],
            $payload['end_time']
        );

        if (!empty($conflicts)) {
            $db->transRollback();
            return ['success' => false, 'conflicts' => $conflicts];
        }

        $bookingId = $this->insert($payload, true);

        if (!empty($participantIds) && is_array($participantIds)) {
            $participantsData = [];
            foreach ($participantIds as $pId) {
                $participantsData[] = [
                    'booking_id' => $bookingId,
                    'user_id'    => (int)$pId,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
            $db->table('booking_participants')->insertBatch($participantsData);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return ['success' => false, 'message' => t('failed_save', 'Gagal menyimpan data rapat.')];
        }

        return ['success' => true, 'booking_id' => $bookingId];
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

        foreach ($lockResources as $res) {
            $db->query("EXEC sp_getapplock @Resource = ?, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 5000", [$res]);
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

    // --- Alias snake_case untuk kompatibilitas ---
    public function find_conflicts(int $roomId, string $meetingDate, string $startTime, string $endTime, ?int $excludeId = null): array
    {
        return $this->findConflicts($roomId, $meetingDate, $startTime, $endTime, $excludeId);
    }
    public function get_booking_by_id(int $id): ?array
    {
        return $this->getBookingById($id);
    }
    public function create_booking(array $payload, array $participantIds = []): array
    {
        return $this->createBooking($payload, $participantIds);
    }
    public function cancel_booking(int $id, string $reason = ''): bool
    {
        return $this->cancelBooking($id, $reason);
    }
    public function finish_booking(int $id, ?string $newEndTime = null): bool
    {
        return $this->finishBooking($id, $newEndTime);
    }
    public function submit_notulensi(int $id, string $notulensi, int $userId, ?string $newEndTime = null): bool
    {
        return $this->submitNotulensi($id, $notulensi, $userId, $newEndTime);
    }
}
