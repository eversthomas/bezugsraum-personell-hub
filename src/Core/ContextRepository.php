<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Kontexte (Arbeit, Gremium, …) sind gemeinsame Stammdaten aller Module.
 */
final class ContextRepository
{
    public function __construct(private readonly Db $db)
    {
    }

    public function exists(string $key): bool
    {
        return $this->db->fetchOne('SELECT `key` FROM contexts WHERE `key` = ?', [$key]) !== null;
    }

    /** @return list<array{key: string, label: string, color: string}> */
    public function all(): array
    {
        $result = [];
        foreach ($this->db->fetchAll('SELECT `key`, label, color FROM contexts ORDER BY sort') as $row) {
            $result[] = ['key' => (string) $row['key'], 'label' => (string) $row['label'], 'color' => (string) $row['color']];
        }

        return $result;
    }

    /** @return list<array{key: string, label: string, color: string, sort: int}> */
    public function allOrdered(): array
    {
        $result = [];
        foreach ($this->db->fetchAll('SELECT `key`, label, color, sort FROM contexts ORDER BY sort, `key`') as $row) {
            $result[] = [
                'key' => (string) $row['key'],
                'label' => (string) $row['label'],
                'color' => (string) $row['color'],
                'sort' => (int) $row['sort'],
            ];
        }

        return $result;
    }

    public function create(string $key, string $label, string $color, int $sort): void
    {
        $this->db->execute(
            'INSERT INTO contexts (`key`, label, color, sort) VALUES (?, ?, ?, ?)',
            [$key, $label, $color, $sort],
        );
    }

    public function update(string $key, string $label, string $color): void
    {
        $this->db->execute('UPDATE contexts SET label = ?, color = ? WHERE `key` = ?', [$label, $color, $key]);
    }

    public function setSort(string $key, int $sort): void
    {
        $this->db->execute('UPDATE contexts SET sort = ? WHERE `key` = ?', [$sort, $key]);
    }

    public function delete(string $key): void
    {
        $this->db->execute('DELETE FROM contexts WHERE `key` = ?', [$key]);
    }

    public function maxSort(): int
    {
        return (int) $this->db->fetchValue('SELECT COALESCE(MAX(sort), 0) FROM contexts');
    }

    /** @return array{sources: int, items: int, links: int} */
    public function usage(string $key): array
    {
        return [
            'sources' => (int) $this->db->fetchValue('SELECT COUNT(*) FROM calendar_sources WHERE context = ?', [$key]),
            'items' => (int) $this->db->fetchValue('SELECT COUNT(*) FROM items WHERE context = ?', [$key]),
            'links' => (int) $this->db->fetchValue('SELECT COUNT(*) FROM quick_links WHERE context = ?', [$key]),
        ];
    }
}
