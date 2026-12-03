# Stand

Offenes. Erledigtes wird gestrichen, nicht abgehakt.

## Offen

- **Push-Probe am echten Gerät:** Ein echter LG-Push (z. B. Waschgang fertig) bis `PUSH_LAST` ist noch nicht live beobachtet (nicht am Code prüfbar).
- **Abo-Erneuerung über 24 h** im Dauerbetrieb nicht live beobachtet; der Prüfstand deckt sie mit simulierter Uhr ab.
- **Einheiten** für Filter- und Nutzungszeiten liefert LGs Profil nicht; bleiben ohne Suffix, bis LG sie dokumentiert ([lg-api-gemessen](entscheidungen/lg-api-gemessen.md)).

- **Neuer 9.1-Build nicht live geprüft:** Die Behebungen vom 03.12.2026 (GetCompatibleParents, `$this->SetValue`, Darstellungen ohne Referenz) stützen sich auf die Forumsmeldung, die SymconStubs und den Prüfstand. Live geprüft am 03.12.2026 auf 9.1 (Build vom 21.10.2026) und einer zukünftigen Symcon-Version (Docker): Gerät schreibt über den neuen Weg, `ReapplyPresentations` ohne Warnung. Beide sperren `SetValue*` auf Strict-Variablen noch nicht; den Build des Melders kennen wir nicht.

## Zu klären

- `library.json` nennt Symcon 8.1, `GetCompatibleParents` gibt es erst ab 8.2. Unter 8.1 schlägt die Konsole die Bridge beim Anlegen des Konfigurators nicht vor; ob die Kompatibilität auf 8.2 steigt, entscheidet der Nutzer.

Stand: geprüft gegen den Code am 01.12.2026
