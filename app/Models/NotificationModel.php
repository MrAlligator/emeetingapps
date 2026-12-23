<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'user_notifications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'type',
        'title',
        'message',
        'reference_id',
        'action_url',
        'metadata',
        'is_read',
        'read_at',
        'created_at',
        'updated_at'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Hitung jumlah notifikasi belum dibaca milik pengguna
     */
    public function getUnreadCount(int $userId): int
    {
        return (int) $this->where('user_id', $userId)
            ->where('is_read', false)
            ->countAllResults();
    }

    /**
     * Ambil daftar notifikasi terbaru (untuk dropdown topbar)
     */
    public function getLatest(int $userId, int $limit = 5): array
    {
        $items = $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->findAll();

        return array_map([$this, 'formatNotificationRow'], $items);
    }

    /**
     * Ambil notifikasi pengguna dengan filter dan pagination
     */
    public function getUserNotifications(int $userId, ?string $filter = null, int $limit = 20, int $offset = 0): array
    {
        $builder = $this->where('user_id', $userId);

        if ($filter === 'unread') {
            $builder->where('is_read', false);
        } elseif ($filter === 'meeting_invite') {
            $builder->whereIn('type', ['meeting_invite', 'meeting_updated']);
        } elseif ($filter === 'meeting_updated') {
            $builder->where('type', 'meeting_updated');
        } elseif ($filter === 'task_assigned') {
            $builder->where('type', 'task_assigned');
        } elseif ($filter === 'notulensi_published') {
            $builder->where('type', 'notulensi_published');
        } elseif ($filter === 'meeting_cancelled') {
            $builder->where('type', 'meeting_cancelled');
        }

        $items = $builder->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit, $offset);

        return array_map([$this, 'formatNotificationRow'], $items);
    }

    /**
     * Decode metadata JSON jika disimpan dalam format string/JSONB
     */
    protected function formatNotificationRow(array $row): array
    {
        if (isset($row['metadata']) && is_string($row['metadata'])) {
            $decoded = json_decode($row['metadata'], true);
            $row['metadata'] = is_array($decoded) ? $decoded : [];
        } elseif (!isset($row['metadata']) || !is_array($row['metadata'])) {
            $row['metadata'] = [];
        }

        $text = \App\Services\NotificationText::build((string) ($row['type'] ?? ''), $row['metadata']);
        if ($text !== null) {
            $row = array_merge($row, $text);
        }

        return $row;
    }
}
