<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadClassRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'class_record_file' => ['required', 'mimes:xlsx,csv'],
        ];
    }
}
