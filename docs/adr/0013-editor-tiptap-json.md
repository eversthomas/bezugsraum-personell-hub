# ADR 0013: Vendored Tiptap, JSON als Kanon, CSP unverändert

Status: angenommen.

## Kontext

Seiten sollen sich wie ein abgespecktes OneNote anfühlen: ruhiger Rich-Text, automatisches Speichern, keine freie Leinwand. Die Anwendung hat keinen Build-Schritt und kein npm. Die Content-Security-Policy erlaubt Skripte und Styles nur von der eigenen Origin, ohne `unsafe-inline`.

Markdown mit `league/commonmark` ist der heutige Weg. Er ist sicher und suchbar und ist kein Rich-Text. HTML als Speicherformat wäre ein XSS-Risiko. Ein schwebendes Menü von ProseMirror setzt Inline-Styles, die die CSP verwirft.

## Entscheidung

Der Editor ist ein Tiptap-Bundle, das außerhalb der Anwendung gebaut und unter `public/assets/js/vendor/` abgelegt wird. Die Anwendung baut es nicht. Die Werkzeugleiste ist eine feste Reihe von Buttons. Schwebende Menüs werden nicht verwendet.

Gespeichert wird das JSON eines engen Schemas: Absatz, Überschrift 2 und 3, Listen, fett, kursiv, Link, Zitat, Code, Trennlinie, Bild. Der Server prüft das Schema und erzeugt den Klartext für Suche, Auszug und Export. HTML wird nicht gespeichert.

Der Bild-Knoten trägt eine Medien-ID aus `page_media` und einen optionalen Alt-Text. Eine fremde URL, eine `data:`-URL oder ein Dateipfad ist kein gültiger Knoten. Einfügen per Knopf, Zwischenablage und Ziehen benutzt dieselbe Foto-Verarbeitung wie ein Anhang: verkleinern, neu codieren, EXIF entfernen, Auslieferung nur nach Anmeldung. Die Sicherung schließt diese Zeilen und Dateien ein. Fotos neben der Seite bleiben davon unberührt.

Automatisches Speichern sendet das gelesene `updated_at` mit. Ist die Seite auf dem Server jünger, wird sie nicht überschrieben. Ohne Netz liegt der Entwurf im `localStorage` und wird wie die Erfassungswarteschlange später gesendet.

Abnahme: der Editor funktioniert mit der bestehenden Policy. Braucht das Bundle `unsafe-inline`, wird es nicht eingebaut. Dann bleiben die Notizbücher, und das Markdown-Feld ist der Editor. Die Policy wird dafür nicht geöffnet.

## Folgen

`league/commonmark` bleibt für die Migration und für den Rückfall. Ein Update des Bundles ist ein bewusster Schritt mit Prüfsumme und Eintrag in `THIRD-PARTY-NOTICES.md`, kein Alltagsschritt der Anwendung. Die Klartextspalte ist die Stelle, an der eine spätere KI ansetzen kann, ohne das Dokumentformat zu wechseln. Kontrollkästchen im Seitentext gehören nicht zu diesem Schema. Ob sie später dazukommen, ist eine Bedienfrage und kein stilles Erweitern der Knotenliste. Der Bild-Knoten erweitert die Liste bewusst. Die Abnahme gilt auch für ihn: kein Inline-Style, keine fremde Bildadresse.
