<?php

declare(strict_types=1);

use App\Services\BookingService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BookingAccessTest extends CIUnitTestCase
{
    private array $booking = [
        'id'              => 5,
        'user_id'         => '10',
        'title'           => 'Rapat',
        'notulensi'       => 'rahasia',
        'attachment_file' => 'a.pdf',
        'host_email'      => 'host@example.com',
        'participants'    => [['user_id' => '11']],
        'tasks'           => [['id' => 1]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        cache()->save('app_translations_id', [], 300);
    }

    public function testHostAndParticipantCanViewPrivateDetails(): void
    {
        $service = new BookingService();

        $this->assertTrue($service->canViewPrivateDetails($this->booking, 10));
        $this->assertTrue($service->canViewPrivateDetails($this->booking, 11));
        $this->assertFalse($service->canViewPrivateDetails($this->booking, 0));
    }

    public function testRedactionRemovesPrivateFields(): void
    {
        $this->assertSame(
            ['id' => 5, 'user_id' => '10', 'title' => 'Rapat', 'participants' => [], 'tasks' => []],
            (new BookingService())->redactPrivateDetails($this->booking)
        );
    }

    public function testNonCanonicalDateAndTimeAreRejected(): void
    {
        $validate = self::getPrivateMethodInvoker(new BookingService(), 'validateBookingTimeWindow');

        $this->assertSame('invalid_time', $validate('2099/01/05', '09:00:00', '10:00:00'));
        $this->assertSame('invalid_time', $validate('2099-02-31', '09:00:00', '10:00:00'));
        $this->assertSame('invalid_time', $validate('2099-01-05', '09:00:00', '25:00:00'));
    }

    public function testTitleLongerThanDatabaseColumnIsRejected(): void
    {
        $result = (new BookingService())->createBooking(10, [
            'room_id' => 1, 'title' => str_repeat('a', 151), 'meeting_date' => '2099-01-05', 'start_time' => '09:00', 'end_time' => '10:00',
        ]);

        $this->assertSame('Judul rapat maksimal 150 karakter.', $result['message']);
    }

    public function testThrottlerPeekDoesNotConsumeQuotaButBlocksWhenEmpty(): void
    {
        $throttler = service('throttler');
        for ($i = 0; $i < 5; $i++) {
            $this->assertTrue($throttler->check('peek_test', 5, HOUR, 0));
            $this->assertTrue($throttler->check('peek_test', 5, HOUR));
        }
        $this->assertFalse($throttler->check('peek_test', 5, HOUR, 0));
    }
}
