<?php

declare(strict_types=1);

namespace App\Core;

use App\Calendar\Palette;

/**
 * Kontexte umbenennen und neu anlegen. Der Schlüssel bleibt, nur die Anzeige ändert sich.
 */
final class ContextService
{
    public function __construct(private readonly ContextRepository $contexts)
    {
    }

    /** @return list<array{key: string, label: string, color: string, sort: int}> */
    public function all(): array
    {
        return $this->contexts->allOrdered();
    }

    public function create(string $label, string $color): string
    {
        $label = $this->label($label);
        $color = $this->color($color);
        $key = $this->uniqueKey($this->slug($label));
        $this->contexts->create($key, $label, $color, $this->contexts->maxSort() + 10);

        return $key;
    }

    public function update(string $key, string $label, string $color): void
    {
        if (!$this->contexts->exists($key)) {
            throw new \InvalidArgumentException('Kontext nicht gefunden.');
        }
        $this->contexts->update($key, $this->label($label), $this->color($color));
    }

    public function move(string $key, int $direction): void
    {
        $rows = $this->contexts->allOrdered();
        $index = null;
        foreach ($rows as $i => $row) {
            if ($row['key'] === $key) {
                $index = $i;
            }
        }
        if ($index === null) {
            throw new \InvalidArgumentException('Kontext nicht gefunden.');
        }
        $neighbor = $index + ($direction < 0 ? -1 : 1);
        if (!isset($rows[$neighbor])) {
            return;
        }
        $this->contexts->setSort($rows[$index]['key'], $rows[$neighbor]['sort']);
        $this->contexts->setSort($rows[$neighbor]['key'], $rows[$index]['sort']);
    }

    public function delete(string $key): void
    {
        if (!$this->contexts->exists($key)) {
            throw new \InvalidArgumentException('Kontext nicht gefunden.');
        }
        $usage = $this->contexts->usage($key);
        $parts = [];
        if ($usage['sources'] > 0) {
            $parts[] = $usage['sources'] . ' Kalenderquelle' . ($usage['sources'] === 1 ? '' : 'n');
        }
        if ($usage['items'] > 0) {
            $parts[] = $usage['items'] === 1 ? '1 Eintrag' : $usage['items'] . ' Einträge';
        }
        if ($usage['links'] > 0) {
            $parts[] = $usage['links'] . ' Schnellzugriff' . ($usage['links'] === 1 ? '' : 'e');
        }
        if ($parts !== []) {
            throw new \InvalidArgumentException('Der Kontext wird noch verwendet: ' . implode(', ', $parts) . '.');
        }
        $this->contexts->delete($key);
    }

    private function label(string $label): string
    {
        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 80) {
            throw new \InvalidArgumentException('Bitte eine Bezeichnung (höchstens 80 Zeichen) angeben.');
        }

        return $label;
    }

    private function color(string $color): string
    {
        $hex = Palette::COLORS[$color]['hex'] ?? '';
        if ($hex === '' || !Palette::isKnown($hex)) {
            throw new \InvalidArgumentException('Bitte eine Farbe aus der Auswahl nehmen.');
        }

        return $hex;
    }

    private function slug(string $label): string
    {
        $text = strtr(mb_strtolower($label), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        $text = substr($text, 0, 40);

        return $text === '' ? 'kontext' : $text;
    }

    private function uniqueKey(string $base): string
    {
        $key = $base;
        $n = 2;
        while ($this->contexts->exists($key)) {
            $suffix = '-' . $n;
            $key = substr($base, 0, 40 - strlen($suffix)) . $suffix;
            $n++;
        }

        return $key;
    }
}
