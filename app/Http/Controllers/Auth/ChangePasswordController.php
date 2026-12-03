<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePasswordController extends Controller
{
    /**
     * Show the form for the user to change their password.
     *
     * @return \Illuminate\View\View
     */
    public function showChangePasswordForm()
    {
        return view('auth.change-password');
    }

    /**
     * Update the user's password.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $validated = $request->validated();

        Auth::user()->forceFill([
            'password' => Hash::make($validated['password']),
            'temporary_password' => null,
            'temporary_password_expires_at' => null,
        ])->save();
        session()->forget('error');

        return redirect('/')->with('success', 'Your password has been changed successfully.');
    }
}
