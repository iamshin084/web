<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (bool) $user->force_password_change
            && ! $request->routeIs('password.force.*')
            && ! $request->routeIs('login')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}

