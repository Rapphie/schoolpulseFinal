<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        $gradeLevelId = $this->route('gradeLevel')?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grade_levels', 'name')->ignore($gradeLevelId),
            ],
            'level' => [
                'required',
                'integer',
                'min:1',
                'max:12',
                Rule::unique('grade_levels', 'level')->ignore($gradeLevelId),
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
