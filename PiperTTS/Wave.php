<?php
declare(strict_types=1);

/** Read PCM WAV and produce a canonical mono, signed 16-bit 8 kHz WAV. */
final class PiperTTSWave
{
    public static function to8000(string $wav): string
    {
        if (strlen($wav) < 44 || substr($wav, 0, 4) !== 'RIFF' || substr($wav, 8, 4) !== 'WAVE') {
            throw new RuntimeException('Piper returned no RIFF/WAVE audio.');
        }
        $fmt = null;
        $data = null;
        $length = strlen($wav);
        for ($pos = 12; $pos + 8 <= $length;) {
            $id = substr($wav, $pos, 4);
            $size = unpack('V', substr($wav, $pos + 4, 4))[1];
            $pos += 8;
            if ($size > $length - $pos) {
                throw new RuntimeException('Truncated WAV chunk.');
            }
            if ($id === 'fmt ') {
                if ($size < 16) {
                    throw new RuntimeException('Invalid WAV format chunk.');
                }
                $fmt = unpack('vformat/vchannels/Vrate/Vbytes/valign/vbits', substr($wav, $pos, 16));
            } elseif ($id === 'data') {
                $data = substr($wav, $pos, $size);
            }
            $pos += $size + ($size & 1);
        }
        if ($fmt === null || $data === null || $fmt['format'] !== 1 || $fmt['bits'] !== 16 ||
            !in_array($fmt['channels'], [1, 2], true) || $fmt['rate'] < 8000 ||
            $fmt['rate'] > 192000 || $fmt['align'] !== 2 * $fmt['channels'] ||
            strlen($data) % $fmt['align'] !== 0 || $data === '') {
            throw new RuntimeException('Expected non-empty 16-bit PCM WAV, mono or stereo, at 8–192 kHz.');
        }
        $rate = $fmt['rate'];
        $channels = $fmt['channels'];
        $frames = intdiv(strlen($data), 2 * $channels);
        $sample = static function (int $frame) use ($data, $channels): float {
            $sum = 0;
            for ($c = 0; $c < $channels; ++$c) {
                $n = unpack('v', $data, 2 * ($frame * $channels + $c))[1];
                $sum += $n >= 32768 ? $n - 65536 : $n;
            }
            return $sum / $channels;
        };
        // Average the input samples over each output interval to reduce aliasing.
        $outFrames = max(1, (int) floor($frames * 8000 / $rate));
        $pcm = '';
        for ($i = 0; $i < $outFrames; ++$i) {
            $start = $i * $rate / 8000;
            $end = min($frames, ($i + 1) * $rate / 8000);
            $sum = 0.0;
            for ($j = (int) floor($start); $j < (int) ceil($end); ++$j) {
                $weight = min($end, $j + 1) - max($start, $j);
                if ($weight > 0) {
                    $sum += $sample($j) * $weight;
                }
            }
            $value = (int) round($sum / ($end - $start));
            $pcm .= pack('v', $value & 0xffff);
        }
        $size = strlen($pcm);
        return 'RIFF' . pack('V', 36 + $size) . 'WAVEfmt ' .
            pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16) .
            'data' . pack('V', $size) . $pcm;
    }
}
