<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoredDocumentRequest;
use App\Models\ClinicalDocument;
use App\Services\AI\AiPipelineException;
use App\Services\AI\ClinicalDocumentService;
use App\Services\Clinical\ClinicalDocumentStore;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\HealthLiteracyStore;
use App\Services\Clinical\NutritionPlanStore;
use App\Services\Clinical\PatientMaterialSources;
use App\Services\Documents\DocumentTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Services\Security\SafeLog as Log;
use Illuminate\Validation\Rule;

final class StoredDocumentController extends Controller
{
    public function __construct(private CurrentPractitioner $context, private ClinicalDocumentStore $store, private DocumentTemplates $templates) {}

    public function index(string $locale, string $consultation)
    {
        $record = $this->context->consultation($consultation);
        Gate::authorize('view', $record);
        abort_unless($record->saved_at, 422, __('stored_documents.saved_consultation'));

        return $this->editor($record);
    }

    public function show(string $locale, string $document)
    {
        $document = $this->context->document($document);
        Gate::authorize('view', $document);

        return $this->editor($document->consultation, $document);
    }

    public function printAudit(string $locale, string $document)
    {
        $document = $this->context->document($document);
        Gate::authorize('view', $document);
        abort_unless($document->status === 'approved', 409);
        app(\App\Services\Audit\AuditLogger::class)->record('clinical_document.print_preview', $document);
        return response()->noContent();
    }

    private function editor($consultation, $selected = null)
    {
        $source = app(StoredPlanController::class)->source($consultation);
        $plan = $consultation->nutritionPlans()->where('practice_id', $consultation->practice_id)->where('status', 'approved')->latest('approved_at')->first();
        $reviewedPlan = $plan ? array_filter(app(NutritionPlanStore::class)->snapshot($plan)['plan'], fn ($v, $k) => $k !== 'meal_days' && (is_string($v) || $v === null), ARRAY_FILTER_USE_BOTH) : null;
        $documents = $consultation->clinicalDocuments()->where('practice_id', $this->context->resolve()->practice_id)->where('practitioner_id', $this->context->resolve()->id)->with(['sections', 'patient', 'consultation'])->latest('updated_at')->get();
        foreach ($documents as $document) app(\App\Services\Audit\AuditLogger::class)->record('clinical_document.view', $document, required:false);
        $initial = $documents->map(fn ($d) => $this->store->snapshot($d))->all();
        $patient = ['id' => $consultation->patient->public_id, 'first_name' => $consultation->patient->first_name, 'last_name' => $consultation->patient->last_name];

        return view('clinical.documents.index', compact('consultation', 'initial', 'selected', 'source', 'reviewedPlan', 'patient'));
    }

    public function save(StoredDocumentRequest $r, string $locale, string $consultation)
    {
        $consultation = $this->context->consultation($consultation);
        $input = $r->validated();
        $document = ClinicalDocument::where('public_id', $input['public_id'])->first();
        if ($document) {
            abort_unless($document->practice_id === $consultation->practice_id && $document->patient_id === $consultation->patient_id && $document->consultation_id === $consultation->id, 404);
            Gate::authorize('update', $document);
        } else {
            Gate::authorize('create', ClinicalDocument::class);
            abort_unless((int) $input['version'] === 0, 409);
        }$record = $this->store->save($consultation, $input, $document);

        return response()->json(['snapshot' => $this->store->snapshot($record), 'url' => route('clinical.documents.show', ['locale' => $locale, 'document' => $record])]);
    }

    public function approve(Request $r, string $locale, string $document)
    {
        $data = $r->validate(['version' => ['required', 'integer', 'min:1'], 'confirmed' => ['accepted']]);
        $record = $this->context->document($document);
        Gate::authorize('approve', $record);
        abort_if($record->patient->archived_at, 409);
        $this->store->approve($record, (int) $data['version']);

        return redirect()->route('clinical.documents.show', ['locale' => $locale, 'document' => $record])->with('clinical_status', __('stored_documents.approved'));
    }

    public function patient(string $locale, string $patient, string $document)
    {
        $patient = $this->context->patient($patient);
        $record = $this->context->document($document);
        abort_unless($record->patient_id === $patient->id && $record->status === 'approved' && $record->patient_copy && in_array($record->document_type, ['consultation_summary', 'nutrition_care_plan'], true), 404);

        return view('clinical.documents.patient', ['material' => app(PatientMaterialSources::class)->documentProjection($record), 'annotations' => app(HealthLiteracyStore::class)->patient($record)]);
    }

    public function generate(Request $r, string $locale, string $consultation, ClinicalDocumentService $service)
    {
        $consultation = $this->context->consultation($consultation);
        abort_if($consultation->patient->archived_at, 409);
        $source = app(StoredPlanController::class)->source($consultation);
        abort_unless($source, 422, __('stored_documents.saved_consultation'));
        abort_if(strlen($r->getContent()) > 200000, 413);
        $types = array_keys(config('document-templates'));
        $data = $r->validate(['template_id' => ['required', Rule::in([...$types, 'custom'])], 'document_type' => ['required', Rule::in($types)], 'document_locale' => ['required', 'in:fr,en'], 'patient_copy' => ['required', 'boolean'], 'reviewed' => ['accepted'], 'include_patient' => ['required', 'boolean'], 'history_sections' => ['present', 'array', 'max:0'], 'plan_reviewed' => ['required', 'boolean'], 'recipient_context' => ['present', 'array:name,role,practice,address,email'], 'recipient_context.*' => ['nullable', 'string', 'max:500'], 'recipient_context.email' => ['nullable', 'email', 'max:180'], 'practitioner_instructions' => ['nullable', 'string', 'max:2000'], 'custom_template' => ['nullable', 'array:name,headings,instructions'], 'custom_template.name' => ['required_if:template_id,custom', 'string', 'max:120'], 'custom_template.headings' => ['required_if:template_id,custom', 'array', 'list', 'min:1', 'max:8'], 'custom_template.headings.*' => ['required', 'string', 'max:100'], 'custom_template.instructions' => ['nullable', 'string', 'max:1000'], 'redraft' => ['nullable', 'array:key,content,instruction,source_refs'], 'redraft.key' => ['required_with:redraft', 'string', 'max:100'], 'redraft.content' => ['required_with:redraft', 'string', 'max:4000'], 'redraft.instruction' => ['required_with:redraft', 'string', 'max:1000'], 'redraft.source_refs' => ['present_with:redraft', 'array', 'list', 'max:12'], 'redraft.source_refs.*' => ['string', 'max:180']]);
        $template = $this->templates->resolve($data['template_id'], $data['document_type'], $data['document_locale'], $data['custom_template'] ?? null);
        abort_if($data['patient_copy'] && ! $template['patient_visible'], 422);
        abort_if(isset($data['redraft']) && (! in_array($data['redraft']['key'], $template['sections'], true) || ($data['patient_copy'] && $data['redraft']['key'] === 'practitioner_notes')), 422);
        $data['reviewed_consultation'] = $source['reviewed_consultation'];
        $data['transcript'] = $data['patient_copy'] ? '' : $source['transcript'];
        $data['selected_history'] = [];
        $data['patient_context'] = $data['include_patient'] ? ['name' => $consultation->patient->full_name, 'birth_date' => $consultation->patient->date_of_birth?->format('Y-m-d')] : [];
        $data['reviewed_plan'] = null;
        if ($data['plan_reviewed']) {
            $plan = $consultation->nutritionPlans()->where('practice_id', $consultation->practice_id)->where('status', 'approved')->latest('approved_at')->first();
            abort_unless($plan, 422);
            $data['reviewed_plan'] = array_filter(app(NutritionPlanStore::class)->snapshot($plan)['plan'], fn ($v, $k) => $k !== 'meal_days' && (is_string($v) || $v === null), ARRAY_FILTER_USE_BOTH);
        }
        $data['practitioner_instructions'] = implode("\n", array_filter([$data['practitioner_instructions'] ?? '', $data['custom_template']['instructions'] ?? '']));
        try {
            return response()->json($service->generate($data, $template, $data['document_locale'], $data['redraft'] ?? null));
        } catch (\Throwable $e) {
            Log::warning('Stored document generation stopped',['reason' => $e instanceof AiPipelineException ? $e->reason : 'unexpected']);

            return response()->json(['message' => __('clinical_documents.error')],503);
        }
    }
}
