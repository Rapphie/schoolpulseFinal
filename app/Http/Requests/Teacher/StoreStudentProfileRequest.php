<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        return [
            // Student fields.
            'lrn' => ['nullable', 'string', 'max:12', 'unique:students,lrn'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birthdate' => ['required', 'date'],
            'address' => ['nullable', 'string'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'transportation' => ['nullable', 'string', 'max:50'],
            'family_income' => ['nullable', Rule::in(['Low', 'Medium', 'High'])],
            // Guardian fields.
            'guardian_first_name' => ['required', 'string', 'max:255'],
            'guardian_last_name' => ['required', 'string', 'max:255'],
            'guardian_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'guardian_relationship' => ['required', Rule::in(['parent', 'sibling', 'relative', 'guardian'])],
            // Initial grade level (used to create the StudentProfile).
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
        ];
    }
}
