<?php

namespace App\Http\Requests\Teacher;

class MendInterventionRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
