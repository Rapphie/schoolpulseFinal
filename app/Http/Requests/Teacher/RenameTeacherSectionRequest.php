<?php

namespace App\Http\Requests\Teacher;

use App\Models\Classes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RenameTeacherSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        /** @var Classes|null $class */
        $class = $this->route('class');
        $section = $class?->section;

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sections', 'name')
                    ->where(fn ($query) => $query->where('grade_level_id', $section?->grade_level_id))
                    ->ignore($section?->id),
            ],
        ];
    }
}
