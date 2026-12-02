# ADR 0016: Sicherung mit Passphrase, Tageskopie, Wiederherstellung im Installer

Status: angenommen.

## Kontext

Schlüssel, Datenbank und Uploads liegen auf demselben Server. Ohne `config/keys/app.key` sind ICS-Adressen, der GitHub-Token und das TOTP-Geheimnis nicht lesbar. Eine beschriebene Sicherung ist kein geprüfter Weg zurück. Vor der Notiz-Migration braucht es eine Datei, die außer Haus liegen kann. Der Hoster bietet der Anwendung keine Shell für `mysqldump`. Der tägliche Cron kann keine Passphrase erfragen.

## Entscheidung

Die herunterladbare Sicherung ist JSON der fachlichen Tabellen, die Dateien aus `storage/uploads/`, `app.key` und eine Versionsdatei. Verschlüsselt wird mit libsodium: `crypto_pwhash` mit hohem Aufwand, danach `crypto_secretstream`. Die Passphrase wird nicht gespeichert.

Nicht enthalten sind Programmcode, `config.php`, Sitzungen, Cache, Logs, `login_attempts`, `calendar_events` und `event_reminders_sent`.

Die Tageskopie schreibt der Minuten-Cron nach `storage/backups/`, verschlüsselt mit `config/keys/backup.key`, und behält sieben Tage und vier Wochen. Der Seiten-Nachlauf startet sie nicht. Sie ist der Schutz gegen einen beschädigten Bestand auf demselben Server. Den Schutz gegen den Verlust des Servers leistet nur die heruntergeladene Datei.

Die Wiederherstellung sitzt im Installer, solange `config.php` fehlt, nach der Datenbankprüfung. Sie füllt leere Tabellen, schreibt `app.key` und überspringt das Anlegen eines Benutzers, wenn die Sicherung einen enthält. Eine Sicherung, die neuer ist als der installierte Code, wird abgelehnt.

Die herunterladbare Datei für das heutige Schema entsteht vor der Notiz-Migration. Cron und Installer-Weg folgen, sobald die neuen Tabellen feststehen.

## Folgen

Eine vergessene Passphrase macht die heruntergeladene Datei unbrauchbar. Die Anwendung kann sie nicht zurücksetzen. Wer nur die Tageskopie hat und den Server verliert, hat den Schlüssel mit verloren. Termine fehlen nach dem Einspielen, bis der Quellenabruf sie neu holt.
