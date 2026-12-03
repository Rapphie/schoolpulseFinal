<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveClassRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->hasRole('admin') || $this->user()?->hasRole('teacher'));
    }

    public function rules(): array
    {
        return [
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'headerData' => ['nullable', 'array'],
            'maleStudents' => ['present', 'array'],
            'femaleStudents' => ['present', 'array'],
            'maleStudents.*.first_name' => ['required', 'string', 'max:255'],
            'maleStudents.*.last_name' => ['required', 'string', 'max:255'],
            'maleStudents.*.lrn' => ['nullable', 'string', 'max:12'],
            'femaleStudents.*.first_name' => ['required', 'string', 'max:255'],
            'femaleStudents.*.last_name' => ['required', 'string', 'max:255'],
            'femaleStudents.*.lrn' => ['nullable', 'string', 'max:12'],
        ];
    }
}
