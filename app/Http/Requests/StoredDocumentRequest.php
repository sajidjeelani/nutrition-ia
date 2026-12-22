<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoredDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'public_id' => ['required', 'uuid'], 'version' => ['required', 'integer', 'min:0'], 'locale' => ['required', 'in:fr,en'], 'template_id' => ['required', Rule::in([...array_keys(config('document-templates')), 'custom'])],
            'custom_template' => ['nullable', 'array:name,headings,instructions'], 'custom_template.name' => ['required_if:template_id,custom', 'string', 'max:120'], 'custom_template.headings' => ['required_if:template_id,custom', 'array', 'list', 'min:1', 'max:8'], 'custom_template.headings.*' => ['required', 'string', 'max:100'], 'custom_template.instructions' => ['nullable', 'string', 'max:1000'],
            'include_patient' => ['required', 'boolean'], 'document' => ['required', 'array:title,date,document_type,recipient,sections,closing,practitioner_note,patient_copy,patient'],
            'document.title' => ['required', 'string', 'max:180'], 'document.date' => ['nullable', 'date_format:Y-m-d'], 'document.document_type' => ['required', Rule::in(array_keys(config('document-templates')))], 'document.patient_copy' => ['required', 'boolean'], 'document.patient' => ['sometimes', 'array'],
            'document.recipient' => ['present', 'array:name,role,practice,address,email'], 'document.recipient.*' => ['nullable', 'string', 'max:500'], 'document.recipient.email' => ['nullable', 'email', 'max:180'],
            'document.closing' => ['nullable', 'string', 'max:2000'], 'document.practitioner_note' => ['nullable', 'string', 'max:2000'], 'document.sections' => ['required', 'array', 'list', 'min:1', 'max:8'],
            'document.sections.*' => ['array:key,heading,content,source_refs,warnings,required,_id'], 'document.sections.*._id' => ['required', 'uuid', 'distinct'], 'document.sections.*.key' => ['required', 'string', 'max:100', 'distinct'], 'document.sections.*.heading' => ['required', 'string', 'max:100'], 'document.sections.*.content' => ['nullable', 'string', 'max:4000'], 'document.sections.*.source_refs' => ['present', 'array', 'list', 'max:12'], 'document.sections.*.source_refs.*' => ['string', 'max:180', 'regex:/^(current|plan|history)\.[a-zA-Z0-9_.]+$/'], 'document.sections.*.warnings' => ['present', 'array', 'list', 'max:1'], 'document.sections.*.warnings.*' => ['in:unsupported'], 'document.sections.*.required' => ['sometimes', 'boolean'],
            'reviews' => ['required', 'array', 'list', 'max:8'], 'reviews.*' => ['array:reviewed,needsChanges'], 'reviews.*.reviewed' => ['required', 'boolean'], 'reviews.*.needsChanges' => ['required', 'boolean'], 'practice_id' => ['prohibited'], 'patient_id' => ['prohibited'], 'consultation_id' => ['prohibited'], 'practitioner_id' => ['prohibited'],
        ];
    }

    protected function passedValidation(): void
    {
        abort_if(strlen($this->getContent()) > 200000, 413);
    }
}
