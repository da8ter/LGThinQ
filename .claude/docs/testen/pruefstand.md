# Prüfstand

Alle Prüfungen laufen ohne Symcon, ohne Netz und ohne LG-Konto.

## Aufruf

```bash
tests/run.sh            # Syntax, JSON, alle Testdateien (~7 s)
tests/run.sh --streng   # zusätzlich Exit 1, solange ein Review-Befund offen ist
php tests/<name>_test.php
```

Am 08.10.2026: 10 Testdateien, 307 Prüfungen, alle grün, kein Befund offen.

## Bausteine

- `tests/sdk/`: Symcon-Kern im Speicher mit `IPSModule` und `IPSModuleStrict`. Signaturen aus `tests/fixtures/modulestrict_signatures.json` (`sdk_test.php` prüft sie), Konstanten und Verhalten von Symcon 9.1 gemessen (25.09.2026), u. a. die strengen Darstellungs-Parameter je Typ und `VM_UPDATE` bei jedem Schreiben, asynchron zugestellt. `Kernel::$fatals` lässt jeden Test an Ausnahmen scheitern, die in einem Einstiegspunkt abgefangen wurden.
- `tests/fake/`: LG-Cloud mit MQTT (`FakeThinQCloud`), Transport-Ersatz, Befehlsprüfung gegen LGs Profil (`ThinQCommandCheck`).
- `tests/fixtures/`: 59 LG-Beispielgeräte aus der Spezifikation (`lg_examples.json`, erzeugt von `tests/tools/lg_spec_holen.php`, nicht von Hand ändern), eine echte Klimaanlage (`live_ac.json`, anonymisiert), Ländertabelle des LG-SDK, deutsche Namen (`names_de.json`), Golden-Matrix (`profiles_golden.json`).
- `review_bridge_test.php`, `review_device_test.php`: die Befunde des Reviews vom September 2026 (F1–F15, N1–N12, W1) als `check()`; darunter die 500-Zeilen-Grenze je PHP-Datei ohne Ausnahme (N7a).

## Rezepte

- **Golden neu schreiben** nur nach gewollter Änderung: `php tests/profiles_test.php --golden`, Diff ansehen.
- **Gegenprobe:** Ein Prüfstand, der grün bleibt, obwohl der Fix fehlt, prüft das Falsche. Den Fix in einer Kopie zurückdrehen und erwarten, dass genau der zugehörige Test scheitert. Dabei FAIL-Zeilen **und** Exit-Code zählen: Ein abstürzender Test (TypeError) sah sonst wie „bleibt grün“ aus.
- **Nachbar-Repo:** `../x-sense-mqtt/tests/smoke_test.php` lädt `tests/bootstrap.php` dieses Repos. Nach Änderungen an `tests/sdk/` den Rauchtest dort mitlaufen lassen.

Stand: geprüft gegen den Code am 08.10.2026
