<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'student_id' => ['nullable', 'string', 'max:50', 'unique:students,student_id'],
            'lrn' => ['nullable', 'string', 'max:12', 'unique:students,lrn'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birthdate' => ['required', 'date'],
            'address' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'max:50'],
            // ML feature fields.
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'transportation' => ['nullable', 'string', 'max:50'],
            'family_income' => ['nullable', Rule::in(['Low', 'Medium', 'High'])],
            'use_existing_guardian' => ['nullable', 'boolean'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            // Guardian fields.
            'guardian_first_name' => ['required', 'string', 'max:255'],
            'guardian_last_name' => ['required', 'string', 'max:255'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_phone' => ['nullable', 'string', 'max:25'],
            'guardian_relationship' => ['required', Rule::in(['parent', 'sibling', 'relative', 'guardian'])],
        ];
    }
}
