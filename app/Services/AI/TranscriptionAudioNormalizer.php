<?php

namespace App\Services\AI;

use Symfony\Component\Process\Process;
use Throwable;

final class TranscriptionAudioNormalizer
{
    /** MAI accepts WAV/MP3/FLAC, whereas browser MediaRecorder commonly produces WebM. */
    public function prepare(string $bytes, string $format, string $model): array
    {
        if ($model !== 'microsoft/mai-transcribe-2' || in_array($format, ['wav', 'mp3', 'flac'], true)) {
            return ['bytes' => $bytes, 'format' => $format];
        }

        $process = new Process([
            config('voice-poc.ffmpeg_binary'), '-nostdin', '-hide_banner', '-loglevel', 'error',
            '-protocol_whitelist', 'pipe', '-i', 'pipe:0', '-map', '0:a:0', '-vn',
            '-ac', '1', '-ar', '16000', '-c:a', 'pcm_s16le', '-f', 's16le', 'pipe:1',
        ]);
        $process->setInput($bytes);
        $process->setTimeout(60);
        $converted = '';
        try {
            $process->run(function (string $type, string $chunk) use (&$converted, $process): void {
                if ($type === Process::OUT) {
                    if (strlen($converted) + strlen($chunk) > 64 * 1024 * 1024) {
                        throw new AiPipelineException('audio_conversion');
                    }
                    $converted .= $chunk;
                    $process->clearOutput();
                } else {
                    // Never retain decoder output, which can contain input metadata.
                    $process->clearErrorOutput();
                }
            });
            if (! $process->isSuccessful() || $converted === '' || strlen($converted) % 2 !== 0) {
                throw new AiPipelineException('audio_conversion');
            }
        } catch (Throwable) {
            throw new AiPipelineException('audio_conversion', 502);
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }

        // A pipe-written container can carry an unknown duration. Supply a finalized
        // PCM WAV header with exact lengths, which the provider can validate directly.
        $length = strlen($converted);
        $header = 'RIFF'.pack('V', 36 + $length).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16).'data'.pack('V', $length);

        return ['bytes' => $header.$converted, 'format' => 'wav'];
    }
}
