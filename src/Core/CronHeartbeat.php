<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Merkt den letzten Cron-Lauf. Liegt unter storage/cache und ist nicht über das Web lesbar.
 */
final class CronHeartbeat
{
    public function __construct(private readonly string $path)
    {
    }

    /**
     * @return array{at: int, trigger: string}|null
     */
    public function read(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }
        $data = include $this->path;
        if (!is_array($data) || !is_int($data['at'] ?? null) || !is_string($data['trigger'] ?? null)) {
            return null;
        }
        if (!in_array($data['trigger'], ['cron', 'request'], true)) {
            return null;
        }

        return ['at' => $data['at'], 'trigger' => $data['trigger']];
    }

    public function write(string $trigger, int $at): void
    {
        $dir = dirname($this->path);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return;
        }
        $stored = $trigger === 'request' ? 'request' : 'cron';
        $php = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(['at' => $at, 'trigger' => $stored], true) . ";\n";
        RestrictedFile::put($this->path, $php);
    }

    public function due(int $now, int $intervalSeconds): bool
    {
        $read = $this->read();
        if ($read === null) {
            return true;
        }

        return ($now - $read['at']) >= $intervalSeconds;
    }
}
