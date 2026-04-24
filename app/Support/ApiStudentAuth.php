<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Links Laravel users to students rows and resolves API tokens stored on students.
 */
class ApiStudentAuth
{
    public static function findStudentRowForUser(User $user): ?stdClass
    {
        $query = DB::table('students')->where(function ($q) use ($user) {
            $q->where('email', (string) $user->email);
            if (! empty($user->user_id)) {
                $q->orWhere('student_id', (string) $user->user_id);
            }
        });

        return $query->first();
    }

    public static function resolveUserFromStudent(stdClass $student): ?User
    {
        $code = isset($student->student_id) ? (string) $student->student_id : '';

        if ($code !== '') {
            $byCode = User::query()->where('user_id', $code)->first();
            if ($byCode) {
                return $byCode;
            }
        }

        $em = isset($student->email) ? (string) $student->email : '';
        if ($em !== '') {
            return User::query()->where('email', $em)->first();
        }

        return null;
    }

    public static function clearToken(string $token): void
    {
        DB::table('students')->where('api_token', $token)->update([
            'api_token' => null,
            'api_token_expires_at' => null,
        ]);
    }
}
