<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Services\AI\AiPipelineException;
use App\Services\AI\ConsultationDocumentationService;
use App\Services\Clinical\ConsultationStore;
use App\Services\Clinical\CurrentPractitioner;
use App\Services\Security\SafeLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class ConsultationController extends Controller
{
    public function __construct(private CurrentPractitioner $context) {}

    public function index()
    {
        return view('clinical.consultations.index', ['consultations' => $this->context->consultations()->with(['patient', 'practitioner'])->latest('started_at')->paginate(10)]);
    }

    public function create(string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('view', $patient);
        abort_if($patient->archived_at, 409);

        return view('clinical.consultations.create', compact('patient'));
    }

    public function store(Request $r, string $locale, string $patient)
    {
        $patient = $this->context->patient($patient);
        Gate::authorize('create', Consultation::class);
        abort_if($patient->archived_at, 409);
        $data = $r->validate(['reason_for_visit' => ['nullable', 'string', 'max:3000'], 'preparation_notes' => ['nullable', 'string', 'max:3000'], 'consultation_language' => ['required', 'in:fr,en'], 'practice_id' => ['prohibited'], 'practitioner_id' => ['prohibited']]);
        $c = new Consultation($data);
        $c->practice_id = $patient->practice_id;
        $c->patient_id = $patient->id;
        $c->practitioner_id = $this->context->resolve()->id;
        $c->status = 'in_progress';
        $c->started_at = now();
        $c->save();

        return redirect()->route('clinical.consultations.workspace', ['locale' => $locale, 'consultation' => $c]);
    }

    public function show(string $locale, string $consultation)
    {
        $consultation = $this->context->consultation($consultation);
        Gate::authorize('view', $consultation);

        return view('clinical.consultations.show', compact('consultation'));
    }

    public function workspace(string $locale, string $consultation)
    {
        $record = $this->context->consultation($consultation);
        Gate::authorize('update', $record);
        if (in_array($record->status, ['completed', 'cancelled'])) {
            return redirect()->route('clinical.consultations.show', ['locale' => $locale, 'consultation' => $record]);
        }
        return view('clinical.consultations.workspace', ['record' => $record, 'canDraftNote' => $this->canDraftNote($record)]);
    }

    public function save(Request $r, string $locale, string $consultation, ConsultationStore $store)
    {
        $record = $this->context->consultation($consultation);
        Gate::authorize('update', $record);
        $data = $r->validate(['transcript' => ['nullable', 'string', 'max:50000'], 'documentation' => ['nullable', 'array'], 'review' => ['nullable', 'array:format,sections,formats'], 'pes_reviewed' => ['sometimes', 'boolean'], 'practice_id' => ['prohibited']]);
        $record = $store->save($record, $data);

        return response()->json(['message' => __('clinical.saved'), 'transcript_revision' => hash('sha256', $record->transcript?->content ?? ''), 'show_url' => route('clinical.consultations.show', ['locale' => $locale, 'consultation' => $record])]);
    }

    public function complete(Request $r, string $locale, string $consultation, ConsultationStore $store)
    {
        $r->validate(['confirmed' => ['accepted']]);
        $record = $this->context->consultation($consultation);
        Gate::authorize('update', $record);
        $store->complete($record);

        return redirect()->route('clinical.consultations.show',['locale' => $locale, 'consultation' => $record])->with('clinical_status',__('clinical.completed'));
    }

    public function generateNote(Request $request, string $locale, string $consultation, ConsultationDocumentationService $service)
    {
        $record = $this->noteRecord($consultation);
        $source = $request->validate(['source' => ['required', 'string', 'size:64']])['source'];
        abort_unless(hash_equals(hash('sha256', $record->transcript->content), $source), 409);
        try {
            $draft = $service->document($record->transcript->content, ['name' => $record->patient->full_name], '', $locale);
            $sections = [];
            foreach (ConsultationDocumentationService::SECTIONS as $field) {
                if ($field !== 'consultation_summary' && filled($draft[$field])) {
                    $sections[] = __('scribe.sections.'.$field)."\n".trim($draft[$field]);
                }
            }
            $note = $sections ? implode("\n\n", $sections) : ($draft['consultation_summary'] ?? '');

            return response()->json([
                'note' => Str::limit($note, 6000, ''),
                'revision' => $this->noteRevision($record),
            ])->header('Cache-Control', 'private, no-store');
        } catch (AiPipelineException $error) {
            SafeLog::warning('Consultation note generation stopped', ['reason' => $error->reason]);

            return response()->json(['message' => __('stored_scribe.note_failed')], 503);
        }
    }

    public function saveNote(Request $request, string $locale, string $consultation, ConsultationStore $store)
    {
        $input = $request->validate([
            'note' => ['required', 'string', 'max:6000'],
            'source' => ['required', 'string', 'size:64'],
            'revision' => ['required', 'string', 'size:64'],
        ]);
        $record = $this->noteRecord($consultation);
        DB::transaction(function () use ($record, $input, $store) {
            $record = Consultation::whereKey($record->id)->lockForUpdate()->with(['transcript', 'documentation'])->firstOrFail();
            abort_unless($this->canDraftNote($record)
                && hash_equals(hash('sha256', $record->transcript?->content ?? ''), $input['source'])
                && hash_equals($this->noteRevision($record), $input['revision']), 409);
            $content = ConsultationStore::blank();
            $content['consultation_summary'] = $input['note'];
            $store->save($record, [
                'transcript' => $record->transcript->content,
                'documentation' => $content,
                'review' => ['format' => 'general', 'sections' => array_fill_keys(ConsultationStore::reviewKeys('general'), ['reviewed' => true, 'needs_clarification' => false])],
            ]);
        });

        return response()->json(['message' => __('stored_scribe.note_saved')]);
    }

    private function noteRecord(string $consultation): Consultation
    {
        $record = $this->context->consultation($consultation);
        Gate::authorize('update', $record);
        abort_if($record->patient->archived_at || in_array($record->status, ['completed', 'cancelled'], true), 409);
        abort_unless(filled($record->transcript?->content), 422);
        abort_unless($this->canDraftNote($record), 409);

        return $record;
    }

    private function noteRevision(Consultation $record): string
    {
        return hash('sha256', json_encode($record->documentation?->content));
    }

    private function canDraftNote(Consultation $record): bool
    {
        if (! $record->documentation) {
            return true;
        }

        $content = $record->documentation->content;
        $content['consultation_summary'] = null;

        return ($record->documentation->review['format'] ?? null) === 'general' && $content == ConsultationStore::blank();
    }
}
