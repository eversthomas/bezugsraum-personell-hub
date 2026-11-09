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

Voraussetzungen: Apache mit `mod_rewrite` und erlaubter `.htaccess`. PHP ab 8.3 mit den Erweiterungen, die der Installer prüft: `pdo_mysql`, `sodium`, `gd`, `intl`, `curl`, `mbstring`, `openssl`.

1. Unter Releases das ZIP und die Datei `.sha256` laden. Der Dateiname folgt dem Tag, zum Beispiel `personal-hub-v0.1.0.zip`. Im Archiv heißt der Ordner immer `personal-hub/`, ohne Version. Prüfsumme:
   - macOS: `shasum -a 256 -c personal-hub-v0.1.0.zip.sha256`
   - Linux: `sha256sum -c personal-hub-v0.1.0.zip.sha256`
   - Windows (PowerShell): `Get-FileHash personal-hub-v0.1.0.zip -Algorithm SHA256` und mit der Prüfsummendatei vergleichen
2. Subdomain anlegen. Das Domainziel ist `personal-hub/public`. SSL an. PHP mindestens 8.3.
3. Leere Datenbank anlegen.
4. ZIP hochladen und entpacken. Versteckte Dateien (`.htaccess`) müssen mit hochgeladen werden. `storage/` und `config/` müssen für PHP beschreibbar sein.
5. `/einrichten` öffnen. Den Einrichtungscode aus `storage/install-code.txt` per FTP lesen und eintragen. Der Code gilt 15 Minuten. Die App-Adresse muss mit `https://` beginnen.
6. Datenbank, Benutzer und Zwei-Faktor einrichten.
7. Die Cron-Zugangsdaten erscheinen nur einmal. Sofort beim Hoster eintragen: HTTPS, jede Minute.

Eine 403 direkt nach dem Hochladen heißt meist: das Domainziel zeigt nicht auf `personal-hub/public`.

Update: zuerst die Datenbank sichern, dann das neue ZIP über den bestehenden Ordner `personal-hub/` entpacken. Das Domainziel bleibt. Der Ablauf steht in [docs/deployment.md](docs/deployment.md).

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
