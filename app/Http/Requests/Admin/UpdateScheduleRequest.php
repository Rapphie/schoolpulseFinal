<?php

namespace App\Http\Requests\Admin;

use App\Models\Classes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            // Grade 1-3 schedules always follow the class adviser, so the
            // teacher is only user-selectable for higher grades.
            'teacher_id' => [
                Rule::requiredIf(fn () => ! $this->isLowerGradeClass()),
                'nullable',
                'integer',
                'exists:teachers,id',
            ],
            'day_of_week' => ['required', 'array', 'min:1'],
            'day_of_week.*' => [Rule::in(self::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Whether the target class belongs to Grades 1-3 (block-adviser load).
     */
    public function isLowerGradeClass(): bool
    {
        $level = Classes::query()
            ->whereKey($this->integer('class_id'))
            ->with('section.gradeLevel')
            ->first()
            ?->section
            ?->gradeLevel
            ?->level;

        return ! is_null($level) && in_array((int) $level, [1, 2, 3], true);
    }
}
