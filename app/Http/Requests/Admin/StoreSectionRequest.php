<?php

namespace App\Http\Requests\Admin;

use App\Models\GradeLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    protected function prepareForValidation(): void
    {
        $resolved = $this->resolveGradeLevelId();

        if ($resolved !== null) {
            $this->merge(['grade_level_id' => $resolved]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sections', 'name')->where(
                    fn ($query) => $query->where('grade_level_id', $this->integer('grade_level_id'))
                ),
            ],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:60'],
            'description' => ['nullable', 'string'],
        ];
    }

    private function resolveGradeLevelId(): ?int
    {
        if ($this->filled('grade_level_id')) {
            return (int) $this->input('grade_level_id');
        }

        if ($this->filled('grade_level')) {
            return GradeLevel::where('level', $this->input('grade_level'))->value('id');
        }

        return null;
    }
}
