# ADR 0017: Zugang ohne E-Mail wiederherstellen

Status: angenommen.

## Kontext

Es gibt genau ein Konto und keine E-Mail. Geht das Passwort oder das Telefon mit der Authenticator-App verloren, muss der Zugang trotzdem zurückkommen, ohne die Anmeldung für Besucher zu öffnen.

## Entscheidung

Zehn Wiederherstellungscodes entstehen bei der Einrichtung und lassen sich unter „Sicherheit“ nach Passwortbestätigung neu erzeugen. Gespeichert wird nur ein HMAC mit dem Anwendungsschlüssel. Ein Code gilt einmal und wird im selben Feld wie der App-Code eingegeben. Die alten Codes gelten, bis der neue Satz bestätigt ist. Ein verbrauchter Code führt zu „Sicherheit“ und bietet einen neuen Authenticator an. Der bisherige gilt bis zur Bestätigung.

Sind auch die Codes weg, öffnet eine Datei `storage/reset-access` den Weg nicht allein. Die App schreibt einen Zufallscode nach `storage/reset-code.txt` mit den Rechten 0600. Das Formular verlangt diesen Code zuerst. Damit ist Dateizugriff belegt, nicht nur das Anlegen der Datei. Beide Dateien gelten 60 Minuten. Eine Änderungszeit in der Zukunft ist ungültig und bleibt liegen. Abgelaufene Dateien werden entfernt. Der Grund steht im Log, nicht auf der Login-Seite. Falsche Eingaben im Formular zählen zur Anmeldesperre. Der Weg verlangt HTTPS, außer auf localhost. Nach dem Abschluss enden die anderen Sitzungen und alle gemerkten Geräte. Beide Dateien werden gelöscht.

## Folgen

Eine Sicherung der Datenbank ohne `config/keys/app.key` reicht nicht, um einen Code einzulösen. Die Klartextcodes gibt es einmal auf der Seite und als Textdatei. Wer die Reset-Dateien nicht löschen kann, sieht unter „Sicherheit“ den Hinweis, sie per FTP zu entfernen. Ein neueres `storage/reset-access` öffnet den Weg danach wieder.
