<?php

namespace App\Http\Requests\Teacher;

class UpdateOralParticipationMaxScoreRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'quarter' => ['required', 'integer', 'in:1,2,3,4'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
        ];
    }
}
