<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Core\Config;
use App\Core\Db;
use App\Core\Request;
use App\Core\Session;
use App\Install\DatabaseProbe;
use App\Install\InstallerApp;
use App\Install\InstallTransport;
use PHPUnit\Framework\TestCase;

final class TransportTest extends TestCase
{
    private string $dir;

    private Session $session;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/ph-transport-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/storage/sessions', 0700, true);
        mkdir($this->dir . '/config', 0700, true);
        symlink(dirname(__DIR__, 2) . '/templates', $this->dir . '/templates');
        $this->session = new Session(null, false);
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        if (is_link($this->dir . '/templates')) {
            unlink($this->dir . '/templates');
        }
        if (!is_dir($this->dir)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            $path = $file->getPathname();
            if (is_link($path)) {
                unlink($path);
                continue;
            }
            $file->isDir() ? @rmdir($path) : @unlink($path);
        }
        @rmdir($this->dir);
    }

    public function testForwardedProtoCountsAsHttps(): void
    {
        $response = $this->app()->handle(new Request('GET', '/', server: [
            'HTTP_HOST' => 'hub.example.test',
            'HTTP_X_FORWARDED_PROTO' => 'https, http',
            'REMOTE_ADDR' => '203.0.113.9',
        ]));

        self::assertSame(200, $response->status);
        self::assertStringContainsString('Systemprüfung', $response->body);
        self::assertStringContainsString('/einrichten/datenbank', $response->body);
        self::assertStringNotContainsString('SSL-Zertifikat', $response->body);
    }

    public function testCleartextOnAPublicHostShowsTheCertificateHint(): void
    {
        $response = $this->app()->handle(new Request('GET', '/', server: [
            'HTTP_HOST' => 'hub.example.test',
            'REMOTE_ADDR' => '203.0.113.9',
        ]));

        self::assertStringContainsString('SSL-Zertifikat für die Subdomain', $response->body);
        self::assertStringNotContainsString('/einrichten/datenbank', $response->body);

        $posted = $this->app()->handle(new Request('POST', '/einrichten/datenbank/testen', post: [
            '_csrf' => 'fehlt',
            'host' => '127.0.0.1',
        ], server: [
            'HTTP_HOST' => 'hub.example.test',
            'REMOTE_ADDR' => '203.0.113.9',
        ]));
        self::assertStringContainsString('SSL-Zertifikat für die Subdomain', $posted->body);
    }

    public function testLocalCleartextAndHttpsMayContinue(): void
    {
        foreach (['localhost', 'localhost:8080', '127.0.0.1', '127.0.0.1:8080', '[::1]', '[::1]:8080'] as $host) {
            $response = $this->app()->handle(new Request('GET', '/einrichten', server: ['HTTP_HOST' => $host]));
            self::assertStringContainsString('/einrichten/datenbank', $response->body, $host);
        }

        $secure = $this->app()->handle(new Request('GET', '/einrichten', server: [
            'HTTP_HOST' => 'hub.example.test',
            'HTTPS' => 'on',
        ]));
        self::assertStringContainsString('/einrichten/datenbank', $secure->body);

        $scheme = $this->app()->handle(new Request('GET', '/einrichten', server: [
            'HTTP_HOST' => 'hub.example.test',
            'REQUEST_SCHEME' => 'https',
            'REMOTE_ADDR' => '203.0.113.9',
        ]));
        self::assertStringContainsString('/einrichten/datenbank', $scheme->body);
    }

    public function testHttpAppUrlIsOnlyAllowedForLocalHosts(): void
    {
        $seen = new ProbeCounter();
        $app = $this->unlocked($seen);
        $token = $this->tokenFrom($app->handle(new Request('GET', '/einrichten/datenbank', server: ['HTTPS' => 'on', 'HTTP_HOST' => 'hub.example.test']))->body);

        $rejected = $app->handle(new Request('POST', '/einrichten/datenbank/testen', post: $this->fields($token, 'http://hub.example.test'), server: [
            'HTTPS' => 'on',
            'HTTP_HOST' => 'hub.example.test',
        ]));
        self::assertStringContainsString('nur für localhost zulässig', $rejected->body);
        self::assertSame(0, $seen->calls);

        $accepted = $app->handle(new Request('POST', '/einrichten/datenbank/testen', post: $this->fields($this->tokenFrom($rejected->body), 'http://[::1]:8080'), server: [
            'HTTPS' => 'on',
            'HTTP_HOST' => 'hub.example.test',
        ]));
        self::assertStringContainsString('Die Verbindung steht.', $accepted->body);
        self::assertSame(1, $seen->calls);
        self::assertTrue((new InstallTransport())->allows(new Request('GET', '/', server: ['HTTP_HOST' => '::1'])));
    }

    public function testProbeStopsAfterThreeSeconds(): void
    {
        $options = Db::options(DatabaseProbe::CONNECT_TIMEOUT_SECONDS);
        self::assertSame(3, $options[\PDO::ATTR_TIMEOUT]);
        self::assertArrayNotHasKey(\PDO::ATTR_TIMEOUT, Db::options(null));

        $started = microtime(true);
        $ok = (new DatabaseProbe())->succeeds('192.0.2.1', 9, 'personal_hub', 'hub', 'geheim');
        $elapsed = microtime(true) - $started;

        self::assertFalse($ok);
        self::assertLessThan(8.0, $elapsed);
    }

    private function app(): InstallerApp
    {
        return new InstallerApp($this->dir, $this->session);
    }

    private function unlocked(ProbeCounter $seen): InstallerApp
    {
        return new InstallerApp($this->dir, $this->session, new DatabaseProbe(static function (Config $config) use ($seen): bool {
            $seen->calls++;

            return true;
        }));
    }

    /** @return array<string, string> */
    private function fields(string $token, string $url): array
    {
        return [
            '_csrf' => $token,
            'host' => '127.0.0.1',
            'port' => '3306',
            'name' => 'personal_hub',
            'user' => 'hub',
            'password' => 'geheim',
            'url' => $url,
            'timezone' => 'Europe/Berlin',
        ];
    }

    private function tokenFrom(string $html): string
    {
        self::assertSame(1, preg_match('/name="_csrf" value="([^"]+)"/', $html, $match));

        return $match[1];
    }
}

final class ProbeCounter
{
    public int $calls = 0;
}
