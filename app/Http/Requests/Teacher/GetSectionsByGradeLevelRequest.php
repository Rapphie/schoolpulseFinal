<?php

namespace App\Http\Requests\Teacher;

class GetSectionsByGradeLevelRequest extends JsonFormRequest
{
    public function rules(): array
    {
        return [
            'grade_level' => ['required'],
        ];
    }
}
