<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        $student = $this->route('student');
        $guardianUserId = $student?->guardian?->user_id;

        return [
            'lrn' => [
                'nullable',
                'string',
                'max:12',
                Rule::unique('students', 'lrn')->ignore($student?->id),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birthdate' => ['required', 'date'],
            'address' => ['nullable', 'string'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'transportation' => ['nullable', 'string', 'max:50'],
            'family_income' => ['nullable', Rule::in(['Low', 'Medium', 'High'])],
            // Guardian fields are optional on update (only changed when sent).
            'guardian_first_name' => ['nullable', 'string', 'max:255'],
            'guardian_last_name' => ['nullable', 'string', 'max:255'],
            'guardian_email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($guardianUserId),
            ],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'guardian_relationship' => ['nullable', Rule::in(['parent', 'sibling', 'relative', 'guardian'])],
        ];
    }
}
