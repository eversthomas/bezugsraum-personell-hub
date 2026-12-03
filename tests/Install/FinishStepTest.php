<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Auth\TotpVerifier;
use App\Core\Config;
use App\Core\CronCredentials;
use App\Core\Crypto;
use App\Core\Request;
use App\Core\Session;
use App\Install\InstallActions;
use App\Install\InstallDraft;
use App\Install\InstallException;
use App\Install\InstallFinisher;
use App\Install\InstallerApp;
use PHPUnit\Framework\TestCase;

final class FinishStepTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/ph-finish-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/storage', 0700, true);
        mkdir($this->dir . '/config', 0700, true);
        symlink(dirname(__DIR__, 2) . '/templates', $this->dir . '/templates');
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
        $this->remove($this->dir);
    }

    public function testFailedMigrationRemovesOnlyAKeyFromThisAttempt(): void
    {
        $actions = new RecordingInstallActions();
        $actions->failMigrate = true;
        $finisher = $this->finisher($actions);

        try {
            $finisher->finish($this->database("a'; system('id'); //"), 'tom', 'benutzer-passwort', 'GEHEIMNIS');
            self::fail('Abschluss hätte scheitern müssen.');
        } catch (InstallException $e) {
            self::assertStringNotContainsString("system('id')", $e->getMessage());
        }

        self::assertFileDoesNotExist($this->dir . '/config/config.php');
        self::assertFileDoesNotExist($this->dir . '/config/keys/app.key');
    }

    public function testExistingKeyStaysWhenALaterStepFails(): void
    {
        $key = $this->dir . '/config/keys/app.key';
        mkdir(dirname($key), 0700);
        file_put_contents($key, Crypto::generateKeyHex() . "\n");
        chmod($key, 0600);
        $before = (string) file_get_contents($key);
        $actions = new RecordingInstallActions();
        $actions->failMigrate = true;

        try {
            $this->finisher($actions)->finish($this->database('datenbank-test-passwort'), 'tom', 'benutzer-passwort', 'GEHEIMNIS');
            self::fail('Abschluss hätte scheitern müssen.');
        } catch (InstallException) {
        }

        self::assertSame($before, (string) file_get_contents($key));
        self::assertFileDoesNotExist($this->dir . '/config/config.php');
    }

    public function testFailedConfigWriteRollsBackTheUserAndTheNewKey(): void
    {
        mkdir($this->dir . '/config/config.php', 0700);
        $actions = new RecordingInstallActions();

        try {
            $this->finisher($actions)->finish($this->database('datenbank-test-passwort'), 'tom', 'benutzer-passwort', 'GEHEIMNIS');
            self::fail('Abschluss hätte scheitern müssen.');
        } catch (InstallException) {
        }

        self::assertTrue($actions->userCreated);
        self::assertTrue($actions->userRemoved);
        self::assertFileDoesNotExist($this->dir . '/config/keys/app.key');
        self::assertFileDoesNotExist($this->dir . '/storage/cron-credentials.php');
        self::assertFileDoesNotExist($this->dir . '/config/config.php.tmp');
        self::assertDirectoryExists($this->dir . '/config/config.php');
    }

    public function testSuccessfulFinishWritesConfigLastAndKeepsSecretsOutOfThePageSourceShape(): void
    {
        $actions = new RecordingInstallActions();
        $password = "a'; system('id'); //";
        $hash = password_hash('benutzer-passwort', PASSWORD_DEFAULT);
        $result = $this->finisher($actions)->finish($this->database($password), 'tom', $hash, 'GEHEIMNIS');
        self::assertSame($hash, $actions->passwordHash);
        $config = require $this->dir . '/config/config.php';

        self::assertSame($password, $config['db']['password']);
        self::assertSame('https://hub.example.test', $config['app']['url']);
        self::assertFalse($config['app']['trust_proxy']);
        self::assertArrayNotHasKey('cron', $config);
        self::assertSame('vapid-public-test', $config['vapid']['public_key']);
        self::assertStringContainsString("__DIR__ . '/keys/app.key'", (string) file_get_contents($this->dir . '/config/config.php'));
        $configPhp = (string) file_get_contents($this->dir . '/config/config.php');
        self::assertStringNotContainsString('cron-passwort-test', $configPhp);
        self::assertStringNotContainsString('cron-token-test-wert', $configPhp);
        self::assertSame(0600, fileperms($this->dir . '/config/config.php') & 0777);
        self::assertSame(0600, fileperms($this->dir . '/config/keys/app.key') & 0777);
        self::assertFileExists($this->dir . '/storage/install.lock');
        self::assertFileDoesNotExist($this->dir . '/storage/install-code.txt');
        self::assertFileDoesNotExist($this->dir . '/storage/allow-remote-db');
        self::assertFileDoesNotExist($this->dir . '/storage/cron-credentials.php');
        self::assertSame('tom', $result->username);
        self::assertFalse($actions->configExistedBeforeMigrate);
        self::assertFalse($actions->configExistedBeforeUser);
        self::assertFileDoesNotExist($this->dir . '/storage/install-attempts.txt');
        self::assertSame("eingerichtet\n", (string) file_get_contents($this->dir . '/storage/install.lock'));
    }

    public function testFinishHoldsTheLockUntilTheWorkIsDone(): void
    {
        $probe = new LockProbe();
        $actions = new RecordingInstallActions();
        $lock = $this->dir . '/storage/install.lock';
        $actions->duringMigrate = static function () use ($probe, $lock): void {
            $handle = fopen($lock, 'c');
            self::assertNotFalse($handle);
            $probe->busy = !flock($handle, LOCK_EX | LOCK_NB);
            if (!$probe->busy) {
                flock($handle, LOCK_UN);
            }
            fclose($handle);
        };

        $this->finisher($actions)->finish(
            $this->database('datenbank-test-passwort'),
            'tom',
            password_hash('benutzer-passwort', PASSWORD_DEFAULT),
            'GEHEIMNIS',
        );

        self::assertTrue($probe->busy);
    }

    public function testCleanupStopsWhenConfigAppearsBeforeTheFilesAreRemoved(): void
    {
        $actions = new RecordingInstallActions();
        $actions->plantConfigOnRemove = true;
        try {
            $this->finisher($actions)->finish(
                $this->database('datenbank-test-passwort'),
                'tom',
                password_hash('benutzer-passwort', PASSWORD_DEFAULT),
                'GEHEIMNIS',
            );
            self::fail('Abschluss hätte scheitern müssen.');
        } catch (InstallException) {
        }

        self::assertTrue($actions->userRemoved);
        self::assertFileExists($this->dir . '/config/config.php');
        self::assertFileExists($this->dir . '/config/keys/app.key');
        self::assertFileDoesNotExist($this->dir . '/storage/cron-credentials.php');
    }

    public function testBrowserFinishRedirectsToLoginAndDestroysTheSession(): void
    {
        $sessionDir = $this->dir . '/storage/sessions';
        mkdir($sessionDir, 0700);
        $session = new Session($sessionDir, false);
        $dbPassword = 'datenbank-test-passwort';
        $accountPassword = 'benutzer-passwort-lang';
        $draft = new InstallDraft($session);
        $draft->save($this->database($dbPassword));
        file_put_contents($this->dir . '/storage/install-code.txt', "ABCD-EFGH-JKMN-PQRS-TUVW\n");
        file_put_contents($this->dir . '/storage/allow-remote-db', '');
        $app = new InstallerApp($this->dir, $session, null, $this->finisher(new RecordingInstallActions()));

        $page = $app->handle(new Request('GET', '/einrichten/konto'));
        $secret = '';
        self::assertSame(1, preg_match('/<code class="secret">([^<]+)<\/code>/', $page->body, $match));
        $secret = $match[1];
        self::assertStringContainsString('data:image/svg+xml;base64,', $page->body);
        self::assertStringNotContainsString($dbPassword, $page->body);
        self::assertStringNotContainsString($accountPassword, $page->body);

        $done = $app->handle(new Request('POST', '/einrichten/konto', post: [
            '_csrf' => $this->tokenFrom($page->body),
            'username' => 'tom',
            'password' => $accountPassword,
            'code' => (new TotpVerifier())->codeAt($secret, time()),
            'codes_saved' => '1',
        ]));

        self::assertSame(303, $done->status);
        self::assertSame('/login?eingerichtet=1', $done->headers['Location'] ?? '');
        self::assertStringNotContainsString($dbPassword, $done->body);
        self::assertStringNotContainsString($accountPassword, $done->body);
        self::assertStringNotContainsString($secret, $done->body);
        self::assertSame(Session::NAME, $done->cookies[0]['name']);
        self::assertSame('', $done->cookies[0]['value']);
        self::assertSame(1, $done->cookies[0]['options']['expires']);
        self::assertTrue($done->cookies[0]['options']['httponly']);
        self::assertSame('Lax', $done->cookies[0]['options']['samesite']);
        self::assertFalse($done->cookies[0]['options']['secure']);
        self::assertFileExists($this->dir . '/config/config.php');
        self::assertFileDoesNotExist($this->dir . '/storage/install-code.txt');
        self::assertFileDoesNotExist($this->dir . '/storage/allow-remote-db');
        self::assertFileDoesNotExist($this->dir . '/storage/cron-credentials.php');
        foreach (glob($sessionDir . '/sess_*') ?: [] as $file) {
            $raw = (string) file_get_contents($file);
            self::assertStringNotContainsString($dbPassword, $raw);
            self::assertStringNotContainsString($accountPassword, $raw);
            self::assertStringNotContainsString($secret, $raw);
        }
        self::assertNull($draft->get());
        self::assertNull($draft->account());
    }

    public function testWrongCodeWritesNothingAndKeepsTheSession(): void
    {
        $session = new Session(null, false);
        $draft = new InstallDraft($session);
        $draft->save($this->database('datenbank-test-passwort'));
        $app = new InstallerApp($this->dir, $session, null, $this->finisher(new RecordingInstallActions()));
        $page = $app->handle(new Request('GET', '/einrichten/konto'));
        self::assertSame(1, preg_match('/<code class="secret">([^<]+)<\/code>/', $page->body, $match));
        $secret = $match[1];
        $code = '000000';
        if ((new TotpVerifier())->codeAt($secret, time()) === $code) {
            $code = '111111';
        }

        $response = $app->handle(new Request('POST', '/einrichten/konto', post: [
            '_csrf' => $this->tokenFrom($page->body),
            'username' => 'tom',
            'password' => 'benutzer-passwort',
            'code' => $code,
            'codes_saved' => '1',
        ]));

        self::assertSame(401, $response->status);
        self::assertStringContainsString('Der Code stimmt nicht.', $response->body);
        self::assertFileDoesNotExist($this->dir . '/config/config.php');
        self::assertSame('datenbank-test-passwort', $draft->get()['password'] ?? null);
        self::assertSame([], $response->cookies);
    }

    public function testShortPasswordDoesNotFinish(): void
    {
        $session = new Session(null, false);
        (new InstallDraft($session))->save($this->database('datenbank-test-passwort'));
        $app = new InstallerApp($this->dir, $session, null, $this->finisher(new RecordingInstallActions()));
        $page = $app->handle(new Request('GET', '/einrichten/konto'));

        $response = $app->handle(new Request('POST', '/einrichten/konto', post: [
            '_csrf' => $this->tokenFrom($page->body),
            'username' => 'tom',
            'password' => 'kurz',
            'code' => '000000',
        ]));

        self::assertStringContainsString('mindestens 12 Zeichen', $response->body);
        self::assertNull((new InstallDraft($session))->account());
        self::assertFileDoesNotExist($this->dir . '/config/config.php');
    }

    private function finisher(RecordingInstallActions $actions): InstallFinisher
    {
        $actions->root = $this->dir;

        return new InstallFinisher($this->dir, $actions);
    }

    /** @return array{host: string, port: int, name: string, user: string, password: string, url: string, timezone: string} */
    private function database(string $password): array
    {
        return [
            'host' => '127.0.0.1',
            'port' => 3306,
            'name' => 'personal_hub',
            'user' => 'hub',
            'password' => $password,
            'url' => 'https://hub.example.test',
            'timezone' => 'Europe/Berlin',
        ];
    }

    private function tokenFrom(string $html): string
    {
        self::assertSame(1, preg_match('/name="_csrf" value="([^"]+)"/', $html, $match));

        return $match[1];
    }

    private function remove(string $dir): void
    {
        if (is_link($dir) || is_file($dir)) {
            unlink($dir);

            return;
        }
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $this->remove($dir . '/' . $entry);
        }
        rmdir($dir);
    }
}

final class RecordingInstallActions implements InstallActions
{
    public string $root = '';
    public bool $failMigrate = false;
    public bool $userCreated = false;
    public bool $userRemoved = false;
    public bool $configExistedBeforeMigrate = false;
    public bool $configExistedBeforeUser = false;
    public string $passwordHash = '';
    public bool $plantConfigOnRemove = false;

    /** @var \Closure(): void|null */
    public ?\Closure $duringMigrate = null;

    public function migrate(Config $config): void
    {
        $this->configExistedBeforeMigrate = is_file($this->root . '/config/config.php');
        if ($this->duringMigrate !== null) {
            ($this->duringMigrate)();
        }
        if ($this->failMigrate) {
            throw new \RuntimeException('Migration kaputt');
        }
    }

    public function createUser(Config $config, Crypto $crypto, string $username, string $passwordHash, string $totpSecret): void
    {
        $this->configExistedBeforeUser = is_file($this->root . '/config/config.php');
        $this->passwordHash = $passwordHash;
        $this->userCreated = true;
        if ($this->plantConfigOnRemove) {
            mkdir($this->root . '/config/config.php', 0700);
        }
    }

    public function removeUser(Config $config, string $username): void
    {
        $this->userRemoved = true;
        if ($this->plantConfigOnRemove) {
            $path = $this->root . '/config/config.php';
            if (is_dir($path)) {
                rmdir($path);
            }
            file_put_contents($path, "<?php\ndeclare(strict_types=1);\n\nreturn [];\n");
        }
    }

    public function storeRecoveryCodes(Config $config, array $codeHashes): void
    {
    }

    public function vapid(): array
    {
        return ['publicKey' => 'vapid-public-test', 'privateKey' => 'vapid-private-test'];
    }

    public function cron(string $appUrl): CronCredentials
    {
        return new CronCredentials(
            $appUrl . '/cron/cron-token-test-wert',
            'cron',
            'cron-passwort-test',
            hash('sha256', 'cron-token-test-wert'),
            password_hash('cron-passwort-test', PASSWORD_DEFAULT),
        );
    }
}

final class LockProbe
{
    public bool $busy = false;
}
