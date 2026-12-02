<?php

declare(strict_types=1);

namespace App\Install;

/**
 * Datenbank-Host für die Einrichtung.
 * Ohne storage/allow-remote-db nur dieser Rechner: localhost, 127.0.0.1, ::1, jeweils mit Port, oder ein Unix-Socket.
 * Verglichen wird die Zeichenkette, nicht das aufgelöste DNS.
 */
final class DatabaseHost
{
    public function __construct(private readonly bool $allowRemote)
    {
    }

    public static function allowsRemote(string $root): bool
    {
        return is_file($root . '/storage/allow-remote-db');
    }

    /**
     * @return array{host: string, port: int}|null
     */
    public function accept(string $rawHost, string $portText): ?array
    {
        $rawHost = trim($rawHost);
        if ($rawHost === '' || str_contains($rawHost, "\0") || strlen($rawHost) > 200) {
            return null;
        }
        if (str_starts_with($rawHost, '/')) {
            return $this->isSocket($rawHost) ? ['host' => $rawHost, 'port' => 0] : null;
        }

        $split = $this->split($rawHost);
        if ($split === null) {
            return null;
        }
        $port = $split['port'];
        if ($port === null) {
            if (preg_match('/^\d{1,5}$/', trim($portText)) !== 1) {
                return null;
            }
            $port = (int) trim($portText);
        }
        if ($port < 1 || $port > 65535 || !$this->hostAllowed($split['host'])) {
            return null;
        }

        return ['host' => $split['host'], 'port' => $port];
    }

    public function explain(string $rawHost, string $portText): string
    {
        if ($this->accept($rawHost, $portText) !== null) {
            return '';
        }
        $rawHost = trim($rawHost);
        if (str_starts_with($rawHost, '/')) {
            return 'Der Socket-Pfad muss absolut sein, ohne .. und nur aus Buchstaben, Ziffern, Punkt, Unterstrich, Bindestrich und Schrägstrich bestehen.';
        }
        if (!$this->allowRemote && !$this->looksLocal($rawHost)) {
            return 'Die Datenbank muss auf diesem Server liegen (localhost, 127.0.0.1 oder ::1, auch mit Port, oder ein Unix-Socket). Für einen anderen Host die leere Datei storage/allow-remote-db per FTP anlegen.';
        }

        return 'Bitte einen gültigen Host und einen Port zwischen 1 und 65535 angeben.';
    }

    private function isSocket(string $path): bool
    {
        return strlen($path) <= 200
            && !str_contains($path, '..')
            && preg_match('#^/[A-Za-z0-9_./-]{1,199}$#', $path) === 1;
    }

    /**
     * @return array{host: string, port: int|null}|null
     */
    private function split(string $rawHost): ?array
    {
        if (preg_match('/^\[([0-9A-Fa-f:]+)\](?::(\d{1,5}))?$/', $rawHost, $match) === 1) {
            return ['host' => strtolower($match[1]), 'port' => isset($match[2]) ? (int) $match[2] : null];
        }
        if (preg_match('/^::1(?::(\d{1,5}))?$/', $rawHost, $match) === 1) {
            return ['host' => '::1', 'port' => isset($match[1]) ? (int) $match[1] : null];
        }
        if (preg_match('/^([A-Za-z0-9.-]{1,253}):(\d{1,5})$/', $rawHost, $match) === 1) {
            return ['host' => strtolower($match[1]), 'port' => (int) $match[2]];
        }
        if (preg_match('/^[A-Za-z0-9.-]{1,253}$/', $rawHost) === 1) {
            return ['host' => strtolower($rawHost), 'port' => null];
        }

        return null;
    }

    private function hostAllowed(string $host): bool
    {
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        return $this->allowRemote && preg_match('/^[A-Za-z0-9.-]{1,253}$/', $host) === 1;
    }

    private function looksLocal(string $rawHost): bool
    {
        $split = $this->split($rawHost);

        return $split !== null && in_array($split['host'], ['localhost', '127.0.0.1', '::1'], true);
    }
}
