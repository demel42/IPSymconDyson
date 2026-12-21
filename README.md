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

## 1. Funktionsumfang

Der Funktionsumfang unterscheidet sich natürlich je nach Gerätetyp, grundsätzlich aber
- Übernahme des Status des Gerätes sowie der Umweltsensoren
- Steuerung aller Funktionen, wie z.b. Lüfter ein/aus, Stärke und Richtung des Luftstroms, Timer etc.

## 2. Voraussetzungen

- Symcon ab Version 8.2
- ein Dyson-Produkt, das Wifi und MQTT unterstützt, das ist offensichtlich bei Lüftern und Staubsaugern der Fall, die mit der _Dyson Link App_ verknüpft werden können.

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 3.0).

Getestet wurde das Modul bisher mit:

| Typ | Bezeichnung |
| :-- | :---------- |
| 358 | Dyson Pure Cool Turmventilator mit Luftreiniger und Luftbefeuchter (PH01) |
| 358E | Dyson Pure Cool Turmventilator mit Luftreiniger und Luftbefeuchter (PH03) |
| 358K | Dyson Luftreiniger Humidify+Cool Formaldehyd (PH04) |
| 438 | Dyson Pure Cool Turmventilator mit Luftreiniger (TP04) |
| 438E | Dyson Pure Cool Turmventilator mit Luftreiniger (TP07) |
| 438K | Dyson Purifier Cool Formaldehyde (TP09) |
| 438M | Dyson Purifier Cool PC1 (TP11) |
| 455 | Dyson Pure Hot+Cool Turmventilator mit Heizung und Luftreiniger (HP02) |
| 469 | Dyson Pure Cool Tischventilator mit Luftreiniger (DP02) |
| 475 | Dyson Pure Cool Turmventilator mit Luftreiniger (TP02) |
| 520 | Dyson Pure Cool Tischventilator mit Luftreiniger (DP04) |
| 527 | Dyson Pure Hot+Cool Turmventilator mit Heizung und Luftreiniger (HP04) |
| 527K | Dyson Purifier Hot+Cool Formaldehyde Luftreiniger mit Heizfunktion (HP09) |
| 527M | Dyson Luftreiniger Hot+Cool (HP1/HP11) |
| 664 | Dyson Luftreiniger Big+Quiet Formaldehyd (BP03) |

Es sollten alle der genannten Geräte das grundlegende Protokoll beherrschen, jedoch gibt es einige kleinere Unterschiede.
Mit einigen Anpassungen sollte das auch bei anderen Modellen funktionieren. Bei Bedarf bitte an den Autor wenden.

Das Modul basiert unter anderem auf Informationen aus dem Projekt [libpurecool](https://github.com/CharlesBlonde/libpurecoollink).

## 3. Installation

### a. Laden des Moduls

**Installieren über den Module-Store**

Die Webconsole von IP-Symcon mit http://\<IP-Symcon IP>:3777/console/ öffnen.

Anschließend oben rechts auf das Symbol für den Modulstore (IP-Symcon > 5.1) klicken

Im Suchfeld nun Dyson eingeben, das Modul auswählen und auf Installieren drücken.

**Installieren über die Modules-Instanz**

Die Konsole von IP-Symcon öffnen. Im Objektbaum unter Kerninstanzen die Instanz __*Modules*__ durch einen doppelten Mausklick öffnen.

In der _Modules_ Instanz rechts oben auf den Button __*Hinzufügen*__ drücken.

In dem sich öffnenden Fenster folgende URL hinzufügen:

`https://github.com/demel42/IPSymconDyson.git`

und mit _OK_ bestätigen. Ggfs. auf anderen Branch wechseln (Modul-Eintrag editieren, _Zweig_ auswählen).

Anschließend erscheint ein Eintrag für das Modul in der Liste der Instanz _Modules_

### b. Einrichtung in IPS

#### DysoConfig

In IP-Symcon nun unterhalb von _Konfigurator Instanzen_ die Funktion _Instanz hinzufügen_ (_CTRL+1_) auswählen, als Hersteller _Dyson_ und als Gerät _Dyson Konfigurator_ auswählen.

In dem Konfigurationsdialog die Dyson-Zugangsdaten eintragen.

Hier werden alle Dyson-Produkte, die mit dem angegebenen Dyson-Konto verknüpft sind, angeboten; aus denen wählt man ein Produkt aus.

Mit den Schaltflächen _Erstellen_ bzw. _Alle erstellen_ werden das/die gewählte Produkt(e) anlegt. Dabei werden 3 Instanzen erzeugt:
- DysonDevice<br>
Die Daten des Dyson-Accounts werden von DysonConfig hierhin dupliziert, Änderungen hieran müssen manuelle nachgeführt werden.
Die Produkte werden aufgrund der _Seriennummer_ identifiziert; durch den _Produkt-Typ_ wird der Umfang der Variablen festgelegt.
- MQTT Client<br>
in der Instanz wird bei der Anlage der Instanz alles konfiguriert und kann nachträglich nicht geändert werden.
Tip: die erzeugte Instanz danach sinnvoll benennen, da für jedes Gerät eine solche Instanz angelegt wird.
- Client Socket<br>
in dieser Instanz muss noch der Hostname bzw. die IP-Adresse des Dyson-Gerätes eingetragen werden… die vorgegebenen Port-Nummer _1883_ darf nicht geändert werden

Zu den Geräte-Instanzen werden im Rahmen der Konfiguration Produkttyp-abhängig Variablen angelegt.

Die Instanzen können dann in gewohnter Weise im Objektbaum frei positioniert werden.

## 4. Funktionsreferenz

`Dyson_UpdateStatus(int $InstanzID)`<br>
Auslösen einer Aktualisierungs-Anforderug an das Gerät.

Alle auslösbaren Aktionen stehen per RequestAction zur Verfügung, z.B. Einschalten des Gerätes:
`RequestAction(<ID der Variable 'Power'>, true)`

## 5. Konfiguration

### DysonConfig

#### Properties

| Eigenschaft               | Typ      | Standardwert | Beschreibung |
| :------------------------ | :------  | :----------- | :----------- |
| Instanz deaktivieren      | boolean  | false        | Instanz temporär deaktivieren |
|                           |          |              | |
| Dyson-Zugangsdaten        | string   |              | Benutzername und Passwort des Dyson-Cloud sowie das Land; das Passwort wird verdeckt angezeigt und lässt sich mit _einblenden_ lesen |
|                           |          |              | |
| Kategorie                 | integer  | 0            | Kategorie im Objektbaum, unter dem die Instanzen angelegt werden _[1]_ |
| Produkt                   |          |              | Liste der mit dem Konto verknüpften Geräte |
|                           |          |              | |
| Protokollierung und Debug |          |              | Panel: befristet Zugangsdaten/Token im Debug unmaskiert anzeigen (Fehlersuche), Modul-Informationen, Ressourcenverbrauch |

_[1]_: nur bis IPS-Version 7 vorhanden, danach ist eine Einstellmöglichkeit Bestandteil des Standard-Konfigurators

Zusätzlich gibt es (in _DysonConfig_ und _DysonDevice_) die Property `ssl_verify` (boolean, Standard `true`), die nicht im Formular erscheint: Sie steuert die Prüfung des Server-Zertifikats bei der Kommunikation mit der Dyson-Cloud (gegen das CA-Bundle von IP-Symcon). Sollte die Prüfung scheitern (Meldung im Log und in den Modul-Aktivitäten), lässt sie sich per Script abschalten:
```
IPS_SetProperty(<ID der Instanz>, 'ssl_verify', false);
IPS_ApplyChanges(<ID der Instanz>);
```

#### Actions

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Anmeldung durchführen      | Anmeldung an der Dyson-Cloud |
| Modul-Aktivitäten          | die letzten Ereignisse (Anmeldeschritte, verweigerter Zugriff auf die Dyson-Cloud) |


Die 2FA-Anmeldung funktioniert unter Umständen nur zusammen mit der Dyson-App auf dem Mobilgerät.
Manchmal reicht es aus, einfach die Dyson-App zu starten, manchmal muss man etwas mehr machen:
- in der App vom Dyson-Konto abmelden
- erneut Anmeldung beginnen mit Eingabe vom Land un der Mail-Adresse - nicht abschliessen!
- in dem Konfigurator den Bestätigungs-Code anfordern (Schritt 1)
- Postfach prüfen auf Mail von Dyson mit Code
- Code eingeben und bestätigen (Schritt 2)
War das erfolgreich, kann man sich in der Dyson-App wieder vollständig anmelden.
**Ab der Modul-Version 2.16 sollte die Einbeziehung der Dyson-App nicht mehr zwingend erforderlich sein.**

### DysonDevice

#### Properties

| Eigenschaft               | Typ      | Standardwert | Beschreibung |
| :------------------------ | :------  | :----------- | :----------- |
| Instanz deaktivieren      | boolean  | false        | Instanz temporär deaktivieren |
|                           |          |              | |
| Dyson-Zugangsdaten        | string   |              | Benutzername und Passwort des Dyson-Cloud sowie das Land; das Passwort wird verdeckt angezeigt und lässt sich mit _einblenden_ lesen |
|                           |          |              | |
| Status abrufen            | integer  | 1            | Abruf des Geräte-Status alle X Minuten |
|                           |          |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | (s. Text) | ab Symcon 9.0: Variablen mit eigenen Variablenprofilen erhalten eine Darstellung – mit Aktion _Aufzählung_ bzw. _Schieberegler_, sonst _Wertanzeige_ (Schwellwerte mit Hintergrundfarben wie im Profil); ebenso die Variablen mit Standardprofilen (`~Switch` als _Schalter_, `~UnixTimestamp` als _Datum/Uhrzeit_); der Schalter _Zustand_ erhält ein Ventilator-Symbol. Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft). Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile |
|                           |          |              | |
| Meldung erzeugen wenn der Gateway inaktiv ist | boolean | true | Panel _Protokollierung und Debug_: Meldung im Log, wenn der MQTT-Client nicht aktiv ist |
|                           |          |              | |
| Protokollierung und Debug |          |              | Panel: außerdem befristet Zugangsdaten/Token im Debug unmaskiert anzeigen (Fehlersuche), Modul-Informationen, Ressourcenverbrauch |

#### Actions

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Daten aktualisieren        | Geräte-Status abfragen |
| Experten-Bereich           | s. u.; außerdem Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |
| Modul-Aktivitäten          | die letzten Ereignisse (Anmeldeschritte, Änderung des lokalen MQTT-Passworts) |

### Konfiguration neu laden und ggf. neu anmelden

Das erneute Laden der Konfiguration ist nur im Bedarfsfall durchzuführen - bisher war das noch nie erforderlich.<br>
Es werden die Daten im MQTT-Client gesetzt, die auch bei der Anlage eine Geräte-Instanz aus dem Konfigurator gesetzt werden.

Eine erneute Anmeldung ist nur erforderlich, wenn es bei dem Abruf der Konfiguration ein Authetifizierungsfehler geben würden; Vorgehen siehe Konfigurator.

### Test-Bereich

alle schaltbaren Statusvariablen der Instanz können hier geschaltet werden.

### Experten-Bereich

Hier können zum Testen von Steuerfunktionen (für neue Modelle) die ensprechenden Kommandos geschickt werden
Das Eingabefeld _Kommando_ muss einen JSON-Encoded-String enthalten, z.B. `{"fpwr":"ON"}`

### Variablenprofile

Es werden folgende Variablenprofile angelegt:
* Boolean<br>
Dyson.AirflowDirection,
Dyson.AirflowDistribution

* Integer<br>
Dyson.AirflowRate,
Dyson.AQT,
Dyson.Dust-Index,
Dyson.HCHO,
Dyson.NOx,
Dyson.Percent,
Dyson.PM10,
Dyson.PM25,
Dyson.Rotation,
Dyson.RotationAngle,
Dyson.RotationMode2,
Dyson.RotationStart,
Dyson.SleepTimer,
Dyson.VOC,
Dyson.VOC-Index,
Dyson.Wifi

* Float<br>
Dyson.HCHO,
Dyson.HeatingTemperature,
Dyson.Humidity,
Dyson.Temperature

## 6. Anhang

Quellen
- https://github.com/CharlesBlonde/libpurecoollink
- https://github.com/JanJaapKo/DysonPureLink
- https://github.com/lukasroegner/homebridge-dyson-pure-cool

GUIDs
- Modul: `{20E34F64-7545-2129-AF26-58F098F3ECC5}`
- Instanzen:
  - DysonConfig: `{2D4C75B7-A445-9A25-6669-FB391DDF35CF}`
  - DysonDevice: `{D1A42861-0280-E373-A07E-EC51D3B43951}`
