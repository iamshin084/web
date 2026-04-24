<?php

namespace App\Http\Controllers;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use App\Services\PasswordOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class FacultyForgotPasswordController extends Controller
{
    private const SESSION_USER_ID = 'faculty_forgot_user_id';

    /** OTP lifetime (minutes); must match UX copy and email template. */
    public const OTP_TTL_MINUTES = 5;

    public function __construct(
        private PasswordOtpService $otp,
    ) {}

    public function create(Request $request): View
    {
        $step = $request->session()->has(self::SESSION_USER_ID) ? 2 : 1;

        return view('auth.faculty-forgot-password', [
            'step' => $step,
            'maskedEmail' => (string) $request->session()->get('faculty_forgot_masked', ''),
            'otpTtlMinutes' => self::OTP_TTL_MINUTES,
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $user = $this->findFacultyByIdentifier((string) $request->input('identifier', ''));
        if (! $user) {
            return back()->withErrors(['identifier' => 'No faculty account found with that email or mobile number.'])->onlyInput('identifier');
        }

        if (! filled($user->email)) {
            return back()->withErrors(['identifier' => 'This account has no email on file. Contact your administrator to add an email.'])->onlyInput('identifier');
        }

        $plain = $this->otp->issue($user, PasswordOtpService::PURPOSE_FORGOT_FACULTY, self::OTP_TTL_MINUTES);
        Mail::to($user->email)->send(new PasswordOtpMail($user, $plain, self::OTP_TTL_MINUTES));

        $request->session()->put(self::SESSION_USER_ID, $user->id);
        $request->session()->put('faculty_forgot_masked', $this->maskEmail($user->email));

        return redirect()->route('faculty.forgot-password')->with('status', 'We sent a verification code to your registered email address.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->facultyUserFromSession($request);
        if (! $user) {
            return redirect()->route('faculty.forgot-password')->withErrors(['otp' => 'Session expired. Start again with your email or phone.']);
        }

        if (! filled($user->email)) {
            return back()->withErrors(['otp' => 'No email on file for this account.']);
        }

        $plain = $this->otp->issue($user, PasswordOtpService::PURPOSE_FORGOT_FACULTY, self::OTP_TTL_MINUTES);
        Mail::to($user->email)->send(new PasswordOtpMail($user, $plain, self::OTP_TTL_MINUTES));

        return back()->with('status', 'A new verification code has been sent. It expires in '.self::OTP_TTL_MINUTES.' minutes.');
    }

    public function complete(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->facultyUserFromSession($request);
        if (! $user) {
            return redirect()->route('faculty.forgot-password')->withErrors(['otp' => 'Session expired. Please request a new code from the beginning.']);
        }

        if (! $this->otp->verify($user, PasswordOtpService::PURPOSE_FORGOT_FACULTY, (string) $request->input('otp'))) {
            return back()
                ->withErrors(['otp' => 'Invalid or expired code. Resend a new code or try again.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user->password = $request->input('password');
        $user->force_password_change = false;
        $user->save();

        $this->clearForgotSession($request);

        return redirect()->route('login')->with('status', 'Your password has been reset. You can sign in with your new password.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->clearForgotSession($request);

        return redirect()->route('faculty.forgot-password');
    }

    private function facultyUserFromSession(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_USER_ID);
        if (! $id) {
            return null;
        }

        $user = User::query()->find($id);
        if (! $user || (int) $user->account_type !== 2) {
            return null;
        }

        return $user;
    }

    private function clearForgotSession(Request $request): void
    {
        $request->session()->forget([self::SESSION_USER_ID, 'faculty_forgot_masked']);
    }

    private function findFacultyByIdentifier(string $raw): ?User
    {
        $trim = trim($raw);
        if ($trim === '') {
            return null;
        }

        if (str_contains($trim, '@')) {
            $email = strtolower($trim);

            return User::query()
                ->where('account_type', 2)
                ->whereRaw("LOWER(TRIM(COALESCE(email, ''))) = ?", [$email])
                ->first();
        }

        return $this->findFacultyByPhoneVariants($trim);
    }

    private function findFacultyByPhoneVariants(string $input): ?User
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';
        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        $variants = array_values(array_unique(array_filter([
            $digits,
            str_starts_with($digits, '63') && strlen($digits) >= 12 ? '0'.substr($digits, 2) : null,
        ])));

        if ($variants === []) {
            return null;
        }

        return User::query()
            ->where('account_type', 2)
            ->where(function ($q) use ($variants) {
                foreach ($variants as $v) {
                    $q->orWhere('mobile_phone', $v);
                }
            })
            ->first();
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
