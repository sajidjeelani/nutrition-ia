<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;

final class AudioTranscriptionService
{
    public function __construct(private OpenAiClient $client) {}

    public function transcribe(UploadedFile $audio, ?string $model = null): array
    {
        $started = hrtime(true);
        $stream = fopen($audio->getRealPath(), 'rb');
        if (! $stream) {
            throw new AiPipelineException('upload', 422);
        }
        try {
            // A neutral filename prevents sending identifying original filenames upstream.
            $response = $this->client->request()
                ->attach('file', $stream, 'voice-note.'.strtolower($audio->getClientOriginalExtension()))
                ->post('/audio/transcriptions', [
                    'model' => ($model ?? config('voice-poc.transcription_model')),
                    'response_format' => 'json',
                    // No language override: preserve French/English speech automatically.
                ]);
            $this->client->check($response, 'transcription');
            $text = $response->json('text');
            if (! is_string($text) || trim($text) === '') {
                throw new AiPipelineException('empty_transcript');
            }
            if (mb_strlen($text) > 50000) {
                throw new AiPipelineException('transcript_too_long');
            }

            // Preserve the exact returned text, including punctuation and whitespace.
            return ['text' => $text, 'model' => ($model ?? config('voice-poc.transcription_model')), 'seconds' => round((hrtime(true) - $started) / 1e9, 2)];
        } catch (ConnectionException) {
            throw new AiPipelineException('timeout');
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }
}
