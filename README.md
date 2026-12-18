# Piper TTS für IP-Symcon

Das Modul verbindet IP-Symcon mit einem separat betriebenen Piper-HTTP-Server. Es erzeugt WAV mit 8000 Hz, Mono und 16 Bit PCM.

## Installation

1. In Symcon unter Kern-Instanzen → Modules dieses Repository hinzufügen.
2. Bei Bedarf über das Zahnrad den Zweig `develop` auswählen.
3. Eine PiperTTS-Instanz anlegen und die URL des Piper-Servers eintragen, beispielsweise `http://192.168.21.35:5000`.
4. Verbindung testen.

Die Stimme wird auf dem Piper-Server konfiguriert.

## Funktionen

```php
$file = PIPERTTS_GenerateFile(12345, 'Hallo aus Symcon');
$data = PIPERTTS_GenerateData(12345, 'Hallo aus Symcon');
```

GenerateFile liefert den lokalen WAV-Dateipfad, GenerateData Base64. Die Instanz-ID ersetzen.

## Zweige

`develop` enthält den Entwicklungsstand. `main` enthält den stabilen Stand.
