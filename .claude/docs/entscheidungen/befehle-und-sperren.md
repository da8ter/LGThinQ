# Befehle, Ablehnungen und Sperren

Wie das Gerätemodul mit Befehlen umgeht, die LG annimmt oder ablehnt.

## Entscheidungen

- **Abgelehnte Befehle werfen nicht in die Visualisierung.** `ThinQControlGuard` schreibt eine Ablehnung nach `ERROR_LAST` und als `KL_WARNING` ins Log, statt eine Exception mit Stacktrace bis in die Visu durchzureichen. `LGTQD_ControlDevice` (Skriptweg) wirft weiterhin, damit Skripte den Fehler sehen.
- **Funktionscodes sperren die Aktion.** Bei `2201` oder `1220` (siehe [lg-api-gemessen](lg-api-gemessen.md)) verliert die Variable ihre Aktion, bei Zeitwerten auch der Partner (Stunden ↔ Minuten). Gemerkt im Attribut `BlockedIdents`; die Liste wird gelöscht, sobald ein frisch geholtes Profil vom gespeicherten abweicht. Die Sperre ist lernend, nicht fest verdrahtet: Ein Gerät verliert die Aktion erst beim ersten echten 2201.
- **Timer-Schalter nur mit schreibbaren Werten.** `*_START_TIMER`/`*_STOP_TIMER` werden als Schalter angelegt, der nur die Werte schreibt, die das Profil unter `value.w` nennt. Bei der Klimaanlage ist das nur `UNSET`: Der Schalter kann den Timer ausschalten, nicht einschalten. Start- und Stoppzeit setzt man über die Stunden-/Minuten-Variablen.
- **Kein Sleeptimer bei der Klimaanlage.** `CapabilityPlanBuilder::HIDDEN_RESOURCES` blendet `sleepTimer` für `DEVICE_AIR_CONDITIONER` aus (Nutzerentscheid 01.10.2026). Grund, am echten Gerät gemessen: `{"sleepTimer":{"relativeStopTimer":"UNSET"}}` wird angenommen und per Event bestätigt; `"SET"` und Stunden+Minuten (gleiche Nutzlast wie LGs eigener Python-Client) antworten beide mit 2201. Lesbar und abschaltbar, nie einschaltbar — das ist keine nützliche Variable. Bestehende Variablen gehen über „Variablen aufräumen“ (`LGTQD_CleanupVariables`).
- **Angenommene Befehle schreiben den gespeicherten Status fort.** `ThinQDeviceStatus::remember()` führt einen angenommenen Befehl in `LastStatus`/STATUS zusammen. Anlass: Eine verlorene Einschalt-Meldung plus eine spätere Teilmeldung setzte über den veralteten Status `POWER_OFF` zurück. Ausnahmen: geräteweite Befehle eines Zonengeräts (ohne `location`) und ein leerer Status. `LASTUPDATE` bleibt die Zeit von LG, nicht die des Befehls.

## Fallen

- Ein vom Nutzer in der LG-App gesetzter Sleeptimer kommt als Event, nicht als Push (nicht am Code prüfbar).

Stand: geprüft gegen den Code am 08.10.2026
