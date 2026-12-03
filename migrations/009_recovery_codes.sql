-- Einmalcodes für die Anmeldung. Gespeichert wird nur der HMAC, nie der Code.

CREATE TABLE IF NOT EXISTS recovery_codes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code_hash CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    UNIQUE KEY uq_recovery_codes_hash (code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
