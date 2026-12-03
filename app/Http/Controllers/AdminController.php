<?php

namespace App\Http\Controllers;

use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    /**
     * Reset a user's password and email a temporary password.
     *
     * The temporary password is stored hashed; the plaintext is only used for
     * the mail body and is never queued or persisted.
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $temporaryPassword = Str::password(12);
        $expiresAt = now('Asia/Manila')->addMinutes(30);

        $user->issueTemporaryPassword($temporaryPassword, $expiresAt);

        Mail::to($user->email)->send(new TemporaryPasswordMail($user, $temporaryPassword, $expiresAt));

        return back()->with('success', 'Temporary password sent to user email.');
    }
}
