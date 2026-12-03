<?php

namespace App\Http\Requests\Teacher;

class SaveOralParticipationScoresRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'scores' => ['required', 'array'],
            'scores.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'scores.*.assessment_id' => ['required', 'integer', 'exists:assessments,id'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
