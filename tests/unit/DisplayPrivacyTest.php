<?php

declare(strict_types=1);

use App\Enterprise\DisplayManager;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Judul rapat di layar pintu hanya terbuka dengan kunci yang benar.
 *
 * @internal
 */
final class DisplayPrivacyTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['display.accessKey']);
        service('request')->setGlobal('get', []);
        parent::tearDown();
    }

    public function testTitlesNeedTheConfiguredKey(): void
    {
        if (! class_exists(DisplayManager::class)) {
            $this->markTestSkipped('Modul Enterprise tidak tersedia.');
        }

        $valid = static function (?string $configured, mixed $given): bool {
            $_ENV['display.accessKey'] = $configured;
            service('request')->setGlobal('get', $given === null ? [] : ['key' => $given]);

            return DisplayManager::hasValidKey();
        };

        $this->assertFalse($valid('', null), 'tanpa pengaturan, tertutup');
        $this->assertFalse($valid('', ''), 'kunci kosong bukan kunci');
        $this->assertFalse($valid('rahasia', null));
        $this->assertFalse($valid('rahasia', 'salah'));
        $this->assertFalse($valid('rahasia', ['rahasia']));
        $this->assertTrue($valid('rahasia', 'rahasia'));
    }
}
