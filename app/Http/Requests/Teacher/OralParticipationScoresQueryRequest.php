<?php

namespace App\Http\Requests\Teacher;

class OralParticipationScoresQueryRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'quarter' => ['required', 'integer', 'in:1,2,3,4'],
        ];
    }
}
