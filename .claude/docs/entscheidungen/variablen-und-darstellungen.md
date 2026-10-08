# Variablen, Darstellungen, Namen

Wie aus LGs Profil Variablen werden. Plattformregeln (strenge Darstellungs-Parameter, Options-Schlüssel, `OPTIONS` als JSON-String) stehen im Plattformwissen: `../List/.claude/docs/plattform/variablen-und-darstellungen.md`.

## Entscheidungen

- **Typ aus dem Profil, Bestand bleibt.** `ThinQValue::variableType()`: `number` → Float, `range` → Float, sobald min, max oder step einen Nachkommaanteil hat (Klimaanlagen stellen in 0,5-Schritten), sonst Integer. Eine **bestehende** Variable behält ihren Typ (Nutzerentscheid zu Befund F13): `CapabilityEngine` legt nur fehlende Variablen an, ein Typwechsel hieße neue Variable und verlorene Historie. Werte werden nach dem tatsächlichen Variablentyp geschrieben (`ThinQValue::write`), ganze Zahlen gerundet. Ältere Integer-Variablen eines 0,5-Bereichs bekommen einen Schieberegler mit Schritt ≥ 1. Einen Umstellknopf gibt es bewusst nicht.
- **Darstellungen als Modul-Darstellung.** Gesetzt über `MaintainVariable` (SDK-Regel), nicht über `IPS_SetVariableCustomPresentation`; letzteres nur noch, um eine Altlast derselben Art zu entfernen. Seit Symcon 9.1 werden fremde Parameter abgelehnt, deshalb baut `ThinQPresentationBuilder` die Parameter typgerecht: Schalter ohne Captions, Optionen der Wertanzeige ohne `Color`, Integer-MIN/MAX ganzzahlig. `LGTQD_ReapplyPresentations` wendet sie für Bestandsinstanzen neu an (auch `ENERGY_*`).
- **Aufzählungen = `value.w` ∪ `value.r` plus Gemeldetes.** Meldet ein Gerät einen Zustand, den keine LG-Liste kennt (die Klimaanlage meldet `windStrengthDetail` z. B. `LOW_MID`), wird er zur Option und bleibt es (`CapabilityOptionStates`). Ohne Option zeigte Symcon „-“. Ein Push löst dafür die Variablenpflege aus. Eine geänderte Beschriftung (Übersetzung) gilt als veraltet und wird neu gesetzt.
- **Namen englisch im Quelltext, Deutsch über `locale.json`.** Kein `en`-Block. Enum-Texte sind kontextgebunden (`ThinQEnumTranslator`, z. B. `POWER_OFF` je nach Eigenschaft „Ausschalten“ oder „Ausgeschaltet“) und richten sich nach `IPS_GetSystemLanguage()`, weil manche Wörter in `locale.json` schon anders belegt sind („Auto“, „Pause“, „Ventilator“). Variablennamen kommen aus dem Plan (`$cap['name']`). `tests/fixtures/names_de.json` hält die deutschen Namen aller Beispielgeräte fest.
- **Die Einrichtung benennt nie um.** Eine Variable behält den Namen, mit dem sie entstand; neue Übersetzungen erreichen Altinstanzen nur über `LGTQD_ReapplyNames`. Alte Idents werden per `IPS_SetIdent` auf den neuen Ident gehoben (`migrateLegacyIdents`), ID und Historie bleiben.
- **Zonen, Kanäle, Fächer, Teilgeräte** bekommen je eigene Variablen; Grenzen gelten je Fach/Zone aus dem angesprochenen Element.

Stand: geprüft gegen den Code am 08.10.2026
