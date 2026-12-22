<?php

namespace App\Services\AI;

use Illuminate\Http\UploadedFile;
use App\Services\Security\SafeLog as Log;
use Throwable;

/** Request-scoped comparison only: no database, cache storage or transcript synthesis. */
final class TranscriptionComparisonService
{
    public function __construct(private OpenRouterTranscriptionService $transcription, private PatientExtractionService $extraction) {}

    public function run(UploadedFile $audio, string $locale, callable $emit): void
    {
        $started = hrtime(true);
        $records = [];
        $starts = [];
        $emit('comparison_metadata', [
            'provider' => 'OpenRouter', 'models' => config('voice-poc.openrouter.models'),
            'extraction_provider' => 'OpenAI', 'extraction_model' => config('voice-poc.extraction_model'),
            'processed_at' => now()->toIso8601String(), 'format' => strtolower($audio->getClientOriginalExtension()),
        ]);
        // Two independent transcription attempts, sequentially. One failure never skips the other.
        foreach (config('voice-poc.openrouter.models') as $slot => $model) {
            $starts[$slot] = hrtime(true);
            $records[$slot] = ['model' => $model, 'transcript' => null, 'fields' => null, 'error' => null, 'transcription_ms' => null, 'extraction_ms' => null, 'total_ms' => null, 'extraction_reused' => false, 'diagnostics' => null, 'http_status' => null, 'usage_cost' => null];
            $emit('comparison_stage', ['slot' => $slot, 'stage' => 'transcribing']);
            try {
                $result = $this->transcription->transcribe($audio, $model);
                $records[$slot]['transcript'] = $result['text'];
                $records[$slot]['http_status'] = $result['http_status'];
                $records[$slot]['usage_cost'] = $result['usage_cost'];
                $records[$slot]['transcription_ms'] = $result['milliseconds'];
                $emit('comparison_transcript', ['slot' => $slot] + $result);
            } catch (Throwable $exception) {
                $records[$slot]['transcription_ms'] = (int) round((hrtime(true) - $starts[$slot]) / 1e6);
                $records[$slot]['error'] = $this->message($exception, $locale);
                $records[$slot]['diagnostics'] = $exception instanceof AiPipelineException ? $exception->diagnostics : null;
                $records[$slot]['http_status'] = $records[$slot]['diagnostics']['status'] ?? null;
                $emit('comparison_error', ['slot' => $slot, 'message' => $records[$slot]['error'], 'diagnostics' => $records[$slot]['diagnostics']]);
            }
        }
        $memo = [];
        foreach ($records as $slot => &$record) {
            if ($record['transcript'] !== null) {
                $emit('comparison_stage', ['slot' => $slot, 'stage' => 'extracting']);
                $extractStarted = hrtime(true);
                try {
                    // Identical transcripts reuse one extraction attempt inside this request.
                    // Different transcripts always use the SAME service/model/prompt/schema/validation.
                    $key = hash('sha256', $record['transcript']);
                    $record['extraction_reused'] = array_key_exists($key, $memo);
                    if (! array_key_exists($key, $memo)) {
                        try {
                            $memo[$key] = ['result' => $this->extraction->extract($record['transcript'], $locale)];
                        } catch (Throwable $exception) {
                            $memo[$key] = ['error' => $exception];
                        }
                    }
                    if (isset($memo[$key]['error'])) {
                        throw $memo[$key]['error'];
                    }
                    $result = $memo[$key]['result'];
                    $record['fields'] = $result['fields'];
                } catch (Throwable $exception) {
                    $record['error'] = $this->message($exception, $locale);
                    $emit('comparison_error', ['slot' => $slot, 'message' => $record['error']]);
                } finally {
                    $record['extraction_ms'] = (int) round((hrtime(true) - $extractStarted) / 1e6);
                }
            }
            // Active per-model work, excluding waiting for the other model's network request.
            $record['total_ms'] = $record['transcription_ms'] + ($record['extraction_ms'] ?? 0);
            $emit('comparison_result', ['slot' => $slot, 'result' => $record]);
        }
        unset($record);
        $emit('stage', ['stage' => 'preparing']);
        $emit('comparison_complete', ['results' => $records, 'total_ms' => (int) round((hrtime(true) - $started) / 1e6)]);
    }

    private function message(Throwable $exception, string $locale): string
    {
        $reason = $exception instanceof AiPipelineException ? $exception->reason : 'unexpected';
        Log::warning('Voice comparison stage stopped', ['reason' => $reason]);

        return $exception instanceof AiPipelineException ? $exception->userMessage($locale) : trans('poc_voice.errors.unexpected', [], $locale);
    }
}
