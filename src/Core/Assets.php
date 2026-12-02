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

    public function __construct(private readonly string $publicDir)
    {
    }

    public static function shared(): self
    {
        static $instance = null;

        return $instance ??= new self(dirname(__DIR__, 2) . '/public');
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

        $data = '';
        foreach ($files as $file) {
            $data .= $file . "\n" . (string) file_get_contents($this->publicDir . $file) . "\n";
        }
        $this->fingerprint = $fingerprint;
        $this->version = substr(hash('sha256', $data), 0, 12);

        return $this->version;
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
