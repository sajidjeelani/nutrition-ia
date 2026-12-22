<?php

namespace App\Services\Documents;

use Illuminate\Validation\ValidationException;

final class DocumentTemplates
{
    public function resolve(string $id, string $type, string $locale, ?array $custom = null): array
    {
        if ($id === 'custom') {
            $heads = $custom['headings'] ?? [];
            if (! $heads || count($heads) > 8 || ! array_is_list($heads)) {
                $this->invalid();
            }$keys = array_map(fn ($i) => 'custom_'.($i + 1), array_keys($heads));

            return ['id' => 'custom', 'name' => $custom['name'], 'document_type' => $type, 'sections' => $keys, 'headings' => array_combine($keys, $heads), 'required_sections' => [$keys[0]], 'patient_visible' => in_array($type, ['consultation_summary', 'nutrition_care_plan'], true), 'recipient_type' => 'external'];
        }
        $template = config('document-templates.'.$id);
        if (! $template || $template['document_type'] !== $type) {
            $this->invalid();
        }$template['name'] = trans($template['localized_name'], [], $locale);
        $template['headings'] = array_combine($template['sections'], array_map(fn ($k) => trans(($id === 'simple_consultation_summary' ? 'simple_document.' : 'clinical_documents.headings.').$k, [], $locale), $template['sections']));

        return $template;
    }

    public function forDocument($record): array
    {
        return $this->resolve($record->template_id, $record->document_type, $record->locale, $record->template_snapshot);
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['document' => __('stored_documents.invalid')]);
    }
}
