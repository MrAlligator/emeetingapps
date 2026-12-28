<?php

namespace App\Services;

use App\Models\RoomModel;
use App\Models\BranchModel;

class RoomService
{
    protected RoomModel $roomModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->roomModel   = new RoomModel();
        $this->branchModel = new BranchModel();
    }

    public function getRooms(bool $activeOnly = true, ?int $branchId = null): array
    {
        $builder = $this->roomModel;

        if ($activeOnly) {
            $builder->where('is_active', true);
        }

        if (!empty($branchId)) {
            $builder->where('branch_id', $branchId);
        }

        return $builder->findAll();
    }

    public function getBranches(bool $activeOnly = true): array
    {
        $builder = $this->branchModel;

        if ($activeOnly) {
            $builder->where('is_active', true);
        }

        return $builder->findAll();
    }

    public function getRoom(int $id): ?array
    {
        return $this->roomModel->find($id);
    }

    public function createRoom(array $data, array $facilities = []): array
    {
        if (empty($data['name']) || empty($data['code']) || empty($data['floor'])) {
            return [
                'success' => false,
                'message' => t('room_required_fields', 'Nama ruangan, kode, dan lantai wajib diisi.'),
            ];
        }

        $code = strtoupper(trim($data['code']));

        // Validasi keunikan kode ruangan via RoomModel
        $existing = $this->roomModel->where('code', $code)->first();
        if ($existing) {
            return [
                'success' => false,
                'message' => t('room_code_exists', 'Kode ruangan sudah digunakan oleh ruangan lain.'),
            ];
        }

        $roomData = [
            'branch_id'   => !empty($data['branch_id']) ? (int)$data['branch_id'] : null,
            'name'        => trim($data['name']),
            'code'        => $code,
            'floor'       => trim($data['floor']),
            'capacity'    => max(1, (int)($data['capacity'] ?? 4)),
            'description' => trim($data['description'] ?? ''),
            'color_code'  => !empty($data['color_code']) ? trim($data['color_code']) : '#2563eb',
            'is_active'   => isset($data['is_active']) ? (bool)$data['is_active'] : true,
        ];

        $roomId = $this->roomModel->insertRoom($roomData, $facilities);

        if ($roomId) {
            return [
                'success' => true,
                'room_id' => $roomId,
                'message' => t('room_created_success', 'Ruangan berhasil ditambahkan.'),
            ];
        }

        return [
            'success' => false,
            'message' => t('room_save_failed', 'Gagal menyimpan data ruangan.'),
        ];
    }

    public function updateRoom(int $id, array $data, ?array $facilities = null): array
    {
        $room = $this->roomModel->find($id);
        if (!$room) {
            return [
                'success' => false,
                'message' => t('room_not_found', 'Ruangan tidak ditemukan.'),
            ];
        }

        $code = !empty($data['code']) ? strtoupper(trim($data['code'])) : $room['code'];

        // Cek duplikasi kode jika kode diubah
        if ($code !== $room['code']) {
            $existing = $this->roomModel
                ->where('code', $code)
                ->where('id !=', $id)
                ->first();

            if ($existing) {
                return [
                    'success' => false,
                    'message' => t('room_code_exists', 'Kode ruangan sudah digunakan oleh ruangan lain.'),
                ];
            }
        }

        $newIsActive = isset($data['is_active']) ? (bool)$data['is_active'] : (bool)$room['is_active'];
        if (!$newIsActive && ($err = $this->activeBookingError($id))) {
            return [
                'success' => false,
                'message' => $err,
            ];
        }

        $roomData = [
            'branch_id'   => isset($data['branch_id']) ? (!empty($data['branch_id']) ? (int)$data['branch_id'] : null) : ($room['branch_id'] ?? null),
            'name'        => trim($data['name'] ?? $room['name']),
            'code'        => $code,
            'floor'       => trim($data['floor'] ?? $room['floor']),
            'capacity'    => max(1, (int)($data['capacity'] ?? $room['capacity'])),
            'description' => trim($data['description'] ?? $room['description']),
            'color_code'  => !empty($data['color_code']) ? trim($data['color_code']) : $room['color_code'],
            'is_active'   => $newIsActive,
        ];

        $updated = $this->roomModel->updateRoom($id, $roomData, $facilities);

        if ($updated) {
            return [
                'success' => true,
                'message' => t('room_updated_success', 'Data ruangan berhasil diperbarui.'),
            ];
        }

        return [
            'success' => false,
            'message' => t('room_update_failed', 'Gagal memperbarui data ruangan.'),
        ];
    }

    public function toggleStatus(int $id): array
    {
        $room = $this->roomModel->find($id);
        if (!$room) {
            return [
                'success' => false,
                'message' => t('room_not_found', 'Ruangan tidak ditemukan.'),
            ];
        }

        $isCurrentlyActive = ($room['is_active'] === true || $room['is_active'] === 't' || $room['is_active'] === 'true' || $room['is_active'] == 1);
        if ($isCurrentlyActive && ($err = $this->activeBookingError($id))) {
            return [
                'success' => false,
                'message' => $err,
            ];
        }

        $ok = $this->roomModel->toggleStatus($id);

        return [
            'success' => (bool)$ok,
            'message' => $ok ? t('status_updated', 'Status ruangan berhasil diubah.') : t('status_fail', 'Gagal mengubah status ruangan.'),
        ];
    }

    private function activeBookingError(int $roomId): ?string
    {
        $db      = \Config\Database::connect();
        $today   = date('Y-m-d');
        $nowTime = date('H:i:s');

        $activeBookings = $db->table('bookings')
            ->where('room_id', $roomId)
            ->where('status', 'confirmed')
            ->groupStart()
                ->where('meeting_date >', $today)
                ->orGroupStart()
                    ->where('meeting_date', $today)
                    ->where('end_time >', $nowTime)
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        if ($activeBookings > 0) {
            return str_replace('___', (string) $activeBookings, t('room_in_use_error', 'Ruangan tidak dapat dinonaktifkan karena masih memiliki ___ jadwal rapat aktif/mendatang.'));
        }
        return null;
    }
}
