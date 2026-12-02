# ADR 0011: Notizen werden Seiten in Notizbüchern

Status: angenommen. Schränkt [ADR 0002](0002-gemeinsamer-eintragstyp-items.md) auf Inbox und Aufgaben ein.

## Kontext

Inbox, Aufgaben und Notizen teilen sich `items`, weil Einsortieren nur den Typ ändern sollte. Notizen sind dort Markdown-Felder mit Kontext und einer Suche über `LIKE`.

Die Neuausrichtung stellt Notizen in den Mittelpunkt: Notizbuch, Abschnitt, Seite, ein Rich-Text-Dokument, Volltext über den Klartext. Diese Struktur passt nicht in dieselbe Zeile wie eine abhakbare Aufgabe. Gleichzeitig soll Erfassen weiter ohne Ablageentscheidung starten.

## Entscheidung

Seiten liegen in `pages`, Abschnitte in `sections`, Notizbücher in `notebooks`. Eine Seite liegt in genau einem Abschnitt. Ein neu angelegtes Notizbuch erhält sofort einen Abschnitt „Notizen“. Das kanonische Dokument ist JSON eines engen Schemas, daneben steht der vom Server erzeugte Klartext. Das bisherige Markdown bleibt in `body_legacy`, solange eine migrierte Seite es hat.

Inbox und Aufgaben bleiben in `items`. Einsortieren als Aufgabe ändert den Typ. Einsortieren als Seite legt eine Seite an, archiviert den Inbox-Eintrag und verweist auf die Seite. Ohne gewähltes Ziel entsteht die Seite im Notizbuch „Unsortiert“.

Bestehende Notizen werden in ein Notizbuch „Bisherige Notizen“ übernommen, je Kontext ein Abschnitt. Die alten Zeilen werden archiviert und nicht gelöscht. Die Notiz-Oberfläche und die Suche lesen sie danach nicht mehr. `/export.json` gibt die Seiten mit aus.

Fotos einer Seite liegen in `page_media`. `item_media` bleibt für Inbox und Aufgaben.

## Folgen

Eine Seite einem Projekt zuzuordnen heißt, sie in das Heimat-Notizbuch dieses Projekts zu legen. Ein zweites Projektfeld an der Seite gibt es nicht. Die Umwandlung aus Markdown ist bestmöglich. Was sie nicht abbildet, steht als Absatz im Dokument und vollständig in `body_legacy`.
