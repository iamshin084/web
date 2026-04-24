<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class PasswordOtpService
{
    public const PURPOSE_FORCE = 'force_password_change';

    /** Forgot password on login (faculty) — short-lived OTP. */
    public const PURPOSE_FORGOT_FACULTY = 'faculty_forgot_password';

    /** Logged-in faculty changing password from profile — OTP to email. */
    public const PURPOSE_FACULTY_CHANGE_PASSWORD = 'faculty_change_password';

    public function issue(User $user, string $purpose, int $ttlMinutes = 15): string
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $key = $this->cacheKey($user->id, $purpose);
        Cache::put($key, Hash::make($otp), now()->addMinutes(max(1, $ttlMinutes)));

        return $otp;
    }

    public function verify(User $user, string $purpose, string $plain): bool
    {
        $key = $this->cacheKey($user->id, $purpose);
        $stored = Cache::get($key);
        if (! is_string($stored) || $stored === '') {
            return false;
        }

        if (! is_string($plain) || strlen($plain) !== 6 || ! ctype_digit($plain)) {
            return false;
        }

        if (! Hash::check($plain, $stored)) {
            return false;
        }

        Cache::forget($key);

        return true;
    }

    public function forget(User $user, string $purpose): void
    {
        Cache::forget($this->cacheKey($user->id, $purpose));
    }

    private function cacheKey(int $userId, string $purpose): string
    {
        return "password_otp:{$userId}:{$purpose}";
    }
}
