<?php

namespace App\Services\Clinical;

use App\Models\ClinicalDocument;
use App\Models\ClinicalDocumentSection;
use App\Models\Consultation;
use App\Services\Documents\DocumentTemplates;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ClinicalDocumentStore
{
    public function __construct(private DocumentTemplates $templates) {}

    public function save(Consultation $consultation, array $input, ?ClinicalDocument $record = null): ClinicalDocument
    {
        return DB::transaction(function () use ($consultation, $input, $record) {
            abort_unless($consultation->saved_at && ! $consultation->patient->archived_at, 409, __('stored_documents.saved_consultation'));
            if ($record) {
                $record = ClinicalDocument::whereKey($record->id)->lockForUpdate()->firstOrFail();
                abort_unless($record->status !== 'approved' && $record->status !== 'archived', 409, __('stored_documents.immutable'));
                abort_unless($record->version === (int) $input['version'], 409, __('stored_documents.conflict'));
                if ($record->template_id !== $input['template_id'] || $record->document_type !== $input['document']['document_type'] || $record->locale !== $input['locale'] || $record->patient_copy !== (bool) $input['document']['patient_copy']) {
                    $this->invalid();
                }
            }
            $doc = $input['document'];
            $custom = $record?->template_snapshot ?? ($input['custom_template'] ?? null);
            $template = $this->templates->resolve($input['template_id'], $doc['document_type'], $input['locale'], $custom);
            if ($doc['patient_copy'] && ! $template['patient_visible']) {
                $this->invalid();
            }$keys = $doc['patient_copy'] ? array_values(array_diff($template['sections'], ['practitioner_notes'])) : $template['sections'];
            if (array_column($doc['sections'], 'key') !== $keys || count($input['reviews']) !== count($keys)) {
                $this->invalid();
            }
            if (! $record) {
                $record = new ClinicalDocument;
                $record->public_id = $input['public_id'];
                $record->practice_id = $consultation->practice_id;
                $record->patient_id = $consultation->patient_id;
                $record->consultation_id = $consultation->id;
                $record->practitioner_id = app(CurrentPractitioner::class)->resolve()->id;
                $record->version = 0;
            }
            $recipient = $doc['recipient'];
            $record->fill(['template_id' => $input['template_id'], 'template_snapshot' => $input['template_id'] === 'custom' ? array_intersect_key($custom, array_flip(['name', 'headings', 'instructions'])) : null, 'document_type' => $doc['document_type'], 'locale' => $input['locale'], 'title' => $doc['title'], 'document_date' => $doc['date'] ?? null, 'closing' => $doc['closing'] ?? null, 'internal_practitioner_note' => $doc['practitioner_note'] ?? null, 'patient_copy' => $doc['patient_copy'], 'include_patient' => $input['include_patient']]);
            foreach (['name', 'role', 'practice', 'address', 'email'] as $field) {
                $record->{'recipient_'.$field} = $recipient[$field] ?? null;
            }
            $record->status = collect($input['reviews'])->contains(fn ($r) => $r['reviewed']) ? 'review' : 'draft';
            $record->review_state = ['reviewed' => collect($input['reviews'])->where('reviewed', true)->count(), 'total' => count($keys)];
            $record->version++;
            $record->save();
            foreach ($doc['sections'] as $i => $section) {
                $row = $record->sections()->where('section_key', $section['key'])->first();
                if ($row && $row->public_id !== $section['_id']) {
                    $this->invalid();
                }if (! $row && ClinicalDocumentSection::where('public_id', $section['_id'])->exists()) {
                    $this->invalid();
                }$row ??= new ClinicalDocumentSection;
                $row->public_id = $section['_id'];
                $row->clinical_document_id = $record->id;
                $row->practice_id = $record->practice_id;
                $row->patient_id = $record->patient_id;
                $review = $input['reviews'][$i];
                $row->fill(['section_key' => $section['key'], 'heading' => $section['heading'], 'content' => $section['content'] ?? '', 'position' => $i, 'review_status' => $review['reviewed'] && ! $review['needsChanges'] ? 'reviewed' : 'not_reviewed', 'needs_changes' => $review['needsChanges'], 'patient_visible' => $record->patient_copy && $section['key'] !== 'practitioner_notes', 'source_references' => $section['source_refs'], 'warnings' => $section['warnings']]);
                $row->save();
            }

            return $record->fresh(['sections', 'patient', 'consultation']);
        });
    }

    public function approve(ClinicalDocument $record, int $version): void
    {
        DB::transaction(function () use ($record, $version) {
            $record = ClinicalDocument::whereKey($record->id)->lockForUpdate()->with('sections')->firstOrFail();
            abort_unless($record->status !== 'approved' && $record->status !== 'archived' && $record->version === $version, 409, __('stored_documents.conflict'));
            $template = $this->templates->forDocument($record);
            $keys = $record->patient_copy ? array_values(array_diff($template['sections'], ['practitioner_notes'])) : $template['sections'];
            if ($record->sections->pluck('section_key')->all() !== $keys) {
                $this->invalid('review_required');
            }foreach ($record->sections as $section) {
                $required = in_array($section->section_key, $template['required_sections'], true);
                if ($section->needs_changes || ! trim($section->heading) || ($required && ! trim($section->content ?? '')) || (($required || trim($section->content ?? '') !== '') && $section->review_status !== 'reviewed')) {
                    $this->invalid('review_required');
                }
            }$record->status = 'approved';
            $record->approved_at = now();
            $record->version++;
            $record->save();
        });
    }

    public function snapshot(ClinicalDocument $record): array
    {
        $record->loadMissing(['sections', 'patient', 'consultation']);
        $template = $this->templates->forDocument($record);

        return ['accepted_annotations' => app(HealthLiteracyStore::class)->patient($record), 'public_id' => $record->public_id, 'version' => $record->version, 'status' => $record->status, 'locale' => $record->locale, 'updated_at' => $record->updated_at->toIso8601String(), 'approved_at' => $record->approved_at?->toIso8601String(), 'template_id' => $record->template_id, 'custom_template' => $record->template_snapshot, 'include_patient' => $record->include_patient, 'document' => [
            'title' => $record->title, 'date' => $record->document_date?->format('Y-m-d'), 'document_type' => $record->document_type, 'patient_copy' => $record->patient_copy, 'recipient' => collect(['name', 'role', 'practice', 'address', 'email'])->mapWithKeys(fn ($f) => [$f => $record->{'recipient_'.$f}])->all(), 'patient' => $record->include_patient ? ['name' => $record->patient->full_name, 'birth_date' => $record->patient->date_of_birth?->format('Y-m-d')] : [],
            'sections' => $record->sections->map(fn ($s) => ['_id' => $s->public_id, 'key' => $s->section_key, 'heading' => $s->heading, 'content' => $s->content ?? '', 'required' => in_array($s->section_key, $template['required_sections'], true), 'source_refs' => $s->source_references ?? [], 'warnings' => $s->warnings ?? []])->all(), 'closing' => $record->closing ?? '', 'practitioner_note' => $record->internal_practitioner_note ?? '',
        ], 'reviews' => $record->sections->map(fn ($s) => ['reviewed' => $s->review_status === 'reviewed', 'needsChanges' => $s->needs_changes])->all()];
    }

    private function invalid(string $key = 'invalid'): never
    {
        throw ValidationException::withMessages(['document' => __('stored_documents.'.$key)]);
    }
}
