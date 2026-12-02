<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Version der statischen Dateien. Der Hash hängt an CSS-, JS- und Schrift-URLs
 * und an der Service-Worker-Registrierung. Jede geänderte Datei ergibt einen
 * neuen Hash, ohne dass eine Versionsnummer von Hand gesetzt wird.
 */
final class Assets
{
    /** Dateien, die der Service Worker vorhält. offline.html ohne Query, der Rest mit ?v=. */
    public const PRECACHE = [
        '/assets/css/base.css',
        '/assets/css/components.css',
        '/assets/css/shell.css',
        '/assets/css/tokens.css',
        '/assets/css/views.css',
        '/assets/fonts/atkinson-hyperlegible-next-latin-ext-wght-normal.woff2',
        '/assets/fonts/atkinson-hyperlegible-next-latin-wght-normal.woff2',
        '/assets/js/capture.js',
        '/assets/js/theme.js',
        '/offline.html',
    ];

    private ?string $version = null;

    private string $fingerprint = '';

    public function __construct(private readonly string $publicDir, private readonly ?string $cacheFile = null)
    {
    }

    public static function shared(): self
    {
        static $instance = null;

        return $instance ??= new self(
            dirname(__DIR__, 2) . '/public',
            dirname(__DIR__, 2) . '/storage/cache/asset-version.json',
        );
    }

    public function url(string $path): string
    {
        if (!str_starts_with($path, '/assets/') || !in_array($path, $this->files(), true)) {
            throw new \InvalidArgumentException('Unbekannte Asset-Datei.');
        }

        return $path . '?v=' . $this->version();
    }

    public function version(): string
    {
        $files = $this->files();
        $fingerprint = '';
        foreach ($files as $file) {
            $absolute = $this->publicDir . $file;
            $fingerprint .= $file . ':' . filemtime($absolute) . ':' . filesize($absolute) . ';';
        }
        if ($this->version !== null && $this->fingerprint === $fingerprint) {
            return $this->version;
        }
        $cached = $this->readCache();
        if ($cached !== null && $cached['fingerprint'] === $fingerprint) {
            $this->fingerprint = $fingerprint;
            $this->version = $cached['version'];

            return $this->version;
        }

        $data = '';
        foreach ($files as $file) {
            $data .= $file . "\n" . (string) file_get_contents($this->publicDir . $file) . "\n";
        }
        $this->fingerprint = $fingerprint;
        $this->version = substr(hash('sha256', $data), 0, 12);
        $this->writeCache($fingerprint, $this->version);

        return $this->version;
    }

    /** @return array{fingerprint: string, version: string}|null */
    private function readCache(): ?array
    {
        if ($this->cacheFile === null || !is_file($this->cacheFile)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($this->cacheFile), true);
        if (!is_array($data) || !is_string($data['fingerprint'] ?? null) || !is_string($data['version'] ?? null)) {
            return null;
        }
        if (preg_match('/^[a-f0-9]{12}$/', $data['version']) !== 1) {
            return null;
        }

        return ['fingerprint' => $data['fingerprint'], 'version' => $data['version']];
    }

    private function writeCache(string $fingerprint, string $version): void
    {
        if ($this->cacheFile === null) {
            return;
        }
        $dir = dirname($this->cacheFile);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }
        try {
            RestrictedFile::put($this->cacheFile, json_encode(
                ['fingerprint' => $fingerprint, 'version' => $version],
                JSON_THROW_ON_ERROR,
            ));
        } catch (\Throwable) {
            // Ohne Cache bleibt die Seite benutzbar, der Hash wird dann jedes Mal neu gebildet.
        }
    }

    /** @return list<string> */
    public function files(): array
    {
        $found = [];
        foreach (['/assets/css' => 'css', '/assets/js' => 'js', '/assets/fonts' => 'woff2'] as $dir => $extension) {
            $paths = glob($this->publicDir . $dir . '/*.' . $extension) ?: [];
            sort($paths);
            foreach ($paths as $path) {
                $found[] = $dir . '/' . basename($path);
            }
        }
        foreach (['/offline.html', '/sw.js'] as $file) {
            if (!is_file($this->publicDir . $file)) {
                throw new \RuntimeException('Asset fehlt: ' . $file);
            }
            $found[] = $file;
        }

        return $found;
    }
}
