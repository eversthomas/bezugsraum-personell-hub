# Design-Tokens

Stand für den Prototyp unter `docs/prototyp/gestaltung/`. Dieselben Werte stehen in `tokens.css` und lassen sich später in `public/assets/css/tokens.css` übernehmen. Schrift ist Atkinson Hyperlegible Next, schon im Projekt.

## Farbe

| Token | Hell | Dunkel | Verwendung |
| --- | --- | --- | --- |
| `--bg` | `#f3efe8` | `#141210` | Seitengrund, warm |
| `--surface` | `#fffcf8` | `#221f1c` | Karten und Panels |
| `--surface-2` | `#f7f3ec` | `#2a2622` | Leisten, eingesetzte Felder |
| `--ink` | `#1c1917` | `#f5f0e8` | Text |
| `--ink-2` | `#44403c` | `#ddd6cb` | Nebentext |
| `--muted` | `#57534e` | `#c4bdb2` | Meta, Pfade. Auf der jeweiligen Fläche mindestens WCAG AA |
| `--line` | `rgba(48, 36, 24, 0.12)` | `rgba(255, 244, 230, 0.12)` | Haarränder, im Dunkelmodus Ersatz für Schatten |
| `--accent` | `#31486f` | `#d7e0f2` | Aktionen, Fokus, der eine Akzent |
| `--accent-fg` | `#f7f4ef` | `#1a1814` | Schrift auf der Akzentfläche |
| `--work` | `#2f5fad` | gleich | Punkt Arbeit |
| `--gremium` | `#a34b1c` | gleich | Punkt Gremium |
| `--side` | `#6d4ea8` | gleich | Punkt Nebentätigkeit |
| `--private` | `#2f7d4a` | gleich | Punkt Privat |

Kontextfarben nur als Punkt, 3-px-Linie oder blasser Chip. Keine großen Flächen.

## Schrift

Grundgröße 16 px. Nichts unter 13 px.

| Token | Größe | Gewicht | Einsatz |
| --- | --- | --- | --- |
| `--text-sm` | 13 px | 400 | Meta, Pfad, Tooltip |
| `--text` | 16 px | 400 | Fließtext, Listen |
| `--text-md` | 17 px | 400 | Editor |
| `--text-lg` | 20 px | 560 | Kartentitel |
| `--title` | 28 px | 560 | Seitentitel |
| `--display` | 44 px | 300 | Countdown, tabellarische Ziffern |

Zeilenhöhe 1,5 im Text, 1,2 in Titeln. Überschriften in normaler Schreibweise, nicht in Versalien.

## Abstand

4, 8, 12, 16, 24, 32, 48 px. Karteninnenabstand 20 px. Abstand zwischen Karten 20 px. Seitenrand im Inhalt 32 px.

## Form

| Token | Wert | Einsatz |
| --- | --- | --- |
| `--radius` | 12 px | Karten, Panels, Composer |
| `--radius-sm` | 8 px | Buttons, Felder, Chips |

## Schatten und Bewegung

Hell: `--shadow` ist `0 1px 2px rgba(48, 36, 24, 0.04), 0 14px 36px rgba(48, 36, 24, 0.06)`. Beim Überfahren hebt sich die Karte um 1 px, der Schatten wird etwas weiter. Dunkel: kein Schatten, stattdessen der feine Rand `--line` und eine um eine Stufe hellere Fläche.

Übergänge 180 ms, Easing `ease`. Bei `prefers-reduced-motion: reduce` entfallen Transform und Übergang.

## Maße der Hülle

Icon-Leiste 68 px. Navigationsspalte 248 px. Kontextspalte 280 px. Touch-Ziele mindestens 44 px.

## Icons

Linien, 24 px Ansicht, Strich 1,75 px, runde Enden, keine Füllung. Im Prototyp als SVG mit der Klasse `icon`.

| Symbol | Bedeutung |
| --- | --- |
| Haus | Leitstand |
| Ordner | Projekte |
| Buch | Notizen |
| Haken im Kreis | Aufgaben |
| Ablage | Inbox |
| Kalender | Kalender |
| Regler | Überblick dieses Prototyps |
| Lupe | Suche |
| Mikrofon | Diktat |
| Kamera | Foto |
| Plus | Neu |
| Git-Zweig | Code, nicht das GitHub-Logo |

In der Icon-Leiste hat jedes Symbol einen Tooltip. Wo die Bedeutung ohne Wort unklar wäre, steht das Wort daneben.
