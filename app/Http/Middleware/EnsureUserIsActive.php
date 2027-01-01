<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Sign out users whose account was deactivated while they were logged in.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your account has been deactivated. Contact your administrator.']);
        }

        // Records always belong to a facility, so an account without one is read-only
        if (! $request->user()->facility_id && ! $request->isMethodSafe() && ! $request->routeIs('logout')) {
            abort(403, 'Your account is not linked to a facility.');
        }

        return $next($request);
    }
}
