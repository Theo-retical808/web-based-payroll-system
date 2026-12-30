<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is currently inactive. Please contact the System Administrator.',
            ]);
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'You do not have permission to access this module.');
        }

        // Ensure Client / Employee users belong to an active store tenant.
        if (in_array($user->role, ['client', 'employee'], true) && ! $user->active_store_id) {
            abort(403, 'No active store tenant is assigned to your account. Contact the System Administrator.');
        }

        return $next($request);
    }
}
