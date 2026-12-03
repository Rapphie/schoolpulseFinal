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
     */
    public function resetUserPassword(Request $request, User $user)
    {
        $tempPassword = Str::random(12);
        $expiresAt = now('Asia/Manila')->addMinutes(30);

        $user->temporary_password = $tempPassword;
        $user->temporary_password_expires_at = $expiresAt;
        $user->save();

        Mail::to($user->email)->queue(new TemporaryPasswordMail($user, $tempPassword, $expiresAt));

        return back()->with('success', 'Temporary password sent to user email.');
    }
}
