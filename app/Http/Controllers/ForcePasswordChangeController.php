<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Services\PasswordOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ForcePasswordChangeController extends Controller
{
    public function __construct(
        private PasswordOtpService $otp,
    ) {}

    public function show(): RedirectResponse
    {
        return redirect()->route('login');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! filled($user->email)) {
            return back()->withErrors([
                'email' => 'No email address is registered for this account. Contact your administrator.',
            ]);
        }

        $plain = $this->otp->issue($user, PasswordOtpService::PURPOSE_FORCE);

        Mail::to($user->email)->send(new PasswordOtpMail($user, $plain));

        return back()->with('status', 'Verification code sent to your email.');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! $this->otp->verify($user, PasswordOtpService::PURPOSE_FORCE, (string) $request->input('otp'))) {
            return back()
                ->withErrors(['otp' => 'Invalid or expired code. Request a new code and try again.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user->password = $request->password;
        $user->force_password_change = false;
        $user->save();

        $request->session()->forget('force_password_change');

        $accountType = (int) ($user->account_type ?? 0);
        $target = $accountType === 2 ? 'dashboard.user' : 'dashboard.admin';

        return redirect()->route($target)->with('status', 'Password updated successfully.');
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
