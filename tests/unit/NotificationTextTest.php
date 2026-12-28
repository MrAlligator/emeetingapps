<?php

declare(strict_types=1);

use App\Services\NotificationText;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class NotificationTextTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        cache()->save('app_translations_id', [], 300);
    }

    public function testInviteIsBuiltFromMetadata(): void
    {
        $text = NotificationText::build('meeting_invite', [
            'meeting_title' => 'Rapat A', 'room_name' => 'R1', 'meeting_date' => '2026-12-24', 'start_time' => '09:00', 'end_time' => '10:00',
        ]);

        $this->assertSame('Undangan Rapat: Rapat A', $text['title']);
        $this->assertSame('Anda diundang ke rapat "Rapat A" pada 2026-12-24 jam 09:00 di R1.', $text['message']);
    }

    public function testCancelledTypeDistinguishesRemovalFromCancellation(): void
    {
        $removed   = NotificationText::build('meeting_cancelled', ['meeting_title' => 'A', 'meeting_date' => '2026-12-24']);
        $cancelled = NotificationText::build('meeting_cancelled', ['meeting_title' => 'A', 'reason' => 'Sakit']);

        $this->assertStringStartsWith('Undangan Rapat Dicabut:', $removed['title']);
        $this->assertSame('Rapat "A" telah dibatalkan. Alasan: Sakit', $cancelled['message']);
    }

    public function testMissingMetadataFallsBackToStoredText(): void
    {
        $this->assertNull(NotificationText::build('meeting_invite', []));
        $this->assertNull(NotificationText::build('tipe_lain', ['meeting_title' => 'A']));
    }
}
