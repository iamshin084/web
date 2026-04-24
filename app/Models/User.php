<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Notifications\Notifiable;
use RuntimeException;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'mobile_phone',
        'employee_id',
        'password',
        'role',
        'force_password_change',
        'status',
        'school_id',
        'program_id',
        'subject_id',
        'department',
        'profile_picture',
        'legacy_user_id',
        'account_type',
        'user_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'force_password_change' => 'boolean',
            'account_type' => 'integer',
        ];
    }

    public function getRoleAttribute($value): string
    {
        if (!empty($value)) {
            return (string) $value;
        }

        return match ((int) ($this->account_type ?? 0)) {
            1 => 'admin',
            2 => 'faculty',
            3 => 'student',
            default => 'student',
        };
    }

    public function validateLegacyPassword(string $plain): bool
    {
        $stored = (string) ($this->password ?? '');
        if ($stored === '') {
            return false;
        }

        try {
            if (Hash::check($plain, $stored)) {
                return true;
            }
        } catch (RuntimeException) {
            // Legacy rows may contain non-bcrypt/non-argon values.
        }

        // Backward compatibility with legacy plaintext rows in native DB.
        return hash_equals($stored, $plain);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDean(): bool
    {
        return $this->role === 'dean';
    }

    public function isFaculty(): bool
    {
        return $this->role === 'faculty';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }
}
