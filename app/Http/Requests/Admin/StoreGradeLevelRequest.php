<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradeLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:grade_levels,name'],
            'level' => ['required', 'integer', 'min:1', 'unique:grade_levels,level'],
            'sections' => ['nullable', 'array', 'min:1'],
            'sections.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}
