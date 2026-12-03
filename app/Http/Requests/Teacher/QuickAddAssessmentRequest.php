<?php

namespace App\Http\Requests\Teacher;

use App\Models\Assessment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickAddAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Assessment::TYPES)],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'quarter' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
