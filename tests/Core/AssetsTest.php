<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Assets;
use PHPUnit\Framework\TestCase;

final class AssetsTest extends TestCase
{
    public function testVersionTracksFileContents(): void
    {
        $dir = sys_get_temp_dir() . '/ph-assets-' . bin2hex(random_bytes(4));
        mkdir($dir . '/assets/css', 0777, true);
        mkdir($dir . '/assets/js', 0777, true);
        mkdir($dir . '/assets/fonts', 0777, true);
        file_put_contents($dir . '/assets/css/base.css', 'a');
        file_put_contents($dir . '/assets/js/app.js', 'b');
        file_put_contents($dir . '/assets/fonts/demo.woff2', 'c');
        file_put_contents($dir . '/offline.html', 'd');
        file_put_contents($dir . '/sw.js', 'e');

        $assets = new Assets($dir);
        $first = $assets->version();

        self::assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $first);
        self::assertSame('/assets/css/base.css?v=' . $first, $assets->url('/assets/css/base.css'));

        file_put_contents($dir . '/assets/css/base.css', 'changed');
        clearstatcache();
        $second = (new Assets($dir))->version();

        self::assertNotSame($first, $second);
    }

    public function testCacheReusesHashUntilMtimeChanges(): void
    {
        $dir = sys_get_temp_dir() . '/ph-assets-' . bin2hex(random_bytes(4));
        mkdir($dir . '/assets/css', 0777, true);
        mkdir($dir . '/assets/js', 0777, true);
        mkdir($dir . '/assets/fonts', 0777, true);
        $css = $dir . '/assets/css/base.css';
        file_put_contents($css, 'a');
        file_put_contents($dir . '/assets/js/app.js', 'b');
        file_put_contents($dir . '/assets/fonts/demo.woff2', 'c');
        file_put_contents($dir . '/offline.html', 'd');
        file_put_contents($dir . '/sw.js', 'e');
        $mtime = filemtime($css);
        $cache = $dir . '/asset-version.json';

        $first = (new Assets($dir, $cache))->version();
        file_put_contents($css, 'b');
        touch($css, $mtime === false ? time() : $mtime);
        clearstatcache();

        self::assertSame($first, (new Assets($dir, $cache))->version());

        touch($css, ($mtime === false ? time() : $mtime) + 30);
        clearstatcache();

        self::assertNotSame($first, (new Assets($dir, $cache))->version());
    }

    public function testUnknownPathIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Assets::shared()->url('/assets/css/fehlt.css');
    }

    public function testPrecacheIsPartOfTheHashedFiles(): void
    {
        $files = Assets::shared()->files();
        foreach (Assets::PRECACHE as $path) {
            self::assertContains($path, $files);
        }
    }
}
