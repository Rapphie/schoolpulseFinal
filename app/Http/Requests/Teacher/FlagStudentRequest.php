<?php

namespace App\Http\Requests\Teacher;

class FlagStudentRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'risk_label' => ['required', 'string'],
            'forecast_pct' => ['required', 'numeric'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
