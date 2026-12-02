# Personal Hub

Persönliches, selbst gehostetes Organisationstool für eine Person.
Kern: nur lesende Kalender-Gesamtansicht über ICS, Inbox, Aufgaben, Notizen und Push-Erinnerungen.

## Funktionen

- **Leitstand:** Überblick mit Erfassen, Heute, nächsten Terminen, wartender Inbox, fälligen Aufgaben und Schnellzugriff. Kein Kalenderraster. Datum, Uhrzeit und Kalenderwoche stehen in der Kopfzeile.
- **Kalender:** eigene Seite. Tag auf allen Geräten, Woche mit Stundenachse, 2 Wochen und 4 Wochen als Raster ohne Stundenachse auf Desktop und Tablet, Agenda auf allen Geräten und als Standard auf dem Handy.
- **Kalenderquellen:** ICS-Links anlegen, testen, pausieren, ersetzen, entfernen. Links nur verschlüsselt gespeichert.
- **Erfassen und Inbox:** eine Seite. Oben Text, Diktat und Foto, darunter einsortieren oder löschen.
- **Aufgaben und Notizen:** Fälligkeit, Kontext, Wiederholung, Markdown, Suche, JSON-Export.
- **Erinnerungen:** Web Push für fällige Aufgaben und optional vor Terminen.
- **Zeit reservieren:** Vorschläge über alle Kalender, Link in den Zielkalender.
- **Sicherheit:** Passwort plus TOTP, Sperre nach Fehlversuchen, gemerkte Geräte, CSRF, strenge Security-Header.

Ohne Anmeldung liefert die Anwendung die Login-Seite und die Einrichtung, solange sie noch fehlt. Andere Seiten antworten mit 404.

## Installation

Für übliches Shared Hosting. All-Inkl ist ein Beispiel, andere Hoster mit PHP und Cron gehen genauso. Einzelheiten stehen in [docs/deployment.md](docs/deployment.md).

Voraussetzungen: Apache mit erlaubter `.htaccess`. `mod_rewrite` wird gebraucht, wenn das Domainziel der Projektordner ist. PHP ab 8.3 mit den Erweiterungen, die der Installer prüft: `pdo_mysql`, `sodium`, `gd`, `intl`, `curl`, `mbstring`, `openssl`, dazu `gmp` oder `bcmath`.

1. Unter Releases das ZIP und die Datei `.sha256` laden. Der Dateiname folgt dem Tag, zum Beispiel `personal-hub-v0.1.0.zip`. Im Archiv heißt der Ordner immer `personal-hub/`. Prüfsumme prüfen, zum Beispiel auf dem Mac mit `shasum -a 256 -c personal-hub-v0.1.0.zip.sha256`.
2. Subdomain anlegen, SSL für diese Subdomain beim Hoster einschalten, PHP 8.3 oder neuer wählen. Das Domainziel darf der entpackte Ordner oder `personal-hub/public` sein.
3. Eine leere Datenbank auf demselben Server anlegen. Host ist dann `localhost`. Ein anderer Host geht nur mit der leeren Datei `storage/allow-remote-db`, die der Abschluss wieder löscht.
4. ZIP hochladen und entpacken, einschließlich der versteckten Dateien (`.htaccess`). `storage/` und `config/` müssen für PHP beschreibbar sein.
5. Die Subdomain öffnen. Die Systemprüfung abwarten, den Datenbankzugang eintragen und den Benutzer mit Passwort und Authenticator-App anlegen. Danach die Anmeldung. Den Minuten-Cron später unter „Sicherheit“ anlegen. Ohne ihn starten angemeldete Seitenaufrufe die Aufträge frühestens alle fünf Minuten, pünktlich ist nur der echte Cron.

Ohne `mod_rewrite` und mit Domainziel auf dem Projektordner erscheint ein Hinweis statt der Anwendung. Interne Ordner und Dateien wie `.git` oder `.env` bleiben gesperrt.

Update: zuerst die Datenbank sichern, dann das neue ZIP über den bestehenden Ordner `personal-hub/` entpacken. Ein Domainziel auf `public/` bleibt gültig. Der Ablauf steht in [docs/deployment.md](docs/deployment.md).

## Lokal entwickeln

PHP 8.3 oder neuer, Composer 2, MariaDB 10.6 oder neuer. Die PHP-Erweiterungen `pdo_mysql`, `sodium`, `mbstring`, `curl`, `gd` und `openssl` werden gebraucht, empfohlen sind `gmp` oder `bcmath`.

```bash
cp config/config.example.php config/config.php
composer install
php bin/create-key.php
php bin/migrate.php
php bin/create-user.php <benutzername>
php bin/create-vapid.php
php -S localhost:8080 -t public
```

`config/config.php` und `config/keys/` bleiben lokal und werden nicht versioniert. Tests und die Testdatenbank stehen in [docs/entwicklung.md](docs/entwicklung.md).

## Dokumentation

- [Umsetzungskonzept](docs/umsetzungskonzept.md) ist die verbindliche Grundlage.
- [Projektplan](docs/projektplan.md) ist die Reihenfolge der nächsten Pakete.
- [Architekturentscheidungen](docs/adr/), darunter [Cron per HTTPS](docs/adr/0006-cron-per-https-endpunkt.md), [MariaDB](docs/adr/0007-mariadb-statt-sqlite.md), [Kalender und Leitstand](docs/adr/0008-trennung-kalender-leitstand.md), [Installer](docs/adr/0009-installer-im-browser.md).
- [Prototypen](docs/prototyp/) sind die Referenz für Layout, Farben und Abläufe. Ihr Code wird nicht übernommen.

## Haftung

Privates Projekt. Die Software gibt es ohne Gewähr. Es ist keine Unterstützung zugesagt. Die Nutzung erfolgt auf eigenes Risiko. Es gilt die MIT-Lizenz in [LICENSE](LICENSE).
