<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Persists faculty (account_type = 2) web sessions into faculty_logins for dashboard analytics.
 */
class FacultyLoginLogger
{
    public function recordLogin(User $user, Request $request): void
    {
        if (! $this->shouldLog($user)) {
            return;
        }
        try {
            $this->ensureTable();
            $facultyId = $this->facultyId($user);
            if ($facultyId <= 0) {
                return;
            }
            $id = DB::table('faculty_logins')->insertGetId([
                'faculty_id' => $facultyId,
                'login_time' => now(),
                'logout_time' => null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
                'activity' => 'web login',
            ]);
            session(['faculty_login_row_id' => (int) $id]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Call before Auth::logout() so the user is still available.
     */
    public function recordLogout(?User $user): void
    {
        $rowId = session('faculty_login_row_id');
        session()->forget('faculty_login_row_id');

        if (! $this->tableExists()) {
            return;
        }

        try {
            if ($rowId) {
                DB::table('faculty_logins')->where('id', (int) $rowId)->update(['logout_time' => now()]);

                return;
            }

            if ($user && $this->shouldLog($user)) {
                $facultyId = $this->facultyId($user);
                if ($facultyId <= 0) {
                    return;
                }
                $last = DB::table('faculty_logins')
                    ->where('faculty_id', $facultyId)
                    ->whereNull('logout_time')
                    ->orderByDesc('login_time')
                    ->first();
                if ($last) {
                    DB::table('faculty_logins')->where('id', (int) $last->id)->update(['logout_time' => now()]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function shouldLog(User $user): bool
    {
        return (int) ($user->account_type ?? 0) === 2;
    }

    /**
     * Dashboard joins fl.faculty_id = users.user_id (legacy key).
     */
    private function facultyId(User $user): int
    {
        $uid = (int) ($user->user_id ?? 0);
        if ($uid > 0) {
            return $uid;
        }

        return (int) $user->getKey();
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('faculty_logins');
        } catch (\Throwable) {
            return false;
        }
    }

    private function ensureTable(): void
    {
        if (! Schema::hasTable('faculty_logins')) {
            Schema::create('faculty_logins', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('faculty_id');
                $table->dateTime('login_time');
                $table->dateTime('logout_time')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->string('activity', 255)->nullable();
                $table->index(['faculty_id', 'login_time']);
            });

            return;
        }

        Schema::table('faculty_logins', function ($table) {
            if (! Schema::hasColumn('faculty_logins', 'logout_time')) {
                $table->dateTime('logout_time')->nullable();
            }
            if (! Schema::hasColumn('faculty_logins', 'ip_address')) {
                $table->string('ip_address', 45)->nullable();
            }
            if (! Schema::hasColumn('faculty_logins', 'user_agent')) {
                $table->string('user_agent', 512)->nullable();
            }
            if (! Schema::hasColumn('faculty_logins', 'activity')) {
                $table->string('activity', 255)->nullable();
            }
        });
    }
}
