<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadClassRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->hasRole('admin') || $this->user()?->hasRole('teacher'));
    }

    public function rules(): array
    {
        return [
            'class_record_file' => ['required', 'file', 'mimes:xlsx,csv', 'max:4096'],
        ];
    }
}
