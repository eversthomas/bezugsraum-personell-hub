<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\Container;
use App\Core\CronHeartbeat;
use App\Core\CronRunner;
use App\Core\Logger;
use App\Core\PageCron;
use PHPUnit\Framework\TestCase;

final class PageCronTest extends TestCase
{
    public function testStartsOnlyForAnAuthenticatedGetOutsideTheCronPath(): void
    {
        $cron = new PageCron();

        self::assertTrue($cron->shouldStart(true, 'GET', '/kalender', true, true));
        self::assertTrue($cron->shouldStart(true, 'GET', '/api/home', true, true));
        self::assertFalse($cron->shouldStart(false, 'GET', '/', true, true));
        self::assertFalse($cron->shouldStart(true, 'POST', '/', true, true));
        self::assertFalse($cron->shouldStart(true, 'GET', '/cron/token', true, true));
        self::assertFalse($cron->shouldStart(true, 'GET', '/', false, true));
        self::assertFalse($cron->shouldStart(true, 'GET', '/', true, false));
    }

    public function testIntervalAndLock(): void
    {
        $dir = sys_get_temp_dir() . '/ph-pagecron-' . bin2hex(random_bytes(4));
        mkdir($dir, 0700, true);
        $heartbeat = new CronHeartbeat($dir . '/cron-heartbeat.php');
        $now = 1_700_000_000;

        self::assertTrue($heartbeat->due($now, PageCron::INTERVAL_SECONDS));
        $heartbeat->write('cron', $now);
        self::assertFalse($heartbeat->due($now + 299, PageCron::INTERVAL_SECONDS));
        self::assertTrue($heartbeat->due($now + 300, PageCron::INTERVAL_SECONDS));
        $stored = $heartbeat->read();
        self::assertNotNull($stored);
        self::assertSame('cron', $stored['trigger']);

        $runner = new CronRunner(
            [],
            new Container(),
            new Logger($dir . '/cron.log'),
            $dir . '/cron.lock',
            static fn (): int => $now,
            heartbeat: $heartbeat,
        );
        self::assertSame(CronRunner::STATUS_OK, $runner->run('request'));
        $after = $heartbeat->read();
        self::assertNotNull($after);
        self::assertSame('request', $after['trigger']);
        self::assertSame($now, $after['at']);

        $held = fopen($dir . '/cron.lock', 'c');
        self::assertNotFalse($held);
        self::assertTrue(flock($held, LOCK_EX));
        self::assertSame(CronRunner::STATUS_BUSY, $runner->run('request'));
        flock($held, LOCK_UN);
        fclose($held);

        foreach (glob($dir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }
}
