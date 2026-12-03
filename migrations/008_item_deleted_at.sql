-- Löschmarkierung, getrennt von archived_at (aufbewahrt). Alle Zeiten in UTC.
-- Der Server kennt kein ADD COLUMN IF NOT EXISTS. Die Prüfung macht die Anweisung wiederholbar.

SET @add_deleted_at = (
    SELECT IF(
        EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = 'items' AND column_name = 'deleted_at'
        ),
        'DO 0',
        'ALTER TABLE items ADD COLUMN deleted_at DATETIME NULL AFTER archived_at'
    )
);
PREPARE ph_add_deleted_at FROM @add_deleted_at;
EXECUTE ph_add_deleted_at;
DEALLOCATE PREPARE ph_add_deleted_at;

SET @add_deleted_idx = (
    SELECT IF(
        EXISTS (
            SELECT 1 FROM information_schema.statistics
            WHERE table_schema = DATABASE() AND table_name = 'items' AND index_name = 'idx_items_deleted'
        ),
        'DO 0',
        'ALTER TABLE items ADD INDEX idx_items_deleted (deleted_at)'
    )
);
PREPARE ph_add_deleted_idx FROM @add_deleted_idx;
EXECUTE ph_add_deleted_idx;
DEALLOCATE PREPARE ph_add_deleted_idx;
