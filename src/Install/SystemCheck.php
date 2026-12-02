<?php

declare(strict_types=1);

namespace App\Install;

use App\Core\Request;

/**
 * Prüft, ob dieser Rechner die Anwendung einrichten kann.
 * Rot hält an. Gelb ist ein Hinweis und lässt die Einrichtung weiterlaufen.
 */
final class SystemCheck
{
    /** @var list<string> */
    public const EXTENSIONS = ['pdo_mysql', 'sodium', 'gd', 'intl', 'curl', 'mbstring', 'openssl'];

    /**
     * Immer erwartet, sobald public/index.php da ist.
     * tests/ und docs/ nur, wenn der Ordner existiert: das Release-ZIP lässt sie weg.
     *
     * @var list<string>
     */
    private const HTACCESS_FILES = [
        '.htaccess',
        'public/.htaccess',
        'config/.htaccess',
        'storage/.htaccess',
        'bin/.htaccess',
        'migrations/.htaccess',
        'src/.htaccess',
        'templates/.htaccess',
        'vendor/.htaccess',
    ];

    /** @var (callable(string): bool)|null */
    private $loaded;

    /**
     * @param (callable(string): bool)|null $loaded
     */
    public function __construct(
        private readonly string $root,
        private readonly ?int $phpVersionId = null,
        ?callable $loaded = null,
        private readonly ?WebProbe $web = null,
        private readonly InstallTransport $transport = new InstallTransport(),
    ) {
        $this->loaded = $loaded;
    }

    /** @return list<CheckLine> */
    public function assess(Request $request): array
    {
        $lines = [];
        $version = $this->phpVersionId ?? PHP_VERSION_ID;
        if ($version >= 80300) {
            $lines[] = new CheckLine('PHP 8.3 oder neuer', CheckLine::GREEN, '');
        } else {
            $lines[] = new CheckLine(
                'PHP ist älter als 8.3.',
                CheckLine::RED,
                'Im Kundenmenü des Hosters PHP 8.3 oder neuer wählen.',
            );
        }
        foreach (self::EXTENSIONS as $extension) {
            if ($this->isLoaded($extension)) {
                $lines[] = new CheckLine('Erweiterung ' . $extension, CheckLine::GREEN, '');
            } else {
                $lines[] = new CheckLine(
                    'Die Erweiterung ' . $extension . ' fehlt.',
                    CheckLine::RED,
                    'Im Kundenmenü die Erweiterung ' . $extension . ' aktivieren.',
                );
            }
        }
        if ($this->isLoaded('gmp') || $this->isLoaded('bcmath')) {
            $lines[] = new CheckLine('gmp oder bcmath', CheckLine::GREEN, '');
        } else {
            $lines[] = new CheckLine(
                'Für den Push-Versand fehlt gmp oder bcmath.',
                CheckLine::RED,
                'Im Kundenmenü gmp oder bcmath aktivieren.',
            );
        }
        $lines[] = $this->writable('storage');
        $lines[] = $this->writable('config');
        if ($this->transport->allows($request)) {
            $detail = $this->transport->isSecure($request) ? '' : 'Lokal ist http zulässig.';
            $lines[] = new CheckLine('HTTPS', CheckLine::GREEN, $detail);
        } else {
            $lines[] = new CheckLine(
                'Die Einrichtung läuft nur über HTTPS.',
                CheckLine::RED,
                'Aktiviere das SSL-Zertifikat für die Subdomain beim Hoster. Danach die Seite neu laden.',
            );
        }
        $lines[] = $this->closedDirectory($request);
        $htaccess = $this->htaccessFiles();
        if ($htaccess !== null) {
            $lines[] = $htaccess;
        }
        $lines[] = $this->headers($request);

        return $lines;
    }

    public function blocks(Request $request): bool
    {
        foreach ($this->assess($request) as $line) {
            if ($line->level === CheckLine::RED) {
                return true;
            }
        }

        return false;
    }

    private function writable(string $directory): CheckLine
    {
        $path = $this->root . '/' . $directory;
        if (is_dir($path) && is_writable($path)) {
            return new CheckLine($directory . '/ ist beschreibbar', CheckLine::GREEN, '');
        }

        return new CheckLine(
            'Das Verzeichnis ' . $directory . '/ fehlt oder ist nicht beschreibbar.',
            CheckLine::RED,
            'Per FTP dem Ordner ' . $directory . '/ Schreibrecht für PHP geben.',
        );
    }

    private function htaccessFiles(): ?CheckLine
    {
        if (!is_file($this->root . '/public/index.php')) {
            return null;
        }
        $expected = self::HTACCESS_FILES;
        foreach (['tests', 'docs'] as $directory) {
            if (is_dir($this->root . '/' . $directory)) {
                $expected[] = $directory . '/.htaccess';
            }
        }
        $missing = [];
        foreach ($expected as $relative) {
            if (!is_file($this->root . '/' . $relative)) {
                $missing[] = $relative;
            }
        }
        if ($missing === []) {
            return new CheckLine('.htaccess-Dateien sind vorhanden', CheckLine::GREEN, '');
        }

        return new CheckLine(
            'Es fehlen .htaccess-Dateien: ' . implode(', ', $missing) . '.',
            CheckLine::RED,
            'Manche FTP-Programme laden versteckte Dateien nicht hoch. Die fehlenden Dateien erneut hochladen.',
        );
    }

    private function closedDirectory(Request $request): CheckLine
    {
        $result = $this->probe($request, '/config/config.example.php');
        if ($result === null) {
            return new CheckLine(
                'Ordner config/ ist vom Web aus nicht prüfbar.',
                CheckLine::YELLOW,
                'Nach dem Einrichten /config/config.php im Browser aufrufen. Erwartet ist 403 oder 404.',
            );
        }
        if ($result['status'] === 200 && $result['body'] !== '') {
            return new CheckLine(
                'Der Ordner config/ ist über das Web lesbar.',
                CheckLine::RED,
                'Das Domainziel muss der Projektordner oder public/ sein. Die .htaccess-Dateien müssen mit hochgeladen sein.',
            );
        }
        if (in_array($result['status'], [403, 404], true)) {
            return new CheckLine('Ordner config/ ist vom Web aus gesperrt', CheckLine::GREEN, '');
        }

        return new CheckLine(
            'Ordner config/ ist vom Web aus nicht eindeutig prüfbar.',
            CheckLine::YELLOW,
            'Nach dem Einrichten /config/config.php im Browser aufrufen. Erwartet ist 403 oder 404.',
        );
    }

    private function headers(Request $request): CheckLine
    {
        $result = $this->probe($request, '/assets/css/tokens.css');
        $nosniff = $result === null ? '' : strtolower($result['headers']['x-content-type-options'] ?? '');
        if ($nosniff === 'nosniff') {
            return new CheckLine('mod_headers setzt die Sicherheitsheader', CheckLine::GREEN, '');
        }

        return new CheckLine(
            'mod_headers ist nicht erkennbar.',
            CheckLine::YELLOW,
            'Die PHP-Seiten setzen die Header selbst. Statische Dateien dann nicht. Im Kundenmenü mod_headers einschalten, wenn es angeboten wird.',
        );
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}|null
     */
    private function probe(Request $request, string $path): ?array
    {
        $origin = $this->origin($request);
        if ($origin === null) {
            return null;
        }

        return ($this->web ?? new WebProbe())->fetch($origin . $path);
    }

    private function origin(Request $request): ?string
    {
        $host = $request->server['HTTP_HOST'] ?? '';
        if (!is_string($host)) {
            return null;
        }
        $named = preg_match('/^[A-Za-z0-9.-]+(?::\d{1,5})?$/', $host) === 1;
        $bracket = preg_match('/^\[[0-9A-Fa-f:]+\](?::\d{1,5})?$/', $host) === 1;
        if (!$named && !$bracket) {
            return null;
        }

        return ($this->transport->isSecure($request) ? 'https://' : 'http://') . $host;
    }

    private function isLoaded(string $extension): bool
    {
        if ($this->loaded === null) {
            return extension_loaded($extension);
        }

        return ($this->loaded)($extension);
    }
}
