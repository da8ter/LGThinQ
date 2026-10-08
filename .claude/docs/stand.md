# Stand

Offenes. Erledigtes wird gestrichen, nicht abgehakt.

## Offen

- **Push-Probe am echten Gerät:** Ein echter LG-Push (z. B. Waschgang fertig) bis `PUSH_LAST` ist noch nicht live beobachtet (nicht am Code prüfbar).
- **Abo-Erneuerung über 24 h** im Dauerbetrieb nicht live beobachtet; der Prüfstand deckt sie mit simulierter Uhr ab.
- **Einheiten** für Filter- und Nutzungszeiten liefert LGs Profil nicht; bleiben ohne Suffix, bis LG sie dokumentiert ([lg-api-gemessen](entscheidungen/lg-api-gemessen.md)).
- **Konfigurator-Meldung „keine gültige Verbindung“** beim Anlegen: Ursache nicht festgestellt ([lg-api-gemessen](entscheidungen/lg-api-gemessen.md)).

## Zu klären

- `library.json` führt `date` als `20260925`; laut Symcon-SDK ist `date` ein Unix-Zeitstempel. Beim nächsten Release umstellen.
- `url` in `library.json` und den `module.json` ist leer, obwohl das Repo öffentlich ist.
- Gerät und Konfigurator (`IPSModuleStrict`) rufen `ConnectParent` in `Create()`. Die SDK-Stubs für Module Strict führen die Methode, die Symcon-Doku nennt sie nur für `IPSModule` (siehe Plattformwissen `instanzen-und-nebenlaeufigkeit.md`). Live läuft es; ob `GetCompatibleParents()` der bessere Weg ist, ist offen.

Stand: geprüft gegen den Code am 08.10.2026
