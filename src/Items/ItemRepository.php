<?php

declare(strict_types=1);

namespace App\Items;

use App\Core\Db;

final class ItemRepository
{
    public function __construct(private readonly Db $db)
    {
    }

    public function insert(string $origin, string $title, string $body, ?string $clientUuid, string $now): int
    {
        $this->db->execute(
            'INSERT INTO items (type, origin, title, body, client_uuid, created_at, updated_at) '
            . "VALUES ('inbox', ?, ?, ?, ?, ?, ?)",
            [$origin, $title, $body, $clientUuid, $now, $now],
        );

        return $this->db->lastInsertId();
    }

    public function findByClientUuid(string $uuid): ?Item
    {
        $row = $this->db->fetchOne('SELECT * FROM items WHERE client_uuid = ?', [$uuid]);

        return $row === null ? null : $this->hydrate($row);
    }

    public function find(int $id): ?Item
    {
        $row = $this->db->fetchOne('SELECT * FROM items WHERE id = ?', [$id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /** @return list<Item> */
    public function byType(string $type, int $limit = 200): array
    {
        $rows = $this->db->fetchAll(
            'SELECT * FROM items WHERE type = ? AND archived_at IS NULL AND deleted_at IS NULL ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(1000, $limit)),
            [$type],
        );

        return array_map($this->hydrate(...), $rows);
    }

    public function countByType(string $type): int
    {
        return (int) $this->db->fetchValue('SELECT COUNT(*) FROM items WHERE type = ? AND archived_at IS NULL AND deleted_at IS NULL', [$type]);
    }

    public function sort(int $id, string $type, ?string $context, ?string $dueDate, string $now): bool
    {
        return $this->db->execute(
            'UPDATE items SET type = ?, context = ?, due_date = ?, updated_at = ? WHERE id = ?',
            [$type, $context, $dueDate, $now, $id],
        ) === 1;
    }

    public function create(string $type, string $title, string $body, ?string $context, ?string $dueDate, ?string $recurrence, string $now): int
    {
        $this->db->execute(
            'INSERT INTO items (type, origin, title, body, context, due_date, recurrence, created_at, updated_at) '
            . "VALUES (?, 'text', ?, ?, ?, ?, ?, ?, ?)",
            [$type, $title, $body, $context, $dueDate, $recurrence, $now, $now],
        );

        return $this->db->lastInsertId();
    }

    public function update(int $id, string $title, string $body, ?string $context, ?string $dueDate, ?string $recurrence, string $now): void
    {
        $this->db->execute(
            'UPDATE items SET title = ?, body = ?, context = ?, due_date = ?, recurrence = ?, updated_at = ? '
            . 'WHERE id = ? AND type IN (\'task\', \'note\')',
            [$title, $body, $context, $dueDate, $recurrence, $now, $id],
        );
    }

    public function markDone(int $id, string $now): void
    {
        $this->db->execute('UPDATE items SET done_at = ?, updated_at = ? WHERE id = ?', [$now, $now, $id]);
    }

    public function reopen(int $id, string $now): void
    {
        $this->db->execute('UPDATE items SET done_at = NULL, updated_at = ? WHERE id = ?', [$now, $id]);
    }

    public function setDue(int $id, string $dueDate, string $now): void
    {
        $this->db->execute('UPDATE items SET due_date = ?, updated_at = ? WHERE id = ?', [$dueDate, $now, $id]);
    }

    /** @return list<Item> offene Aufgaben, optional eines Kontexts */
    public function openTasks(?string $context): array
    {
        $sql = "SELECT * FROM items WHERE type = 'task' AND done_at IS NULL AND archived_at IS NULL AND deleted_at IS NULL";
        $params = [];
        if ($context !== null) {
            $sql .= ' AND context = ?';
            $params[] = $context;
        }
        $sql .= ' ORDER BY due_date IS NULL, due_date, created_at, id';

        return array_map($this->hydrate(...), $this->db->fetchAll($sql, $params));
    }

    /** @return list<Item> */
    public function doneTasks(int $limit = 15): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM items WHERE type = 'task' AND done_at IS NOT NULL AND archived_at IS NULL AND deleted_at IS NULL "
            . 'ORDER BY done_at DESC LIMIT ' . max(1, min(100, $limit)),
        );

        return array_map($this->hydrate(...), $rows);
    }

    /**
     * Sucht in Titel und Text. $type ist note, task oder inbox.
     * Aufgaben nur, solange sie offen sind.
     *
     * @return list<Item>
     */
    public function searchType(string $type, string $query, int $limit): array
    {
        if (!in_array($type, ['note', 'task', 'inbox'], true) || $query === '') {
            return [];
        }
        $like = '%' . addcslashes($query, '\\%_') . '%';
        $sql = 'SELECT * FROM items WHERE type = ? AND archived_at IS NULL AND deleted_at IS NULL AND (title LIKE ? OR body LIKE ?)';
        if ($type === 'task') {
            $sql .= ' AND done_at IS NULL';
        }
        $sql .= ' ORDER BY updated_at DESC, id DESC LIMIT ' . max(1, min(20, $limit));

        return array_map($this->hydrate(...), $this->db->fetchAll($sql, [$type, $like, $like]));
    }

    /** @return list<Item> */
    public function searchNotes(string $query, ?string $context): array
    {
        $sql = "SELECT * FROM items WHERE type = 'note' AND archived_at IS NULL AND deleted_at IS NULL";
        $params = [];
        if ($query !== '') {
            $like = '%' . addcslashes($query, '\\%_') . '%';
            $sql .= ' AND (title LIKE ? OR body LIKE ?)';
            array_push($params, $like, $like);
        }
        if ($context !== null) {
            $sql .= ' AND context = ?';
            $params[] = $context;
        }
        $sql .= ' ORDER BY updated_at DESC, id DESC LIMIT 300';

        return array_map($this->hydrate(...), $this->db->fetchAll($sql, $params));
    }

    /** @return list<Item> offene Aufgaben mit Fälligkeit bis einschließlich $untilDate */
    public function tasksDueUntil(string $untilDate): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM items WHERE type = 'task' AND done_at IS NULL AND archived_at IS NULL AND deleted_at IS NULL "
            . 'AND due_date IS NOT NULL AND due_date <= ? ORDER BY due_date, id LIMIT 200',
            [$untilDate],
        );

        return array_map($this->hydrate(...), $rows);
    }

    /**
     * Beansprucht eine Erinnerung genau einmal. Gibt true zurück, wenn dieser Aufruf sie bekommen hat.
     */
    public function claimReminder(int $itemId, string $remindAt, string $now, bool $silent): bool
    {
        $this->db->execute('INSERT IGNORE INTO reminders (item_id, remind_at) VALUES (?, ?)', [$itemId, $remindAt]);

        return $this->db->execute(
            'UPDATE reminders SET sent_at = ?, attempts = attempts + 1 WHERE item_id = ? AND remind_at = ? AND sent_at IS NULL AND attempts < 3',
            [$now, $itemId, $remindAt],
        ) === 1 && !$silent;
    }

    /** Gibt eine beanspruchte Erinnerung frei (Versand ist gescheitert), damit der nächste Lauf es erneut versucht. */
    public function releaseReminder(int $itemId, string $remindAt): void
    {
        $this->db->execute('UPDATE reminders SET sent_at = NULL WHERE item_id = ? AND remind_at = ?', [$itemId, $remindAt]);
    }

    public function purgeReminders(string $before): void
    {
        $this->db->execute('DELETE FROM reminders WHERE sent_at IS NOT NULL AND sent_at < ?', [$before]);
    }

    /** @return list<array<string, mixed>> alle Einträge für den Export */
    public function exportAll(): array
    {
        return $this->db->fetchAll('SELECT id, type, origin, title, body, context, due_date, recurrence, done_at, archived_at, created_at, updated_at FROM items ORDER BY id');
    }

    public function delete(int $id): bool
    {
        return $this->db->execute('DELETE FROM items WHERE id = ?', [$id]) === 1;
    }

    /** Markiert einen Eintrag als gelöscht. archived_at bleibt unberührt, Dateien auch. */
    public function markDeleted(int $id, string $now): bool
    {
        return $this->db->execute(
            'UPDATE items SET deleted_at = ?, updated_at = ? WHERE id = ? AND deleted_at IS NULL',
            [$now, $now, $id],
        ) === 1;
    }

    public function restore(int $id, string $now): bool
    {
        return $this->db->execute(
            'UPDATE items SET deleted_at = NULL, updated_at = ? WHERE id = ? AND deleted_at IS NOT NULL',
            [$now, $id],
        ) === 1;
    }

    /** @return list<int> */
    public function idsDeletedBefore(string $before): array
    {
        $ids = [];
        foreach ($this->db->fetchAll(
            'SELECT id FROM items WHERE deleted_at IS NOT NULL AND deleted_at < ? ORDER BY id',
            [$before],
        ) as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Item
    {
        return new Item(
            (int) $row['id'],
            (string) $row['type'],
            (string) $row['origin'],
            (string) $row['title'],
            (string) $row['body'],
            $row['context'] === null ? null : (string) $row['context'],
            $row['due_date'] === null ? null : (string) $row['due_date'],
            (string) $row['created_at'],
            $row['recurrence'] === null ? null : (string) $row['recurrence'],
            $row['done_at'] === null ? null : (string) $row['done_at'],
            (string) $row['updated_at'],
        );
    }
}
