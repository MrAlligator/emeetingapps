<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// --- RUTE PUBLIK (Bisa diakses tanpa login) ---
$routes->set404Override('App\Controllers\ErrorController::show404');

$routes->get('/', 'AuthenticateController::index');
$routes->post('login/process', 'AuthenticateController::processLogin');
$routes->get('logout', 'AuthenticateController::logout');
$routes->get('system/lang/(:segment)', 'SystemController::execLanguange/$1');

// Kiosk Display Ruangan (Bisa dibuka di Tablet / TV Android depan pintu tanpa session login)
$routes->get('display', 'DisplayController::index');
$routes->get('display/room/(:num)', 'DisplayController::room/$1');
$routes->get('display/room/(:num)/status', 'DisplayController::roomStatus/$1');

// --- RUTE TERKUNCI (Wajib Login) ---
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('dashboard/events', 'DashboardController::events');

    // Endpoint AJAX Dashboard lainnya
    $routes->post('dashboard/check_slot', 'DashboardController::checkSlot');
    $routes->post('dashboard/book', 'DashboardController::book');
    $routes->post('dashboard/update-booking', 'DashboardController::updateBooking');
    $routes->get('dashboard/detail/(:num)', 'DashboardController::detail/$1');
    $routes->post('dashboard/submit-notulensi', 'DashboardController::submitNotulensi');
    $routes->post('dashboard/finish-early', 'DashboardController::finishEarly');
    $routes->get('dashboard/realtime-status', 'DashboardController::realtimeStatus');

    // Endpoint Tasks / Action Items
    $routes->get('tasks', 'TaskController::index');
    $routes->get('tasks/my-tasks', 'TaskController::getMyTasks');
    $routes->post('tasks/store', 'TaskController::store');
    $routes->post('tasks/update-status', 'TaskController::updateStatus');
    $routes->post('tasks/delete', 'TaskController::delete');
    $routes->post('tasks/delete/(:num)', 'TaskController::delete/$1');
    $routes->get('tasks/by-booking/(:num)', 'TaskController::byBooking/$1');

    // Endpoint Profile
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile/upload-avatar', 'ProfileController::uploadAvatar');
    $routes->post('profile/remove-avatar', 'ProfileController::removeAvatar');
    $routes->post('profile/update-info', 'ProfileController::updateInfo');
    $routes->post('profile/change-password', 'ProfileController::changePassword');

    // Endpoint Inbox & Notifikasi
    $routes->get('inbox', 'NotificationController::index');
    $routes->get('notifications/unread-count', 'NotificationController::unreadCount');
    $routes->get('notifications/latest', 'NotificationController::latest');
    $routes->post('notifications/mark-read/(:num)', 'NotificationController::markRead/$1');
    $routes->post('notifications/mark-all-read', 'NotificationController::markAllRead');
    $routes->post('notifications/delete/(:num)', 'NotificationController::delete/$1');

    // Endpoint Booking User
    $routes->get('my-bookings', 'BookingController::index');
    $routes->get('my-bookings/get_data', 'BookingController::get_data');
    $routes->get('my-bookings/attachment/(:num)', 'BookingController::attachment/$1');
    $routes->get('my-bookings/print/(:num)', 'BookingController::printSlip/$1');
    $routes->post('my-bookings/cancel', 'BookingController::cancel');
    $routes->post('my-bookings/check-in', 'BookingController::checkIn');
    $routes->post('my-bookings/submit-notulensi', 'DashboardController::submitNotulensi');
    $routes->post('my-bookings/finish', 'DashboardController::finishEarly');

    // Endpoint Master Cabang
    $routes->get('master/branch', 'BranchController::index');
    $routes->get('master/branch/get-data', 'BranchController::get_data');
    $routes->post('master/branch/save', 'BranchController::save');
    $routes->post('master/branch/toggle/(:num)', 'BranchController::toggle/$1');

    // Endpoint Master Ruangan
    $routes->get('master/room', 'RoomController::index');
    $routes->get('master/room/get-data', 'RoomController::get_data');
    $routes->post('master/room/save', 'RoomController::save');
    $routes->post('master/room/toggle/(:num)', 'RoomController::toggle/$1');

    // Endpoint Master Divisi
    $routes->get('master/division', 'DivisionController::index');
    $routes->get('master/division/get-data', 'DivisionController::get_data');
    $routes->post('master/division/save', 'DivisionController::save');
    $routes->post('master/division/toggle/(:num)', 'DivisionController::toggle/$1');

    // Endpoint Master User
    $routes->get('master/user', 'UserController::index');
    $routes->get('master/user/get-data', 'UserController::get_data');
    $routes->post('master/user/save', 'UserController::save');
    $routes->post('master/user/toggle/(:num)', 'UserController::toggle/$1');
    $routes->post('master/user/reset-password', 'UserController::reset_password');

    // Alias routes untuk kompatibilitas endpoint /users
    $routes->get('users', 'UserController::index');
    $routes->get('users/get_data', 'UserController::get_data');
    $routes->post('users/save', 'UserController::save');
    $routes->post('users/toggle/(:num)', 'UserController::toggle/$1');
    $routes->post('users/reset_password', 'UserController::reset_password');
    $routes->post('users/reset-password', 'UserController::reset_password');

    // Endpoint Master Jabatan
    $routes->get('master/position', 'PositionController::index');
    $routes->get('master/position/get-data', 'PositionController::get_data');
    $routes->post('master/position/save', 'PositionController::save');
    $routes->post('master/position/toggle/(:num)', 'PositionController::toggle/$1');

    // Endpoint Manajemen Role & Hak Akses (Khusus Superadmin)
    $routes->get('master/access', 'AccessController::index');
    $routes->get('master/access/matrix/(:num)', 'AccessController::matrix/$1');
    $routes->post('master/access/save-matrix', 'AccessController::saveMatrix');
    $routes->post('master/access/save-role', 'AccessController::saveRole');
    $routes->post('master/access/delete-role/(:num)', 'AccessController::deleteRole/$1');

    // Endpoint Semua Rapat (All Meetings)
    $routes->get('all-meetings', 'BookingController::all');
    $routes->get('all-meetings/get_data', 'BookingController::get_all_data');

    // Endpoint Pengaturan Sistem
    $routes->get('system-settings', 'SettingController::index');
    $routes->post('system-settings/save', 'SettingController::save');
});

// ==========================================
// REST API V1 (UNTUK APLIKASI FLUTTER ANDROID)
// ==========================================
$routes->group('api/v1', static function ($routes) {
    // Publik API No Token
    $routes->post('auth/login', 'Api\V1\AuthApiController::login');

    // Secure API Token Required
    $routes->group('', ['filter' => 'api_auth'], static function ($routes) {
        // Auth
        $routes->get('auth/me', 'Api\V1\AuthApiController::me');
        $routes->post('auth/logout', 'Api\V1\AuthApiController::logout');

        // Meetings & Bookings
        $routes->get('meetings/events', 'Api\V1\MeetingApiController::events');
        $routes->get('meetings/today', 'Api\V1\MeetingApiController::today');
        $routes->get('meetings/my-bookings', 'Api\V1\MeetingApiController::myBookings');
        $routes->get('meetings/detail/(:num)', 'Api\V1\MeetingApiController::detail/$1');
        $routes->get('meetings/attachment/(:num)', 'Api\V1\MeetingApiController::attachment/$1');
        $routes->post('meetings/check-slot', 'Api\V1\MeetingApiController::checkSlot');
        $routes->post('meetings/book', 'Api\V1\MeetingApiController::book');
        $routes->post('meetings/check-in', 'Api\V1\MeetingApiController::checkIn');
        $routes->post('meetings/finish-early', 'Api\V1\MeetingApiController::finishEarly');
        $routes->post('meetings/submit-notulensi', 'Api\V1\MeetingApiController::submitNotulensi');

        // Tasks / Action Items
        $routes->get('tasks/my-tasks', 'Api\V1\TaskApiController::myTasks');
        $routes->get('tasks/by-booking/(:num)', 'Api\V1\TaskApiController::byBooking/$1');
        $routes->post('tasks/store', 'Api\V1\TaskApiController::store');
        $routes->post('tasks/update-status', 'Api\V1\TaskApiController::updateStatus');

        // Notifications
        $routes->get('notifications/unread-count', 'Api\V1\NotifApiController::unreadCount');
        $routes->get('notifications/latest', 'Api\V1\NotifApiController::latest');
        $routes->post('notifications/mark-read/(:num)', 'Api\V1\NotifApiController::markRead/$1');
        $routes->post('notifications/mark-all-read', 'Api\V1\NotifApiController::markAllRead');
    });
});
