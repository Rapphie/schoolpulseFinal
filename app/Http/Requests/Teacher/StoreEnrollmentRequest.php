<?php

namespace App\Http\Requests\Teacher;

use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Reachable from both teacher and admin enrollment pages; the routes
        // already enforce role middleware.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Class selection.
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            // Student fields.
            'lrn' => ['nullable', 'string', 'max:12', 'unique:students,lrn'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birthdate' => ['required', 'date'],
            'address' => ['nullable', 'string'],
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
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'guardian_relationship' => ['required', Rule::in(['parent', 'sibling', 'relative', 'guardian'])],
            // Enrollment status.
            'enrollment_status' => ['nullable', Rule::in([Enrollment::STATUS_ENROLLED, Enrollment::STATUS_TRANSFERRED])],
        ];
    }
}
