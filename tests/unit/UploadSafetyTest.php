<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * File berbahaya harus ditolak walau ekstensinya terlihat aman.
 *
 * @internal
 */
final class UploadSafetyTest extends CIUnitTestCase
{
    private const ALLOWED = ['pdf', 'png', 'jpg', 'svg', 'zip'];
    private const PNG     = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function isSafe(string $content, string $ext, ?string $mime = null): bool
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);

        try {
            return is_safe_upload_file($path, $ext, $mime ?? (string) mime_content_type($path), self::ALLOWED);
        } finally {
            unlink($path);
        }
    }

    public function testGenuineFilesAreAccepted(): void
    {
        $this->assertTrue($this->isSafe(base64_decode(self::PNG, true), 'png'));
        $this->assertTrue($this->isSafe("%PDF-1.4\n%%EOF", 'pdf'));
        $this->assertTrue($this->isSafe('<svg xmlns="http://www.w3.org/2000/svg"><path d="M0 0"/></svg>', 'svg', 'image/svg+xml'));
    }

    public function testDisguisedFilesAreRejected(): void
    {
        $png = base64_decode(self::PNG, true);

        $this->assertFalse($this->isSafe('<?php echo 1;', 'jpg', 'image/jpeg'), 'PHP bernama jpg');
        $this->assertFalse($this->isSafe($png . '<?php echo 1;', 'png'), 'PNG asli yang disisipi PHP');
        $this->assertFalse($this->isSafe('MZ' . str_repeat("\0", 64) . '%PDF-1.4', 'pdf', 'application/pdf'), 'EXE bernama pdf');
        $this->assertFalse($this->isSafe('teks biasa', 'pdf', 'application/pdf'), 'bukan PDF');
        $this->assertFalse($this->isSafe('teks biasa', 'png', 'image/png'), 'bukan gambar');
        $this->assertFalse($this->isSafe('<svg><script>alert(1)</script></svg>', 'svg', 'image/svg+xml'), 'SVG berskrip');
        $this->assertFalse($this->isSafe('<svg onload="alert(1)"></svg>', 'svg', 'image/svg+xml'), 'SVG dengan event');
        $this->assertFalse($this->isSafe('<html></html>', 'zip', 'text/html'), 'HTML bernama zip');
        $this->assertFalse($this->isSafe($png, 'php'), 'ekstensi di luar daftar');
        $this->assertFalse($this->isSafe('', 'pdf', 'application/pdf'), 'file kosong');
    }
}
