# Hinweise zu Drittsoftware

Personal Hub steht unter der MIT-Lizenz. Die folgenden Bestandteile bleiben bei ihren eigenen Lizenzen. Volle Lizenztexte der Pakete liegen nach `composer install` im jeweiligen Paket unter `vendor/`.

## Laufzeit

Alle Produktivpakete aus `composer.lock`. Die Version ist die dort festgeschriebene.

| Paket | Version | Lizenz |
| --- | --- | --- |
| brick/math | 1.0.0 | MIT |
| chillerlan/php-qrcode | 6.0.1 | MIT (gewählt), Apache-2.0 |
| chillerlan/php-settings-container | 3.3.0 | MIT |
| dflydev/dot-access-data | v3.0.3 | MIT |
| league/commonmark | 2.10.7 | BSD-3-Clause |
| league/config | v1.2.0 | BSD-3-Clause |
| minishlink/web-push | v11.0.0 | MIT |
| nette/schema | v1.4.0 | BSD-3-Clause (gewählt), GPL-2.0-only, GPL-3.0-only |
| nette/utils | v4.1.6 | BSD-3-Clause (gewählt), GPL-2.0-only, GPL-3.0-only |
| paragonie/constant_time_encoding | v3.1.3 | MIT |
| php-http/discovery | 1.20.0 | MIT |
| php-http/httplug | 2.4.1 | MIT |
| php-http/promise | 1.3.1 | MIT |
| psr/clock | 1.0.0 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psr/log | 3.0.2 | MIT |
| sabre/uri | 3.1.0 | BSD-3-Clause |
| sabre/vobject | 5.0.0 | BSD-3-Clause |
| sabre/xml | 4.1.0 | BSD-3-Clause |
| spomky-labs/base64url | v2.0.4 | MIT |
| spomky-labs/otphp | 11.5.0 | MIT |
| spomky-labs/pki-framework | 1.6.3 | MIT |
| symfony/deprecation-contracts | v3.8.1 | MIT |
| symfony/polyfill-php80 | v1.43.0 | MIT |
| symfony/polyfill-php83 | v1.43.0 | MIT |
| web-token/jwt-library | 4.2.4 | MIT |

`chillerlan/php-qrcode` steht unter einer Doppellizenz MIT/Apache-2.0. Personal Hub nutzt es unter der MIT-Lizenz. `chillerlan/php-settings-container` ist die dazugehörige Bibliothek und steht unter der MIT-Lizenz. `nette/schema` und `nette/utils` stehen unter BSD-3-Clause, GPL-2.0-only und GPL-3.0-only. Personal Hub nutzt sie unter der BSD-3-Clause.

## Entwicklung

Diese Pakete gehören nur in die Entwicklung. `composer install --no-dev` nimmt sie nicht mit auf den Server.

| Paket | Vorgabe | Lizenz |
| --- | --- | --- |
| phpunit/phpunit | ^12.5 | BSD-3-Clause |
| phpstan/phpstan | ^2.3 | MIT |
| friendsofphp/php-cs-fixer | ^3.95 | MIT |

## Icons

Die Linien-Icons stammen von Lucide (ISC, Copyright Lucide Icons and Contributors). Ein Teil ist aus Feather abgeleitet und steht zusätzlich unter der MIT-Lizenz von Cole Bemis. Die Dateien liegen unter `public/assets/icons/lucide/`, der vollständige Text unter [LICENSES/lucide.txt](LICENSES/lucide.txt).

## Schrift

Atkinson Hyperlegible Next (Braille Institute) ist die Schrift der Oberfläche. Die variablen WOFF2-Dateien (Latin und Latin Extended, Gewichtsachse 200–800) stammen aus dem npm-Paket `@fontsource-variable/atkinson-hyperlegible-next` 5.3.0 und liegen unter `public/assets/fonts/`; der Lizenztext liegt dort als `OFL.txt`. Die Schrift unterstützt Tabellenziffern (`tnum`), die Uhrzeiten nutzen `font-variant-numeric: tabular-nums`.

Maßgeblich ist die Copyright-Zeile der Upstream-Lizenz. Der folgende Text ist die Datei `OFL.txt` des Projekts Atkinson Hyperlegible Next.

Copyright 2020-2024 The Atkinson Hyperlegible Next Project Authors (https://github.com/googlefonts/atkinson-hyperlegible-next)

This Font Software is licensed under the SIL Open Font License, Version 1.1.
This license is copied below, and is also available with a FAQ at:
https://openfontlicense.org


-----------------------------------------------------------
SIL OPEN FONT LICENSE Version 1.1 - 26 February 2007
-----------------------------------------------------------

PREAMBLE
The goals of the Open Font License (OFL) are to stimulate worldwide
development of collaborative font projects, to support the font creation
efforts of academic and linguistic communities, and to provide a free and
open framework in which fonts may be shared and improved in partnership
with others.

The OFL allows the licensed fonts to be used, studied, modified and
redistributed freely as long as they are not sold by themselves. The
fonts, including any derivative works, can be bundled, embedded, 
redistributed and/or sold with any software provided that any reserved
names are not used by derivative works. The fonts and derivatives,
however, cannot be released under any other type of license. The
requirement for fonts to remain under this license does not apply
to any document created using the fonts or their derivatives.

DEFINITIONS
"Font Software" refers to the set of files released by the Copyright
Holder(s) under this license and clearly marked as such. This may
include source files, build scripts and documentation.

"Reserved Font Name" refers to any names specified as such after the
copyright statement(s).

"Original Version" refers to the collection of Font Software components as
distributed by the Copyright Holder(s).

"Modified Version" refers to any derivative made by adding to, deleting,
or substituting -- in part or in whole -- any of the components of the
Original Version, by changing formats or by porting the Font Software to a
new environment.

"Author" refers to any designer, engineer, programmer, technical
writer or other person who contributed to the Font Software.

PERMISSION & CONDITIONS
Permission is hereby granted, free of charge, to any person obtaining
a copy of the Font Software, to use, study, copy, merge, embed, modify,
redistribute, and sell modified and unmodified copies of the Font
Software, subject to the following conditions:

1) Neither the Font Software nor any of its individual components,
in Original or Modified Versions, may be sold by itself.

2) Original or Modified Versions of the Font Software may be bundled,
redistributed and/or sold with any software, provided that each copy
contains the above copyright notice and this license. These can be
included either as stand-alone text files, human-readable headers or
in the appropriate machine-readable metadata fields within text or
binary files as long as those fields can be easily viewed by the user.

3) No Modified Version of the Font Software may use the Reserved Font
Name(s) unless explicit written permission is granted by the corresponding
Copyright Holder. This restriction only applies to the primary font name as
presented to the users.

4) The name(s) of the Copyright Holder(s) or the Author(s) of the Font
Software shall not be used to promote, endorse or advertise any
Modified Version, except to acknowledge the contribution(s) of the
Copyright Holder(s) and the Author(s) or with their explicit written
permission.

5) The Font Software, modified or unmodified, in part or in whole,
must be distributed entirely under this license, and must not be
distributed under any other license. The requirement for fonts to
remain under this license does not apply to any document created
using the Font Software.

TERMINATION
This license becomes null and void if any of the above conditions are
not met.

DISCLAIMER
THE FONT SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND,
EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO ANY WARRANTIES OF
MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT
OF COPYRIGHT, PATENT, TRADEMARK, OR OTHER RIGHT. IN NO EVENT SHALL THE
COPYRIGHT HOLDER BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY,
INCLUDING ANY GENERAL, SPECIAL, INDIRECT, INCIDENTAL, OR CONSEQUENTIAL
DAMAGES, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING
FROM, OUT OF THE USE OR INABILITY TO USE THE FONT SOFTWARE OR FROM
OTHER DEALINGS IN THE FONT SOFTWARE.
