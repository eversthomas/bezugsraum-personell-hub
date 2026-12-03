<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Auth\AccessReset;
use App\Core\Logger;
use App\Core\Request;
use App\Core\SettingsRepository;
use Tests\DbTestCase;

final class AccessResetTest extends DbTestCase
{
    private string $dir;
    private string $log;
    private AccessReset $reset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/ph-reset-' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0700);
        $this->log = $this->dir . '/app.log';
        $this->reset = new AccessReset($this->dir, new SettingsRepository($this->db), new Logger($this->log));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->dir)) {
            foreach (glob($this->dir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->dir);
        }
        parent::tearDown();
    }

    public function testAFutureMarkerIsInvalidAndStaysQuiet(): void
    {
        $marker = $this->dir . '/' . AccessReset::MARKER;
        file_put_contents($marker, '');
        touch($marker, time() + 3600);

        self::assertFalse($this->reset->open($this->request()));
        self::assertFileExists($marker);
        self::assertFileDoesNotExist($this->dir . '/' . AccessReset::CODE_FILE);
        self::assertStringContainsString('"reason":"future"', (string) file_get_contents($this->log));
    }

    public function testAnExpiredMarkerRemovesBothFiles(): void
    {
        $marker = $this->dir . '/' . AccessReset::MARKER;
        $code = $this->dir . '/' . AccessReset::CODE_FILE;
        file_put_contents($marker, '');
        file_put_contents($code, "abcd-efgh-jkmn\n");
        touch($marker, time() - 3601);
        touch($code, time() - 3601);

        self::assertFalse($this->reset->open($this->request()));
        self::assertFileDoesNotExist($marker);
        self::assertFileDoesNotExist($code);
        self::assertStringContainsString('"reason":"expired"', (string) file_get_contents($this->log));
    }

    public function testAnOpenMarkerWritesTheCodeFile(): void
    {
        $marker = $this->dir . '/' . AccessReset::MARKER;
        file_put_contents($marker, '');

        self::assertTrue($this->reset->open($this->request()));
        $code = $this->dir . '/' . AccessReset::CODE_FILE;
        self::assertFileExists($code);
        self::assertSame(0600, fileperms($code) & 0777);
        $text = trim((string) file_get_contents($code));
        self::assertTrue($this->reset->matches($text));
        self::assertFalse($this->reset->matches('zzzz-zzzz-zzzz'));
    }

    private function request(): Request
    {
        return new Request('GET', '/login', server: [
            'HTTPS' => 'on',
            'HTTP_HOST' => 'hub.example.invalid',
            'REMOTE_ADDR' => '203.0.113.9',
        ]);
    }
}
