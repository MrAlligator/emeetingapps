<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Halaman harus tetap tampil tanpa internet: tidak boleh ada CSS, JS, font, atau gambar dari server luar.
 *
 * @internal
 */
final class OfflineAssetsTest extends CIUnitTestCase
{
    public function testPagesLoadNothingFromTheInternet(): void
    {
        $external = '~<(?:script|link|img|iframe|source)\b[^>]*?\b(?:src|href)\s*=\s*["\'](?:https?:)?//[^"\']*'
            . '|@import\s*(?:url\()?\s*["\']?(?:https?:)?//[^"\')]*'
            . '|url\(\s*["\']?(?:https?:)?//[^"\')]*~i';
        $files = [];
        foreach ([APPPATH, FCPATH . 'assets/'] as $root) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
                if (in_array($file->getExtension(), ['php', 'css'], true)) {
                    $files[] = $file->getPathname();
                }
            }
        }

        $found = [];
        foreach ($files as $file) {
            if (preg_match_all($external, (string) file_get_contents($file), $matches)) {
                $found[$file] = $matches[0];
            }
        }

        $this->assertNotEmpty($files);
        $this->assertSame([], $found);
    }

    public function testEveryLocalAssetInTheViewsExists(): void
    {
        $missing = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php' && preg_match_all("~base_url\\('(assets/lib/[^']+)'\\)~", (string) file_get_contents($file->getPathname()), $matches)) {
                $missing = [...$missing, ...array_filter($matches[1], static fn (string $path): bool => ! is_file(FCPATH . $path))];
            }
        }

        $this->assertSame([], $missing);
    }
}
