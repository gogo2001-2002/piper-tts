# Piper TTS für IP-Symcon

Das Modul nutzt einen einzelnen Piper-HTTP-Server. Die Stimme wird auf dem Server beim Start festgelegt. Die beiliegende [compose.yaml](compose.yaml) verwendet Thorsten Medium.

## Dockhand

Die Compose-Datei verwendet `artibex/piper-http` mit der festen Macvlan-IP `192.168.21.35` im externen Netzwerk `local_lan`. Den bisherigen Piper-Container vor dem Deployment stoppen, damit Name und IP frei sind. Das Volume `piper-thorsten-models` speichert das Modell dauerhaft. Beim ersten Start wird es heruntergeladen.

## Symcon

Unter Modules das Repository `https://github.com/gogo2001-2002/piper-tts` auf `develop` aktualisieren. In der PiperTTS-Instanz die Server-URL `http://192.168.21.35:5000` eintragen und die Verbindung testen. Bestehende Instanzen behalten ihre gespeicherte Server-URL.

```php
$file = PIPERTTS_GenerateFile(12345, 'Hallo aus Symcon');
$data = PIPERTTS_GenerateData(12345, 'Hallo aus Symcon');
```

GenerateFile liefert den lokalen WAV-Dateipfad, GenerateData Base64. Die Ausgabe ist WAV mit 8000 Hz, Mono und 16 Bit PCM. Die Instanz-ID ersetzen.

## Zweige

`develop` enthält den Entwicklungsstand. `main` bleibt unverändert.
