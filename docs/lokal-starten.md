# Lokal starten

Die Anwendung läuft mit dem eingebauten PHP-Webserver und dem lokalen MySQL. `config/config.php` zeigt auf die Datenbank `personal_hub`. Die Testdatenbank `personal_hub_test` ist nur für `composer test`. Die CI nutzt MariaDB 10.11.

## Dienste

MySQL muss auf `127.0.0.1:3306` lauschen. Prüfen:

```bash
mysqladmin --protocol=TCP -h 127.0.0.1 -P 3306 ping
```

Die Antwort `mysqld is alive` reicht. Starten, falls der Dienst steht, zum Beispiel mit `brew services start mysql`.

## Starten

Im Projektordner:

```bash
php -S 127.0.0.1:8091 -t public
```

Adresse: [http://127.0.0.1:8091](http://127.0.0.1:8091)

Port 8080 steht in `config/config.php` und in der README. Auf diesem Rechner liegt dort bereits ein anderer PHP-Server. Deshalb der Hub auf 8091. Die Adresse in der Konfiguration gilt nur für die Anzeige des Crons, nicht für die Weiterleitung.

Ohne Anmeldung erscheint die Login-Seite. Das lokale Konto heißt `admin`. Das Passwort ist das bei der Einrichtung gesetzte, danach der Code aus der Authenticator-App.

## Beenden

Im Terminal des Servers `Ctrl+C`. Läuft er im Hintergrund, die Prozessnummer suchen und beenden:

```bash
lsof -nP -iTCP:8091 -sTCP:LISTEN
kill <pid>
```
