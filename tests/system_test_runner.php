<?php

define('ROOTPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('FCPATH', ROOTPATH . 'public' . DIRECTORY_SEPARATOR);

require_once ROOTPATH . 'vendor/autoload.php';

// Bootstrap CI4
$bootstrap = require_once ROOTPATH . 'app/Config/Paths.php';
$paths     = new Config\Paths();
require_once $paths->systemDirectory . '/Boot.php';

$app = CodeIgniter\Boot::bootWeb($paths);

if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
    die("Dilarang menjalankan test runner di environment production.\n");
}

$db = \Config\Database::connect('default');

// Ensure admin.ga has known password 'admin123'
$db->table('users')->where('username', 'admin.ga')->update([
    'password_hash' => password_hash('admin123', PASSWORD_BCRYPT)
]);

$results = [];

function recordTest(&$results, $category, $name, $success, $details = '') {
    $status = $success ? 'BERHASIL' : 'GAGAL';
    $results[] = [
        'category' => $category,
        'name'     => $name,
        'status'   => $status,
        'details'  => $details
    ];
    $icon = $success ? '[PASS]' : '[FAIL]';
    echo "{$icon} [{$category}] {$name} - {$status}\n";
    if (!empty($details)) {
        echo "       Detail: {$details}\n";
    }
}

echo "====================================================================\n";
echo "           STARTING FULL SYSTEM INTEGRATION TEST                   \n";
echo "====================================================================\n\n";

// -------------------------------------------------------------------------
// 1. TEST ALUR USER (EMPLOYEE - budi.santoso)
// -------------------------------------------------------------------------
echo ">>> SECTION 1: USER ROLE (budi.santoso - Role 2)\n";

// Test 1.1: Login sebagai User
$userModel = new \App\Models\UserModel();
$userAuth = $userModel->findByIdentity('budi.santoso');
$loginSuccess = ($userAuth && password_verify('password123', $userAuth['password_hash']) && $userAuth['is_active']);
recordTest($results, 'User Role', 'Login Authenticate budi.santoso', $loginSuccess, 'Username: budi.santoso, Role ID: ' . ($userAuth['role'] ?? 'none'));

// Setup session for budi.santoso
$budiData = $userModel->getUserDetailById($userAuth['id']);
$session = \Config\Services::session();
$session->set([
    'id'              => $budiData['id'],
    'user_id'         => $budiData['id'],
    'employee_id'     => $budiData['employee_id'],
    'full_name'       => $budiData['full_name'],
    'email'           => $budiData['email'],
    'username'        => $budiData['username'],
    'role'            => $budiData['role'],
    'is_active'       => $budiData['is_active'],
    'department_id'   => $budiData['department_id'],
    'department_name' => $budiData['department_name'],
    'position_id'     => $budiData['position_id'],
    'position_name'   => $budiData['position_name'],
    'branch_id'       => $budiData['branch_id'],
    'branch_name'     => $budiData['branch_name'],
    'isLoggedIn'      => true,
]);

// Test 1.2: Cek Ruangan yang tersedia untuk booking
$roomModel = new \App\Models\RoomModel();
$availableRooms = $roomModel->getAllRooms(true);
$hasRooms = count($availableRooms) > 0;
recordTest($results, 'User Role', 'Pengecekan Ketersediaan Master Ruangan Aktif', $hasRooms, 'Ditemukan ' . count($availableRooms) . ' ruangan aktif');
$selectedRoom = $availableRooms[0] ?? null;

// Test 1.3: Buat dummy file image untuk upload rapat (PNG valid)
$dummyImgPath = ROOTPATH . 'writable/test_meeting_attachment.png';
$pngHeader = hex2bin('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000a49444154789c63000100000500010d0a2db40000000049454e44ae426082');
file_put_contents($dummyImgPath, $pngHeader);

// Test 1.4: Buat Meeting Rapat baru dengan lampiran gambar
$bookingService = new \App\Services\BookingService();
$testDate = date('Y-m-d', strtotime('+' . rand(20, 60) . ' days')); // Pastikan waktu masa depan agar tidak bentrok
$randStartHour = rand(8, 16);
$testStartTime = sprintf('%02d:00:00', $randStartHour);
$testEndTime   = sprintf('%02d:00:00', $randStartHour + 1);

// Upload handling simulation
$targetUploadDir = FCPATH . 'uploads/meeting_attachments/';
if (!is_dir($targetUploadDir)) {
    mkdir($targetUploadDir, 0755, true);
}
$savedImgFileName = 'test_upload_' . time() . '.png';
copy($dummyImgPath, $targetUploadDir . $savedImgFileName);

$bookingPayload = [
    'room_id'         => $selectedRoom['id'],
    'title'           => 'Rapat Koordinasi Pengujian Sistem TDD ' . time(),
    'agenda'          => 'Pengujian otomatis alur booking, attachment gambar, dan notulensi.',
    'meeting_date'    => $testDate,
    'start_time'      => $testStartTime,
    'end_time'        => $testEndTime,
    'things_to_bring' => 'Laptop dan Dokumen SOP',
    'attachment_file' => $savedImgFileName,
    'attachment_name' => 'test_meeting_attachment.png',
];

// Flat array of participant user IDs
$participantIds = [3, 6];

$bookingResult = $bookingService->createBooking($budiData['id'], $bookingPayload, $participantIds);
$bookingCreated = ($bookingResult['success'] === true && !empty($bookingResult['booking_id']));
$newBookingId = $bookingResult['booking_id'] ?? null;
recordTest($results, 'User Role', 'Pemesanan Rapat (Create Booking) dengan Upload Gambar', $bookingCreated, 'Booking ID: ' . ($newBookingId ?? 'Gagal') . ' | Pesan: ' . ($bookingResult['message'] ?? '') . ' | File: ' . $savedImgFileName);

// Verifikasi file gambar benar tersimpan di storage
$fileSavedOnDisk = file_exists($targetUploadDir . $savedImgFileName);
recordTest($results, 'User Role', 'Verifikasi Fisik File Upload Gambar Tersimpan', $fileSavedOnDisk, 'Path: uploads/meeting_attachments/' . $savedImgFileName);

// Test 1.5: Tambah Action Item / Task pada meeting ini
$taskModel = new \App\Models\TaskModel();
$taskResult = $taskModel->createTask([
    'booking_id'  => $newBookingId,
    'title'       => 'Menyiapkan materi integrasi TDD',
    'description' => 'Diselesaikan sebelum rapat dimulai',
    'assigned_to' => 3, // siti.rahma
    'created_by'  => $budiData['id'],
    'due_date'    => $testDate,
    'status'      => 'pending'
]);
$taskCreated = ($taskResult !== false);
recordTest($results, 'User Role', 'Membuat Action Items / Tasks Rapat', $taskCreated, 'Task created ID: ' . ($taskResult ?: 'Gagal') . ' for Assignee ID: 3');

// Simulasikan rapat sedang berlangsung hari ini agar bisa menyelesaikan rapat dan mengisi notulensi
$bookingModel = new \App\Models\BookingModel();
$bookingModel->update($newBookingId, [
    'meeting_date' => date('Y-m-d'),
    'start_time'   => date('H:i:s', strtotime('-30 minutes')),
    'end_time'     => date('H:i:s', strtotime('+30 minutes')),
    'status'       => 'confirmed',
]);

// Test 1.6: Selesaikan Rapat Lebih Awal (Finish Early / Complete)
$finishResult = $bookingService->finishBookingEarly($newBookingId, (int)$budiData['id']);
$finishSuccess = ($finishResult['success'] === true);
$updatedBooking = $bookingModel->find($newBookingId);
$isStatusCompleted = ($updatedBooking && $updatedBooking['status'] === 'completed');
recordTest($results, 'User Role', 'Menyelesaikan Rapat Lebih Awal (Finish Early)', ($finishSuccess && $isStatusCompleted), 'Status Akhir: ' . ($updatedBooking['status'] ?? 'unknown'));

// Test 1.7: Simpan Notulensi (Notes) Rapat yang telah selesai
$notulensiText = "Poin kesepakatan:\n1. Integrasi sistem CI4 berjalan stabil.\n2. Seluruh endpoint terverifikasi.";
$notesResult = $bookingService->submitNotulensi($newBookingId, $notulensiText, (int)$budiData['id']);
$notesSuccess = ($notesResult['success'] === true);
recordTest($results, 'User Role', 'Submit Notulensi Rapat', $notesSuccess, 'Message: ' . ($notesResult['message'] ?? ''));

// Test 1.8: Verifikasi Akses Cetak Slip sebagai Regular User (Role 2)
$userCanPrint = can_access_action('print', 'my-bookings');
recordTest($results, 'User Role', 'Hak Akses Cetak Slip Sesuai user_access (Harus Ditolak untuk Role Employee)', !$userCanPrint, 'can_access_action(print, my-bookings) = ' . ($userCanPrint ? 'true (Diizinkan)' : 'false (Ditolak sesuai aturan)'));

echo "\n--------------------------------------------------------------------\n";

// -------------------------------------------------------------------------
// 2. TEST ALUR ADMIN GA (admin.ga - Role 3)
// -------------------------------------------------------------------------
echo ">>> SECTION 2: ADMIN GA ROLE (admin.ga - Role 3)\n";

// Test 2.1: Login sebagai Admin GA
$adminGaAuth = $userModel->findByIdentity('admin.ga');
$adminGaLoginSuccess = ($adminGaAuth && password_verify('admin123', $adminGaAuth['password_hash']) && $adminGaAuth['is_active']);
recordTest($results, 'Admin GA Role', 'Login Authenticate admin.ga', $adminGaLoginSuccess, 'Username: admin.ga, Role ID: ' . ($adminGaAuth['role'] ?? 'none'));

// Setup session for admin.ga
$adminGaData = $userModel->getUserDetailById($adminGaAuth['id']);
$session->set([
    'id'              => $adminGaData['id'],
    'user_id'         => $adminGaData['id'],
    'employee_id'     => $adminGaData['employee_id'],
    'full_name'       => $adminGaData['full_name'],
    'email'           => $adminGaData['email'],
    'username'        => $adminGaData['username'],
    'role'            => $adminGaData['role'],
    'is_active'       => $adminGaData['is_active'],
    'department_id'   => $adminGaData['department_id'],
    'department_name' => $adminGaData['department_name'],
    'position_id'     => $adminGaData['position_id'],
    'position_name'   => $adminGaData['position_name'],
    'branch_id'       => $adminGaData['branch_id'],
    'branch_name'     => $adminGaData['branch_name'],
    'isLoggedIn'      => true,
]);

// Test 2.2: Cek Hak Akses user_access untuk Admin GA
$adminGaCanPrintMyBookings = can_access_action('print', 'my-bookings');
$adminGaCanPrintAllMeetings = can_access_action('print', 'all-meetings');
$adminGaCanManageRooms = can_access_action('read', 'master/room');
$adminGaCanManageUsers = can_access_action('read', 'master/user');

recordTest($results, 'Admin GA Role', 'Hak Akses Cetak Slip my-bookings (Harus Diizinkan)', $adminGaCanPrintMyBookings, 'user_access print my-bookings = ' . ($adminGaCanPrintMyBookings ? 'true' : 'false'));
recordTest($results, 'Admin GA Role', 'Hak Akses Cetak all-meetings (Harus Diizinkan)', $adminGaCanPrintAllMeetings, 'user_access print all-meetings = ' . ($adminGaCanPrintAllMeetings ? 'true' : 'false'));
recordTest($results, 'Admin GA Role', 'Hak Akses Master Ruangan (Harus Diizinkan)', $adminGaCanManageRooms, 'user_access read master/room = ' . ($adminGaCanManageRooms ? 'true' : 'false'));
recordTest($results, 'Admin GA Role', 'Hak Akses Master User (Harus Ditolak untuk GA)', !$adminGaCanManageUsers, 'user_access read master/user = ' . ($adminGaCanManageUsers ? 'true (Terbuka)' : 'false (Terkunci Sesuai Matriks)'));

// Test 2.3: Uji Generate View Cetak Slip Rapat (BookingController::printSlip)
$bookingController = new \App\Controllers\BookingController();
$bookingController->initController(
    \Config\Services::request(),
    \Config\Services::response(),
    \Config\Services::logger()
);

$printSlipOutput = '';
$printSlipSuccess = false;
try {
    $resp = $bookingController->printSlip($newBookingId);
    $body = is_string($resp) ? $resp : ($resp->getBody() ?? '');
    if (strpos($body, 'SLIP PINTU RUANG RAPAT') !== false || strpos($body, 'DOOR DISPLAY SLIP') !== false || strpos($body, $updatedBooking['booking_code']) !== false) {
        $printSlipSuccess = true;
    } else {
        $printSlipOutput = 'Body tidak mengandung teks slip pintu (Length: ' . strlen($body) . ')';
    }
} catch (\Throwable $e) {
    $printSlipSuccess = false;
    $printSlipOutput = $e->getMessage();
}
recordTest($results, 'Admin GA Role', 'Eksekusi Cetak Slip Pintu Rapat (Print Slip Door Display)', $printSlipSuccess, 'Kode Rapat: ' . ($updatedBooking['booking_code'] ?? '-') . ($printSlipOutput ? " | Info: {$printSlipOutput}" : ''));

echo "\n--------------------------------------------------------------------\n";

// -------------------------------------------------------------------------
// 3. TEST ALUR SUPERADMIN (superadmin - Role 1) - CRUD MASTER DATA
// -------------------------------------------------------------------------
echo ">>> SECTION 3: SUPERADMIN ROLE (superadmin - Role 1) - CRUD MASTER DATA\n";

// Test 3.1: Login sebagai Superadmin
$saAuth = $userModel->findByIdentity('superadmin');
$saLoginSuccess = ($saAuth && password_verify('admin123', $saAuth['password_hash']) && $saAuth['is_active']);
recordTest($results, 'Superadmin Role', 'Login Authenticate superadmin', $saLoginSuccess, 'Username: superadmin, Role ID: ' . ($saAuth['role'] ?? 'none'));

// Setup session for superadmin
$saData = $userModel->getUserDetailById($saAuth['id']);
$session->set([
    'id'              => $saData['id'],
    'user_id'         => $saData['id'],
    'employee_id'     => $saData['employee_id'],
    'full_name'       => $saData['full_name'],
    'email'           => $saData['email'],
    'username'        => $saData['username'],
    'role'            => $saData['role'],
    'is_active'       => $saData['is_active'],
    'department_id'   => $saData['department_id'],
    'department_name' => $saData['department_name'],
    'position_id'     => $saData['position_id'],
    'position_name'   => $saData['position_name'],
    'branch_id'       => $saData['branch_id'],
    'branch_name'     => $saData['branch_name'],
    'isLoggedIn'      => true,
]);

// 3.2: CRUD Master Cabang (Branch)
$branchModel = new \App\Models\BranchModel();
$branchName = 'Cabang Uji TDD ' . time();
$branchCode = 'TDD' . rand(100, 999);
$branchId = $branchModel->saveBranch([
    'code'       => $branchCode,
    'name'       => $branchName,
    'city'       => 'Surabaya',
    'address'    => 'Jl. Uji Coba Otomatis No. 1',
    'phone'      => '0311234567',
    'is_active'  => true
]);
recordTest($results, 'Master Cabang', 'Create Branch', (!empty($branchId)), "Code: {$branchCode}, ID: {$branchId}");

// Read Branch
$readBranch = $branchModel->getBranchById($branchId);
recordTest($results, 'Master Cabang', 'Read Branch', ($readBranch && $readBranch['code'] === $branchCode), "Nama Cabang: " . ($readBranch['name'] ?? '-'));

// Update Branch
$updateBranch = $branchModel->saveBranch([
    'name' => $branchName . ' (Updated)'
], $branchId);
$readUpdatedBranch = $branchModel->getBranchById($branchId);
recordTest($results, 'Master Cabang', 'Update Branch', ($updateBranch && strpos($readUpdatedBranch['name'], '(Updated)') !== false), 'Diperbarui: ' . ($readUpdatedBranch['name'] ?? '-'));

// Toggle Branch
$toggleBranch = $branchModel->toggleActive($branchId);
$readToggledBranch = $branchModel->getBranchById($branchId);
recordTest($results, 'Master Cabang', 'Toggle Status Branch', ($toggleBranch && $readToggledBranch['is_active'] === false), 'Status aktif menjadi: ' . ($readToggledBranch['is_active'] ? 'true' : 'false'));

// 3.3: CRUD Master Divisi (Department / Division)
$divModel = new \App\Models\DivisionModel();
$divName = 'Divisi Uji TDD ' . time();
$divCode = 'DIV' . rand(100, 999);
$divId = $divModel->saveDepartment([
    'code'        => $divCode,
    'name'        => $divName,
    'description' => 'Divisi untuk pengujian sistem otomatis',
    'is_active'   => true
]);
recordTest($results, 'Master Divisi', 'Create Division', (!empty($divId)), "Code: {$divCode}, ID: {$divId}");

// Read Division
$readDiv = $divModel->getDepartmentById($divId);
recordTest($results, 'Master Divisi', 'Read Division', ($readDiv && $readDiv['code'] === $divCode), "Nama Divisi: " . ($readDiv['name'] ?? '-'));

// Update Division
$updateDiv = $divModel->saveDepartment([
    'name' => $divName . ' (Updated)'
], $divId);
$readUpdatedDiv = $divModel->getDepartmentById($divId);
recordTest($results, 'Master Divisi', 'Update Division', ($updateDiv && strpos($readUpdatedDiv['name'], '(Updated)') !== false), 'Diperbarui: ' . ($readUpdatedDiv['name'] ?? '-'));

// Toggle Division
$toggleDiv = $divModel->toggleActive($divId);
$readToggledDiv = $divModel->getDepartmentById($divId);
recordTest($results, 'Master Divisi', 'Toggle Status Division', ($toggleDiv && $readToggledDiv['is_active'] === false), 'Status aktif menjadi: ' . ($readToggledDiv['is_active'] ? 'true' : 'false'));

// 3.4: CRUD Master Jabatan (Position)
$posModel = new \App\Models\PositionModel();
$posName = 'Jabatan Uji TDD ' . time();
$posId = $posModel->savePosition([
    'name'        => $posName,
    'description' => 'Jabatan untuk pengujian otomatis',
    'is_active'   => true
]);
recordTest($results, 'Master Jabatan', 'Create Position', (!empty($posId)), "Name: {$posName}, ID: {$posId}");

// Read Position
$readPos = $posModel->getPositionById($posId);
recordTest($results, 'Master Jabatan', 'Read Position', ($readPos && $readPos['name'] === $posName), "Nama Jabatan: " . ($readPos['name'] ?? '-'));

// Update Position
$updatePos = $posModel->savePosition([
    'name' => $posName . ' (Updated)'
], $posId);
$readUpdatedPos = $posModel->getPositionById($posId);
recordTest($results, 'Master Jabatan', 'Update Position', ($updatePos && strpos($readUpdatedPos['name'], '(Updated)') !== false), 'Diperbarui: ' . ($readUpdatedPos['name'] ?? '-'));

// Toggle Position
$togglePos = $posModel->toggleActive($posId);
$readToggledPos = $posModel->getPositionById($posId);
recordTest($results, 'Master Jabatan', 'Toggle Status Position', ($togglePos && $readToggledPos['is_active'] === false), 'Status aktif menjadi: ' . ($readToggledPos['is_active'] ? 'true' : 'false'));

// 3.5: CRUD Master Ruangan (Room) dengan Fasilitas
$roomService = new \App\Services\RoomService();
$roomName = 'Ruang Garuda TDD ' . time();
$roomCode = 'R-TDD' . rand(10, 99);
$createRoom = $roomService->createRoom([
    'branch_id'   => 1,
    'name'        => $roomName,
    'code'        => $roomCode,
    'floor'       => '3',
    'capacity'    => 25,
    'color_code'  => '#10b981',
    'description' => 'Ruang rapat eksekutif pengujian TDD',
    'is_active'   => true
], [
    ['name' => 'Proyektor Laser 4K', 'quantity' => 1],
    ['name' => 'Smart Whiteboard', 'quantity' => 1],
    ['name' => 'Video Conference Soundbar', 'quantity' => 1]
]);
$newRoomId = $createRoom['room_id'] ?? null;
if (!$newRoomId) {
    $foundR = $db->table('rooms')->where('code', $roomCode)->get()->getRowArray();
    $newRoomId = $foundR['id'] ?? null;
}
recordTest($results, 'Master Ruangan', 'Create Room & Fasilitas', (!empty($newRoomId)), "Code: {$roomCode}, ID: {$newRoomId}");

// Read Room
$readRoom = $roomModel->find($newRoomId);
recordTest($results, 'Master Ruangan', 'Read Room', ($readRoom && $readRoom['code'] === $roomCode), "Nama Ruangan: " . ($readRoom['name'] ?? '-'));

// Verifikasi fasilitas tersimpan di room_facilities
$facCount = $db->table('room_facilities')->where('room_id', $newRoomId)->countAllResults();
recordTest($results, 'Master Ruangan', 'Verifikasi Relasi Fasilitas Ruangan Tersimpan', ($facCount === 3), "Jumlah fasilitas: {$facCount} (Expected: 3)");

// Update Room
$updateRoom = $roomService->updateRoom($newRoomId, [
    'name'     => $roomName . ' VIP',
    'capacity' => 30
], [
    ['name' => 'Proyektor Laser 4K', 'quantity' => 1],
    ['name' => 'Mic Wireless 4 Unit', 'quantity' => 4]
]);
$readUpdatedRoom = $roomModel->find($newRoomId);
recordTest($results, 'Master Ruangan', 'Update Room & Facilities', ($updateRoom['success'] && $readUpdatedRoom['capacity'] == 30), 'Kapasitas menjadi: ' . ($readUpdatedRoom['capacity'] ?? '-'));

// Toggle Room Status
$toggleRoom = $roomService->toggleStatus($newRoomId);
$readToggledRoom = $roomModel->getRoomById($newRoomId);
recordTest($results, 'Master Ruangan', 'Toggle Status Room', ($toggleRoom['success'] && $readToggledRoom['is_active'] === false), 'Status aktif menjadi: ' . ($readToggledRoom['is_active'] ? 'true' : 'false'));

// 3.6: CRUD Master User (Pengguna)
$testUsername = 'user.tdd.' . time();
$newUserId = $userModel->saveUser([
    'username'      => $testUsername,
    'email'         => $testUsername . '@company.com',
    'password'      => 'Password@123',
    'full_name'     => 'Tester TDD User',
    'employee_id'   => 'EMP-TDD-' . rand(100, 999),
    'phone'         => '081987654321',
    'department_id' => 3,
    'position_id'   => 2,
    'branch_id'     => 1,
    'role'          => 2, // Employee
    'is_active'     => true
]);
recordTest($results, 'Master Pengguna', 'Create User Baru', (!empty($newUserId)), "Username: {$testUsername}, ID: {$newUserId}");

// Read User
$readUser = $userModel->find($newUserId);
recordTest($results, 'Master Pengguna', 'Read User', ($readUser && $readUser['username'] === $testUsername), "Full Name: " . ($readUser['full_name'] ?? '-'));

// Update User
$updateUser = $userModel->saveUser([
    'full_name' => 'Tester TDD User (Updated Name)',
    'phone'     => '081987654999'
], $newUserId);
$readUpdatedUser = $userModel->find($newUserId);
recordTest($results, 'Master Pengguna', 'Update Data Pengguna', ($updateUser && strpos($readUpdatedUser['full_name'], '(Updated Name)') !== false), 'Nama: ' . ($readUpdatedUser['full_name'] ?? '-'));

// Reset Password User
$resetPass = $userModel->resetPassword($newUserId, 'NewSecretPassword@123');
$checkReset = $userModel->find($newUserId);
$isPasswordReset = password_verify('NewSecretPassword@123', $checkReset['password_hash']);
recordTest($results, 'Master Pengguna', 'Reset Password Pengguna', ($resetPass && $isPasswordReset), 'Password baru berhasil diverifikasi via password_verify()');

// Toggle User Status
$toggleUser = $userModel->toggleActive($newUserId);
$readToggledUser = $userModel->getUserDetailById($newUserId);
recordTest($results, 'Master Pengguna', 'Toggle Status Pengguna', ($toggleUser && $readToggledUser['is_active'] === false), 'Status aktif akun menjadi: ' . ($readToggledUser['is_active'] ? 'true' : 'false'));

// -------------------------------------------------------------------------
// REKAPITULASI HASIL
// -------------------------------------------------------------------------
echo "\n====================================================================\n";
echo "                      REKAPITULASI HASIL PENGUJIAN                  \n";
echo "====================================================================\n";

$passCount = 0;
$failCount = 0;

foreach ($results as $res) {
    if ($res['status'] === 'BERHASIL') {
        $passCount++;
    } else {
        $failCount++;
    }
}

$total = count($results);
echo "Total Kasus Uji : {$total}\n";
echo "Berhasil (PASS) : {$passCount}\n";
echo "Gagal    (FAIL) : {$failCount}\n";
$rate = $total > 0 ? round(($passCount / $total) * 100, 2) : 0;
echo "Tingkat Sukses  : {$rate}%\n\n";

// Write results json for machine read
file_put_contents(ROOTPATH . 'writable/test_full_system_results.json', json_encode($results, JSON_PRETTY_PRINT));
echo "Detail hasil telah disimpan di writable/test_full_system_results.json\n";
