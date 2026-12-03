<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Lesbare Einmalcodes. Ohne 0, o, 1, i und l, damit sie sich nicht verwechseln.
 */
final class RecoveryCode
{
    public const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';
    public const GROUP = 4;
    public const LOGIN_GROUPS = 2;
    public const RESET_GROUPS = 3;
    public const SET_SIZE = 10;

    public static function generate(int $groups): string
    {
        $length = strlen(self::ALPHABET);
        $raw = '';
        for ($i = 0; $i < self::GROUP * $groups; $i++) {
            $raw .= self::ALPHABET[random_int(0, $length - 1)];
        }

        return self::group($raw);
    }

    /** @return list<string> */
    public static function generateSet(int $groups = self::LOGIN_GROUPS): array
    {
        $codes = [];
        while (count($codes) < self::SET_SIZE) {
            $code = self::generate($groups);
            $codes[$code] = $code;
        }

        return array_values($codes);
    }

    public static function normalize(string $input, int $groups): ?string
    {
        $raw = strtolower(str_replace(['-', ' ', "\t"], '', trim($input)));
        $expect = self::GROUP * $groups;
        if (strlen($raw) !== $expect || strspn($raw, self::ALPHABET) !== $expect) {
            return null;
        }

        return self::group($raw);
    }

    private static function group(string $raw): string
    {
        return implode('-', str_split($raw, self::GROUP));
    }
}
