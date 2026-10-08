# LG ThinQ Sync — Projektdoku

Versioniertes Projektwissen: **warum** etwas so gebaut ist, was an LGs Connect-API gemessen wurde und wie man es prüft. Was der Code selbst zeigt, steht hier nicht; Bedienung steht in den READMEs der Module.

Jede Datei endet mit „Stand: geprüft gegen den Code am …“. Ändert ein Commit eine hier beschriebene Entscheidung, wird die Datei im selben Commit nachgezogen.

## Entscheidungen (`entscheidungen/`)

- [lg-api-gemessen](entscheidungen/lg-api-gemessen.md) – Antworten und Fehlercodes der Connect-API, wie sie wirklich kommen; die LG-Referenz als Maßstab
- [befehle-und-sperren](entscheidungen/befehle-und-sperren.md) – abgelehnte Befehle (2201/1220), Timer-Schalter, Sleeptimer der Klimaanlage, angenommene Befehle im Status
- [variablen-und-darstellungen](entscheidungen/variablen-und-darstellungen.md) – Typen (Integer/Float), Modul-Darstellungen, Optionen aus gemeldeten Zuständen, Namen und Übersetzung
- [einrichtung-und-selbstheilung](entscheidungen/einrichtung-und-selbstheilung.md) – Einrichtung mit Backoff, Selbstheilung, sichtbare Fehler, Konfigurator legt ein Objekt an

## Testen (`testen/`)

- [pruefstand](testen/pruefstand.md) – `tests/run.sh`, Prüfstand-Kernel, Golden-Datei, Gegenprobe

## Symcon-Plattform

Gemessenes Symcon-Verhalten, das für alle Module gilt (HEX-Datenfluss unter Module Strict, strenge Darstellungs-Parameter, Warnungen statt Exceptions …), steht zentral in der SymDo-Bibliothek: https://github.com/da8ter/SymDo-Family-Organizer/tree/SymDo-Beta/.claude/docs/plattform (lokal `../List/.claude/docs/plattform/`). Hier nicht kopieren.

## Stand

[stand.md](stand.md) – offene Punkte und bekannte Abweichungen.

Stand: geprüft gegen den Code am 08.10.2026
