# Einrichtung, Selbstheilung, sichtbare Fehler

## Entscheidungen

- **Einrichtung mit Backoff.** Fehlen Profil oder Gerätetyp, wiederholt `ThinQDeviceSetup` die Einrichtung nach 5 s, 10 s, 20 s … bis höchstens `RETRY_MAX` = 300 s, bis sie vollständig ist.
- **Ein Fehler je Variable bricht nicht alles ab.** `CapabilityEngine` legt Variablen einzeln mit eigenem try/catch an und sammelt die Fehlschläge. Anlass (Juni 2026): Ein Gerät bekam nur INFO/STATUS/LASTUPDATE, weil der erste scheiternde `MaintainVariable`-Aufruf die ganze Anlage abbrach und der Fehler nur im Debug landete. Seitdem stehen „Variable creation failed“ / „Variable setup failed“ als `KL_ERROR` im Log, ohne Debug.
- **Selbstheilung.** Hat eine Instanz nur die generischen Variablen, legt `ThinQDeviceStatus` sie beim Empfang aus dem gespeicherten Profil neu an, höchstens alle 300 s (`HEAL_COOLDOWN`). `ERROR_LAST`/`PUSH_LAST` zählen nicht als Geräte-Variablen (ältere Versionen legten sie auch aus leerem Profil an).
- **Konfigurator legt ein einzelnes Objekt an**, keine Kette mit Bridge. Die Konsole verbindet das neue Gerät mit dem Eltern des Konfigurators, der Bridge (Symcon-Doku, Konfigurator Variante 1). Eine Kette mit `instanceID` wurde versucht und verworfen: Gefahr einer zweiten Bridge.
- **`GetCompatibleParents` statt `ConnectParent`** (03.12.2026). Gerät und Konfigurator nennen der Konsole die Bridge (`type` `connect`, auch vorhandene). Module Strict kennt `ConnectParent` nicht mehr (SymconStubs seit 17.10.2026); unter 9.1 scheiterte damit das Anlegen der Geräteinstanz (Forumsmeldung 03.12.2026, LG-Kühlschrank). `GetCompatibleParents` gibt es erst ab Symcon 8.2.
- **Support-Paket** (`ThinQSupportBundle`): `50_capabilities_summary.json` rechnet den Plan über `buildPlan()`. Frühere Versionen riefen nur `loadCapabilities()` auf und zeigten deshalb immer `descriptorCount` 0 — bei Paketen alter Versionen diesem Wert nicht trauen.

## Fallen

- Ohne aktive Bridge wiederholt die Einrichtung weiter im Backoff (bis alle 300 s), fragt dann aber nichts bei LG an. Wird die Bridge aktiv (`IM_CHANGESTATUS` des Elters), startet eine unvollständige Einrichtung sofort. Unverbundene Doppel-Instanzen fallen deshalb nur durch Debug-Zeilen im Fünf-Minuten-Takt auf. Ganz auf die Wiederholung ohne Elter zu verzichten, ist eine Idee, nicht umgesetzt.

Stand: geprüft gegen den Code am 03.12.2026
