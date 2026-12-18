# Piper TTS für IP-Symcon

Lokale Sprachsynthese mit WAV-Ausgabe (8000 Hz, Mono, 16 Bit PCM).

## Mehrstimmen-Server

Der Server unter `libs/multivoice` bietet die Stimmen Thorsten Medium und Eva K X Low auf einem HTTP-Endpunkt an. Modelle werden beim ersten Gebrauch in das persistente Volume geladen. Es ist jeweils ein Modell im Speicher. Beim Wechsel wird das andere Modell geladen.

### Dockhand

1. Den bestehenden Piper-Stack sichern und seine Compose-Datei durch [das Beispiel](libs/multivoice/compose.yaml) ersetzen. Die Vorlage verwendet das Piper-Image direkt und enthält den Servercode im Compose-Befehl. Ein Git-Build ist nicht erforderlich.
2. Den bisherigen Piper-Container stoppen, falls er noch die IP `192.168.21.35` oder den Namen `piper-tts` belegt. Den aktualisierten Stack bereitstellen und starten. Das neue Volume bewahrt die Modelle getrennt vom bisherigen Volume.
3. Optional die Modelle vorab laden, damit der erste Anruf nicht auf den Download wartet:

```bash
curl -X POST 'http://192.168.21.35:5000/prepare?voice=thorsten'
curl -X POST 'http://192.168.21.35:5000/prepare?voice=eva_k'
```

Der Server ist für ein vertrauenswürdiges lokales Netzwerk vorgesehen und hat keine Authentifizierung.

### Symcon

Auf `develop` aktualisieren, die Server-URL auf `http://192.168.21.35:5000` setzen und „Mehrstimmen-Server verwenden“ aktivieren. Danach die Stimme im Dropdown auswählen und übernehmen. Bei Bedarf Timeout auf 120 Sekunden setzen. Die Auswahl wird für alle folgenden GenerateFile- und GenerateData-Aufrufe verwendet. Für einen Anruf dieselbe Piper-Instanz in Telefonansage Direkt auswählen.

`GET /voices` zeigt die verfügbaren Stimmen. Ein Test ist auch über `/?text=Hallo&voice=eva_k` möglich. Der bisherige Einzelserver-Modus bleibt verfügbar, wenn Mehrstimmen-Modus deaktiviert ist.

## Funktionen

```php
$file = PIPERTTS_GenerateFile(12345, 'Hallo aus Symcon');
$data = PIPERTTS_GenerateData(12345, 'Hallo aus Symcon');
```

Die Instanz-ID ersetzen. GenerateData liefert Base64, GenerateFile einen lokalen temporären Dateipfad. Es wird einfacher Text unterstützt. Im Einzelserver-Modus können zusätzliche Server-URLs wie bisher eingetragen werden.

## Entwicklung

`develop` enthält den Entwicklungsstand. Die Server-Routentests verwenden eine simulierte Piper-Stimme. Ein Live-Test mit Docker und echten Modellen ist zusätzlich erforderlich.
