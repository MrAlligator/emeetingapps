<?php

declare(strict_types=1);

use App\Filters\AuthFilter;
use App\Models\BookingModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\NotificationService;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Seluruh model di-mock: test ini tidak membaca atau menulis database.
 *
 * @internal
 */
final class AuthAndMinutesTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        cache()->save('app_translations_id', [], 300);
        $this->mockSession();
    }

    private function minutesService(int $expectedWrites): BookingService
    {
        $bookings = $this->createMock(BookingModel::class);
        $bookings->method('getBookingById')->willReturn([
            'id'           => 5,
            'user_id'      => '10',
            'title'        => 'Rapat',
            'status'       => 'completed',
            'meeting_date' => '2020-01-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'participants' => [['user_id' => '11']],
        ]);
        $bookings->expects($this->exactly($expectedWrites))->method('submitNotulensi')->willReturn(true);

        $service = new BookingService();
        $this->setPrivateProperty($service, 'bookingModel', $bookings);
        $this->setPrivateProperty($service, 'notificationService', $this->createMock(NotificationService::class));

        return $service;
    }

    public function testParticipantCannotSubmitMinutes(): void
    {
        $this->assertFalse($this->minutesService(0)->submitNotulensi(5, 'isi notulensi', 11)['success']);
    }

    public function testHostAndAdminCanSubmitMinutes(): void
    {
        $service = $this->minutesService(2);

        $this->assertTrue($service->submitNotulensi(5, 'isi notulensi', 10)['success']);
        $this->assertTrue($service->submitNotulensi(5, 'isi notulensi', 99, true)['success']);
    }

    private function runAuthFilter(?string $storedFingerprint, bool $isActive = true)
    {
        $users = $this->createMock(UserModel::class);
        $users->method('getUserDetailById')->willReturn(array_fill_keys([
            'employee_id', 'full_name', 'email', 'username', 'role', 'phone', 'avatar', 'department_id',
            'department_name', 'position_id', 'position_name', 'branch_id', 'branch_name',
        ], null) + ['id' => 10, 'is_active' => $isActive]);
        $users->method('passwordFingerprint')->willReturn('current');
        Factories::injectMock('models', UserModel::class, $users);

        session()->set(['isLoggedIn' => true, 'user_id' => 10]);
        if ($storedFingerprint !== null) {
            session()->set('password_fp', $storedFingerprint);
        }

        return (new AuthFilter())->before(service('request'));
    }

    public function testSessionSurvivesWhilePasswordIsUnchanged(): void
    {
        $this->assertNull($this->runAuthFilter('current'));
        $this->assertTrue(session('isLoggedIn'));
    }

    public function testSessionWithoutFingerprintAdoptsCurrentOne(): void
    {
        $this->assertNull($this->runAuthFilter(null));
        $this->assertSame('current', session('password_fp'));
    }

    public function testSessionEndsAfterPasswordChange(): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $this->runAuthFilter('old'));
        $this->assertNull(session('isLoggedIn'));
    }

    public function testSessionEndsWhenUserIsDeactivated(): void
    {
        $this->assertInstanceOf(RedirectResponse::class, $this->runAuthFilter('current', false));
        $this->assertNull(session('isLoggedIn'));
    }
}
