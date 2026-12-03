<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Teacher AJAX endpoints talk JSON, not redirects.
 *
 * FormRequests fail with a redirect/plain-422 by default, which would change
 * the response contract these pages consume. This base class keeps the
 * established `{success, message, errors}` payload while still centralising
 * the rules in dedicated request classes.
 */
abstract class JsonFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('teacher');
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
