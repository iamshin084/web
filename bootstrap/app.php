<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\AdminBladeLegacyContext;
use App\Http\Middleware\AuthenticateApiSession;
use App\Http\Middleware\EnsureLegacyDashboardSession;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RedirectIfAuthenticatedUnlessForcePassword;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'password.changed' => EnsurePasswordChanged::class,
            'legacy.dashboard' => EnsureLegacyDashboardSession::class,
            'admin.blade.legacy' => AdminBladeLegacyContext::class,
            'auth.api' => AuthenticateApiSession::class,
            'guest.login' => RedirectIfAuthenticatedUnlessForcePassword::class,
        ]);
        // Legacy file-system POST endpoints have their own validation — no CSRF token
        $middleware->validateCsrfTokens(except: [
            'files/delete.php',
            'files/upload_handler.php',
            'files/archive.php',
            'folder/create.php',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
