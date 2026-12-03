<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function authenticate(LoginRequest $request)
    {
        $validated = $request->validated();

        $credentials = [
            'email' => trim($validated['email']),
            'password' => trim($validated['password']),
            'role_id' => $validated['role'],
        ];

        $remember = $request->has('remember');

        // Normal login
        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        // Check for a temporary password (hashed at rest; plaintext only in
        // the recovery e-mail).
        $user = User::firstWhere('email', trim((string) $request->input('email')));
        if ($user && (int) $user->role_id === (int) $request->input('role')
            && $user->hasValidTemporaryPassword($request->input('password'))) {
            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->route('password.change');
        }

        return back()->withErrors([
            'error' => 'The provided credentials do not match our records.',
        ])->withInput($request->except('password'));
    }

    public function login()
    {
        return view('auth.login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
