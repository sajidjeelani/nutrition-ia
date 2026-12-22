<?php

namespace App\Http\Controllers\Poc;

use App\Http\Controllers\Controller;
use App\Services\AI\AiPipelineException;
use App\Services\AI\PatientExtractionService;
use App\Services\AI\PrimaryTranscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class PractitionerVoiceController extends Controller
{
    public function index()
    {
        return response()->view('poc.voice-patient-extraction', ['maxKb' => VoicePatientExtractionController::maxUploadKb()])->header('Cache-Control', 'no-store, private');
    }

    public function analyze(Request $request, PrimaryTranscriptionService $transcription, PatientExtractionService $extraction)
    {
        $audio = $request->file('audio');
        try {
            $validator = Validator::make($request->all(), [
                'audio' => ['required', 'file', 'max:'.VoicePatientExtractionController::maxUploadKb(), 'extensions:'.implode(',', config('voice-poc.extensions')), 'mimetypes:'.implode(',', config('voice-poc.mime_types'))],
                'fictional_consent' => ['accepted'],
            ]);
            if ($validator->fails()) {
                $failed = $validator->failed();
                $reason = isset($failed['fictional_consent']) ? 'consent' : (isset($failed['audio']['Max']) ? 'size' : (isset($failed['audio']['Extensions']) || isset($failed['audio']['Mimetypes']) ? 'format' : 'upload'));

                return response()->json(['message' => __('voice_note.errors.'.$reason)], 422)->header('Cache-Control', 'no-store');
            }
            @set_time_limit(2 * config('voice-poc.timeout') + 30);
            $transcript = $transcription->transcribe($audio);
            $result = $extraction->extract($transcript['text'], app()->getLocale(), true);
            $fields = array_intersect_key($result['fields'], array_flip([...PatientExtractionService::FIELDS, 'chief_complaint', 'symptom_duration']));

            return response()->json(['transcript' => $transcript['text'], 'fields' => $fields, 'needs_review' => count($result['fields']['warnings']) > 0], 200, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
        } catch (AiPipelineException $error) {
            Log::warning('Practitioner voice analysis stopped', ['reason' => $error->reason, 'diagnostics' => $error->diagnostics]);

            return response()->json(['message' => __('voice_note.errors.unavailable')], 503)->header('Cache-Control', 'no-store');
        } catch (Throwable $error) {
            Log::error('Practitioner voice analysis failed', ['exception_class' => get_class($error)]);

            return response()->json(['message' => __('voice_note.errors.analysis')], 503)->header('Cache-Control', 'no-store');
        } finally {
            if ($audio instanceof UploadedFile && is_file($audio->getRealPath())) {
                @unlink($audio->getRealPath());
            }
        }
    }
}
