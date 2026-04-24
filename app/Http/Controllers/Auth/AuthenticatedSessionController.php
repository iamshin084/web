<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\FacultyLoginLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly FacultyLoginLogger $facultyLoginLogger
    ) {}
    /**
     * Display the login view (or OTP + new password when force_password_change is set).
     */
    public function create(): View
    {
        $user = request()->user();
        $force = $user && (bool) $user->force_password_change;

        return view('auth.login', [
            'forcePasswordChange' => $force,
            'maskedEmail' => $force ? $this->maskEmail($user->email) : '',
            'hasEmail' => $force ? filled($user->email) : true,
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        if ($user) {
            $this->facultyLoginLogger->recordLogin($user, $request);
        }

        if ($user && (bool) $user->force_password_change) {
            return redirect()->route('login');
        }

        $accountType = (int) ($user?->account_type ?? 0);
        $target = $accountType === 2 ? 'dashboard.user' : 'dashboard.admin';

        return redirect()->intended(route($target, absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $this->facultyLoginLogger->recordLogout($request->user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '';
        }
        [$local, $domain] = explode('@', $email, 2);
        $len = strlen($local);
        if ($len <= 2) {
            return '***@'.$domain;
        }

        return substr($local, 0, 2).str_repeat('*', min(4, $len - 2)).'@'.$domain;
    }
}
