<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentWeightsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'written_works' => ['required', 'integer', 'min:0', 'max:100'],
            'performance_tasks' => ['required', 'integer', 'min:0', 'max:100'],
            'quarterly_assessments' => ['required', 'integer', 'min:0', 'max:100'],
            'is_default' => ['boolean'],
        ];
    }
}
