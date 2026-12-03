<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivateSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('admin');
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', 'in:CONFIRM'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.in' => 'You must type CONFIRM to set a school year as active.',
        ];
    }
}
