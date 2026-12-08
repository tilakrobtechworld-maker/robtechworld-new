<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['login']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $loginField = filter_var($validated['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $remember = $request->boolean('remember');

        if (! Auth::attempt([$loginField => $validated['login'], 'password' => $validated['password']], $remember)) {
            // Also try email fallback if username didn't match or vice versa
            $altField = $loginField === 'email' ? 'username' : 'email';
            if (! Auth::attempt([$altField => $validated['login'], 'password' => $validated['password']], $remember)) {
                RateLimiter::hit($throttleKey, 60);
                throw ValidationException::withMessages([
                    'login' => 'Invalid email/username or password.',
                ]);
            }
        }

        if (! Auth::user()?->isAdmin()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'login' => 'This account does not have administrator privileges.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Welcome back, ' . Auth::user()->name . '!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('status', 'You have been securely logged out.');
    }

    public function showForgotPassword(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($plainToken),
                    'created_at' => now(),
                ]
            );

            $resetUrl = route('admin.password.reset', [
                'token' => $plainToken,
                'email' => $user->email,
            ]);

            try {
                Mail::raw(
                    "Hello {$user->name},\n\nYou requested a password reset for the Rob Tech World Blog CMS.\n\nReset your password using the secure link below (valid for 60 minutes):\n{$resetUrl}\n\nIf you did not request this, you can safely ignore this email.",
                    function ($message) use ($user) {
                        $message->to($user->email)
                            ->subject('Reset Your Admin Password — Rob Tech World CMS');
                    }
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Always return generic message to prevent user enumeration
        return back()->with('status', 'If an administrator account exists with that email, a password reset link has been dispatched.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset token is invalid or has already been used.']);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link has expired. Please request a new one.']);
        }

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Unable to locate administrator account.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ]);

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('admin.login')
            ->with('status', 'Your password has been updated securely. Please sign in.');
    }
}
