<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['first_name' => ['required', 'string', 'max:80'], 'last_name' => ['required', 'string', 'max:80'], 'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'email' => ['nullable', 'email', 'max:150'], 'phone' => ['nullable', 'string', 'max:35'], 'preferred_language' => ['required', Rule::in(['fr', 'en'])], 'status' => ['required', Rule::in(['active', 'followup'])], 'external_reference' => ['nullable', 'string', 'max:100'], 'practice_id' => ['prohibited'], 'public_id' => ['prohibited']];
    }
}
