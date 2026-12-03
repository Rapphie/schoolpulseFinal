<?php

namespace App\Http\Requests\Teacher;

class AppendOralParticipationScoresRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'quarter' => ['required', 'integer', 'in:1,2,3,4'],
            'session_max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'scores' => ['required', 'array'],
            'scores.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'scores.*.score' => ['required', 'numeric', 'min:0'],
        ];
    }
}
