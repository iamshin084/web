<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Like "guest", but allows GET /login when the user must complete forced password + OTP on that page.
 */
class RedirectIfAuthenticatedUnlessForcePassword
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::user();
                if ($request->routeIs('login') && $user && (bool) $user->force_password_change) {
                    return $next($request);
                }

                return redirect($this->defaultHome());
            }
        }

        return $next($request);
    }

    private function defaultHome(): string
    {
        if (Route::has('dashboard')) {
            return route('dashboard');
        }
        if (Route::has('dashboard.admin')) {
            return route('dashboard.admin');
        }

        return '/';
    }
}
