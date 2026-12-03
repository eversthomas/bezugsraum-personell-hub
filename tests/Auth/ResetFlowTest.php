<?php

declare(strict_types=1);

namespace Tests\Auth;

use App\Auth\AccessReset;
use App\Auth\AuthService;
use App\Auth\TotpVerifier;
use App\Auth\TrustedDeviceRepository;
use App\Auth\UserRepository;
use App\Core\Config;
use App\Core\Crypto;
use App\Core\Db;
use App\Core\Csrf;
use App\Core\Kernel;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\SettingsRepository;
use Tests\DbTestCase;

final class ResetFlowTest extends DbTestCase
{
    private const PASSWORD = 'correct-horse-battery';

    private Kernel $kernel;
    private Session $session;
    private string $dir;
    private string $log;
    private string $keyFile;
    private AccessReset $reset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/ph-reset-flow-' . bin2hex(random_bytes(4));
        mkdir($this->dir, 0700);
        $this->log = $this->dir . '/app.log';
        $this->keyFile = tempnam(sys_get_temp_dir(), 'phkey') ?: '';
        file_put_contents($this->keyFile, Crypto::generateKeyHex());
        $this->session = new Session(null, true);
        $this->kernel = new Kernel(dirname(__DIR__, 2), new Config([
            'app' => ['url' => 'https://hub.example.invalid'],
            'crypto' => ['key_path' => $this->keyFile],
        ]));
        $c = $this->kernel->container();
        $c->instance(Session::class, $this->session);
        $c->instance(Db::class, $this->db);
        $this->kernel->boot(require dirname(__DIR__, 2) . '/config/modules.php');
        $crypto = new Crypto(sodium_hex2bin((string) file_get_contents($this->keyFile)));
        $secret = (new TotpVerifier())->generateSecret();
        $c->get(UserRepository::class)->create(
            'demo',
            password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            $crypto->encrypt($secret),
            gmdate('Y-m-d H:i:s'),
        );
        $this->reset = new AccessReset($this->dir, new SettingsRepository($this->db), new Logger($this->log));
        $c->instance(AccessReset::class, $this->reset);
        $c->instance(Logger::class, new Logger($this->log));
    }

    protected function tearDown(): void
    {
        if (isset($this->keyFile)) {
            @unlink($this->keyFile);
        }
        if (is_dir($this->dir)) {
            foreach (glob($this->dir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->dir);
        }
        parent::tearDown();
    }

    public function testFinishWithoutTheCodeIsRejected(): void
    {
        $this->marker();
        $hash = (string) $this->db->fetchValue('SELECT password_hash FROM users');

        $response = $this->post('/login/zuruecksetzen/abschliessen', [
            'password' => 'neues-passwort-lang',
            'confirm' => 'neues-passwort-lang',
            'code' => '000000',
            'codes_saved' => '1',
        ]);

        self::assertSame(404, $response->status);
        self::assertSame($hash, $this->db->fetchValue('SELECT password_hash FROM users'));
    }

    public function testWrongCodesHitTheLoginLock(): void
    {
        $this->marker();
        $this->kernel->handle($this->request('GET', '/login'));
        $token = $this->token();

        for ($i = 0; $i < AuthService::MAX_FAILURES; $i++) {
            $response = $this->post('/login/zuruecksetzen', ['reset_code' => 'zzzz-zzzz-zzzz', '_csrf' => $token]);
            self::assertSame(401, $response->status);
        }
        $locked = $this->post('/login/zuruecksetzen', ['reset_code' => 'zzzz-zzzz-zzzz', '_csrf' => $token]);
        self::assertSame(429, $locked->status);
        self::assertStringContainsString('Zu viele Versuche', $locked->body);
        self::assertStringNotContainsString('Zukunft', $locked->body);
        self::assertStringNotContainsString('abgelaufen', $locked->body);
    }

    public function testTheLoginPageDoesNotExplainAFutureMarker(): void
    {
        $marker = $this->marker();
        touch($marker, time() + 3600);

        $page = $this->kernel->handle($this->request('GET', '/login'));

        self::assertStringNotContainsString('Zugang zurücksetzen', $page->body);
        self::assertStringNotContainsString('Zukunft', $page->body);
        self::assertStringNotContainsString('abgelaufen', $page->body);
        self::assertStringContainsString('"reason":"future"', (string) file_get_contents($this->log));
    }

    public function testCompletionRemovesTheCodeFileAndEndsDevices(): void
    {
        $marker = $this->marker();
        $devices = new TrustedDeviceRepository($this->db);
        $userId = (int) $this->db->fetchValue('SELECT id FROM users');
        $devices->create($userId, hash('sha256', 'geraet'), 'Test', gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s', time() + 86400));

        $login = $this->kernel->handle($this->request('GET', '/login'));
        self::assertStringContainsString('Zugang zurücksetzen', $login->body);
        $code = trim((string) file_get_contents($this->dir . '/' . AccessReset::CODE_FILE));
        $gate = $this->kernel->handle($this->request('GET', '/login/zuruecksetzen'));
        self::assertStringContainsString('Den Code findest du in storage/reset-code.txt auf deinem Webspace.', $gate->body);
        self::assertStringNotContainsString($code, $gate->body);
        $token = $this->token();
        $step = $this->post('/login/zuruecksetzen', ['reset_code' => $code, '_csrf' => $token]);
        self::assertSame(303, $step->status);

        $form = $this->kernel->handle($this->request('GET', '/login/zuruecksetzen'));
        self::assertSame(1, preg_match('/<code class="secret">([^<]+)<\/code>/', $form->body, $match));
        $secret = html_entity_decode($match[1]);

        $done = $this->post('/login/zuruecksetzen/abschliessen', [
            'password' => 'neues-passwort-lang',
            'confirm' => 'neues-passwort-lang',
            'code' => (new TotpVerifier())->codeAt($secret, time()),
            'codes_saved' => '1',
        ]);

        self::assertSame(303, $done->status);
        self::assertFileDoesNotExist($marker);
        self::assertFileDoesNotExist($this->dir . '/' . AccessReset::CODE_FILE);
        self::assertTrue(password_verify('neues-passwort-lang', (string) $this->db->fetchValue('SELECT password_hash FROM users')));
        self::assertSame(0, (int) $this->db->fetchValue('SELECT COUNT(*) FROM trusted_devices'));
        self::assertSame(10, (int) $this->db->fetchValue('SELECT COUNT(*) FROM recovery_codes WHERE used_at IS NULL'));
    }

    public function testAFailedResetKeepsPasswordAndFiles(): void
    {
        $marker = $this->marker();
        $hash = (string) $this->db->fetchValue('SELECT password_hash FROM users');
        $secret = (string) $this->db->fetchValue('SELECT totp_secret_encrypted FROM users');
        $this->kernel->handle($this->request('GET', '/login'));
        $code = trim((string) file_get_contents($this->dir . '/' . AccessReset::CODE_FILE));
        $this->post('/login/zuruecksetzen', ['reset_code' => $code]);
        $form = $this->kernel->handle($this->request('GET', '/login/zuruecksetzen'));
        self::assertSame(1, preg_match('/<code class="secret">([^<]+)<\/code>/', $form->body, $match));
        $this->db->exec('RENAME TABLE recovery_codes TO recovery_codes_away');
        try {
            $done = $this->post('/login/zuruecksetzen/abschliessen', [
                'password' => 'neues-passwort-lang',
                'confirm' => 'neues-passwort-lang',
                'code' => (new TotpVerifier())->codeAt(html_entity_decode($match[1]), time()),
                'codes_saved' => '1',
            ]);
            self::assertSame(409, $done->status);
            self::assertStringContainsString('Es wurde nichts geändert', $done->body);
            self::assertFileExists($marker);
            self::assertFileExists($this->dir . '/' . AccessReset::CODE_FILE);
            self::assertSame($hash, $this->db->fetchValue('SELECT password_hash FROM users'));
            self::assertSame($secret, $this->db->fetchValue('SELECT totp_secret_encrypted FROM users'));
        } finally {
            $this->db->exec('RENAME TABLE recovery_codes_away TO recovery_codes');
        }
    }

    public function testOtherSessionFilesAreRemoved(): void
    {
        $dir = $this->dir . '/sessions';
        mkdir($dir, 0700);
        file_put_contents($dir . '/sess_keep', 'aktuell');
        file_put_contents($dir . '/sess_other', 'fremd');
        $session = new Session($dir, true);

        $session->discardOthers('keep');

        self::assertFileExists($dir . '/sess_keep');
        self::assertFileDoesNotExist($dir . '/sess_other');
    }

    private function marker(): string
    {
        $path = $this->dir . '/' . AccessReset::MARKER;
        file_put_contents($path, '');

        return $path;
    }

    /** @param array<string, string> $post */
    private function post(string $path, array $post): Response
    {
        if (!isset($post['_csrf'])) {
            $post['_csrf'] = $this->kernel->container()->get(Csrf::class)->token();
        }

        return $this->kernel->handle($this->request('POST', $path, $post));
    }

    private function token(): string
    {
        return $this->kernel->container()->get(Csrf::class)->token();
    }

    /** @param array<string, string> $post */
    private function request(string $method, string $path, array $post = []): Request
    {
        return new Request($method, $path, post: $post, server: [
            'HTTPS' => 'on',
            'HTTP_HOST' => 'hub.example.invalid',
            'REMOTE_ADDR' => '203.0.113.10',
        ]);
    }
}
