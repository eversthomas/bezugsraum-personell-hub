# ADR 0014: GitHub nur lesend, Vorschläge überschreiben nichts

Status: angenommen.

## Kontext

Vibe-Coding-Projekte hinterlassen ihren Stand in Dateien wie `docs/stand-*.md`, `docs/uebergabe.md`, `CHANGELOG.md` oder `PROJECT.md`. Diese Dateien sollen „Wo stehe ich?“ ergänzen können. Dafür braucht die Anwendung einen Zugang zu privaten Repositories. Ein Token mit Schreibrecht oder ein Abruf beliebiger URLs würde über den Zweck hinausgehen. Ungeschriebene lokale Commits sind über die API nicht sichtbar.

## Entscheidung

Ein Fine-grained Personal Access Token gilt für die Installation, nur mit Leserecht auf Contents, Issues und dem von GitHub verlangten Metadata. Er wird mit `Core\Crypto` verschlüsselt gespeichert. Die Oberfläche zeigt danach einen Hinweis, nicht den Token. Er steht nicht im Export und nicht im Log.

Abgerufen wird nur `https://api.github.com`, ohne Weiterleitung auf einen anderen Host. Ein Projekt kann mehrere Repositories tragen, ein Repository hängt an einem Projekt. Gespeichert werden letzte Commits, offene Issue-Titel, Releases und die ausgewählten Textdateien, eng begrenzt.

Der Vorschlag kommt aus der jüngsten Datei `docs/stand-JJJJ-MM-TT.md`. Das Datum steht im Namen. Dateien außerhalb dieses Musters werden mitgelesen, wenn sie ausgewählt sind, und werden nicht zum Vorschlag. `where_text` ändert sich erst beim Übernehmen. Der Minuten-Cron ruft den Auftrag auf. Geholt wird nur, wenn der letzte Abruf mindestens 30 Minuten zurückliegt. `everyMinutes` bleibt ungelesen. Der Seiten-Nachlauf holt nicht. Ein Knopf holt ein einzelnes Projekt. Unter 50 verbleibenden Anfragen pausiert der Lauf bis zum Reset. Dateiinhalte und Commit-Nachrichten werden gespeichert und nicht geloggt.

## Folgen

Sichtbar ist nur, was auf GitHub liegt. Ein widerrufener Token lässt die letzte Kopie stehen und markiert die Verbindung. OAuth und schreibender Zugriff sind ein späteres ADR, falls sie überhaupt gebraucht werden.
