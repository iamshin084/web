<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLegacyDashboardSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $request->user();
        if ($user) {
            $legacyUserId = (int) ($user->user_id ?: ($user->legacy_user_id ?: $user->id));
            $accountType = (int) ($user->account_type ?: 1);

            $_SESSION['user_id'] = $legacyUserId;
            $_SESSION['account_type'] = $accountType;
            $_SESSION['school_id'] = isset($user->school_id) ? (int) $user->school_id : null;
            $_SESSION['force_password_change'] = (bool) ($user->force_password_change ?? false);

            unset($_SESSION['admin_id'], $_SESSION['faculty_id'], $_SESSION['dean_id']);

            if ($accountType === 2) {
                $_SESSION['faculty_id'] = $legacyUserId;
            } elseif ($accountType === 3) {
                $_SESSION['dean_id'] = $legacyUserId;
            } else {
                $_SESSION['admin_id'] = $legacyUserId;
            }
        }

        return $next($request);
    }
}

