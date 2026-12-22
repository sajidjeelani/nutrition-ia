<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Poc\VoicePatientExtractionController;
use App\Services\AI\AiPipelineException;
use App\Services\AI\ConsultationDocumentationService;
use App\Services\AI\PrimaryTranscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Services\Security\SafeLog as Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\Consultations\PreVisitBriefService;
use Throwable;

final class ConsultationScribeController extends Controller
{
    public function transcribe(Request $request, string $locale, string $consultation, PrimaryTranscriptionService $transcription)
    {
        $record = app(\App\Services\Clinical\CurrentPractitioner::class)->consultation($consultation);
        \Illuminate\Support\Facades\Gate::authorize('update', $record);
        $audio = $request->file('audio');
        $headers = ['Cache-Control' => 'no-store, private'];

        try {
            if (! app(\App\Services\Clinical\RecordingConsent::class)->allowed($record)) {
                return response()->json(['error_code' => 'consent'], 409, $headers);
            }
            if (Validator::make($request->all(), ['audio' => $this->audioRules()])->fails()) {
                return response()->json(['error_code' => 'validation'], 422, $headers);
            }
            @set_time_limit(config('voice-poc.timeout') + 30);
            $text = $transcription->transcribe($audio)['text'];

            return response()->json(['transcript' => $text], 200, $headers);
        } catch (Throwable $error) {
            $reason = $error instanceof AiPipelineException ? $error->reason : 'unexpected';
            Log::warning('Consultation scribe stopped', ['stage' => 'transcription', 'reason' => $reason]);

            return response()->json([
                'error_code' => $reason === 'router_authentication' ? 'transcription_access' : 'transcription_failed',
            ], 503, $headers);
        } finally {
            if ($audio instanceof UploadedFile && is_file($audio->getRealPath())) {
                @unlink($audio->getRealPath());
            }
        }
    }

    private function audioRules(): array
    {
        return ['required', 'file', 'max:'.VoicePatientExtractionController::maxUploadKb(),
            'extensions:'.implode(',', config('voice-poc.extensions')), 'mimetypes:'.implode(',', config('voice-poc.mime_types'))];
    }

    public function process(Request $request, string $locale, string $fixture, PrimaryTranscriptionService $transcription, ConsultationDocumentationService $documentation)
    {
        $stored=$request->routeIs('clinical.*');
        $clinical=$stored?app(\App\Services\Clinical\CurrentPractitioner::class)->consultation($fixture):null;
        if($stored){\Illuminate\Support\Facades\Gate::authorize('update',$clinical);abort_if(in_array($clinical->status,['completed','cancelled']),409);}
        $record = $stored?['patient_id'=>$clinical->patient->public_id]:collect(config('consultation-preview.records'))->firstWhere('id', $fixture);
        abort_unless($record, 404);
        $patient = $stored?['id'=>$clinical->patient->public_id,'first_name'=>$clinical->patient->first_name,'last_name'=>$clinical->patient->last_name]:collect(config('patient-preview.patients'))->firstWhere('id', $record['patient_id']);
        $audio = $request->file('audio');
        $transcript = null;
        $documentOnly = $request->routeIs('preview.consultations.document','clinical.consultations.document');
        try {
            if ($stored && ! $documentOnly && ! app(\App\Services\Clinical\RecordingConsent::class)->allowed($clinical)) return response()->json(['message'=>__('security.consent_required')], 409);
            $rules = ['history_selection'=>['sometimes','boolean'],'history_sections'=>['sometimes','array','max:7'],'history_sections.*'=>['string','distinct',Rule::in(PreVisitBriefService::SECTIONS)],'historical_context'=>['prohibited'],'consent' => ['accepted'], 'fictional_consent' => ['accepted'], 'include_context' => ['required', 'boolean'], 'context' => ['nullable', 'string', 'max:3000']];
            if ($documentOnly) {
                $rules['transcript'] = ['required', 'string', 'max:50000'];
            } else {
                $rules['audio'] = $this->audioRules();
            }
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json(['message' => __('scribe.errors.validation')], 422, ['Cache-Control' => 'no-store']);
            }
            @set_time_limit(($documentOnly ? 1 : 2) * config('voice-poc.timeout') + 30);
            $context = !$stored && $request->boolean('include_context') ? [
                'name' => $patient['first_name'].' '.$patient['last_name'], 'goals' => __('patients.mock.goals'),
                'allergies' => __('consultations.allergy_copy'), 'last_consultation' => $patient['last_consultation'], 'previous_plan_summary' => __('consultations.previous_copy'),
            ] : [];
            $historicalContext = !$stored && $request->boolean('history_selection') ? app(PreVisitBriefService::class)->selected($patient['id'],$locale,$request->input('history_sections',[])) : [];
            // Preparation selections supersede generic goals/history from the older context toggle.
            if (!$stored && $request->boolean('history_selection')) $context=$request->boolean('include_context')?['name'=>$patient['first_name'].' '.$patient['last_name']]:[];
            if($stored && $request->boolean('include_context'))$context=['name'=>$clinical->patient->full_name];
            $transcript = $documentOnly ? $request->string('transcript')->toString() : $transcription->transcribe($audio)['text'];
            $draft = $documentation->document($transcript, $context, (string) $request->input('context', ''), $locale, $historicalContext);

            return response()->json(['transcript' => $transcript, 'draft' => $draft, 'patient_id' => $patient['id']], 200, ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
        } catch (Throwable $error) {
            $stage = $transcript === null ? 'transcription' : 'documentation';
            $reason = $error instanceof AiPipelineException ? $error->reason : 'unexpected';
            Log::warning('Consultation scribe stopped', ['stage' => $stage, 'reason' => $reason, 'diagnostics' => $error instanceof AiPipelineException ? $error->diagnostics : []]);
            $code = $stage === 'transcription' && $reason === 'router_authentication'
                ? 'transcription_access'
                : 'analysis';

            return response()->json(['message' => __('scribe.errors.'.$code), 'error_code' => $code, 'transcript' => $transcript, 'failed_stage' => $stage], 503, ['Cache-Control' => 'no-store, private']);
        } finally {
            if ($audio instanceof UploadedFile && is_file($audio->getRealPath())) {
                @unlink($audio->getRealPath());
            }
        }
    }
}
