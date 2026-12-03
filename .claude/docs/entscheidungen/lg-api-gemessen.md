# LG Connect-API: gemessen und nachgelesen

Was LGs ThinQ Connect API tatsächlich antwortet, soweit es den Code prägt. Die Werte sind am echten Konto gemessen (September/Oktober 2026), nicht aus Beispielen abgeleitet.

## Maßstab: die LG-Referenz

- **Regel:** Gebaut wird nur, was in LGs Referenz (OpenAPI der beiden Entwicklerseiten „thinq_connect“ und „device_profile“) steht. Vor einer Entscheidung, die davon abhängt, die Referenz frisch holen: `php tests/tools/lg_spec_holen.php` (Beispiele nach `tests/fixtures/lg_examples.json`), `--pruefen` vergleicht nur, `--openapi <Ordner>` schreibt beide OpenAPI-JSONs. Das Werkzeug liest die Spezifikation aus dem eingebetteten Next.js-Datenstrom der Seiten.
- Einheiten, die LGs Profil nicht liefert (z. B. für Filter- und Nutzungszeiten; das Profil kennt nur °C/°F), werden **nicht erfunden**.
- Für die Klimaanlage bleiben laut Referenz vom 01.10.2026 nur `temperature.minTargetTemperature`/`maxTargetTemperature` undokumentiert. `windStrengthDetail` (tatsächliche Stufe, Zuordnung zur Grobstufe `windStrength`), `currentJobMode` und `runState` sind seitdem dokumentiert.
- Einige Befehlsbeispiele in LGs Referenz passen nicht zu LGs eigenem Profil desselben Geräts (u. a. Klimaanlage „Set On Timer“, Geschirrspüler „Run mode“, Backofen-Zone `LOWER`, Kühlschrank `powerSave`). `tests/profiles_test.php` weist sie als „LG-Beispiel passt nicht zum eigenen Profil“ aus, statt sie dem Modul als Fehler anzurechnen.

## Abos und Push

- **Wiederholte Push-Anmeldung ist kein Fehler.** `POST push/devices` doppelt → HTTP 400, LG-Code `4001` „Already Subscirbed Home Push“ (Tippfehler bei LG); `POST push/{id}/subscribe` doppelt → HTTP 404, Code `1207` „Already subscribed push“. `ThinQSubscriptionService::isAlreadySubscribed` wertet beide als erledigt.
- Die Push-Anmeldung des Clients wird höchstens einmal je 24 h wiederholt (`PushRegisteredAt`); Event-Abos laufen mit TTL (`EventTTLHrs`) und werden vor Ablauf erneuert (`EventRenewLeadMin`).
- Fehlerantworten werden zur `ThinQApiException` mit HTTP-Status und LG-Code; ein gescheiterter Aufruf wird nie als Daten (Profil, Typ, Status) gespeichert.

## Energie

- Das Energieprofil antwortet als `{"resultCode":"0000","result":{"property":["energyUsage"]}}` (gemessen); `ThinQEnergyManager` liest `property` bzw. `dataKey`.

## Fehlercodes für Funktionen

- `2201` NOT_PROVIDED_FEATURE und `1220` NOT_SUPPORTED_FEATURE: das Profil meldet eine Eigenschaft als schreibbar, LGs Backend bedient sie für dieses Modell aber nicht. Das Muster ist auch aus den Issues von LGs Python-Client (pythinqconnect) bekannt. Folgen im Modul: [befehle-und-sperren](befehle-und-sperren.md).

## Offen

- Ob die echte Profil-Antwort neben `property` auch `notification`/`error` enthält, ist unbekannt (nicht am Code prüfbar).
- Die Konsolen-Meldung „Konnte Instanz nicht erstellen … nicht als Liste erstellt … keine gültige Verbindung“ beim Anlegen aus dem Konfigurator kam aus 0.1.7: Dort hatte der Konfigurator keine Elterninstanz (Bridge über die Property `GatewayID`) und schickte die Bridge als einzelnes `parent`-Objekt statt als Liste mit. Ab 0.2.0 hängt er an der Bridge (bis 0.2.2 per `ConnectParent`, danach über `GetCompatibleParents`) und legt nur das Gerät an (Forum 2026-06 und 2026-12, Store-Stand 0.1.7).

Stand: geprüft gegen den Code am 01.12.2026
