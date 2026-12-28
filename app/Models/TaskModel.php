<?php

namespace App\Models;

use CodeIgniter\Model;

class TaskModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'meeting_tasks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'booking_id',
        'assigned_to',
        'title',
        'description',
        'due_date',
        'status',
        'created_by',
        'completed_at',
        'created_at',
        'updated_at'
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
     * Ambil 1 task lengkap dengan nama assignee dan creator
     */
    public function getTaskById(int $id): ?array
    {
        return $this->select('meeting_tasks.*, u_assignee.full_name AS assignee_name, u_creator.full_name AS creator_name, b.title as meeting_title, b.meeting_date, b.user_id as host_id')
            ->join('users u_assignee', 'u_assignee.id = meeting_tasks.assigned_to', 'left')
            ->join('users u_creator', 'u_creator.id = meeting_tasks.created_by', 'left')
            ->join('bookings b', 'b.id = meeting_tasks.booking_id', 'left')
            ->where('meeting_tasks.id', $id)
            ->first();
    }

    /**
     * Ambil semua task berdasarkan booking_id
     */
    public function getTasksByBooking(int $bookingId): array
    {
        return $this->select('meeting_tasks.*, u_assignee.full_name AS assignee_name, u_assignee.email as assignee_email, u_assignee.department as assignee_dept, u_creator.full_name AS creator_name')
            ->join('users u_assignee', 'u_assignee.id = meeting_tasks.assigned_to', 'left')
            ->join('users u_creator', 'u_creator.id = meeting_tasks.created_by', 'left')
            ->where('meeting_tasks.booking_id', $bookingId)
            ->orderBy('meeting_tasks.status', 'ASC')
            ->orderBy('meeting_tasks.due_date', 'ASC')
            ->orderBy('meeting_tasks.id', 'ASC')
            ->findAll();
    }

    /**
     * Get all tasks assigned to a specific user
     */
    public function getTasksByUser(int $userId, ?string $status = null): array
    {
        $builder = $this->select('meeting_tasks.*, b.booking_code, b.title AS meeting_title, b.meeting_date, b.start_time, b.end_time, r.name AS room_name, r.color_code, c.full_name AS creator_name')
            ->join('bookings b', 'b.id = meeting_tasks.booking_id', 'left')
            ->join('rooms r', 'r.id = b.room_id', 'left')
            ->join('users c', 'c.id = meeting_tasks.created_by', 'left')
            ->where('meeting_tasks.assigned_to', $userId);

        if (!empty($status) && in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            $builder->where('meeting_tasks.status', $status);
        }

        return $builder
            ->orderBy("CASE meeting_tasks.status WHEN 'in_progress' THEN 1 WHEN 'pending' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END", 'ASC', false)
            ->orderBy('meeting_tasks.due_date', 'ASC')
            ->orderBy('meeting_tasks.id', 'DESC')
            ->findAll();
    }

    /**
     * Get summary counts of tasks for a user
     */
    public function getUserTaskCounts(int $userId): array
    {
        $row = $this->select("
                COUNT(*) AS total,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) AS pending,
                COUNT(CASE WHEN status = 'in_progress' THEN 1 END) AS in_progress,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed
            ", false)
            ->where('assigned_to', $userId)
            ->first();

        return [
            'total'       => (int) ($row['total'] ?? 0),
            'pending'     => (int) ($row['pending'] ?? 0),
            'in_progress' => (int) ($row['in_progress'] ?? 0),
            'completed'   => (int) ($row['completed'] ?? 0),
        ];
    }

    /**
     * Create a new task
     */
    public function createTask(array $data)
    {
        return $this->insert($data, true);
    }

    /**
     * Update task
     */
    public function updateTask(int $id, array $data): bool
    {
        return (bool) $this->update($id, $data);
    }

    /**
     * Delete task
     */
    public function deleteTask(int $id): bool
    {
        return (bool) $this->delete($id);
    }
}
