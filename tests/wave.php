<?php
declare(strict_types=1);
require __DIR__ . '/../PiperTTS/Wave.php';

function makeWav(int $rate, int $channels, array $samples): string
{
    $pcm = '';
    foreach ($samples as $sample) {
        $pcm .= pack('v', $sample & 0xffff);
    }
    return 'RIFF' . pack('V', 36 + strlen($pcm)) . 'WAVEfmt ' .
        pack('VvvVVvv', 16, 1, $channels, $rate, $rate * $channels * 2, $channels * 2, 16) .
        'data' . pack('V', strlen($pcm)) . $pcm;
}

$wav = PiperTTSWave::to8000(makeWav(16000, 2, [1000, 1000, 3000, 3000, -1000, -1000, -3000, -3000]));
if (unpack('V', substr($wav, 24, 4))[1] !== 8000 ||
    unpack('v', substr($wav, 22, 2))[1] !== 1 ||
    unpack('v*', substr($wav, 44)) !== [1 => 2000, 2 => 63536]) {
    throw new RuntimeException('Unexpected resampling result.');
}
try {
    PiperTTSWave::to8000('invalid');
    throw new LogicException('Invalid WAV accepted.');
} catch (RuntimeException $expected) {
}
echo "OK\n";
