<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function splash()
    {
        return view('welcome');
    }

    public function loginForm()
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $key = 'login:'.Str::lower($validated['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'email' => 'Too many login attempts. Please wait a minute and try again.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withErrors([
                'email' => 'These credentials do not match our records.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'This account is inactive. Please contact the System Administrator.',
            ])->onlyInput('email');
        }

        if (in_array($user->role, ['client', 'employee'], true) && ! $user->active_store_id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'No active store tenant is assigned to this account (or store is suspended).',
            ])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        if ($user->isClient()) {
            $request->session()->put('active_store_id', $user->active_store_id);
        }

        AuditLog::record(
            action: 'auth.login',
            targetTable: 'users',
            targetId: $user->id,
            storeId: $user->active_store_id,
            details: "User {$user->email} ({$user->role}) signed in.",
            userId: $user->id,
        );

        return $this->redirectForUser($user);
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            AuditLog::record(
                action: 'auth.logout',
                targetTable: 'users',
                targetId: $user->id,
                storeId: $user->active_store_id,
                details: "User {$user->email} signed out.",
                userId: $user->id,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirectForUser(User $user)
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'client' => redirect()->route('dashboard.index'),
            'employee' => redirect()->route('portal.dashboard'),
            default => redirect()->route('login'),
        };
    }
}
