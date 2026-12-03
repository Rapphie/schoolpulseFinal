<?php

namespace App\Http\Requests\Teacher;

use App\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePastStudentEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'string'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'student_type' => ['nullable', Rule::in(['enroll', 'returning'])],
            'student_updates' => ['nullable', 'string'],
            'enrollment_status' => ['nullable', Rule::in([Enrollment::STATUS_ENROLLED, Enrollment::STATUS_TRANSFERRED])],
        ];
    }
}
