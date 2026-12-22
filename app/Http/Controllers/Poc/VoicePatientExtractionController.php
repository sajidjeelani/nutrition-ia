<?php

namespace App\Http\Controllers\Poc;

use App\Http\Controllers\Controller;
use App\Services\AI\AiPipelineException;
use App\Services\AI\AudioTranscriptionService;
use App\Services\AI\PatientExtractionService;
use App\Services\AI\TranscriptionComparisonService;
use Illuminate\Http\Request;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class VoicePatientExtractionController extends Controller
{
    public static function maxUploadKb(): int
    {
        $limits = [config('voice-poc.max_upload_kb')];
        foreach (['upload_max_filesize', 'post_max_size'] as $setting) {
            $raw = trim(ini_get($setting));
            $bytes = (float) $raw * match (strtolower(substr($raw, -1))) {
                'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1
            };
            if ($bytes > 0) {
                $limits[] = max(1, (int) floor($bytes / 1024) - ($setting === 'post_max_size' ? 64 : 0));
            }
        }

        return (int) min($limits);
    }

    public function index()
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return response()->view('poc.voice-lab', ['maxKb' => self::maxUploadKb()])->header('Cache-Control', 'no-store, private');
    }

    public function process(Request $request, AudioTranscriptionService $transcription, PatientExtractionService $extraction, TranscriptionComparisonService $comparison)
    {
        abort_unless(app()->environment('local', 'testing'), 404);
        $validator = Validator::make($request->all(), [
            'audio' => ['required', 'file', 'max:'.self::maxUploadKb(), 'extensions:'.implode(',', config('voice-poc.extensions')), 'mimetypes:'.implode(',', config('voice-poc.mime_types'))],
            'fictional_consent' => ['accepted'],
            'engine' => ['sometimes', 'in:direct,compare'],
            'response_mode' => ['sometimes', 'in:json,stream'],
        ], [
            'audio.required' => __('poc_voice.errors.upload'), 'audio.file' => __('poc_voice.errors.upload'),
            'audio.uploaded' => __('poc_voice.errors.upload'), 'audio.max' => __('poc_voice.errors.size'),
            'audio.extensions' => __('poc_voice.errors.format'), 'audio.mimetypes' => __('poc_voice.errors.format'),
            'fictional_consent.accepted' => __('poc_voice.errors.consent'),
        ]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422)->header('Cache-Control', 'no-store');
        }
        $audio = $request->file('audio');
        $started = hrtime(true);
        $locale = app()->getLocale();
        $compare = $request->input('engine', 'direct') === 'compare';
        if (trim((string) config($compare ? 'voice-poc.openrouter.api_key' : 'voice-poc.api_key')) === '') {
            @unlink($audio->getRealPath());

            return response()->json(['message' => __('poc_voice.errors.'.($compare ? 'router_configuration' : 'configuration'))], 503)->header('Cache-Control', 'no-store');
        }

        // The browser receives one ordinary JSON response. Legacy stream consumers remain supported.
        // Both transports execute this exact same service pipeline; neither spawns a subprocess.
        $jsonMode = $request->input('response_mode') === 'json';
        $events = [];
        $process = function () use ($audio, $transcription, $extraction, $comparison, $compare, $started, $locale, $jsonMode, &$events) {
            @set_time_limit(($compare ? 4 : 2) * config('voice-poc.timeout') + 30);
            $emit = static function (string $type, array $payload = []) use ($jsonMode, &$events) {
                if ($jsonMode) {
                    $events[] = ['type' => $type] + $payload;

                    return;
                }
                echo json_encode(['type' => $type] + $payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)."\n";
                if (! app()->runningUnitTests()) {
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            };
            try {
                $emit('stage', ['stage' => 'received']);
                if ($compare) {
                    $comparison->run($audio, $locale, $emit);

                    return;
                }
                $emit('stage', ['stage' => 'transcribing']);
                $transcript = $transcription->transcribe($audio);
                $emit('transcript', $transcript);
                $emit('stage', ['stage' => 'extracting']);
                $result = $extraction->extract($transcript['text'], $locale);
                $emit('stage', ['stage' => 'preparing']);
                $emit('result', $result + ['total_seconds' => round((hrtime(true) - $started) / 1e9, 2)]);
            } catch (AiPipelineException $exception) {
                Log::warning('Voice POC processing stopped', ['reason' => $exception->reason]);
                $emit('error', ['message' => $exception->userMessage($locale)]);
            } catch (Throwable $exception) {
                Log::error('Voice POC unexpected failure', ['exception_class' => get_class($exception)]);
                $emit('error', ['message' => trans('poc_voice.errors.unexpected', [], $locale)]);
            } finally {
                // PHP also cleans uploads at request end. Explicitly remove this one on every pipeline path.
                if (is_file($audio->getRealPath())) {
                    @unlink($audio->getRealPath());
                }
            }
        };
        if ($jsonMode) {
            $process();

            return response()->json(['events' => $events], 200, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff'], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        return response()->stream($process, 200, ['Content-Type' => 'application/x-ndjson; charset=utf-8', 'Cache-Control' => 'no-store, private', 'X-Accel-Buffering' => 'no', 'X-Content-Type-Options' => 'nosniff']);
    }
}
