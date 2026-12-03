<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolYearQuarterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'grade_submission_deadline' => ['nullable', 'date', 'after_or_equal:end_date'],
            'is_locked' => ['sometimes', 'boolean'],
        ];
    }
}
