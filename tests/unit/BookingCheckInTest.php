<?php

declare(strict_types=1);

use App\Models\BookingModel;
use App\Models\RoomModel;
use App\Services\BookingService;
use App\Services\NotificationService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Aturan check-in dan pelepasan otomatis, dijalankan pada SQLite in-memory (grup 'tests').
 *
 * @internal
 */
final class BookingCheckInTest extends CIUnitTestCase
{
    private const DAY = '2099-01-05';

    private BookingModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        cache()->save('app_translations_id', [], 300);

        $db    = Database::connect();
        $forge = Database::forge();
        $text  = ['type' => 'TEXT', 'null' => true];
        $id    = ['type' => 'INTEGER', 'auto_increment' => true];

        $forge->dropTable('bookings', true);
        $forge->dropTable('system_settings', true);
        $forge->addField(['id' => $id] + array_fill_keys([
            'booking_code', 'room_id', 'user_id', 'title', 'meeting_date', 'start_time', 'end_time', 'status', 'cancelled_at',
            'cancel_reason', 'checked_in_at', 'checked_in_by', 'created_at', 'updated_at',
        ], $text))->addKey('id', true)->createTable('bookings');
        $forge->addField(['id' => $id, 'setting_key' => $text, 'setting_value' => $text, 'updated_at' => $text])
            ->addKey('id', true)->createTable('system_settings');

        $this->model = new BookingModel($db);
    }

    private function meeting(string $start, string $end, string $status = 'confirmed'): int
    {
        return (int) $this->model->insert([
            'booking_code' => 'X', 'room_id' => 1, 'user_id' => 10, 'title' => 'Rapat', 'meeting_date' => self::DAY,
            'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
    }

    private function release(string $time, string $enabledSince = '2099-01-01 00:00:00'): array
    {
        return $this->model->releaseNoShows(15, $enabledSince, strtotime(self::DAY . ' ' . $time));
    }

    public function testNoShowIsReleasedOnlyAfterTheDeadline(): void
    {
        $id = $this->meeting('09:00:00', '10:00:00');

        $this->assertSame([], $this->release('09:14:59'));
        $this->assertSame([$id], $this->release('09:15:00'));
        $this->assertSame('cancelled', $this->model->find($id)['status']);
        $this->assertSame([], $this->release('09:16:00'), 'tidak dilepas dua kali');
    }

    public function testCheckedInEndedAndClosedMeetingsAreLeftAlone(): void
    {
        $checkedIn = $this->meeting('09:00:00', '10:00:00');
        $this->assertTrue($this->model->checkIn($checkedIn, 11));
        $this->assertFalse($this->model->checkIn($checkedIn, 12), 'check-in kedua tidak menimpa');
        $this->meeting('08:00:00', '09:20:00');
        $this->meeting('09:00:00', '10:00:00', 'completed');

        $this->assertSame([], $this->release('09:20:00'));
        $this->assertSame(11, (int) $this->model->find($checkedIn)['checked_in_by']);
    }

    public function testReleasedMeetingCannotBeCheckedIn(): void
    {
        $id = $this->meeting('09:00:00', '10:00:00');
        $this->release('09:15:00');

        $this->assertFalse($this->model->checkIn($id, 10));
    }

    public function testMeetingRunningWhenFeatureWasEnabledIsNotReleased(): void
    {
        $this->meeting('09:00:00', '12:00:00');
        $later = $this->meeting('10:00:00', '12:00:00');

        $this->assertSame([$later], $this->release('10:30:00', self::DAY . ' 09:30:00'));
        $this->assertSame([], $this->release('10:30:00', '2099-01-06 08:00:00'));
    }

    public function testNothingIsReleasedJustAfterMidnight(): void
    {
        $this->meeting('00:00:00', '01:00:00');

        $this->assertSame([], $this->release('00:05:00'));
    }

    public function testCheckInWindowAndDeadline(): void
    {
        $booking = ['status' => 'confirmed', 'meeting_date' => self::DAY, 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'checked_in_at' => null];
        $service = new BookingService();
        $at      = static fn (string $time, array $change = [], bool $allowed = true, int $grace = 15): array
            => $service->checkInStatus($change + $booking, $allowed, $grace, strtotime(self::DAY . ' ' . $time));

        $this->assertFalse($at('08:49:59')['can_check_in']);
        $this->assertSame(['can_check_in' => true, 'check_in_until' => '09:15'], $at('08:50:00'));
        $this->assertSame(['can_check_in' => true, 'check_in_until' => null], $at('09:30:00'));
        $this->assertSame(['can_check_in' => true, 'check_in_until' => null], $at('09:00:00', ['end_time' => '09:15:00']));
        $this->assertFalse($at('10:00:00')['can_check_in']);
        $this->assertFalse($at('09:00:00', [], false)['can_check_in']);
        $this->assertFalse($at('09:00:00', [], true, 0)['can_check_in']);
        $this->assertFalse($at('09:00:00', ['checked_in_at' => self::DAY . ' 08:55:00'])['can_check_in']);
        $this->assertFalse($at('09:00:00', ['status' => 'cancelled'])['can_check_in']);
    }

    public function testOnlyPeopleInTheMeetingOrAdminPassTheAccessCheck(): void
    {
        $model = $this->createMock(BookingModel::class);
        $model->method('getBookingById')->willReturn([
            'user_id' => 10, 'participants' => [['user_id' => 11]], 'status' => 'confirmed', 'checked_in_at' => null,
            'meeting_date' => self::DAY, 'start_time' => '09:00:00', 'end_time' => '10:00:00',
        ]);
        $model->expects($this->never())->method('checkIn');
        $service = new BookingService();
        $this->setPrivateProperty($service, 'bookingModel', $model);
        $denied = 'Hanya penyelenggara atau peserta rapat yang dapat check-in.';

        $this->assertSame($denied, $service->checkIn(1, 99)['message']);
        foreach ([[10, false], [11, false], [99, true]] as [$user, $admin]) {
            $this->assertNotSame($denied, $service->checkIn(1, $user, $admin)['message']);
        }
    }

    public function testOnlyANewStartClearsCheckIn(): void
    {
        $day     = date('Y-m-d', strtotime('+2 days'));
        $booking = [
            'user_id' => 10, 'room_id' => 1, 'status' => 'confirmed', 'meeting_date' => $day,
            'start_time' => '09:00:00', 'end_time' => '10:00:00', 'participants' => [],
        ];
        $payloads = [];
        $model    = $this->createMock(BookingModel::class);
        $model->method('getBookingById')->willReturn($booking);
        $model->method('updateBooking')->willReturnCallback(function (int $id, array $payload) use (&$payloads): array {
            $payloads[] = $payload;

            return ['success' => false];
        });
        $rooms = $this->createMock(RoomModel::class);
        $rooms->method('find')->willReturn(['id' => 1, 'is_active' => 1]);
        $service = new BookingService();
        $this->setPrivateProperty($service, 'bookingModel', $model);
        $this->setPrivateProperty($service, 'roomModel', $rooms);
        $this->setPrivateProperty($service, 'notificationService', $this->createMock(NotificationService::class));

        $form = ['room_id' => 1, 'title' => 'Rapat', 'meeting_date' => $day, 'start_time' => '09:00', 'end_time' => '10:30'];
        $service->updateBooking(1, 10, $form);
        foreach ([['room_id' => 2], ['start_time' => '09:30'], ['meeting_date' => date('Y-m-d', strtotime('+3 days'))]] as $change) {
            $service->updateBooking(1, 10, $change + $form);
        }

        $this->assertCount(4, $payloads);
        $this->assertArrayNotHasKey('checked_in_at', $payloads[0], 'memperpanjang rapat tidak menghapus check-in');
        $this->assertArrayNotHasKey('checked_in_at', $payloads[1], 'pindah ruangan tidak menghapus check-in');
        foreach (array_slice($payloads, 2) as $payload) {
            $this->assertArrayHasKey('checked_in_at', $payload);
            $this->assertNull($payload['checked_in_at']);
        }
    }
}
