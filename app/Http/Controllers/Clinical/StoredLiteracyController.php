<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\ClinicalDocument;
use App\Models\HealthLiteracyAnnotation;
use App\Services\AI\AiPipelineException;
use App\Services\AI\HealthLiteracyService;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\HealthLiteracyStore;
use App\Services\Clinical\PatientMaterialSources;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Services\Security\SafeLog as Log;

final class StoredLiteracyController extends Controller
{
    public function __construct(private CurrentPractitioner $context, private HealthLiteracyStore $store, private PatientMaterialSources $sources) {}

    private function source(string $type, string $id)
    {
        abort_unless(in_array($type, ['nutrition_plan', 'clinical_document'], true), 404);
        $source = $type === 'nutrition_plan' ? $this->context->plan($id) : $this->context->document($id);
        if ($source instanceof ClinicalDocument) {
            Gate::authorize('view', $source);
        }abort_unless($type === 'nutrition_plan' ? $source->status === 'approved' : ($source->patient_copy && in_array($source->document_type, ['consultation_summary', 'nutrition_care_plan'], true)), 404);

        return $source;
    }

    public function show(string $locale, string $sourceType, string $source)
    {
        $source = $this->source($sourceType, $source);
        $sections = $this->sources->sections($source);
        $initial = $this->store->snapshot($source);

        return view('clinical.literacy.editor', compact('source', 'sourceType', 'sections', 'initial'));
    }

    public function save(Request $r, string $locale, string $sourceType, string $source)
    {
        $source = $this->source($sourceType, $source);
        abort_if($source->patient->archived_at, 409);
        abort_if(strlen($r->getContent()) > 100000, 413);
        Gate::authorize('create', HealthLiteracyAnnotation::class);
        $data = $r->validate([
            'version' => ['required', 'regex:/^[a-f0-9]{64}$/'], 'annotations' => ['present', 'array', 'list', 'max:'.config('health-literacy.max_annotations')], 'annotations.*' => ['array:id,source_section,source_text_hash,term,occurrence_index,start_offset,end_offset,explanation,locale,review_status,source'],
            'annotations.*.id' => ['required', 'uuid', 'distinct'], 'annotations.*.source_section' => ['required', 'string', 'max:120'], 'annotations.*.source_text_hash' => ['required', 'regex:/^[a-f0-9]{8}$/'], 'annotations.*.term' => ['required', 'string', 'max:'.config('health-literacy.max_term_length')], 'annotations.*.occurrence_index' => ['required', 'integer', 'min:0', 'max:6000'], 'annotations.*.start_offset' => ['required', 'integer', 'min:0', 'max:6000'], 'annotations.*.end_offset' => ['required', 'integer', 'min:1', 'max:6000'], 'annotations.*.explanation' => ['required', 'string', 'max:'.config('health-literacy.max_explanation_length'), 'not_regex:/<[^>]*>/u'], 'annotations.*.locale' => ['required', 'in:fr,en'], 'annotations.*.review_status' => ['required', 'in:not_reviewed,accepted,needs_changes,rejected'], 'annotations.*.source' => ['required', 'in:manual,ai'], 'removed_ids' => ['present', 'array', 'list', 'max:20'], 'removed_ids.*' => ['uuid', 'distinct'], 'practice_id' => ['prohibited'], 'patient_id' => ['prohibited'], 'source_type' => ['prohibited'], 'source_public_id' => ['prohibited'], 'created_by_practitioner_id' => ['prohibited'],
        ]);
        foreach ($data['annotations'] as &$item) {
            $item['start_offset'] = (int) $item['start_offset'];
            $item['end_offset'] = (int) $item['end_offset'];
            $item['occurrence_index'] = (int) $item['occurrence_index'];
        }unset($item);
        $this->store->save($source, $data);

        return response()->json(['snapshot' => $this->store->snapshot($source), 'message' => __('stored_documents.explanations_saved')]);
    }

    public function generate(Request $r, string $locale, string $sourceType, string $source, HealthLiteracyService $service)
    {
        $source = $this->source($sourceType, $source);
        abort_if($source->patient->archived_at, 409);
        abort_if(strlen($r->getContent()) > 260000, 413);
        $data = $r->validate(['preferred_language' => ['required', 'in:fr,en'], 'fictional_consent' => ['accepted'], 'patient_facing_reviewed' => ['accepted'], 'target' => ['sometimes', 'array:source_section,source_text_hash,start_offset,end_offset,term,context,context_start,current_explanation'], 'target.source_section' => ['required_with:target', 'string', 'max:120'], 'target.term' => ['required_with:target', 'string', 'max:120'], 'target.source_text_hash' => ['required_with:target', 'regex:/^[a-f0-9]{8}$/'], 'target.start_offset' => ['required_with:target', 'integer', 'min:0', 'max:6000'], 'target.end_offset' => ['required_with:target', 'integer', 'min:1', 'max:6000'], 'target.current_explanation' => ['nullable', 'string', 'max:400']]);
        $sections = $this->sources->sections($source);
        abort_unless($sections, 422);
        $data['sections'] = $sections;
        $data['source_type'] = $sourceType === 'clinical_document' ? 'patient_document' : 'nutrition_plan';
        if (isset($data['target'])) {
            $t = &$data['target'];
            $text = $sections[$t['source_section']] ?? '';
            $start = (int) $t['start_offset'];
            $end = (int) $t['end_offset'];
            abort_unless($t['source_text_hash'] === HealthLiteracyService::signature($text) && HealthLiteracyService::validRange($text, $t['term'], $start, $end), 422);
            $t['context_start'] = max(0, $start - 180);
            $t['context'] = mb_substr($text, $t['context_start'], min(mb_strlen($text), $end + 180) - $t['context_start']);
            unset($t);
        }
        try {
            return response()->json($service->generate($data));
        } catch (\Throwable $e) {
            Log::warning('Stored explanation generation stopped', ['reason' => $e instanceof AiPipelineException ? $e->reason : 'unexpected']);

            return response()->json(['message' => __('health_literacy.error')],503);
        }
    }
}
