<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(ForgotPasswordRequest $request)
    {
        $validated = $request->validated();
        $user = User::where('email', $validated['email'])->firstOrFail();

        $temporaryPassword = Str::password(12);
        $expiresAt = now('Asia/Manila')->addMinutes(30);

        // Only the hash is persisted; the plaintext goes straight into the
        // mail payload and is never stored or queued.
        $user->issueTemporaryPassword($temporaryPassword, $expiresAt);

        Mail::to($user->email)->send(new TemporaryPasswordMail($user, $temporaryPassword, $expiresAt));

        return back()->with('status', 'A temporary password has been sent to your email.');
    }
}
