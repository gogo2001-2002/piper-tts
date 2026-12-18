<?php
declare(strict_types=1);

require_once __DIR__ . '/Wave.php';

class PiperTTS extends IPSModule
{
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyString('ServerURL', 'http://192.168.21.35:5000');
        $this->RegisterPropertyInteger('Timeout', 30);
        $this->RegisterPropertyString('Voices', '[]');
        $this->RegisterPropertyString('Voice', '');
        $this->RegisterPropertyBoolean('MultiVoice', false);
        $this->RegisterPropertyString('ModelVoice', 'thorsten');
    }

    public function GetConfigurationForm()
    {
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $voices = json_decode($this->ReadPropertyString('Voices'), true);
        $seen = [];
        foreach (is_array($voices) ? $voices : [] as $voice) {
            $name = trim((string) ($voice['Name'] ?? ''));
            if ($name !== '' && !isset($seen[$name])) {
                foreach ($form['elements'] as &$element) {
                    if (($element['name'] ?? '') === 'Voice') {
                        $element['options'][] = ['caption' => $name, 'value' => $name];
                    }
                }
                unset($element);
                $seen[$name] = true;
            }
        }
        return json_encode($form);
    }

    private function ResolveServerURL(): string
    {
        if ($this->ReadPropertyBoolean('MultiVoice')) {
            return $this->ReadPropertyString('ServerURL');
        }
        $selected = $this->ReadPropertyString('Voice');
        if ($selected === '') {
            return $this->ReadPropertyString('ServerURL');
        }
        $voices = json_decode($this->ReadPropertyString('Voices'), true);
        $matches = [];
        foreach (is_array($voices) ? $voices : [] as $voice) {
            if (trim((string) ($voice['Name'] ?? '')) === $selected) {
                $matches[] = trim((string) ($voice['URL'] ?? ''));
            }
        }
        if (count($matches) !== 1 || $matches[0] === '') {
            throw new InvalidArgumentException('Selected voice must have exactly one configured server URL.');
        }
        return $matches[0];
    }

    /** Return base64-encoded WAV, like TTSAWSPOLLY_GenerateData. */
    public function GenerateData(string $Text): string
    {
        return base64_encode($this->Synthesize($Text));
    }

    /** Return the absolute path of a WAV file, like TTSAWSPOLLY_GenerateFile. */
    public function GenerateFile(string $Text): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'piper_tts_' . $this->InstanceID;
        if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir))) {
            throw new RuntimeException('Cannot create Piper temporary directory.');
        }
        $key = hash('sha256', "wav8000-v1\0" . $this->ResolveServerURL() . "\0" . ($this->ReadPropertyBoolean('MultiVoice') ? $this->ReadPropertyString('ModelVoice') : '') . "\0" . $Text);
        $file = $dir . DIRECTORY_SEPARATOR . $key . '.wav';
        if (is_file($file) && !is_link($file)) {
            return $file;
        }
        $wav = $this->Synthesize($Text);
        $tmp = tempnam($dir, 'wav_');
        if ($tmp === false) {
            throw new RuntimeException('Cannot create temporary WAV file.');
        }
        try {
            if (file_put_contents($tmp, $wav, LOCK_EX) !== strlen($wav) || !rename($tmp, $file)) {
                throw new RuntimeException('Cannot write WAV file.');
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
        return $file;
    }

    /** Perform a synthesis request and validate the resulting WAV. */
    public function TestConnection(): string
    {
        try {
            $this->Synthesize('Dies ist ein Piper Test.');
            return 'Verbindung erfolgreich. WAV mit 8000 Hz wurde erzeugt.';
        } catch (Throwable $e) {
            return 'Piper Fehler: ' . $e->getMessage();
        }
    }

    private function Synthesize(string $text): string
    {
        $base = rtrim(trim($this->ResolveServerURL()), '/');
        $url = parse_url($base);
        if ($url === false || !isset($url['scheme'], $url['host']) ||
            !in_array(strtolower($url['scheme']), ['http', 'https'], true) ||
            isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) {
            throw new InvalidArgumentException('ServerURL must be an HTTP(S) base URL without credentials or query.');
        }
        if (trim($text) === '' || strlen($text) > 6000) {
            throw new InvalidArgumentException('Text must contain 1–6000 bytes.');
        }
        $endpoint = $base . '/?text=' . rawurlencode($text);
        $multi = $this->ReadPropertyBoolean('MultiVoice');
        $model = $this->ReadPropertyString('ModelVoice');
        if ($multi) {
            if (!in_array($model, ['thorsten', 'eva_k'], true)) {
                throw new InvalidArgumentException('Unknown Piper voice.');
            }
            $endpoint .= '&voice=' . rawurlencode($model);
        }
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => max(1, min(120, $this->ReadPropertyInteger('Timeout'))),
            'follow_location' => 0,
            'ignore_errors' => true,
            'header' => "Accept: audio/wav\r\nConnection: close\r\n"
        ]]);
        $stream = @fopen($endpoint, 'rb', false, $context);
        if ($stream === false) {
            throw new RuntimeException('Cannot connect to Piper HTTP server.');
        }
        try {
            $headers = stream_get_meta_data($stream)['wrapper_data'] ?? [];
            if (!isset($headers[0]) || !preg_match('~^HTTP/\S+ 200(?:\s|$)~', $headers[0])) {
                throw new RuntimeException('Piper returned HTTP status ' . ($headers[0] ?? 'unknown'));
            }
            if ($multi) {
                $confirmed = false;
                foreach ($headers as $header) {
                    if (strcasecmp(trim($header), 'X-Piper-Voice: ' . $model) === 0) {
                        $confirmed = true;
                    }
                }
                if (!$confirmed) {
                    throw new RuntimeException('Server does not confirm the requested voice. Check the multi-voice container.');
                }
            }
            $wav = stream_get_contents($stream, 32 * 1024 * 1024 + 1);
            $meta = stream_get_meta_data($stream);
            if ($wav === false || !empty($meta['timed_out']) || strlen($wav) > 32 * 1024 * 1024) {
                throw new RuntimeException('Piper response timed out or exceeded 32 MiB.');
            }
        } finally {
            fclose($stream);
        }
        return PiperTTSWave::to8000($wav);
    }
}
