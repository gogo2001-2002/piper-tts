# Piper TTS für IP-Symcon

Lokale Sprachsynthese über einen Piper-HTTP-Server wie artibex/piper-http. Das Modul stellt die Polly-ähnlichen Funktionen GenerateData und GenerateFile bereit und erzeugt WAV mit 8000 Hz, Mono und 16 Bit PCM.

## Installation

1. In IP-Symcon unter Kern Instanzen → Modules die Repository-URL `https://github.com/gogo2001-2002/piper-tts` hinzufügen.
2. Über das Zahnrad den Zweig `develop` auswählen.
3. Eine Instanz „PiperTTS“ anlegen und die Server-URL, z. B. `http://192.168.21.35:5000`, eintragen. Der Server muss vom Symcon-System erreichbar sein.
4. Verbindung testen.

## Verwendung

Die Instanz-ID durch die ID der neuen Piper-Instanz ersetzen.

```php
$wavBase64 = PIPERTTS_GenerateData(12345, 'Hallo aus Symcon');
$wavBinary = base64_decode($wavBase64);
$file = PIPERTTS_GenerateFile(12345, 'Hallo aus Symcon');
```

GenerateData entspricht der Rückgabe von TTSAWSPOLLY_GenerateData. GenerateFile gibt einen lokalen absoluten Dateipfad zurück. In bestehenden Skripten die Funktionsnamen und die Instanz-ID austauschen. Dateien liegen im temporären Verzeichnis des Symcon-Systems und können durch das Betriebssystem entfernt werden.

## Umfang

Unterstützt wird einfacher Text mit WAV-Ausgabe. MP3, Ogg, SSML und AWS-Stimmen werden nicht unterstützt. Die Stimme wird auf dem Piper-Server konfiguriert. Die HTTP-Anfrage enthält den Text in der URL. Nur in einem vertrauenswürdigen Netz betreiben oder HTTPS über einen geeigneten Reverse Proxy verwenden. Der Piper-Server muss WAV mit 16 Bit PCM liefern. Die Umwandlung erfolgt im Modul ohne FFmpeg.

## Entwicklung

Der Entwicklungszweig ist `develop`. Die Tests unter `tests/` benötigen PHP CLI. Ein Live-Test mit der eigenen Symcon- und Piper-Installation ist zusätzlich erforderlich.

## Stimmen auswählen

Der verwendete Piper-HTTP-Server lädt ein Modell beim Start. Für jede weitere Stimme einen separaten Piper-Container mit eigenem Modell und eigenem Volume starten. Im Modul unter „Weitere Stimmen und ihre Piper-Server“ einen eindeutigen Namen und die URL eintragen, beispielsweise `Thorsten` und `http://192.168.21.35:5000`. Speichern und die Konfiguration erneut öffnen. Danach kann die Stimme im Auswahlfeld gewählt werden. „Standardserver“ verwendet die bisherige Server-URL. Die Auswahl gilt für beide Generate-Funktionen und den Verbindungstest.
