<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use App\Services\PasswordOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class FacultyChangePasswordController extends Controller
{
    private const SESSION_CIPHER = 'faculty_change_pwd_cipher';

    private const SESSION_STARTED_AT = 'faculty_change_pwd_started_at';

    /** Pending password session lifetime (minutes). */
    private const PENDING_TTL_MINUTES = 15;

    /** OTP lifetime (minutes); align with forgot-password / email copy. */
    public const OTP_TTL_MINUTES = 5;

    public function __construct(
        private PasswordOtpService $otp,
    ) {}

    /**
     * Step 1: validate new password, store encrypted payload in session, email OTP.
     */
    public function requestOtp(Request $request): JsonResponse
    {
        $user = $this->requireFaculty($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! filled($user->email)) {
            return response()->json([
                'ok' => false,
                'message' => 'No email address is registered for this account. Contact your administrator.',
            ], 422);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $plain = (string) $validated['password'];

        $request->session()->put(self::SESSION_CIPHER, Crypt::encryptString($plain));
        $request->session()->put(self::SESSION_STARTED_AT, now()->timestamp);

        $code = $this->otp->issue($user, PasswordOtpService::PURPOSE_FACULTY_CHANGE_PASSWORD, self::OTP_TTL_MINUTES);
        Mail::to($user->email)->send(new PasswordOtpMail($user, $code, self::OTP_TTL_MINUTES));

        return response()->json([
            'ok' => true,
            'message' => 'We sent a verification code to your registered email address.',
            'masked_email' => $this->maskEmail($user->email),
            'expires_in_minutes' => self::OTP_TTL_MINUTES,
        ]);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $user = $this->requireFaculty($request);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        if (! $this->hasPendingPassword($request)) {
            return response()->json([
                'ok' => false,
                'message' => 'Your password change session expired. Enter your new password and click Save again.',
            ], 422);
        }

        if (! filled($user->email)) {
            return response()->json([
                'ok' => false,
                'message' => 'No email address on file.',
            ], 422);
        }

        $code = $this->otp->issue($user, PasswordOtpService::PURPOSE_FACULTY_CHANGE_PASSWORD, self::OTP_TTL_MINUTES);
        Mail::to($user->email)->send(new PasswordOtpMail($user, $code, self::OTP_TTL_MINUTES));

        return response()->json([
            'ok' => true,
            'message' => 'A new verification code has been sent.',
        ]);
    }

    /**
     * Step 2: verify OTP and apply new password from session.
     */
    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (int) ($user->account_type ?? 0) !== 2) {
            abort(403);
        }

        $otpValidator = Validator::make($request->only('otp'), [
            'otp' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
        ]);
        if ($otpValidator->fails()) {
            return redirect()
                ->back()
                ->withErrors($otpValidator)
                ->with('open_faculty_pwd_otp', true)
                ->withInput();
        }

        if (! $this->hasPendingPassword($request)) {
            return redirect()
                ->back()
                ->withErrors(['otp' => 'Session expired. Enter your new password and start again.']);
        }

        $cipher = $request->session()->get(self::SESSION_CIPHER);
        try {
            $plain = Crypt::decryptString((string) $cipher);
        } catch (\Throwable) {
            $this->clearPending($request);

            return redirect()
                ->back()
                ->withErrors(['otp' => 'Could not read your pending password change. Please try again.']);
        }

        if (! $this->otp->verify($user, PasswordOtpService::PURPOSE_FACULTY_CHANGE_PASSWORD, (string) $request->input('otp'))) {
            return redirect()
                ->back()
                ->withErrors(['otp' => 'Invalid or expired code. Try again or request a new code.'])
                ->with('open_faculty_pwd_otp', true);
        }

        $user->password = $plain;
        $user->save();

        $this->clearPending($request);

        return redirect()
            ->route('dashboard.user')
            ->with('faculty_password_toast', 'Password changed successfully.');
    }

    private function requireFaculty(Request $request): User|JsonResponse
    {
        $user = $request->user();
        if (! $user || (int) ($user->account_type ?? 0) !== 2) {
            return response()->json(['ok' => false, 'message' => 'Forbidden.'], 403);
        }

        return $user;
    }

    private function hasPendingPassword(Request $request): bool
    {
        $cipher = $request->session()->get(self::SESSION_CIPHER);
        if (! is_string($cipher) || $cipher === '') {
            return false;
        }

        $started = (int) $request->session()->get(self::SESSION_STARTED_AT, 0);
        if ($started <= 0) {
            return false;
        }

        if (now()->timestamp - $started > self::PENDING_TTL_MINUTES * 60) {
            $this->clearPending($request);

            return false;
        }

        return true;
    }

    private function clearPending(Request $request): void
    {
        $user = $request->user();
        if ($user) {
            $this->otp->forget($user, PasswordOtpService::PURPOSE_FACULTY_CHANGE_PASSWORD);
        }
        $request->session()->forget([self::SESSION_CIPHER, self::SESSION_STARTED_AT]);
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
