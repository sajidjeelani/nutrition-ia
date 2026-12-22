<?php

namespace App\Console\Commands;

use App\Services\AI\AiPipelineException;
use App\Services\AI\OpenRouterTranscriptionService;
use App\Services\AI\PatientExtractionService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Throwable;

final class DiagnoseTranscription extends Command
{
    protected $signature = 'poc:diagnose-transcription {audio : Local fictional WAV path} {--model=a : Configured slot a/b or exact configured model ID} {--fictional : Confirm this is fictional test audio} {--extract : Also run the unchanged patient extraction service}';

    protected $description = 'Development-only single-request OpenRouter STT diagnostic; never prints credentials';

    public function handle(OpenRouterTranscriptionService $transcription, PatientExtractionService $extraction): int
    {
        if (! app()->environment(['local', 'testing']) || ! $this->option('fictional')) {
            $this->error('Local/testing environment and --fictional acknowledgement are required.');

            return self::FAILURE;
        }
        $path = realpath($this->argument('audio'));
        $models = config('voice-poc.openrouter.models');
        $selection = $this->option('model');
        $model = $models[$selection] ?? (in_array($selection, $models, true) ? $selection : null);
        if (! $path || ! is_file($path) || ! $model || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'wav') {
            $this->error('Provide a readable fictional WAV and one of the two configured models.');

            return self::FAILURE;
        }
        $audio = new UploadedFile($path, basename($path), null, null, true);
        $validator = validator(['audio' => $audio], ['audio' => 'required|file|max:'.config('voice-poc.max_upload_kb').'|mimetypes:audio/wav,audio/wave,audio/x-wav,audio/vnd.wave']);
        if ($validator->fails()) {
            $this->error('The WAV did not pass file/type/size validation.');

            return self::FAILURE;
        }
        $started = hrtime(true);
        try {
            $result = $transcription->transcribe($audio, $model);
        } catch (AiPipelineException $error) {
            $this->line(json_encode(['model' => $model, 'http_status' => $error->diagnostics['status'] ?? null, 'safe_error' => $error->userMessage(app()->getLocale()), 'diagnostics' => $error->diagnostics, 'milliseconds' => (int) round((hrtime(true) - $started) / 1e6)], JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        } catch (Throwable $error) {
            $this->line(json_encode(['model' => $model, 'http_status' => null, 'safe_error' => 'Local diagnostic failed.', 'exception_type' => get_class($error)]));

            return self::FAILURE;
        }
        $output = $result;
        if ($this->option('extract')) {
            try {
                $output['extraction'] = $extraction->extract($result['text'], app()->getLocale());
            } catch (AiPipelineException $error) {
                $output['extraction_error'] = $error->userMessage(app()->getLocale());
            } catch (Throwable) {
                $output['extraction_error'] = 'Patient extraction failed.';
            }
        }
        // Caller-owned input is never copied, deleted or retained by the command.
        $this->line(json_encode($output, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        return isset($output['extraction_error']) ? self::FAILURE : self::SUCCESS;
    }
}
