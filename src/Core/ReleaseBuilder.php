<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Baut das Release-ZIP nach build/. Der Ordner im Archiv heißt immer personal-hub/.
 */
final class ReleaseBuilder
{
    public function __construct(private readonly string $root)
    {
    }

    /** @return array{zip: string, sha256: string} */
    public function build(ReleaseTag $tag, string $outputDir): array
    {
        $root = rtrim($this->root, '/');
        if (!is_file($root . '/vendor/autoload.php')) {
            throw new \RuntimeException('vendor/ fehlt. Zuerst composer install --no-dev ausführen.');
        }
        if (!is_file($root . '/storage/.htaccess')) {
            throw new \RuntimeException('storage/.htaccess fehlt.');
        }

        $outputDir = rtrim($outputDir, '/');
        if (!is_dir($outputDir) && !mkdir($outputDir, 0755, true) && !is_dir($outputDir)) {
            throw new \RuntimeException('Das Ausgabeverzeichnis ließ sich nicht anlegen.');
        }
        $stage = $outputDir . '/personal-hub';
        $this->removeTree($stage);
        $this->copyTree($root, $stage);
        file_put_contents($stage . '/vendor/.htaccess', "Require all denied\n");
        if (!is_dir($stage . '/config/keys') && !mkdir($stage . '/config/keys', 0755, true)) {
            throw new \RuntimeException('config/keys ließ sich nicht anlegen.');
        }
        touch($stage . '/config/keys/.gitkeep');
        foreach (['logs', 'cache', 'sessions', 'uploads'] as $sub) {
            $dir = $stage . '/storage/' . $sub;
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                throw new \RuntimeException('storage/' . $sub . ' ließ sich nicht anlegen.');
            }
            touch($dir . '/.gitkeep');
        }
        if (!copy($root . '/storage/.htaccess', $stage . '/storage/.htaccess')) {
            throw new \RuntimeException('storage/.htaccess ließ sich nicht kopieren.');
        }

        $zipPath = $outputDir . '/' . $tag->zipBasename();
        $shaPath = $zipPath . '.sha256';
        if (is_file($zipPath)) {
            unlink($zipPath);
        }
        if (is_file($shaPath)) {
            unlink($shaPath);
        }
        $this->zip($stage, $zipPath);
        $hash = hash_file('sha256', $zipPath);
        if ($hash === false) {
            throw new \RuntimeException('Die Prüfsumme ließ sich nicht berechnen.');
        }
        file_put_contents($shaPath, $hash . '  ' . $tag->zipBasename() . "\n");

        return ['zip' => $zipPath, 'sha256' => $shaPath];
    }

    private function excluded(string $relative): bool
    {
        $base = basename($relative);
        if (in_array($base, ['.git', '.github', '.cursor', 'tests', 'build', '.phpunit.cache'], true)) {
            return true;
        }
        if (in_array($relative, [
            'docs',
            'README.md',
            'CHANGELOG.md',
            'phpunit.xml',
            'phpunit.xml.dist',
            'phpstan.neon',
            '.php-cs-fixer.dist.php',
            '.php-cs-fixer.cache',
            'config/config.php',
        ], true)) {
            return true;
        }

        return str_starts_with($relative, 'docs/')
            || $relative === 'storage'
            || str_starts_with($relative, 'storage/')
            || $relative === 'config/keys'
            || str_starts_with($relative, 'config/keys/');
    }

    private function copyTree(string $from, string $to, string $relative = ''): void
    {
        if (!is_dir($to) && !mkdir($to, 0755, true) && !is_dir($to)) {
            throw new \RuntimeException('Das Zielverzeichnis ließ sich nicht anlegen.');
        }
        $names = scandir($from);
        if ($names === false) {
            throw new \RuntimeException('Die Quelle ließ sich nicht lesen.');
        }
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $rel = $relative === '' ? $name : $relative . '/' . $name;
            if ($this->excluded($rel)) {
                continue;
            }
            $src = $from . '/' . $name;
            $dst = $to . '/' . $name;
            if (is_dir($src)) {
                $this->copyTree($src, $dst, $rel);
                continue;
            }
            if (!copy($src, $dst)) {
                throw new \RuntimeException('Eine Datei ließ sich nicht kopieren.');
            }
        }
    }

    private function zip(string $stage, string $zipPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Das ZIP ließ sich nicht anlegen.');
        }
        $this->addDir($zip, $stage, 'personal-hub');
        $zip->close();
    }

    private function addDir(\ZipArchive $zip, string $dir, string $prefix): void
    {
        $names = scandir($dir);
        if ($names === false) {
            throw new \RuntimeException('Das Staging-Verzeichnis ließ sich nicht lesen.');
        }
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . '/' . $name;
            $entry = $prefix . '/' . $name;
            if (is_dir($path)) {
                $zip->addEmptyDir($entry);
                $this->addDir($zip, $path, $entry);
                continue;
            }
            if (!$zip->addFile($path, $entry)) {
                throw new \RuntimeException('Eine Datei ließ sich nicht ins ZIP legen.');
            }
        }
    }

    private function removeTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $names = scandir($dir);
        if ($names === false) {
            return;
        }
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $path = $dir . '/' . $name;
            if (is_dir($path)) {
                $this->removeTree($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
