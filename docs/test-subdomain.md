# Subdomain-Test

Checkliste für alles seit v0.1.0, bevor die Fassung als v0.2.0 auf die Subdomain kommt. Kein Git-Tag in diesem Schritt. Haken erst setzen, wenn der Punkt auf der Subdomain gesehen wurde, nicht nur lokal.

Die Datenbank lokal ist MySQL. Die CI prüft MariaDB 10.11. Auf All-Inkl die Version aus dem KAS notieren: ________

## Erreichbarkeit

- [ ] HTTPS der Subdomain ist gültig. Die Startadresse ohne Login zeigt die Anmeldung.
- [ ] `/storage/reset-code.txt` antwortet mit 403 oder 404.
- [ ] `/storage/allow-remote-db` antwortet mit 403 oder 404.
- [ ] `/config/` antwortet mit 403 oder 404.
- [ ] `/.git` antwortet mit 403 oder 404.
- [ ] Eine unbekannte Adresse zeigt die Anwendung nicht mit einem Verzeichnislisting.

## Einrichtung

- [ ] Installer: Systemprüfung, Datenbank nur lokal, Benutzer mit Passwort und TOTP.
- [ ] Im TOTP-Schritt stehen Google Authenticator, Microsoft Authenticator, 2FAS und Bitwarden, mit dem Tipp zu Synchronisierung oder Sicherung.
- [ ] „Codes sichern und abschließen“ speichert die zehn Codes erst nach der Bestätigung.
- [ ] „Überspringen – im Notfall nutze ich den Datei-Reset“ schließt ohne Codes ab. Der Leitstand weist dann nicht auf fehlende Codes hin.
- [ ] Danach antwortet der Installer mit 404.

## Cron

- [ ] Unter Sicherheit den Cron-Zugang erzeugen und im KAS eintragen: jede Minute, HTTPS, HTTP-Benutzer und HTTP-Passwort.
- [ ] Ein Aufruf ohne Zugang kommt nicht durch. Mit Zugang kommt eine kurze Antwort ohne Fehler.
- [ ] Unter Sicherheit steht danach ein letzter Lauf. Ohne echten Cron bleibt der Hinweis auf den Nachlauf nach angemeldeten Seiten.

## Gestaltung

- [ ] Hell und dunkel: Leitstand, Kalender, Aufgaben, Inbox. Umschalten über die Kopfzeile, auch nach dem Neuladen.
- [ ] Kontextspalte ab 1280 px offen, darunter zu. Mini-Monat und der heutige Tag kommen aus echten Quellen. Ein Tag im Mini-Monat öffnet den Kalender auf diesem Tag.
- [ ] Nächste Termine: Tag als Zwischenzeile, darunter Uhrzeit und Titel, die Quelle dezent. Ganztägig heißt „ganztägig“. Gleiche Start- und Endzeit nur eine Uhrzeit.
- [ ] Ein langes Wort bleibt in der Karte. Eine Inbox-Vorschau auf dem Leitstand endet nach zwei Zeilen mit Auslassung.
- [ ] Dieselben Seiten bei schmalem Fenster, etwa Handybreite, ohne Überlauf.

## PWA und Festhalten

- [ ] Installation auf dem Handy. Nach einem Update mit neuem Asset-Hash lädt die installierte App die neuen Dateien.
- [ ] Taste `f` öffnet Festhalten auf dem Leitstand. In den Einstellungen unter Sicherheit lässt sie sich ausschalten.
- [ ] Auf dem Handy: Festhalten über den Knopf, Text und Foto.

## Löschen und Zugang

- [ ] Inbox: Löschen blendet den Eintrag aus, Rückgängig holt ihn zurück. Nach einem Tag räumt der Cron die Zeile und die Fotos.
- [ ] Datei-Reset nur mit beiden Dateien: `storage/reset-access` anlegen, Code aus `storage/reset-code.txt` (Rechte 0600), neues Passwort und neuer Authenticator. Falsche Codes sperren wie die Anmeldung. Danach sind beide Dateien weg.
- [ ] Ein Wiederherstellungscode gilt einmal und führt zu Sicherheit.

## Namen

- [ ] Kalenderquelle: Name, Farbe und Kontext ändern, der Link bleibt der bisherige Hinweis. Link ersetzen geht weiterhin extra.
- [ ] Kontexte: umbenennen, Farbe, Reihenfolge, neu anlegen. Löschen eines benutzten Kontexts nennt die Stelle. Der Schlüssel in der Datenbank bleibt beim Umbenennen gleich.
