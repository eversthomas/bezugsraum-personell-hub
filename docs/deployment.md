# Deployment (All-Inkl oder anderer PHP-Webspace)

Die Anwendung kommt als Release-ZIP auf den Server und wird im Browser eingerichtet. Composer läuft dort nicht. Der Abschnitt „Ohne Installer“ beschreibt den Weg über die Kommandozeile, für den Entwicklungsrechner und für den Fall, dass ein Terminal vorhanden ist.

Voraussetzungen und Prüfliste gelten für beide Wege. Die Einrichtung im Browser steht in [ADR 0010](adr/0010-installation-ohne-code.md). [ADR 0009](adr/0009-installer-im-browser.md) beschreibt den früheren Einrichtungscode und gilt dafür nicht mehr.

## Voraussetzungen

- PHP 8.3 oder neuer mit `pdo_mysql`, `sodium`, `mbstring`, `curl`, `gd`, `intl`, `openssl`. Dazu `gmp` oder `bcmath` für die Push-Verschlüsselung. Älter als 8.3 stoppt die Systemprüfung.
- MariaDB oder MySQL, eine leere Datenbank auf demselben Server. Der Installer nimmt `localhost`, `127.0.0.1` und `::1`, jeweils auch mit Port, und Unix-Socket-Pfade. Ein anderer Host nur, wenn vorher die leere Datei `storage/allow-remote-db` liegt. Der Abschluss löscht sie.
- Lokal läuft MySQL. Die CI prüft gegen MariaDB 10.11. Auf All-Inkl die angezeigte Datenbankversion beim Subdomain-Test notieren. Der Dialekt bleibt bei dem, was beide können. `web-token/jwt-unsecured` liegt nur als mitgeliefertes Paket der JWT-Bibliothek im Baum. Signiert wird VAPID mit ES256. Ungesicherte Tokens werden nicht geprüft.
- Subdomain mit HTTPS. Das SSL-Zertifikat der Subdomain muss beim Hoster aktiv sein, sonst bleibt die Systemprüfung rot. Das Domainziel darf der entpackte Ordner `personal-hub/` oder `personal-hub/public` sein. Der Name der Subdomain ist nicht erratbar.
- Cronjob, der minütlich eine HTTPS-Adresse aufrufen kann, mit HTTP-Benutzer und HTTP-Passwort. Die Zugangsdaten entstehen nach der Anmeldung unter „Sicherheit“, nicht während der Einrichtung. Ohne diesen Cron starten nur angemeldete Seitenaufrufe die Aufträge, frühestens alle fünf Minuten.
- `storage/` für PHP beschreibbar, insbesondere `storage/logs`, `storage/cache`, `storage/sessions`, `storage/uploads`.
- Upload-Limit mindestens 12 MB (`upload_max_filesize`, `post_max_size`), damit Fotos vom Handy ankommen.

## Release erzeugen

Das ZIP entsteht auf GitHub, sobald ein Tag gepusht wird. Der Workflow startet erst, wenn die Qualitätsprüfung für denselben Tag grün ist. Er legt das Release an und hängt `personal-hub-` plus den Tag als `.zip` und als `.zip.sha256` an.

Vorabversion, dann die endgültige Fassung:

1. Den Tag `vX.Y.Z-rc.N` setzen und pushen, zum Beispiel `v0.2.0-rc.1`. GitHub zeigt ihn als Pre-release und nicht als Latest.
2. Das ZIP und die SHA-256-Datei aus diesem Pre-release laden und auf der Subdomain prüfen.
3. Wenn es passt, den Tag `vX.Y.Z` ohne Zusatz setzen, zum Beispiel `v0.2.0`. Das ist ein normales Release und wird Latest. Der rc-Tag bleibt daneben liegen und ersetzt das bestehende Release nicht. Liegt die ZIP-Datei in einem Release schon, bricht der Lauf ab, statt sie zu überschreiben.

Lokal, zum Ansehen ohne Tag: `composer install --no-dev`, danach `php bin/build-release.php v0.2.0-rc.1` oder `composer release -- v0.2.0-rc.1`. Die Dateien liegen unter `build/`. Dieser Ordner gehört nicht ins Repository.

Im ZIP heißt der Ordner immer `personal-hub/`, ohne Version. Der Dateiname des ZIP behält die Version, zum Beispiel `personal-hub-v0.1.0.zip`. So lässt sich ein Update über die bestehende Installation entpacken, ohne das Domainziel zu ändern. Im Ordner liegen `vendor/`, `LICENSE`, `THIRD-PARTY-NOTICES.md` und leere Verzeichnisse `storage/logs`, `storage/cache`, `storage/sessions` und `storage/uploads`. `LICENSE` liegt absichtlich dabei: sie nennt den Urheber, das gehört zur MIT-Lizenz. Nicht darin liegen `docs/`, `README.md`, `CHANGELOG.md`, `.git`, `.github`, `.cursor`, `tests` und die Werkzeuge für Tests und Analyse. `config/config.php` und Schlüsseldateien fehlen ebenfalls.

## Erstinstallation mit Installer

1. Das Release-ZIP aus dem GitHub-Release herunterladen. Es enthält `vendor/`. Es enthält keine `config/config.php`, keine Schlüssel und keinen Inhalt von `storage/`. Die Datei heißt `personal-hub-` plus der Tag, zum Beispiel `personal-hub-v0.1.0.zip`. Der Ordner darin heißt immer `personal-hub/`.
2. Das Archiv entpacken und hochladen, einschließlich der versteckten Dateien (`.htaccess`). `storage/` und `config/` müssen für PHP beschreibbar sein. Das Domainziel darf `personal-hub/` oder `personal-hub/public` sein. Ohne `mod_rewrite` und mit Ziel auf dem Projektordner erscheint ein Hinweis, die Anwendung startet nicht. `/.git`, `/.env` und die internen Ordner antworten mit 403.
3. Die Subdomain im Browser öffnen. Die Systemprüfung zeigt grün, gelb und rot. Rot zuerst beheben. Gelb, zum Beispiel ein nicht erreichbarer Selbsttest oder nicht erkennbares `mod_headers`, hält nicht an. Steht die HTTPS-Zeile rot, das SSL-Zertifikat der Subdomain beim Hoster aktivieren.
4. Datenbankzugang eintragen und die Verbindung prüfen. Danach Benutzername, Passwort (mindestens 12 Zeichen), den Code aus der Authenticator-App und die zehn Wiederherstellungscodes. Die Codes einmal herunterladen und bestätigen. Der Benutzer entsteht erst, wenn der Code stimmt. Schlüssel und VAPID-Schlüssel legt der Installer an. Cron-Zugangsdaten erscheinen hier nicht.
5. Die Anmeldung öffnet sich. Unter „Sicherheit“ den Cron-Zugang erzeugen und im KAS eintragen, wie unter „Cron im KAS“ beschrieben. Die Angaben gibt es nur dieses eine Mal.
6. Der Installer legt `storage/install.lock` an und löscht eine eventuell noch liegende `storage/install-code.txt`, `storage/install-attempts.txt` und `storage/allow-remote-db`. Die Installer-Pfade antworten danach mit 404, solange `config/config.php` existiert. Diese Datei nie löschen, wenn die Einrichtung bleiben soll.
7. Unter „Kalenderquellen“ die ICS-Links eintragen, unter „Benachrichtigungen“ das Gerät aktivieren.

## Zugang verloren

Ohne Passwort und ohne Authenticator-App bleibt ein Wiederherstellungscode. Er wird auf der zweiten Anmeldeseite statt des App-Codes eingegeben, gilt einmal und führt danach zu „Sicherheit“, damit der Authenticator neu eingerichtet werden kann.

Sind Passwort und alle Codes weg, legt man per FTP oder Dateimanager eine leere Datei `storage/reset-access` an. Die App schreibt beim nächsten Aufruf `storage/reset-code.txt` (Rechte 0600) mit einem Code. Die Login-Seite zeigt dann „Zugang zurücksetzen“. Der Code aus der Datei ist der erste Schritt. Die Seite nennt nur den Dateinamen, nicht den Code. Beide Dateien gelten 60 Minuten ab der Änderungszeit von `storage/reset-access`. Eine Datei mit Änderungszeit in der Zukunft ist ungültig. Abgelaufene Dateien werden entfernt. Die Login-Seite sagt nicht, warum der Weg fehlt. Danach neues Passwort, neuer Authenticator und neue Codes. Gespeichert wird erst, wenn der Bestätigungscode stimmt und die Codes als gesichert markiert sind. Andere Sitzungen und gemerkte Geräte enden. Die beiden Dateien werden danach gelöscht. Liegt eine Datei danach noch da, bittet „Sicherheit“, beide per FTP zu entfernen.

Der Weg ist nur über HTTPS erreichbar, außer auf localhost. Falscher Dateicode und falscher Bestätigungscode zählen zur Anmeldesperre. Vor dem ersten Zurücksetzen nach einem Update einmal „Datenbank aktualisieren“ ausführen, sonst fehlt die Tabelle für die Codes.

## Prüfliste nach dem Einrichten

- Ein Datenbank-Host außerhalb von localhost, 127.0.0.1, ::1 und Unix-Sockets wird ohne `storage/allow-remote-db` abgelehnt.
- Nach der Installation antworten `/`, `/einrichten` und `/einrichten/konto` nicht mehr mit dem Installer, solange `config/config.php` existiert.
- `https://<subdomain>/` leitet zur Anmeldung. Jeder andere Pfad ohne Anmeldung antwortet mit 404.
- `https://<subdomain>/config/config.php`, `/src/`, `/vendor/` und `/.git` antworten mit 403 oder 404. Das gilt für ein Domainziel auf dem Projektordner und auf `public/`.
- `https://<subdomain>/robots.txt` enthält `Disallow: /`. Die Antwort enthält `X-Robots-Tag: noindex, nofollow, noarchive`, auch bei statischen Dateien.
- Ohne gültiges Token antwortet `/cron/{token}` mit 404. Mit gültigem Token und ohne HTTP-Zugang antwortet der Endpunkt mit 401 und `WWW-Authenticate`.
- Nach dem ersten Aufruf per HTTPS prüfen, ob das Sitzungscookie `ph_session` das Flag Secure trägt und der HSTS-Header gesendet wird. Fehlt beides, erkennt die App HTTPS nicht; dann `app.trust_proxy` auf true setzen und erneut prüfen. Apache sendet den HSTS-Header zusätzlich aus `public/.htaccess`. Fehlt nur das Secure-Flag, gilt derselbe Schritt.
- Anmeldung auf dem Handy und am Desktop klappt. „Gerät merken“ funktioniert.
- Kalenderquellen zeigen „Aktuell“ nach dem ersten Abruf. Ein bewusst kaputter Link zeigt einen Fehler, die alten Termine bleiben.
- Unter „Sicherheit“ steht nach einem Lauf Zeitpunkt und Auslöser. Ohne `fastcgi_finish_request` sagt die Seite, dass der Nachlauf über Seitenaufrufe nicht läuft.

## Vor Ort prüfen

- Das Release-ZIP entpacken: keine `.env`, keine `.pem`, keine `.key`, keine Reste von `tests/`, keine `config.php`, und `docs/` fehlt. Die Größe ansehen.
- Den ersten Workflow-Lauf ansehen: Tag, Audit-Schritt, hochgeladenes ZIP samt SHA-256-Datei, Berechtigungen. Ein rc-Tag ist Pre-release und nicht Latest. Der spätere Tag ohne Zusatz lässt das Pre-release stehen.
- Nach dem Einrichten `curl -I` auf eine statische Datei (Header) und den Cron-Aufruf mit Basic-Zugang prüfen.
- Einen Cron-Lauf provozieren und im Protokoll prüfen, ob zuerst 401 und danach 200 kommt.
- Nach der Einrichtung `config/config.php` und `config/keys/app.key` auf die Rechte 0600 prüfen. `storage/cron-credentials.php` entsteht erst mit dem Cron-Zugang unter „Sicherheit“ und hat dann ebenfalls 0600.
- In `storage/sessions/` nach einigen Tagen prüfen, ob alte Dateien verschwinden.
- Nach dem ersten Aufruf prüfen, ob `Set-Cookie` das Flag `Secure` trägt und der HSTS-Header da ist. Sonst `app.trust_proxy` wie in der Prüfliste oben.
- `https://<domain>/config/config.php`, `/storage/` und `/config/keys/app.key` mit `curl` abrufen. Erwartet ist 404.
- `max_execution_time` gegen das Laufzeitbudget des Cron von etwa 50 Sekunden prüfen.
- Den Verbindungstest des Installers mit dem Datenbankserver des Hosters machen: Host, Port und die Fehlermeldung.

## Ohne Installer

Dieser Weg gilt auf dem Entwicklungsrechner und überall, wo eine Kommandozeile zur Verfügung steht.

1. Abhängigkeiten lokal installieren: `composer install --no-dev --optimize-autoloader`. Der Ordner `vendor/` wird mit hochgeladen.
2. Hochladen ohne `.git`, `docs/`, `README.md`, `CHANGELOG.md`, `tests/`, `config/config.php`, `config/keys/*` und ohne Inhalt von `storage/`. `LICENSE` und `THIRD-PARTY-NOTICES.md` bleiben im Wurzelverzeichnis. Dokumentenstamm ist `public/`.
3. `config/config.example.php` nach `config/config.php` kopieren und ausfüllen: Datenbank, `app.url` mit `https://`, Pfad des Schlüssels, VAPID-Daten. `app.trust_proxy` bleibt false, bis die Prüfliste etwas anderes zeigt.
4. Auf der Kommandozeile:

   ```bash
   php bin/create-key.php
   php bin/migrate.php
   php bin/create-user.php <benutzername>
   php bin/create-vapid.php
   ```

   `create-user.php` fragt das Passwort ab und gibt den TOTP-Schlüssel aus. Die VAPID-Schlüssel kommen in `config/config.php`.

   `php bin/create-vapid.php` ist der Weg für ältere Installationen, die nicht über den Installer im Browser entstanden sind. Der Installer legt die Push-Schlüssel selbst an. Fehlen sie, zeigt die Seite Benachrichtigungen nur den Hinweis auf diese Anleitung.
5. `storage/logs`, `storage/cache`, `storage/sessions` und `storage/uploads` müssen für PHP beschreibbar sein.
6. Hintergrund: lokal `php bin/cron.php`. Auf dem Server den Abschnitt „Cron im KAS“ verwenden.

## Cron im KAS

Der Cronjob ist der Taktgeber und ruft jede Minute eine HTTPS-Adresse auf. Adresse, HTTP-Benutzer und HTTP-Passwort kommen aus:

```bash
php bin/create-cron-credentials.php
```

Der Befehl zeigt Adresse, Benutzer und Passwort einmal und schreibt nur die Hashes nach `storage/cron-credentials.php` (Dateirechte 0600). `config/config.php` bleibt unverändert. Ein neuer Aufruf macht den bisherigen Zugang sofort ungültig. Dasselbe kann nach der Anmeldung unter „Sicherheit“ der Knopf „Cron-Zugang neu erzeugen“. Im KAS: jede Minute, Protokoll HTTPS, die ausgegebene Adresse (`/cron/{token}`), HTTP-Benutzer und HTTP-Passwort. Das Token steht in der Adresse und damit in den Zugriffsprotokollen des Servers. Einen neuen Zugang gibt es unter „Sicherheit“. Das E-Mail-Feld bleibt leer, sonst kommt jede Minute eine Mail. Stehen Datenbankänderungen aus, antwortet der Cron mit einem kurzen Hinweis und führt nichts aus.

Ohne gültiges Token antwortet die Adresse mit 404. Mit gültigem Token und ohne oder mit falschem HTTP-Zugang antwortet sie mit 401. Mit beidem läuft derselbe Ablauf wie `php bin/cron.php`.

## Aktualisieren

1. Vor jedem Update im KAS eine Sicherung der Datenbank anlegen. Erst danach Dateien hochladen oder die Datenbank aktualisieren.
2. Das neue ZIP über den bestehenden Ordner `personal-hub/` entpacken. Ein Domainziel auf `public/` oder auf dem Projektordner bleibt. `config/config.php`, `config/keys/` und `storage/` nicht überschreiben.
3. Nach der Anmeldung zeigt die Anwendung nur noch „Datenbank aktualisieren“, solange Migrationen ausstehen. Der Hinweis erinnert an eine Sicherung. Der Knopf „Jetzt aktualisieren“ spielt die Änderungen ein. Abgemeldete Besucher sehen davon nichts und melden sich normal an. `php bin/migrate.php` bleibt der Weg auf der Kommandozeile. Migrationen laufen nur vorwärts.
4. Der Service Worker prüft sich selbst. Den Browser-Cache muss man dafür nicht leeren.

## Sicherung

Gesichert werden die Datenbank, `config/config.php` und `storage/` vollständig. In `storage/` liegen der Cron-Zugang (`storage/cron-credentials.php`), die Uploads und die übrigen Dateien. Der Schlüssel liegt in `config/keys/app.key` und gehört zur selben Sicherung. Die VAPID-Schlüssel stehen in `config/config.php`.

Ohne die Schlüsseldatei sind verschlüsselte ICS-Links und TOTP-Geheimnisse unlesbar. Das Backup verschlüsselt ablegen und die Wiederherstellung einmal an einer Testinstanz üben.

## Fehlersuche

- Ereignisse stehen in `storage/logs/app.log`. Dort stehen nie Titel, Notizen, Links oder Tokens, nur Fehlerarten und Orte.
- Leere Seite oder „Interner Fehler“: `config/config.php` fehlt oder der Datenbankzugang stimmt nicht. Fehlt die Datei absichtlich noch, ist der Installer zuständig.
- Kalenderquelle zeigt „Zugriff verweigert“: der ICS-Link wurde widerrufen oder neu erzeugt und wird unter „Link ersetzen“ neu eingetragen.
- Push kommt nicht an: unter „Benachrichtigungen“ eine Testnachricht senden. Fehlt das Gerät, neu aktivieren.
