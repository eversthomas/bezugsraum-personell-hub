# ADR 0010: Installation ohne Einrichtungscode

Ersetzt [ADR 0009](0009-installer-im-browser.md) an den Punkten Einrichtungscode, Dokumentenstamm und Cron-Abschluss. Der übrige Installer bleibt.

## Kontext

Der Einrichtungscode aus `storage/install-code.txt` sollte verhindern, dass der erste Aufrufer Administrator wird. In der Praxis schützt das Datenbankpasswort denselben Schritt: ohne dieses Passwort entsteht kein Benutzer. Der Code hat die Einrichtung um einen FTP-Umweg verlängert und war nach dem Hochladen das einzige Geheimnis, das im Dateisystem lag, bevor überhaupt eine Datenbank angebunden war.

All-Inkl legt das Domainziel einer Subdomain auf den hochgeladenen Ordner, nicht auf `public/`. Eine Installation, die nur mit umgestelltem Domainziel startet, bleibt auf halbem Weg stehen.

## Entscheidung

Die Einrichtung kommt ohne Code aus. Sie ist nur erreichbar, solange `config/config.php` fehlt. Danach antworten die Installer-Pfade mit 404.

Der Datenbank-Host muss `localhost`, `127.0.0.1` oder `::1` sein, jeweils auch mit Port, oder ein Unix-Socket-Pfad. Verglichen wird die Zeichenkette, nicht das aufgelöste DNS. Ein anderer Host ist nur zulässig, wenn die leere Datei `storage/allow-remote-db` liegt. Der Abschluss löscht sie.

HTTPS ist Pflicht, außer der Aufruf kommt von localhost. Hinter einem Proxy zählen `X-Forwarded-Proto`, `X-Forwarded-SSL`, `Front-End-Https` und `REQUEST_SCHEME`, aber nur im Installer. Die geschriebene Konfiguration lässt `app.trust_proxy` auf false.

Der Dokumentenstamm darf der Projektordner oder `public/` sein. Die Wurzel-`.htaccess` reicht Anfragen an `public/` durch und sperrt interne Ordner, Punkt-Pfade und versteckte Dateien auch ohne `mod_rewrite`. Ohne `mod_rewrite` zeigt `index.php` nur einen Hinweis und startet die Anwendung nicht. `config/`, `storage/`, `bin/`, `src/`, `templates/`, `migrations/`, `vendor/`, `tests/` und `docs/` haben zusätzlich `Require all denied`.

Die Systemprüfung zeigt jede Zeile grün, gelb oder rot. Rot hält an, Gelb nicht. PHP 8.3 und neuer ist grün, älter rot. Ein fehlgeschlagener Selbsttest von `/config/` oder nicht erkennbares `mod_headers` ist gelb.

Benutzername, Passwort (mindestens 12 Zeichen) und TOTP stehen auf einer Seite. Der Benutzer entsteht erst nach einem gültigen Code. Schlüssel und VAPID-Schlüssel erzeugt der Installer. Cron-Zugangsdaten entstehen nicht dabei, sondern später unter „Sicherheit“, einmalig angezeigt.

Ein angemeldetes GET, das nicht der Cron-Endpunkt ist, startet die bestehenden Aufträge, wenn der letzte Lauf mindestens fünf Minuten zurückliegt und `fastcgi_finish_request` existiert. Das passiert nach der Antwort. Die Sitzungssperre wird vorher gelöst. Fehlt die Funktion, läuft nichts nach, und die Seite Sicherheit sagt das. Der Minuten-Cron bleibt der pünktliche Weg. `everyMinutes` der Aufträge bleibt ungelesen, damit Erinnerungen nicht seltener werden.

Das Release-ZIP behält den Ordner `personal-hub/` und `vendor/`. Ein bestehendes Domainziel auf `public/` funktioniert weiter.

## Folgen

Wer die Anwendung zum ersten Mal öffnet, braucht das Datenbankpasswort und danach den TOTP-Code. Ein fremder Aufrufer ohne dieses Passwort richtet nichts ein. Die leere Marker-Datei ist der bewusste Ausweg für eine Datenbank auf einem anderen Rechner und wird nach dem Abschluss gelöscht.
