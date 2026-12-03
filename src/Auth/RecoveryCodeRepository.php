<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Db;

/**
 * Einmalcodes nur als Hash. Eine Installation hat einen Benutzer, deshalb keine user_id.
 */
final class RecoveryCodeRepository
{
    public function __construct(private readonly Db $db)
    {
    }

    /** @param list<string> $hashes */
    public function replace(array $hashes, string $now): void
    {
        $work = function () use ($hashes, $now): void {
            $this->db->execute('DELETE FROM recovery_codes');
            foreach ($hashes as $hash) {
                $this->db->execute(
                    'INSERT INTO recovery_codes (code_hash, created_at) VALUES (?, ?)',
                    [$hash, $now],
                );
            }
        };
        if ($this->db->inTransaction()) {
            $work();

            return;
        }
        $this->db->transaction($work);
    }

    public function issued(): bool
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM recovery_codes') > 0;
    }

    public function remaining(): int
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM recovery_codes WHERE used_at IS NULL');
    }

    public function consume(string $hash, string $now): bool
    {
        return $this->db->execute(
            'UPDATE recovery_codes SET used_at = ? WHERE code_hash = ? AND used_at IS NULL',
            [$now, $hash],
        ) === 1;
    }
}
