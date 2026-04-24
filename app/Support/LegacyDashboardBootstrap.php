<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class LegacyDashboardBootstrap
{
    public static function boot(): array
    {
        $laravelUser = Auth::user();
        if (!$laravelUser) {
            abort(401);
        }

        // Bridge Laravel auth to legacy session keys used by legacy admin queries.
        $legacyUserId = (int) ($laravelUser->user_id ?: ($laravelUser->legacy_user_id ?: $laravelUser->id));
        $accountType = (int) ($laravelUser->account_type ?: 1);

        $_SESSION['user_id'] = $legacyUserId;
        $_SESSION['account_type'] = $accountType;
        $_SESSION['school_id'] = isset($laravelUser->school_id) ? (int) $laravelUser->school_id : null;
        $_SESSION['force_password_change'] = (bool) ($laravelUser->force_password_change ?? false);

        unset($_SESSION['admin_id'], $_SESSION['faculty_id'], $_SESSION['dean_id']);

        if ($accountType === 2) {
            $_SESSION['faculty_id'] = $legacyUserId;
        } elseif ($accountType === 3) {
            $_SESSION['admin_id'] = $legacyUserId;
            $_SESSION['dean_id'] = $legacyUserId;
        } else {
            $_SESSION['admin_id'] = $legacyUserId;
        }

        $dbHost = env('DB_HOST', '127.0.0.1');
        $dbPort = env('DB_PORT', '3306');
        $dbName = env('DB_DATABASE', 'learnova');
        $dbUser = env('DB_USERNAME', 'root');
        $dbPass = env('DB_PASSWORD', '');

        $conn = @new \mysqli($dbHost, $dbUser, $dbPass, $dbName, (int) $dbPort);
        if ($conn->connect_error) {
            die('<h3>Database Connection Error</h3><p>Could not connect to the database. Please check your database configuration.</p><p>Error: ' . $conn->connect_error . '</p>');
        }
        $conn->set_charset('utf8mb4');

        return [$conn, $laravelUser];
    }
}

