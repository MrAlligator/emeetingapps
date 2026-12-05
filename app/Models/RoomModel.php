<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $DBGroup          = 'default';
    protected $table            = 'rooms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'branch_id',
        'name',
        'code',
        'floor',
        'capacity',
        'description',
        'color_code',
        'is_active',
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
     * Ambil semua data ruangan beserta fasilitas dan detail cabang
     *
     * @param bool $activeOnly Filter hanya ruangan aktif
     * @param int|null $branchId Filter berdasarkan ID cabang
     * @return array
     */
    public function getAllRooms(bool $activeOnly = true, ?int $branchId = null): array
    {
        $builder = $this->select('rooms.*, b.name AS branch_name, b.code AS branch_code, b.city AS branch_city')
            ->join('branches b', 'b.id = rooms.branch_id', 'left');

        if ($activeOnly) {
            $builder->where('rooms.is_active', true);
        }

        if (!empty($branchId)) {
            $builder->where('rooms.branch_id', $branchId);
        }

        $rooms = $builder->orderBy('b.name', 'ASC')
            ->orderBy('rooms.name', 'ASC')
            ->findAll();

        if (empty($rooms)) {
            return [];
        }

        // Ambil seluruh fasilitas untuk ruangan yang terpilih
        $roomIds = array_column($rooms, 'id');
        $facilities = $this->db->table('room_facilities')
            ->whereIn('room_id', $roomIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        // Kelompokkan fasilitas berdasarkan room_id
        $groupedFacilities = [];
        foreach ($facilities as $fac) {
            $groupedFacilities[$fac['room_id']][] = $fac;
        }

        foreach ($rooms as &$room) {
            $room['facilities'] = $groupedFacilities[$room['id']] ?? [];
            $room['is_active']  = ($room['is_active'] === true || $room['is_active'] === 't' || $room['is_active'] === 'true' || $room['is_active'] == 1);
        }

        return $rooms;
    }

    /**
     * Ambil satu data ruangan berdasarkan ID beserta info cabang dan fasilitas
     *
     * @param int $id
     * @return array|null
     */
    public function getRoomById(int $id): ?array
    {
        $room = $this->select('rooms.*, b.name AS branch_name, b.code AS branch_code, b.city AS branch_city')
            ->join('branches b', 'b.id = rooms.branch_id', 'left')
            ->where('rooms.id', $id)
            ->first();

        if (!$room) {
            return null;
        }

        $room['is_active'] = ($room['is_active'] === true || $room['is_active'] === 't' || $room['is_active'] === 'true' || $room['is_active'] == 1);

        $room['facilities'] = $this->getFacilitiesByRoomId($id);

        return $room;
    }

    /**
     * Ambil daftar fasilitas untuk suatu ruangan
     *
     * @param int $roomId
     * @return array
     */
    public function getFacilitiesByRoomId(int $roomId): array
    {
        return $this->db->table('room_facilities')
            ->where('room_id', $roomId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Insert ruangan baru dan fasilitas terkait secara transaksional
     *
     * @param array $data
     * @param array $facilities
     * @return int|false Mengembalikan insert ID ruangan atau false jika gagal
     */
    public function insertRoom(array $data, array $facilities = []): int|false
    {
        $this->db->transStart();

        if (isset($data['is_active'])) {
            $data['is_active'] = ($data['is_active'] === true || $data['is_active'] === 't' || $data['is_active'] === 'true' || $data['is_active'] == 1);
        }
        if (isset($data['branch_id'])) {
            $data['branch_id'] = !empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        }

        $roomId = $this->insert($data, true);

        if ($roomId && !empty($facilities) && is_array($facilities)) {
            $facilityRows = [];
            foreach ($facilities as $fac) {
                $name = trim($fac['name'] ?? $fac['facility_name'] ?? '');
                if (!empty($name)) {
                    $facilityRows[] = [
                        'room_id'       => (int) $roomId,
                        'facility_name' => $name,
                        'quantity'      => isset($fac['quantity']) ? max(1, (int) $fac['quantity']) : 1,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ];
                }
            }

            if (!empty($facilityRows)) {
                $this->db->table('room_facilities')->insertBatch($facilityRows);
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return false;
        }

        return (int) $roomId;
    }

    /**
     * Update data ruangan dan sinkronisasi fasilitas secara transaksional
     *
     * @param int $id
     * @param array $data
     * @param array|null $facilities
     * @return bool
     */
    public function updateRoom(int $id, array $data, ?array $facilities = null): bool
    {
        $this->db->transStart();

        if (isset($data['is_active'])) {
            $data['is_active'] = ($data['is_active'] === true || $data['is_active'] === 't' || $data['is_active'] === 'true' || $data['is_active'] == 1);
        }
        if (isset($data['branch_id'])) {
            $data['branch_id'] = !empty($data['branch_id']) ? (int) $data['branch_id'] : null;
        }

        $this->update($id, $data);

        if ($facilities !== null && is_array($facilities)) {
            // Hapus fasilitas lama dan masukkan daftar fasilitas baru
            $this->db->table('room_facilities')->where('room_id', $id)->delete();

            $facilityRows = [];
            foreach ($facilities as $fac) {
                $name = trim($fac['name'] ?? $fac['facility_name'] ?? '');
                if (!empty($name)) {
                    $facilityRows[] = [
                        'room_id'       => $id,
                        'facility_name' => $name,
                        'quantity'      => isset($fac['quantity']) ? max(1, (int) $fac['quantity']) : 1,
                        'created_at'    => date('Y-m-d H:i:s'),
                    ];
                }
            }

            if (!empty($facilityRows)) {
                $this->db->table('room_facilities')->insertBatch($facilityRows);
            }
        }

        $this->db->transComplete();

        return (bool) $this->db->transStatus();
    }

    /**
     * Toggle status aktif ruangan (true <-> false)
     *
     * @param int $id
     * @return bool
     */
    public function toggleStatus(int $id): bool
    {
        $room = $this->find($id);
        if (!$room) {
            return false;
        }

        $currentActive = ($room['is_active'] === true || $room['is_active'] === 't' || $room['is_active'] === 'true' || $room['is_active'] == 1);
        $newStatus     = !$currentActive;

        return (bool) $this->update($id, ['is_active' => $newStatus]);
    }

    /**
     * Cek apakah kode ruangan sudah digunakan
     *
     * @param string $code
     * @param int|null $excludeId ID ruangan yang dikecualikan (misal saat edit)
     * @return bool
     */
    public function isCodeExists(string $code, ?int $excludeId = null): bool
    {
        $builder = $this->where('code', strtoupper(trim($code)));
        if (!empty($excludeId)) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }
}
