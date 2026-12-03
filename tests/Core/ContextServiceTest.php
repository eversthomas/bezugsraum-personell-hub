<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\ContextRepository;
use App\Core\ContextService;
use Tests\DbTestCase;

final class ContextServiceTest extends DbTestCase
{
    private ContextService $contexts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->contexts = new ContextService(new ContextRepository($this->db));
    }

    public function testRenameKeepsTheKey(): void
    {
        $this->contexts->update('privat', 'Zuhause', 'rose');

        $row = $this->db->fetchOne('SELECT `key`, label, color FROM contexts WHERE `key` = ?', ['privat']);
        self::assertSame(['privat', 'Zuhause', '#BE185D'], [$row['key'], $row['label'], $row['color']]);
    }

    public function testANewContextGetsAStableKey(): void
    {
        $key = $this->contexts->create('Förderverein', 'teal');
        self::assertSame('foerderverein', $key);
        $again = $this->contexts->create('Förderverein', 'blue');
        self::assertSame('foerderverein-2', $again);
        $this->contexts->update($key, 'Verein neu', 'green');
        self::assertSame($key, $this->db->fetchValue('SELECT `key` FROM contexts WHERE label = ?', ['Verein neu']));
    }

    public function testDeleteRefusesAUsedContextAndNamesThePlace(): void
    {
        $this->db->execute(
            'INSERT INTO items (type, origin, title, body, context, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            ['task', 'text', 'Steuer', '', 'privat', '2026-12-01 00:00:00', '2026-12-01 00:00:00'],
        );

        try {
            $this->contexts->delete('privat');
            self::fail('Der benutzte Kontext hätte stehen bleiben müssen.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('1 Eintrag', $e->getMessage());
        }
        self::assertNotNull($this->db->fetchOne('SELECT `key` FROM contexts WHERE `key` = ?', ['privat']));
    }

    public function testAnUnusedContextCanBeDeleted(): void
    {
        $key = $this->contexts->create('Später', 'violet');
        $this->contexts->delete($key);
        self::assertNull($this->db->fetchOne('SELECT `key` FROM contexts WHERE `key` = ?', [$key]));
    }
}
