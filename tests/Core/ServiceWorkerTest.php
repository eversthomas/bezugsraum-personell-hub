<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Assets;
use PHPUnit\Framework\TestCase;

final class ServiceWorkerTest extends TestCase
{
    public function testCacheNameFollowsTheAssetHash(): void
    {
        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/public/sw.js');

        self::assertStringContainsString("searchParams.get('v')", $js);
        self::assertStringContainsString("const CACHE = 'ph-' + version", $js);
        self::assertStringContainsString("cache: 'no-cache'", $js);
        self::assertStringContainsString('ignoreSearch: true', $js);
        self::assertDoesNotMatchRegularExpression("/const CACHE = 'ph-static-/", $js);

        preg_match('/const FILES = \[(.*?)\];/s', $js, $match);
        self::assertArrayHasKey(1, $match);
        preg_match_all("/'([^']+)'/", $match[1], $paths);

        self::assertSame(Assets::PRECACHE, $paths[1]);
    }
}
