<?php

namespace App\Http\Requests\Teacher;

class SaveAttendanceRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'section_id' => ['required', 'integer'],
            'subject_id' => ['required'],
            'date' => ['required', 'date'],
            'quarter' => ['required', 'string'],
            'status' => ['required', 'array'],
            'remarks' => ['nullable', 'array'],
        ];
    }
}
