<?php

namespace App\Http\Requests\Teacher;

class GetAttendanceStudentsRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'section_id' => ['required', 'integer'],
            'subject_id' => ['required'],
            'date' => ['required', 'date'],
        ];
    }
}
