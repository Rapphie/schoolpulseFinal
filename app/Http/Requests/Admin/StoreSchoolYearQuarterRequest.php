<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolYearQuarterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        $schoolYearId = $this->route('schoolYear')?->id;

        return [
            'quarter' => [
                'required',
                'integer',
                Rule::in([1, 2, 3, 4]),
                Rule::unique('school_year_quarters', 'quarter')
                    ->where(fn ($query) => $query->where('school_year_id', $schoolYearId)),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'grade_submission_deadline' => ['nullable', 'date', 'after_or_equal:end_date'],
        ];
    }
}
