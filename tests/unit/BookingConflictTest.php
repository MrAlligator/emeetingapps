<?php

declare(strict_types=1);

use App\Models\BookingModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * Aturan bentrok jadwal, dijalankan pada SQLite in-memory (grup 'tests').
 * Kunci sp_getapplock hanya ada di SQL Server, jadi di sini dilewati dan tidak ikut teruji.
 *
 * @internal
 */
final class BookingConflictTest extends CIUnitTestCase
{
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
        $forge->dropTable('booking_participants', true);
        $forge->dropTable('users', true);
        $forge->addField([
            'id' => $id, 'booking_code' => $text, 'room_id' => $text, 'user_id' => $text, 'title' => $text,
            'meeting_date' => $text, 'start_time' => $text, 'end_time' => $text, 'status' => $text,
            'cancelled_at' => $text, 'cancel_reason' => $text, 'created_at' => $text, 'updated_at' => $text,
        ])->addKey('id', true)->createTable('bookings');
        $forge->addField(['id' => $id, 'booking_id' => $text, 'user_id' => $text, 'created_at' => $text])
            ->addKey('id', true)->createTable('booking_participants');
        $forge->addField(['id' => $id, 'full_name' => $text])->addKey('id', true)->createTable('users');

        $this->model = new class ($db) extends BookingModel {
            protected function acquireRoomLocks(\CodeIgniter\Database\BaseConnection $db, array $resources): bool
            {
                return true;
            }
        };
    }

    private function slot(string $start, string $end, int $room = 1): array
    {
        return [
            'booking_code' => bin2hex(random_bytes(4)), 'room_id' => $room, 'user_id' => 10, 'title' => 'Rapat',
            'meeting_date' => '2099-01-05', 'start_time' => $start, 'end_time' => $end, 'status' => 'confirmed',
        ];
    }

    public function testOverlappingBookingIsRejectedAndNotStored(): void
    {
        $this->assertTrue($this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00')])['success']);

        foreach ([['09:30:00', '10:30:00'], ['08:30:00', '09:01:00'], ['09:15:00', '09:45:00'], ['08:00:00', '11:00:00']] as [$start, $end]) {
            $this->assertFalse($this->model->createBookingsBatch([$this->slot($start, $end)])['success'], "{$start}-{$end}");
        }
        $this->assertSame(1, $this->model->countAllResults());
    }

    public function testAdjacentSlotAndOtherRoomAreAllowed(): void
    {
        $this->assertTrue($this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00')])['success']);
        $this->assertTrue($this->model->createBookingsBatch([$this->slot('10:00:00', '11:00:00')])['success']);
        $this->assertTrue($this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00', 2)])['success']);
    }

    public function testCancelledBookingFreesTheSlot(): void
    {
        $first = $this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00')]);
        $this->model->cancelBooking($first['booking_id']);

        $this->assertTrue($this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00')])['success']);
    }

    public function testRescheduleIgnoresItselfButNotOthers(): void
    {
        $first = $this->model->createBookingsBatch([$this->slot('09:00:00', '10:00:00')]);
        $this->model->createBookingsBatch([$this->slot('11:00:00', '12:00:00')]);

        $this->assertTrue($this->model->updateBooking($first['booking_id'], $this->slot('09:30:00', '10:30:00'))['success']);
        $this->assertFalse($this->model->updateBooking($first['booking_id'], $this->slot('10:30:00', '11:30:00'))['success']);
    }
}
