<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    /**
     * Users flagged with a temporary password may only re-enter that
     * temporary value here; everyone else must prove their current password.
     *
     * NOTE: temporary passwords are stored in plaintext (existing schema).
     * Hashing them is tracked as a separate security follow-up.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $user = $this->user();

                    if (! $user) {
                        $fail('No authenticated user.');

                        return;
                    }

                    if ($user->temporary_password) {
                        if (! hash_equals((string) $user->temporary_password, (string) $value)) {
                            $fail('The provided temporary password does not match.');
                        }

                        return;
                    }

                    if (! Hash::check((string) $value, (string) $user->password)) {
                        $fail('The provided password does not match your current password.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }
}
