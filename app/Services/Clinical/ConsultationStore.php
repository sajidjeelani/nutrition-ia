<?php

namespace App\Services\Clinical;

use App\Models\Consultation;
use App\Services\AI\ConsultationDocumentationService as Documentation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ConsultationStore
{
    public static function blank(): array
    {
        $content = array_fill_keys(Documentation::SECTIONS, null);
        foreach (Documentation::FORMATS as $format => $fields) {
            $content[$format] = array_fill_keys($fields, null);
        }
        $content['pes_statement'] = null;

        return $content;
    }

    public static function reviewKeys(string $format): array
    {
        return $format === 'general' ? Documentation::SECTIONS : (Documentation::FORMATS[$format] ?? []);
    }

    public function save(Consultation $consultation, array $data): Consultation
    {
        return DB::transaction(function () use ($consultation, $data) {
            $consultation = Consultation::whereKey($consultation->id)->lockForUpdate()->firstOrFail();
            if (in_array($consultation->status, ['completed', 'cancelled'])) {
                throw ValidationException::withMessages(['consultation' => __('clinical.read_only')]);
            }
            $transcript = $data['transcript'] ?? '';
            $content = $data['documentation'] ?? null;
            $review = $data['review'] ?? null;
            if ($content !== null) {
                $blank = self::blank();
                if (array_diff(array_keys($blank), array_keys($content)) || array_diff(array_keys($content), array_keys($blank))) {
                    $this->invalid();
                }
                foreach ($blank as $key => $value) {
                    if (is_array($value)) {
                        if (! is_array($content[$key]) || array_diff(array_keys($value), array_keys($content[$key])) || array_diff(array_keys($content[$key]), array_keys($value))) {
                            $this->invalid();
                        }foreach ($content[$key] as $text) {
                            $this->text($text);
                        }
                    } else {
                        $this->text($content[$key]);
                    }
                }
                if (trim($transcript) === '' || ! $review || ! in_array($review['format'] ?? '', ['general', 'soap', 'adime'])) {
                    $this->invalid();
                }
                $keys = self::reviewKeys($review['format']);
                $states = $review['sections'] ?? [];
                if (! is_array($states) || array_diff($keys, array_keys($states)) || array_diff(array_keys($states), $keys)) {
                    $this->invalid();
                }
                foreach ($states as $state) {
                    if (! is_array($state) || count($state) !== 2 || array_diff(array_keys($state), ['reviewed', 'needs_clarification']) || ! is_bool($state['reviewed']) || ! is_bool($state['needs_clarification'])) {
                        $this->invalid();
                    }
                }
                // The selected format is required; alternate formats are saved only when fully reviewed.
                foreach ($keys as $key) {
                    if (! $states[$key]['reviewed'] || $states[$key]['needs_clarification']) {
                        throw ValidationException::withMessages(['review' => __('clinical.review_required')]);
                    }
                }
                $selected = self::blank();
                $formats = $review['formats'] ?? [$review['format'] => $states];
                if (! is_array($formats) || array_diff(array_keys($formats), ['general', 'soap', 'adime'])) {
                    $this->invalid();
                }
                $formats[$review['format']] = $states;
                foreach ($formats as $format => $formatStates) {
                    $formatKeys = self::reviewKeys($format);
                    if (! is_array($formatStates) || array_diff($formatKeys, array_keys($formatStates)) || array_diff(array_keys($formatStates), $formatKeys)) {
                        $this->invalid();
                    }
                    $fullyReviewed = true;
                    foreach ($formatStates as $state) {
                        if (! is_array($state) || count($state) !== 2 || ! is_bool($state['reviewed'] ?? null) || ! is_bool($state['needs_clarification'] ?? null)) {
                            $this->invalid();
                        }if (! $state['reviewed'] || $state['needs_clarification']) {
                            $fullyReviewed = false;
                        }
                    }
                    if ($fullyReviewed) {
                        if ($format === 'general') {
                            foreach ($formatKeys as $key) {
                                $selected[$key] = $content[$key];
                            }
                        } else {
                            $selected[$format] = $content[$format];
                        }
                    }
                }
                $review['formats'] = $formats;
                $review['pes_reviewed'] = ($data['pes_reviewed'] ?? false) === true;
                // PES requires separate explicit review; never silently preserve an unreviewed AI diagnosis.
                if (($data['pes_reviewed'] ?? false) === true) {
                    $selected['pes_statement'] = $content['pes_statement'];
                }
                $consultation->documentation()->updateOrCreate([], ['content' => $selected, 'review' => $review, 'status' => 'draft']);
            }
            if ($content === null && $consultation->documentation && $consultation->transcript?->content !== $transcript) {
                $old = $consultation->documentation;
                $oldReview = $old->review;
                foreach ($oldReview['sections'] as &$state) {
                    $state = ['reviewed' => false, 'needs_clarification' => true];
                }unset($state);
                if (isset($oldReview['formats'])) {
                    foreach ($oldReview['formats'] as &$format) {
                        foreach ($format as &$state) {
                            $state = ['reviewed' => false, 'needs_clarification' => true];
                        }
                    }
                }unset($format,$state);
                $old->update(['review' => $oldReview, 'status' => 'needs_review']);
            }
            if (trim($transcript) !== '') {
                $consultation->transcript()->updateOrCreate([], ['content' => $transcript, 'language' => $consultation->consultation_language]);
            } elseif ($consultation->transcript()->exists() || $content !== null) {
                throw ValidationException::withMessages(['transcript' => __('clinical.transcript_required')]);
            }
            $consultation->saved_at = now();
            $consultation->status = $content ? 'review' : 'draft';
            $consultation->save();

            return $consultation->fresh(['transcript', 'documentation']);
        });
    }

    public function complete(Consultation $consultation): void
    {
        DB::transaction(function () use ($consultation) {
            $record = Consultation::whereKey($consultation->id)->lockForUpdate()->with(['documentation', 'transcript'])->firstOrFail();
            if ($record->status === 'completed') {
                return;
            }
            $review = $record->documentation?->review;
            $keys = self::reviewKeys($review['format'] ?? '');
            if (! $record->saved_at || ! $record->transcript || ! $record->documentation || ! $keys || $record->status !== 'review') {
                $this->incomplete();
            }
            foreach ($keys as $key) {
                if (($review['sections'][$key]['reviewed'] ?? false) !== true || ($review['sections'][$key]['needs_clarification'] ?? true) !== false) {
                    $this->incomplete();
                }
            }
            $record->status = 'completed';
            $record->ended_at = now();
            $record->save();
            $record->documentation->update(['status' => 'reviewed']);
        });
    }

    private function text(mixed $text): void
    {
        if ($text !== null && (! is_string($text) || mb_strlen($text) > 6000 || preg_match('/<[^>]*>/u', $text))) {
            $this->invalid();
        }
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['documentation' => __('clinical.invalid_documentation')]);
    }

    private function incomplete(): never
    {
        throw ValidationException::withMessages(['review' => __('clinical.review_required')]);
    }
}
