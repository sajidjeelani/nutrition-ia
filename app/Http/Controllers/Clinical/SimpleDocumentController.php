<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\ClinicalDocument;
use App\Services\Clinical\ClinicalDocumentStore;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Clinical\SimpleConsultationSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class SimpleDocumentController extends Controller
{
    public function __construct(private CurrentPractitioner $context, private ClinicalDocumentStore $store, private SimpleConsultationSummary $composer) {}

    public function index(string $locale, string $consultation)
    {
        $record = $this->context->consultation($consultation);
        Gate::authorize('view', $record);
        abort_unless($record->saved_at, 422, __('stored_documents.saved_consultation'));
        $draft = $record->clinicalDocuments()->where('practice_id', $record->practice_id)
            ->where('template_id', 'simple_consultation_summary')->whereIn('status', ['draft', 'review'])
            ->latest('updated_at')->first();

        return $this->page($record, $draft);
    }

    public function show(string $locale, string $document)
    {
        $record = $this->context->document($document);
        Gate::authorize('view', $record);

        return $this->page($record->consultation, $record);
    }

    private function page($consultation, ?ClinicalDocument $document = null)
    {
        $consultation->loadMissing('patient');
        if ($document) {
            $sections = $document->sections;
            $summary = $document->template_id === 'simple_consultation_summary'
                ? ($sections->firstWhere('section_key', 'summary')?->content ?? '')
                : $sections->filter(fn ($section) => $section->section_key !== 'practitioner_notes' && trim($section->content ?? '') !== '')
                    ->map(fn ($section) => $section->heading."\n".$section->content)->implode("\n\n");
            $extra = $sections->firstWhere('section_key', 'extra_details')?->content ?? '';
        } else {
            $summary = $this->composer->compose($consultation, app()->getLocale());
            $extra = '';
        }
        $editable = ! $document || $document->status !== 'approved';
        $simple = $document?->template_id === 'simple_consultation_summary';

        return view('clinical.documents.simple', compact('consultation', 'document', 'summary', 'extra', 'editable', 'simple'));
    }

    public function save(Request $request, string $locale, string $consultation)
    {
        $consultation = $this->context->consultation($consultation);
        Gate::authorize('view', $consultation);
        abort_unless($consultation->saved_at && ! $consultation->patient->archived_at, 409);
        $data = $request->validate([
            'summary' => ['required', 'string', 'max:4000'],
            'extra_details' => ['nullable', 'string', 'max:4000'],
            'document_id' => ['nullable', 'uuid'],
            'version' => ['required', 'integer', 'min:0'],
            'intent' => ['required', 'in:draft,share'],
        ]);
        $existing = null;
        if (! empty($data['document_id'])) {
            $existing = $this->context->document($data['document_id']);
            abort_unless($existing->consultation_id === $consultation->id && $existing->patient_id === $consultation->patient_id && $existing->practice_id === $consultation->practice_id && $existing->template_id === 'simple_consultation_summary', 404);
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', ClinicalDocument::class);
            abort_unless((int) $data['version'] === 0, 409);
        }

        $record = DB::transaction(function () use ($consultation, $existing, $data) {
            $record = $this->store->save($consultation, $this->payload($consultation, $existing, $data), $existing);
            if ($data['intent'] === 'share') {
                $this->store->approve($record, $record->version);
            }
            return $record->fresh();
        });

        return redirect()->route('clinical.documents.show', ['locale' => app()->getLocale(), 'document' => $record])
            ->with('clinical_status', __($data['intent'] === 'share' ? 'simple_document.shared' : 'simple_document.saved'));
    }

    private function payload($consultation, ?ClinicalDocument $existing, array $data): array
    {
        $keys = ['summary', 'extra_details'];
        $sections = [];
        foreach ($keys as $key) {
            $old = $existing?->sections->firstWhere('section_key', $key);
            $sections[] = [
                '_id' => $old?->public_id ?? (string) Str::uuid(), 'key' => $key,
                'heading' => __('simple_document.'.$key, [], $existing?->locale ?? app()->getLocale()),
                'content' => trim($data[$key] ?? ''), 'source_refs' => [], 'warnings' => [], 'required' => $key === 'summary',
            ];
        }
        $reviewed = $data['intent'] === 'share';

        return [
            'public_id' => $existing?->public_id ?? (string) Str::uuid(), 'version' => $existing?->version ?? 0,
            'locale' => $existing?->locale ?? app()->getLocale(),
            'template_id' => 'simple_consultation_summary', 'custom_template' => null, 'include_patient' => true,
            'document' => [
                'title' => __('simple_document.title', [], $existing?->locale ?? app()->getLocale()),
                'date' => $existing?->document_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'document_type' => 'consultation_summary', 'recipient' => ['name' => null, 'role' => null, 'practice' => null, 'address' => null, 'email' => null],
                'patient_copy' => true, 'patient' => ['name' => $consultation->patient->full_name],
                'sections' => $sections, 'closing' => '', 'practitioner_note' => '',
            ],
            'reviews' => array_map(fn ($section) => ['reviewed' => $reviewed, 'needsChanges' => false], $sections),
        ];
    }
}
