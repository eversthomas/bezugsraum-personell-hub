<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Logger;
use App\Core\Request;
use App\Core\RestrictedFile;
use App\Core\SettingsRepository;

/**
 * Zugang zurücksetzen nur mit Datei und einem Code, der in einer zweiten Datei steht.
 * Die Datei allein öffnet das Formular nicht.
 */
final class AccessReset
{
    public const WINDOW = 3600;
    public const USED_KEY = 'access_reset_used_mtime';
    public const MARKER = 'reset-access';
    public const CODE_FILE = 'reset-code.txt';

    /** @var \Closure(): int */
    private \Closure $clock;

    public function __construct(
        private readonly string $directory,
        private readonly SettingsRepository $settings,
        private readonly Logger $logger,
        ?\Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function markerPath(): string
    {
        return $this->directory . '/' . self::MARKER;
    }

    public function codePath(): string
    {
        return $this->directory . '/' . self::CODE_FILE;
    }

    /**
     * true, wenn das Formular gezeigt werden darf.
     * Abgelaufene oder verwaiste Dateien werden dabei entfernt. Der Grund steht nur im Log.
     */
    public function open(Request $request): bool
    {
        $marker = $this->markerPath();
        if (!is_file($marker)) {
            $this->removeCodeFile();

            return false;
        }
        if (!$this->transportOk($request)) {
            $this->logger->log('info', 'auth.reset_rejected', ['reason' => 'http']);

            return false;
        }

        $mtime = filemtime($marker);
        $now = ($this->clock)();
        if ($mtime === false) {
            $this->logger->log('info', 'auth.reset_rejected', ['reason' => 'unreadable']);

            return false;
        }
        if ($mtime > $now) {
            $this->logger->log('info', 'auth.reset_rejected', ['reason' => 'future']);

            return false;
        }
        if ($now - $mtime >= self::WINDOW) {
            $this->removeBoth();
            $this->logger->log('info', 'auth.reset_rejected', ['reason' => 'expired']);

            return false;
        }
        $used = $this->settings->get(self::USED_KEY);
        if (is_int($used) && $mtime <= $used) {
            $this->logger->log('info', 'auth.reset_rejected', ['reason' => 'used']);

            return false;
        }

        try {
            $this->ensureCode($mtime);
        } catch (\RuntimeException) {
            $this->logger->log('error', 'auth.reset_rejected', ['reason' => 'write']);

            return false;
        }

        return true;
    }

    public function matches(string $input): bool
    {
        $given = RecoveryCode::normalize($input, RecoveryCode::RESET_GROUPS);
        $current = $this->currentCode();

        return $given !== null && $current !== null && hash_equals($current, $given);
    }

    /** @return bool true, wenn danach noch eine der beiden Dateien liegt */
    public function clear(int $mtime): bool
    {
        $markerLeft = is_file($this->markerPath()) && !@unlink($this->markerPath());
        $codeLeft = is_file($this->codePath()) && !@unlink($this->codePath());
        if ($markerLeft) {
            $this->settings->set(self::USED_KEY, $mtime);
            $this->logger->log('info', 'auth.reset_file_kept', ['file' => self::MARKER]);
        }
        if ($codeLeft) {
            $this->logger->log('info', 'auth.reset_file_kept', ['file' => self::CODE_FILE]);
        }

        return $markerLeft || $codeLeft;
    }

    public function markerMtime(): ?int
    {
        $mtime = @filemtime($this->markerPath());

        return $mtime === false ? null : $mtime;
    }

    private function transportOk(Request $request): bool
    {
        if ($request->isHttps()) {
            return true;
        }
        $host = strtolower((string) ($request->server['HTTP_HOST'] ?? $request->server['SERVER_NAME'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        if (str_starts_with($host, '[') && str_contains($host, ']')) {
            $host = substr($host, 1, (int) strpos($host, ']') - 1);
        }

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    private function ensureCode(int $markerMtime): void
    {
        $path = $this->codePath();
        $existing = $this->currentCode();
        $fresh = is_file($path) && filemtime($path) !== false && filemtime($path) >= $markerMtime;
        if ($fresh && $existing !== null) {
            return;
        }
        RestrictedFile::put($path, RecoveryCode::generate(RecoveryCode::RESET_GROUPS) . "\n");
        $this->logger->log('info', 'auth.reset_code_written');
    }

    private function currentCode(): ?string
    {
        if (!is_file($this->codePath())) {
            return null;
        }
        $raw = file_get_contents($this->codePath());

        return is_string($raw) ? RecoveryCode::normalize($raw, RecoveryCode::RESET_GROUPS) : null;
    }

    private function removeCodeFile(): void
    {
        if (is_file($this->codePath()) && !@unlink($this->codePath())) {
            $this->logger->log('info', 'auth.reset_file_kept', ['file' => self::CODE_FILE]);
        }
    }

    private function removeBoth(): void
    {
        if (is_file($this->markerPath())) {
            @unlink($this->markerPath());
        }
        if (is_file($this->codePath())) {
            @unlink($this->codePath());
        }
    }
}
