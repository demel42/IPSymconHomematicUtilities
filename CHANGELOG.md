# Versions-Historie

- 2.0.1 @ 23.12.2026 15:28
  - Änderung: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im neuen Panel „Protokollierung und Debug“ statt im Experten-Bereich
  - interne Änderungen
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Panel „Protokollierung und Debug“ mit Modul-Informationen/Ressourcenverbrauch, verdeckte Felder mit _einblenden_, Zuordnung des WebHooks prüfbar, Datenfluss-Helfer, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 2.0 @ 20.12.2026 09:30
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`

- 1.8 @ 18.12.2026 15:00
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Änderung: Konfigurationsformular: Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Variablenprofile werden erst beim Übernehmen der Konfiguration (HmIP_RGBW) angelegt
  - Änderung: Mindestversion Symcon 8.0
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: negative Werte in roter Schrift (nicht bei dBm), Wertanzeige mit Abstufung der Einheit, als Dauer bzw. als Datenrate
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 1.7 @ 02.12.2026 08:23
  - Fix: HmIP_RGBW: Lichtwecker berücksichtigt minimale und maximale Helligkeit korrekt (bisher blieb das Licht bei einer maximalen Helligkeit unter 50 % aus, sonst immer 100 %)
  - Fix: HmIP_RGBW: Konfigurationsformular: Minimum und Einheit der Lichtwecker-Einstellungen werden angezeigt bzw. beachtet; Dauer bzw. Schrittweite 0 führt nicht mehr zu einem Fehler
  - Fix: HmIP_RGBW: ein hängengebliebener Lichtwecker (z. B. nach einem Abbruch) verhindert keinen Neustart mehr
  - Fix: HmIP_RGBW: Farbtemperatur wird bei ausgeschaltetem Licht nicht mehr mit einem ungültigen Wert beschrieben
  - Fix: HmIP_RGBW: Helligkeit wird ganzzahlig übertragen und auf den Bereich 0..1 geprüft
  - Fix: HmIP_RGBW: Farbtemperatur übernimmt die Helligkeit begrenzt auf 0..100 %
  - Fix: HmIP_RGBW: nach einem Wechsel von „Channel 1“ reagiert die Instanz nicht mehr auf Änderungen am bisherigen Gerät; deaktivierte bzw. fehlerhaft konfigurierte Instanzen übernehmen keine Werte vom Gerät
  - Fix: HmIP_WRCD: Übertragung nur eines Signals (ohne Textzeilen) erzeugte eine Warnung
  - Fix: HmIP_WRCD: Übertragen ("Deliver") bei inaktiver bzw. fehlerhaft konfigurierter Instanz wird abgewiesen
  - Neu: HmIP_WRCD: Hinweis im Debug bei zu langem Text bzw. Zeichen, die die Übertragung stören können
  - Änderung: Versions-Historie aus README.md in CHANGELOG.md verschoben
  - Änderung: README ergänzt (HmIP_RGBW) und korrigiert (u. a. GUID von HmIP_WRCD)
  - interne Änderungen
  - update submodule CommonStubs
    - GetArrayElem() liefert bei Nicht-Array den Default
    - neu: GetOAuthState(), CheckOAuthState(), ClearOAuthState()

- 1.6 @ 26.10.2026 12:52
  - Neu: Modul HmIP_RGBW hinzugefügt
  - Fix: kleine optische Überarbeitung der Konfigurationsmaske von HmIP_WRCD

- 1.5 @ 09.05.2026 11:36
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 1.4 @ 27.03.2026 09:55
  - Fix: Anpassung für IPS 9

- 1.3 @ 22.12.2024 12:12
  - Verbesserung: README angepasst
  - update submodule CommonStubs

- 1.2 @ 06.02.2024 09:46
  - Verbesserung: Angleichung interner Bibliotheken anlässlich IPS 7
  - update submodule CommonStubs

- 1.1 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 1.0 @ 07.07.2023 12:17
  - Initiale Version
