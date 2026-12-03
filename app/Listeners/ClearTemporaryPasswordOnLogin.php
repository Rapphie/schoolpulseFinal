<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Hash;

class ClearTemporaryPasswordOnLogin
{
    /**
     * Clear a stale temporary-password marker when the user logs in with
     * their real (non-temporary) password — e.g. a temp reset was issued but
     * the user still remembers their own password.
     *
     * Temporary-password logins must keep the marker so the force-change
     * middleware runs.
     */
    public function handle(Login $event): void
    {
        $user = $event->user;
        $password = request()->input('password');

        if (
            $user->temporary_password &&
            is_string($password) &&
            Hash::check($password, (string) $user->password)
        ) {
            $user->clearTemporaryPassword();
        }
    }
}
