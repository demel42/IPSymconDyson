# Versions-Historie

- 3.0.1 @ 21.12.2026 12:00
  - Änderung: Konfigurationsformular
    - Passwort verdeckt, mit Schaltfläche _einblenden_/_ausblenden_ lesbar (bisher im Klartext)
    - „Modul-Informationen“ und „Ressourcenverbrauch“ jetzt im Panel „Protokollierung und Debug“; im Konfigurator entfällt damit der Experten-Bereich
  - update submodule CommonStubs
    - Formular: verdecktes Feld mit _einblenden_/_ausblenden_
    - Formular: Modul-Informationen und Ressourcenverbrauch im Panel „Protokollierung und Debug“
    - Formular: Beschriftung „Geheimnisse wieder ausblenden“

- 3.0 @ 20.12.2026 13:16
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - die übergeordnete Instanz wird beim Anlegen über die Konsole vorgeschlagen
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`
    - Hilfsfunktionen für den Datenfluss (HEX-Kodierung bei `IPSModuleStrict`)
    - Fix: Datenfluss mit sehr großen Datenpaketen

- 2.26 @ 18.12.2026 15:25
  - Änderung: Umstellung vom früheren externen MQTT-Client (Schaltfläche „MQTT-Client anpassen“) entfernt – seit v2.1 nicht mehr nötig
  - update submodule CommonStubs
    - Vorgabe „Darstellungen statt Variablenprofilen“ nur noch über `Migrate()`

- 2.25 @ 18.12.2026 15:01
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Meldung bei inaktivem Gateway, Zugangsdaten unmaskiert im Debug), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: bei Darstellungen wechselt eine Variable, deren Aktion je nach Gerätezustand abgeschaltet wird, zwischen bedienbarer Darstellung und Wertanzeige
  - Änderung: Mindestversion Symcon 8.0
  - Fix: WLAN-Signalstärke (dBm) bei Darstellungen nicht in roter Schrift
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: bei abgeschalteter Aktion Wertanzeige statt Aufzählung (AdjustAction)
    - Darstellungen: negative Werte in roter Schrift (nicht bei dBm), Wertanzeige mit Abstufung der Einheit bzw. als Dauer
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - Darstellungen: Hilfsfunktion für eine Datenrate mit Abstufung der Einheit
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 2.24.2 @ 15.12.2026 14:34
  - Änderung: bei gewählten Darstellungen werden keine Variablenprofile mehr angelegt; vorhandene Profile bleiben erhalten
  - Neu: bei Darstellungen im Experten-Bereich „Nicht mehr benutzte Variablenprofile löschen“ (mit Rückfrage) statt „Variablenprofile erneut einrichten“
  - update submodule CommonStubs
    - Schaltfläche „Variablenprofile erneut einrichten“ bzw. „nicht mehr benutzte löschen“ (`DeleteVarProfiles()`)
    - fehlendes Profil beim Rückfall auf Variablenprofile nachlegen

- 2.24.1 @ 15.12.2026 13:09
  - Änderung: bei gewählten Darstellungen erhalten auch die Variablen mit Standardprofilen eine Darstellung (Schalter, Zeitpunkte); Farben als Hintergrundfarbe wie im Profil; Voreinstellung bei neu angelegten Instanzen: Darstellungen
  - Neu: bei Darstellungen zeigt der Schalter „Zustand“ ein Ventilator-Symbol
  - update submodule CommonStubs
    - `IsNewInstance()`; Darstellungen bei neuen Instanzen voreingestellt
    - Farben als Hintergrundfarbe wie im Profil
    - Zuordnung der Standardprofile zu Darstellungen (`StandardProfile2Presentation()`)
    - `ApiCallCollect()`: wechselnde Zahlen im Fehlertext von curl vereinheitlicht

- 2.24 @ 13.12.2026 15:42
  - Neu: Darstellungen statt Variablenprofilen (ab Symcon 9.0), wählbar per Instanz-Eigenschaft (Standard: Variablenprofile); betrifft alle Variablen mit eigenen Variablenprofilen
  - interne Änderungen
    - Definition der Variablenprofile in `ModuleVarProfile()`
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen: `CommonMaintainVariable()`, `VarProfile2Presentation()` u. a.
    - Aufzählung: Profil-Suffix an den Texten

- 2.23.1 @ 07.12.2026 10:58
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt

- 2.23 @ 04.12.2026 07:56
  - Fix: ein Fehler bei "Konfiguration neu laden" (z. B. fehlende Anmeldung) setzte die Geräte-Instanz auf einen Fehlerstatus, worauf die MQTT-Daten des Geräts verworfen wurden; Cloud-Zugriffe ändern den Status einer Geräte-Instanz nun nicht mehr, betroffene Instanzen werden beim nächsten MQTT-Paket wieder aktiv
  - Änderung: "Konfiguration neu laden" startet ohne Anmeldung keine automatische Anmeldung (Mail mit Code) mehr, sondern meldet "Nicht angemeldet, bitte zuerst anmelden"
  - Fix: Länderkennung von Österreich war "AU" (Australien) statt "AT"; bestehende Instanzen werden mit "Update abschließen" umgestellt
  - Änderung: das Server-Zertifikat der Dyson-Cloud wird nun geprüft; abschaltbar über die Property "ssl_verify" (nicht im Formular, siehe README)
  - Fix: "Konfiguration neu laden" (DysonDevice) schlug immer fehl ("Geräte-Konfiguration konnte nicht geladen werden"), da noch die Feldnamen der alten Dyson-API ausgewertet wurden
  - Fix: Abruf der Geräteliste schickte zusätzlich die Anmeldedaten als Basic-Auth mit
  - Fix: ignorierte Fehler/Warnungen (z. B. "fs06" bei TP11) wurden nicht im Debug ausgegeben
  - Fix: fehlerhafte/unvollständige MQTT-Nachrichten und Cloud-Antworten werden abgefangen
  - Fix: Zeitstempel in Kommandos an das Gerät wird nun korrekt in UTC übertragen (statt veraltetem strftime())
  - Fix: Anmeldung Schritt 2 ohne Code bzw. ohne vorherigen Schritt 1 gibt nun eine Meldung aus; HTTP 403/429 bei der Anmeldung einheitlich behandelt
  - Neu: Passwort, Token, Einmal-Code und lokale MQTT-Zugangsdaten werden im Debug maskiert; im Panel "Information" können sie befristet angezeigt werden
  - Neu: Panel "Modul-Aktivitäten" (Anmeldeschritte, verweigerter Zugriff, Änderung des lokalen MQTT-Passworts)
  - Änderung: Versions-Historie aus dem README in CHANGELOG.md verschoben; Mindestversion im README an library.json (6.2) angeglichen
  - interne Änderungen
    - nicht mehr benutzte Zertifikate (libs/certs) entfernt
  - update submodule CommonStubs
    - MaskSecrets(), unmaskierte Ausgabe per Formular
    - GetArrayElem() korrigiert
    - GetOAuthState()/CheckOAuthState()/ClearOAuthState(), UnregisterOAuth(), Fix UnregisterHook()
    - Submodul .style und GitHub-Action entfernt

- 2.22 @ 02.09.2026 12:55
  - Verbesserung: die Config-Instanz kann inaktiv geschaltet werden, da diese eigenständig mit der Dyson-Cloud kommuniziert
  - Neu: Modell 527M (Dyson Luftreiniger Hot+Cool (HP1/HP11)) hinzugefügt
  - Verbesserung: bei Modell 438M (TP11) wird nun Fehler "fs06" ignoriert

- 2.21 @ 04.07.2026 14:05
  - Neu: Modell 438M (Dyson Purifier Cool PC1 Luftreiniger (TP11)) hinzugefügt

- 2.20 @ 09.05.2026 11:36
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 2.19 @ 21.03.2026 10:38
  - Fix: Anpassung für IPS 9: Reihenfolge der Anlage von Parents hat sich geändert
  - update submodule CommonStubs

- 2.18 @ 11.07.2025 14:15
  - Neu: Modell 527K (Dyson Purifier Hot+Cool Formaldehyde Luftreiniger mit Heizfunktion (HP09)) hinzugefügt

- 2.17 @ 02.01.2025 14:28
  - Fix: Type 438K ist nicht mit einem Luftbefeuchter ausgestattet
  - update submodule CommonStubs

- 2.16 @ 26.07.2024 11:22
  - Neu: Modell 438K (Dyson Purifier Cool Formaldehyde (TP09)) hinzugefügt
  - Fix: Verbesserung der 2FA-Loginprozedur
  - Fix: ungenutze Funktion entfernt
  - update submodule CommonStubs

- 2.15 @ 18.03.2024 17:00
  - Neu: Modell 664 (Dyson Luftreiniger Big+Quiet Formaldehyd (BP03)) hinzugefügt

- 2.14 @ 05.03.2024 15:12
  - Fix: Darstellungsfehler im Variablenprofil "Dyson.Humidify" behoben
  - update submodule CommonStubs

- 2.13 @ 07.02.2024 17:38
  - Fix: Absicherung von Zugriffen auf andere Instanzen in Konfiguratoren

- 2.12 @ 05.02.2024 15:13
  - Fix: Darstellungsfehler im Variablenprofil "Dyson.AirflowRate" behoben
  - update submodule CommonStubs

- 2.11 @ 09.12.2023 17:23
  - Neu: ab IPS-Version 7 ist im Konfigurator die Angabe einer Import-Kategorie integriert, daher entfällt die bisher vorhandene separate Einstellmöglichkeit

- 2.10 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - update submodule CommonStubs

- 2.9 @ 05.07.2023 17:02
  - Vorbereitung auf IPS 7 / PHP 8.2
  - Neu: Schalter, um die Meldung eines inaktiven Gateway zu steuern
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 2.8 @ 01.03.2023 08:50
  - Fix: Modell 358K (PH04) ergänzt um die Übernahme des Formaldehyd
  - update submodule CommonStubs

- 2.7.1 @ 21.11.2022 19:35
  - Fix: Korrektur zu 2.6

- 2.7 @ 19.11.2022 16:38
  - Modell 358K (Dyson Luftreiniger Humidify+Cool Formaldehyd (PH04)) hinzugefügt
  - update submodule CommonStubs

- 2.6 @ 31.10.2022 15:48
  - es gibt Versionen von Dyson-Modellen, bei denen die Oscillation ('oson') per 'OION'/'OIOF' statt 'ON'/'OFF' gesteuert wird. Das wird nun vom Modul selbsttätig ermittelt.

- 2.5.4 @ 12.10.2022 14:44
  - Konfigurator betrachtet nun nur noch Geräte, die entweder noch nicht angelegt wurden oder mit dem gleichen I/O verbunden sind
  - update submodule CommonStubs

- 2.5.3 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 2.5.2 @ 16.08.2022 10:10
  - update submodule CommonStubs
    Fix: in den Konfiguratoren war es nicht möglich, eine Instanz direkt unter dem Wurzelverzeichnis "IP-Symcon" zu erzeugen

- 2.5.1 @ 26.07.2022 10:28
  - update submodule CommonStubs
    Fix: CheckModuleUpdate() nicht mehr aufrufen, wenn das erstmalig installiert wird

- 2.5 @ 07.07.2022 11:54
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun private und ggfs nur noch via IPS_RequestAction() erreichbar
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert
  - Fix: Übersetzung ergänzt (Variablenprofil 'Dyson.RotationMode2')
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs
    Fix: Ausgabe des nächsten Timer-Zeitpunkts

- 2.4.4 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 2.4.3 @ 10.05.2022 15:06
  - update submodule CommonStubs
  - SetLocation() -> GetConfiguratorLocation()
  - weitere Absicherung ungültiger ID's

- 2.4.2 @ 30.04.2022 15:45
  - Überlagerung von Translate und Aufteilung von locale.json in 3 translation.json (Modul, libs und CommonStubs)

- 2.4.1 @ 26.04.2022 12:33
  - Korrektur: self::$IS_DEACTIVATED wieder IS_INACTIVE
  - IPS-Version ist nun minimal 6.0

- 2.4 @ 24.04.2022 15:07
  - Übersetzung vervollständigt
  - Implememtierung einer Update-Logik
  - diverse interne Änderungen

- 2.3.1 @ 16.04.2022 12:04
  - potentieller Namenskonflikt behoben (trait CommonStubs)
  - Aktualisierung von submodule CommonStubs

- 2.3 @ 11.04.2022 11:36
  - Konfigurator zeigt nun auch Instanzen an, die nicht mehr zu den vorhandenen Geräten passen
  - CheckConfiguration etabliert
  - Ausgabe der Instanz-Timer unter "Referenzen"

- 2.2.5 @ 17.03.2022 17:53
  - libs/common.php -> CommonStubs
  - Möglichkeit der Anzeige der Instanz-Referenzen

- 2.2.4 @ 20.02.2022 18:15
  - MQTT-Subscription um zusätzliche Topics erweitert
  Zum aktivieren: "Konfiguration erneut laden" + Client-Socket neu starten (Inaktiv/Aktiv schalten)
  - neue Variablen "Warnungen" und "Fehler"
  Hinweis: bei unbekannten Fehler, bitte Info an mich
  - Variablenprofile für PM10, PM25, VOX, NOx überarbeitet
  zum Aktivieren: "Variablenprofile erneut einrichten" sowie Variablen PM10 und PM25 löschen und neu anlegen lassen
  - Berechnung NOx und VOC verbessert
  - Anpassungen an IPS 6.2 (Prüfung auf ungültige ID's)

- 2.2.3 @ 05.02.2022 12:49
  - Korrektur Luftfeuchte für Modell 358E (PH03)
  - Korrektur Luftstromstärke = AUS

- 2.2.2 @ 01.02.2022 17:15
  - Korrektur Luftstromstärke "Auto"

- 2.2.1 @ 31.01.2022 10:16
  - Korrektur Drehmodus für Modell 358E (PH03)

- 2.2 @ 04.01.2022 13:46
  - Modell 358E (Dyson Pure Cool Turmventilator mit Luftreiniger und Luftbefeuchter (PH03)) hinzugefügt
  - Anzeige der Modul/Bibliotheks-Informationen

- 2.1 @ 06.09.2021 14:05
  - Umstellung auf internen MQTT-Client
    Achtung: nach der Aktualisierung die Aktion "MQTT-Client akualisieren" auslösen
  - erneute Parametrierung des MQTT-Clients durch die Aktion "Konfiguration erneut laden"

- 2.0 @ 24.07.2021 17:46
  - Umstellung auf 2FA-Anmeldung (Bestätigungs-Code per Mail)
  - Schalter "Instanz ist deaktiviert" umbenannt in "Instanz deaktivieren"

- 1.6 @ 19.04.2021 20:19
  - Summary in der Geräteinstanz auf Typ + Seriennummer setzen
  - Absicherung des Konfigurators

- 1.5 @ 31.03.2021 17:18
  - Modell 438E (Dyson Pure Cool Turmventilator mit Luftreiniger (TP07)) hinzugefügt

- 1.4 @ 28.02.2021 20:53
  - Länderauswahl ergänzt um Österreich, Schweiz, Niederlande, Frankreich
  - Fix, um den HTTP-Error 429 (too many requests) zu verhindern, der kommt, wenn zu häufig Login-Versuch fehlgeschlagen sind
    Das Modul wartet nun 5 min, bis es erneut ein Login versucht.
  - Korrektur nach Änderung der Login-API
  - fix für Typ 455

- 1.3 @ 29.01.2021 17:30
  - Modell 358 (Dyson Pure Cool Turmventilator mit Luftreiniger und Luftbefeuchter (PH01)) hinzugefügt
  - Modell 527 (Dyson Pure Hot+Cool Turmventilator mit Heizung und Luftreiniger (HP04)) hinzugefügt
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt
  - in den HTTP-Requests wird nun zusätzliche die Angabe des "User-Agent" erwartet, das Fehler wird mit einem HTTP-Error 403 quittiert

- 1.2 @ 26.08.2020 10:31
  - interne Funktionen sind nun "private"
  - library.php in local.php umbenannt
  - Traits des Moduls haben nun Postfix "Lib"
  - Modell 520 (Dyson Pure Cool Tischventilator mit Luftreiniger (DP04)) hinzugefügt
  - Modell 469 (Dyson Pure Cool Tischventilator mit Luftreiniger (DP02)) hinzugefügt
  - Modell 475 (Dyson Pure Cool Turmventilator mit Luftreiniger (TP02)) hinzugefügt
  - Schalter "Instanz ist deaktiviert" hinzugefügt

- 1.1 @ 21.07.2020 17:39
  - Modell 455 (Dyson Pure Hot+Cool Turmventilator mit Luftreiniger (HP02)) hinzugefügt mit Unterstützung durch [jbr27](https://www.symcon.de/forum/members/13374-jbr27)
  - fehlende Systemvoraussetzungen im Konfigurationsformular anzeigen
  - Nutzung von HasActiveParent(): Anzeige im Konfigurationsformular sowie entsprechende Absicherung von SendDataToParent()

- 1.0 @ 15.07.2020 10:08
  - Initiale Version
