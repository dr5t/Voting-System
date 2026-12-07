<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($user = $request->user()) {
            return $this->redirectToDashboard($user);
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($credentials['email']));
        $throttleKey = Str::transliterate($email.'|'.$request->ip());
        $ipThrottleKey = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = max(
                RateLimiter::availableIn($throttleKey),
                RateLimiter::availableIn($ipThrottleKey)
            );

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 60);

            AuditLog::record(
                null,
                'auth.login_failed',
                'Failed login attempt',
                null,
                null,
                ['email' => $email],
                $request->ip()
            );

            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $user = $request->user();

        if ($user->isVoter() && ! $user->isApproved()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            AuditLog::record(
                $user,
                'auth.login_unapproved',
                "Blocked login for unapproved voter #{$user->id}",
                User::class,
                $user->id,
                [],
                $request->ip()
            );

            throw ValidationException::withMessages([
                'email' => 'Your voter account is pending administrator approval.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        AuditLog::record(
            $user,
            'auth.login',
            'Signed in to CampusVote',
            User::class,
            $user->id,
            ['role' => $user->role],
            $request->ip()
        );

        return $this->redirectToDashboard($user);
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        abort_unless(config('campusvote.allow_registration'), 404);

        if ($user = $request->user()) {
            return $this->redirectToDashboard($user);
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(config('campusvote.allow_registration'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'student_id' => ['nullable', 'string', 'max:50', 'unique:users,student_id'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $voter = new User([
            'name' => trim($validated['name']),
            'student_id' => isset($validated['student_id']) && trim($validated['student_id']) !== '' ? trim($validated['student_id']) : null,
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
        ]);
        $voter->role = User::ROLE_VOTER;
        $voter->is_approved = false;
        $voter->save();

        AuditLog::record(
            null,
            'voter.self_registered',
            "New voter registration awaiting approval (#{$voter->id})",
            User::class,
            $voter->id,
            ['email' => $voter->email],
            $request->ip()
        );

        return redirect()
            ->route('login')
            ->with('status', 'Account registered! An election administrator must approve your account before you can sign in and vote.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            AuditLog::record(
                $user,
                'auth.logout',
                'Signed out of CampusVote',
                User::class,
                $user->id,
                [],
                $request->ip()
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }

    private function redirectToDashboard(User $user): RedirectResponse
    {
        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('voter.dashboard');
    }
}
