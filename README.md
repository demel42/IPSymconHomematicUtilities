[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Code](https://img.shields.io/badge/Code-PHP-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

## Dokumentation

**Inhaltsverzeichnis**

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Funktionsreferenz](#4-funktionsreferenz)
5. [Konfiguration](#5-konfiguration)
6. [Anhang](#6-anhang)
7. [Versions-Historie](#7-versions-historie)

## 1. Funktionsumfang

Ergänzende Funktionen für Homematic-IP-Geräte, die auf den Instanzen der Homematic-Geräte (Kanäle) aufsetzen.

- **HmIP_WRCD** (Wandtaster mit E-Paper-Display): Textzeilen und Signaltöne setzen und gesammelt übertragen.
- **HmIP_RGBW** (RGBW-Dimmaktor): Schalten, Helligkeit, Farbe und Farbtemperatur; Lichtwecker (simulierter Sonnenaufgang) und langsames Ausblenden.

## 2. Voraussetzungen

- Symcon ab Version 8.2

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 2.0).

## 3. Installation

### a. Installation des Moduls

Im [Module Store](https://www.symcon.de/service/dokumentation/komponenten/verwaltungskonsole/module-store/) ist das Modul unter dem Suchbegriff *Homematic Utilities* zu finden.<br>
Alternativ kann das Modul über [Module Control](https://www.symcon.de/service/dokumentation/modulreferenz/module-control/) unter Angabe der URL `https://github.com/demel42/IPSymconHomematicUtilities` installiert werden.

### b. Einrichtung in IPS

## 4. Funktionsreferenz

### HmIP_WRCD

`HmIPWRCD_SetLine(int $InstanceID, int $row, string $text, int $textcolor, int $background, int $alignment, int $icon)`<br>
Setzt den Text für eine bestimmte Zeile
- *row*: Zeile 1..5
- *text*: anzuzeigender Text, Umlauten werden korrekt umkodiert
- *textcolor*, *background*: Text- und Hintergrundfarbe

| ID | Ident | Bedeutung |
| :- | :---- | :-------- |
| 0  | WHITE | Weiss |
| 1  | BLACK | Schwarz |

- *alignment*: Text-Alignment

| ID | Ident  | Bedeutung |
| :- | :----- | :-------- |
| 0  | LEFT   | Linksbündig |
| 1  | CENTER | Zentriert |
| 2  | RIGHT  | Rechtsbündig |

- *icon*: Icon

| ID  | Ident                  | Bedeutung |
| :-- | :--------------------- | :-------- |
| 0   | NONE                   | kein |
| 1   | LAMP_OFF               | Lampe aus |
| 2   | LAMP_ON                | Lampe ein |
| 3   | PADLOCK_OPEN           | Schloss auf |
| 4   | PADLOCK_CLOSED         | Schloss zu |
| 5   | ERROR                  | Fehler |
| 6   | OKAY                   | Okay |
| 7   | INFORMATION            | Info |
| 8   | NEW_MESSAGE            | Neue Nachricht |
| 9   | SERVICE_MESSAGE        | Servicemeldung |
| 10  | SUN                    | Sonne |
| 11  | MOON                   | Mond |
| 12  | WIND                   | Wind |
| 13  | CLOUD                  | Wolke |
| 14  | THUNDERSTORM           | Gewitter |
| 15  | DRIZZLE                | leichter Regen |
| 16  | CLOUD_AND_MOON         | Wolke mit Mond |
| 17  | RAIN                   | Regen |
| 18  | SNOW                   | Schnee |
| 19  | CLOUD_AND_SUN          | Wolke mit Sonne |
| 20  | CLOUD_SUN_AND_RAIN     | Wolke, Sonne und Regen |
| 21  | SNOWFLAKE              | Schneeflocke |
| 22  | RAINDROP               | Regentropfen |
| 23  | FLAME                  | Flamme |
| 24  | WINDOW_OPEN            | Fenster auf |
| 25  | SHUTTERS               | Rollladen |
| 26  | ECO                    | Eco |
| 27  | PROTECTION_DEACTIVATED | Unscharf |
| 28  | EXTERNAL_PROTECTION    | Hüllschutz |
| 29  | INTERNAL_PROTECTION    | Vollschutz |
| 30  | BELL                   | Glocke |
| 31  | CLOCK                  | Uhr |

`HmIPWRCD_SetSignal(int $InstanceID, int $sound, int $repetition, int $interval)`<br>
- *sound*: Ausprägung der Signaltöne

| ID | Ident                    | Bedeutung |
| :- | :----------------------- | :-------- |
| -1 | NONE                     | kein |
| 0  | LOW_BATTERY              | kurz-kurz-kurz |
| 1  | DISARMED                 | lang-kurz |
| 2  | INTERNALLY_ARMED         | lang-kurz-kurz |
| 3  | EXTERNALLY_ARMED         | lang-kurz |
| 4  | DELAYED_INTERNALLY_ARMED | kurz-kurz |
| 5  | DELAYED_EXTERNALLY_ARMED | kurz |
| 6  | EVENT                    | mittel |
| 7  | ERROR                    | lang |

- *repetition*: Anzahl der Wiederholung
- *interval*: Pause zwischen den Wiederholungen in Sekunden

`HmIPWRCD_Deliver(int $InstanceID, bool $delayed, bool $force)`<br>
- *delayed*: angegebene Übertragungsverzögerung beachten
- *force*: erzwingen, auch unveränderte Zeilen zu übertragen

alle Funktionen sind auch als *Actions* vorhanden

### HmIP_RGBW

`HmIPRGBW_SetPower(int $InstanceID, bool $value)`<br>
Schaltet das Licht ein (100 %) bzw. aus.

`HmIPRGBW_SetBrightness(int $InstanceID, float $value)`<br>
Setzt die Helligkeit (0..1).

`HmIPRGBW_SetColor(int $InstanceID, int $value)`<br>
Setzt die Farbe als RGB-Wert (`0xRRGGBB`).

`HmIPRGBW_SetColorTemp(int $InstanceID, int $value)`<br>
Setzt die Farbtemperatur in Kelvin bei unveränderter Helligkeit.

`HmIPRGBW_StartWakeUpLight(int $InstanceID)`<br>
Startet den Lichtwecker mit den Einstellungen der Instanz.

`HmIPRGBW_StopWakeUpLight(int $InstanceID)`<br>
Beendet einen laufenden Lichtwecker; das Licht bleibt im aktuellen Zustand.

`HmIPRGBW_FadeOutLight(int $InstanceID, int $ramp_time)`<br>
Blendet das Licht innerhalb von *ramp_time* Sekunden aus.

Schalten, Helligkeit, Farbe, Farbtemperatur und Ausblenden brechen einen laufenden Lichtwecker ab.
Lichtwecker und Ausblenden sind auch als *Actions* vorhanden.

## 5. Konfiguration

### HmIP_WRCD

#### Properties

| Eigenschaft                  | Typ      | Standardwert | Beschreibung |
| :--------------------------- | :------  | :----------- | :----------- |
| Instanz deaktivieren         | boolean  | false        | Instanz temporär deaktivieren |
|                              |          |              | |
| Channel 3                    |          |              | Kanal 3 der HmIP-WRCD-Instanz |
| Channel 0                    |          |              | Kanal 0 der HmIP-WRCD-Instanz |
|                              |          |              | |
| Verzögerung vor Übertragung  | int      | 5            | Verzögerung vor einer Übertragung in Sekunden, um ggfs. erfolgende häufigere Änderungen abzufangen |
| Pause zwischen Übertragungen | int      | 5            | Pause zwischen zwei Übertragungen |
|                              |          |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[1]_ | ab Symcon 9.0 _[1]_ |

Im Panel _Protokollierung und Debug_ stehen die Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_.

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Neu übertragen             | erneute Übertragung des im Modul dokumentierten Zustands an das Gerät |
| Experten-Bereich           | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |

### HmIP_RGBW

#### Properties

| Eigenschaft                  | Typ      | Standardwert | Beschreibung |
| :--------------------------- | :------  | :----------- | :----------- |
| Instanz deaktivieren         | boolean  | false        | Instanz temporär deaktivieren |
|                              |          |              | |
| Channel 1                    |          |              | Kanal 1 der HmIP-RGBW-Instanz (Dimmer) |
| Channel 0                    |          |              | Kanal 0 der HmIP-RGBW-Instanz |
|                              |          |              | |
| Lichtwecker: Variante        | int      | 1            | Farbverlauf (1..3) |
| Lichtwecker: Dauer           | int      | 30           | Dauer in Minuten |
| Lichtwecker: Schrittweite    | int      | 30           | Abstand der Schritte in Sekunden |
| Lichtwecker: min. Helligkeit | int      | 1            | Helligkeit zu Beginn in % |
| Lichtwecker: max. Helligkeit | int      | 100          | Helligkeit am Ende in % |
|                              |          |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[1]_ | ab Symcon 9.0 _[1]_ |

Im Panel _Protokollierung und Debug_ stehen die Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_.

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Experten-Bereich           | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |

#### Variablen

| Ident      | Bezeichnung    | Typ     | Profil            |
| :--------- | :------------- | :------ | :---------------- |
| Power      | Zustand        | boolean | ~Switch           |
| Brightness | Helligkeit     | float   | ~Intensity.1      |
| Color      | Farbe          | int     | ~HexColor         |
| ColorTemp  | Farbtemperatur | int     | HmIPRGBW.Kelvin   |

Mit Darstellungen (_[1]_) tritt an die Stelle des Profils die entsprechende Darstellung.

Die Variablen werden bei Änderungen am Gerät (HUE, SATURATION, LEVEL) aktualisiert.

_[1]_: Darstellungen statt Variablenprofilen<br>
Variablen erhalten statt der Variablenprofile eine Darstellung (_Farbtemperatur_ als _Schieberegler_), ebenso die Variablen mit Standardprofilen (`~Switch` als _Schalter_, `~Intensity.1` als _Schieberegler_, `~HexColor` als _Farbe_, `~UnixTimestamp` als _Datum/Uhrzeit_).
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang.

### Variablenprofile

Es werden folgende Variablenprofile angelegt (nur ohne Darstellungen, s. _[1]_):
* Integer<br>
HmIPRGBW.Kelvin

## 6. Anhang

### GUIDs
- Modul: `{C2E2C3CE-D6D5-F717-F9FB-6EB9785D8ED1}`
- Instanzen:
  - HmIP_WRCD: `{F90B5EDE-9F48-58D2-9E0D-7D784C2CE6CA}`
  - HmIP_RGBW: `{872EE086-0F1E-C7F3-14A6-654869563581}`
- Nachrichten:

### Quellen

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
