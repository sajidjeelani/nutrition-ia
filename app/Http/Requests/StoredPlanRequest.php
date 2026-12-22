<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoredPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['public_id' => ['required', 'uuid'], 'version' => ['required', 'integer', 'min:0'], 'locale' => ['required', 'in:fr,en'], 'patient_visible_notes' => ['required', 'boolean'], 'plan' => ['required', 'array', 'max:16'], 'states' => ['present', 'array', 'max:7'], 'goal_ids' => ['present', 'array', 'max:20'], 'goal_ids.*' => ['uuid', 'distinct'], 'practice_id' => ['prohibited'], 'patient_id' => ['prohibited'], 'consultation_id' => ['prohibited'],
            'matches' => ['sometimes', 'array', 'max:840'],
            'matches.*' => ['required', 'array:food_id,grams,amount_text'],
            'matches.*.food_id' => ['present', 'nullable', 'integer', 'min:1'],
            'matches.*.grams' => ['present', 'nullable', 'string', 'max:8'],
            'matches.*.amount_text' => ['present', 'nullable', 'string', 'max:120'],
        ];
    }

    protected function passedValidation(): void
    {
        abort_if(strlen($this->getContent()) > 1048576, 413);
    }
}
