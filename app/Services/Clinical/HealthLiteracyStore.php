<?php

namespace App\Services\Clinical;

use App\Models\ClinicalDocument;
use App\Models\HealthLiteracyAnnotation;
use App\Models\NutritionPlan;
use App\Services\AI\HealthLiteracyService as Exact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class HealthLiteracyStore
{
    public function __construct(private PatientMaterialSources $sources) {}

    public function query($source)
    {
        return HealthLiteracyAnnotation::where('practice_id', $source->practice_id)->where('patient_id', $source->patient_id)->where('source_type', $this->sources->type($source))->where('source_public_id', $source->public_id);
    }

    public function version($source): string
    {
        return hash('sha256', $this->query($source)->orderBy('id')->get()->toJson());
    }

    public function stale($annotation, array $sections): bool
    {
        $text = $sections[$annotation->source_section] ?? null;

        return ! is_string($text) || ! hash_equals($annotation->source_digest, hash('sha256', $text)) || $annotation->source_signature !== Exact::signature($text) || ! Exact::validRange($text, $annotation->term, $annotation->start_offset, $annotation->end_offset) || array_search($annotation->start_offset, Exact::occurrences($text, $annotation->term), true) !== $annotation->occurrence_index;
    }

    public function snapshot($source): array
    {
        $sections = $this->sources->sections($source);

        return ['version' => $this->version($source), 'annotations' => $this->query($source)->orderBy('id')->get()->map(fn ($a) => ['id' => $a->public_id, 'source_type' => $source instanceof ClinicalDocument ? 'patient_document' : 'nutrition_plan', 'source_section' => $a->source_section, 'source_text_hash' => $a->source_signature, 'term' => $a->term, 'exact_source_text' => $a->term, 'occurrence_index' => $a->occurrence_index, 'start_offset' => $a->start_offset, 'end_offset' => $a->end_offset, 'explanation' => $a->explanation, 'locale' => $a->locale, 'review_status' => $a->review_status, 'source' => $a->origin, 'stale' => $this->stale($a, $sections)])->all()];
    }

    public function patient($source): array
    {
        if ($source->status !== 'approved') {
            return [];
        }$sections = $this->sources->sections($source);

        return $this->query($source)->where('review_status', 'accepted')->where('locale', $source->locale)->orderBy('start_offset')->get()->reject(fn ($a) => $this->stale($a, $sections))->map(fn ($a) => ['source_section' => $a->source_section, 'term' => $a->term, 'start_offset' => $a->start_offset, 'end_offset' => $a->end_offset, 'explanation' => $a->explanation])->values()->all();
    }

    public function save(NutritionPlan|ClinicalDocument $source, array $input): void
    {
        DB::transaction(function () use ($source, $input) {
            $source = $source->newQuery()->whereKey($source->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->version($source) === $input['version'], 409, __('stored_documents.conflict'));
            $sections = $this->sources->sections($source);
            $ranges = [];
            $seen = [];
            $rows = $this->query($source)->get()->keyBy('public_id');
            foreach ($input['annotations'] as $a) {
                if (isset($seen[$a['id']])) {
                    $this->invalid();
                }$seen[$a['id']] = true;
                $row = $rows->get($a['id']);
                if (! $row && HealthLiteracyAnnotation::where('public_id', $a['id'])->exists()) {
                    $this->invalid();
                }$text = $sections[$a['source_section']] ?? null;
                $stale = $row && $this->stale($row, $sections);
                if ($stale) {
                    foreach (['source_section' => 'source_section', 'source_text_hash' => 'source_signature', 'term' => 'term', 'start_offset' => 'start_offset', 'end_offset' => 'end_offset', 'occurrence_index' => 'occurrence_index', 'locale' => 'locale'] as $field => $column) {
                        if ($a[$field] !== $row->$column) {
                            $this->invalid();
                        }
                    }if ($a['review_status'] === 'accepted' && ($row->review_status !== 'accepted' || $a['explanation'] !== $row->explanation)) {
                        $this->invalid();
                    }
                } else {
                    if (! is_string($text) || $a['source_text_hash'] !== Exact::signature($text) || ! Exact::validRange($text, $a['term'], $a['start_offset'], $a['end_offset']) || array_search($a['start_offset'], Exact::occurrences($text, $a['term']), true) !== $a['occurrence_index']) {
                        $this->invalid();
                    }
                }
                if ($a['review_status'] === 'accepted' && ! $stale) {
                    $rangeKey = $a['source_section'].':'.$a['locale'];
                    foreach ($ranges[$rangeKey] ?? [] as [$start,$end]) {
                        if ($a['start_offset'] < $end && $a['end_offset'] > $start) {
                            $this->invalid();
                        }
                    }$ranges[$rangeKey][] = [$a['start_offset'], $a['end_offset']];
                }
                if ($row) {
                    Gate::authorize('update', $row);
                } else {
                    Gate::authorize('create', HealthLiteracyAnnotation::class);
                }
                $new = ! $row;
                $row ??= new HealthLiteracyAnnotation;
                $row->public_id = $a['id'];
                $row->practice_id = $source->practice_id;
                $row->patient_id = $source->patient_id;
                $row->source_type = $this->sources->type($source);
                $row->source_public_id = $source->public_id;
                $row->nutrition_plan_id = $source instanceof NutritionPlan ? $source->id : null;
                $row->clinical_document_id = $source instanceof ClinicalDocument ? $source->id : null;
                $row->created_by_practitioner_id ??= app(CurrentPractitioner::class)->resolve()->id;
                if ($source instanceof ClinicalDocument) {
                    $section = $source->sections()->where('section_key', substr($a['source_section'], 9))->first();
                    if (! $section) {
                        $this->invalid();
                    }$row->clinical_document_section_id = $section->id;
                }
                $status = $a['review_status'];
                $row->fill(['source_section' => $a['source_section'], 'source_signature' => $a['source_text_hash'], 'source_digest' => $stale ? $row->source_digest : hash('sha256', $text), 'term' => $a['term'], 'occurrence_index' => $a['occurrence_index'], 'start_offset' => $a['start_offset'], 'end_offset' => $a['end_offset'], 'explanation' => $a['explanation'], 'locale' => $a['locale'], 'review_status' => $status, 'origin' => $new ? $a['source'] : $row->origin]);
                $row->save();
            }
            // Omission never deletes records. Only explicit Remove + Save can remove an annotation.
            foreach ($input['removed_ids'] as $id) {
                if (isset($seen[$id]) || ! $row = $rows->get($id)) {
                    $this->invalid();
                }Gate::authorize('remove', $row);
                $row->delete();
            }
            if ($this->query($source)->count() > config('health-literacy.max_annotations')) {
                $this->invalid();
            }
            // Validate the whole resulting accepted set, including records omitted from this request.
            $ranges = [];
            foreach ($this->query($source)->where('review_status', 'accepted')->get() as $row) {
                if ($this->stale($row, $sections)) {
                    continue;
                }$key = $row->source_section.':'.$row->locale;
                foreach ($ranges[$key] ?? [] as [$start,$end]) {
                    if ($row->start_offset < $end && $row->end_offset > $start) {
                        $this->invalid();
                    }
                }$ranges[$key][] = [$row->start_offset, $row->end_offset];
            }
        });
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['annotations' => __('stored_documents.annotation_invalid')]);
    }
}
