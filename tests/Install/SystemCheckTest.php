<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Core\Request;
use App\Install\CheckLine;
use App\Install\SystemCheck;
use App\Install\WebProbe;
use PHPUnit\Framework\TestCase;

final class SystemCheckTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/ph-check-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/storage', 0700, true);
        mkdir($this->dir . '/config', 0700, true);
    }

    protected function tearDown(): void
    {
        @rmdir($this->dir . '/storage');
        @rmdir($this->dir . '/config');
        @rmdir($this->dir);
    }

    public function testPhp83AndNewerIsGreenAndOlderIsRed(): void
    {
        $old = $this->check(80200, static fn (): ?array => null);
        self::assertTrue($this->has($old, CheckLine::RED, 'älter als 8.3'));

        $current = $this->check(80300, static fn (): ?array => null);
        self::assertTrue($this->has($current, CheckLine::GREEN, 'PHP 8.3 oder neuer'));
        self::assertFalse($this->has($current, CheckLine::RED, 'PHP'));

        $newer = $this->check(80400, static fn (): ?array => null);
        self::assertTrue($this->has($newer, CheckLine::GREEN, 'PHP 8.3 oder neuer'));
    }

    public function testOpenConfigDirectoryIsRedAndAFailedProbeIsYellow(): void
    {
        $open = $this->check(PHP_VERSION_ID, static fn (string $url): array => [
            'status' => str_contains($url, 'config.example.php') ? 200 : 404,
            'headers' => [],
            'body' => str_contains($url, 'config.example.php') ? "<?php\n" : '',
        ]);
        self::assertTrue($this->has($open, CheckLine::RED, 'config/ ist über das Web lesbar'));

        $unsure = $this->check(PHP_VERSION_ID, static fn (): ?array => null);
        self::assertTrue($this->has($unsure, CheckLine::YELLOW, 'nicht prüfbar'));
        self::assertTrue($this->has($unsure, CheckLine::YELLOW, 'mod_headers'));

        $closed = $this->check(PHP_VERSION_ID, static fn (string $url): array => [
            'status' => 403,
            'headers' => str_contains($url, 'tokens.css') ? ['x-content-type-options' => 'nosniff'] : [],
            'body' => '',
        ]);
        self::assertTrue($this->has($closed, CheckLine::GREEN, 'config/ ist vom Web aus gesperrt'));
        self::assertTrue($this->has($closed, CheckLine::GREEN, 'mod_headers'));
    }

    private function check(int $version, callable $probe): SystemCheck
    {
        return new SystemCheck(
            $this->dir,
            $version,
            static fn (string $extension): bool => true,
            new WebProbe($probe),
        );
    }

    private function has(SystemCheck $check, string $level, string $needle): bool
    {
        $request = new Request('GET', '/', server: ['HTTPS' => 'on', 'HTTP_HOST' => 'hub.example.test']);
        foreach ($check->assess($request) as $line) {
            if ($line->level === $level && str_contains($line->label, $needle)) {
                return true;
            }
        }

        return false;
    }
}
