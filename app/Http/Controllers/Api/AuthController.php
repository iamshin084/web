<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiStudentAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($email === '' || $password === '') {
            return response()->json([
                'success' => false,
                'message' => 'Email and Password required',
                'debug' => [
                    'received_email' => $email,
                    'received_password' => $password !== '',
                ],
            ], 422);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if (!$user->validateLegacyPassword($password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                ], 401);
            }

            $studentRow = ApiStudentAuth::findStudentRowForUser($user);
            if ($studentRow === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mobile login requires a matching row in students (same email or users.user_id = students.student_id).',
                ], 403);
            }

            return $this->issueTokenForStudentRow($studentRow, $user);
        }

        $student = DB::table('students')->where('email', $email)->first();

        if (!$student || !$this->studentPasswordMatches($student, $password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $linkedUser = ApiStudentAuth::resolveUserFromStudent($student);
        if ($linkedUser) {
            return $this->issueTokenForStudentRow($student, $linkedUser);
        }

        return $this->issueStudentOnlyToken($student);
    }

    /**
     * Token stored on students; JSON includes user when a linked users row exists.
     */
    private function issueTokenForStudentRow(stdClass $student, User $user): JsonResponse
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addHours(24);

        DB::table('students')->where('id', $student->id)->update([
            'api_token' => $token,
            'api_token_expires_at' => $expiresAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'force_password_change' => (bool) $user->force_password_change,
            'user' => [
                'id' => $user->id,
                'user_id' => $user->user_id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'mobile_phone' => $user->mobile_phone ?? '',
                'account_type' => $user->account_type,
                'force_password_change' => (bool) $user->force_password_change,
            ],
            'student' => $this->serializeStudent($student),
        ]);
    }

    /**
     * Students with no users row — session is students.api_token only.
     */
    private function issueStudentOnlyToken(stdClass $student): JsonResponse
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addHours(24);

        DB::table('students')->where('id', $student->id)->update([
            'api_token' => $token,
            'api_token_expires_at' => $expiresAt,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => null,
            'force_password_change' => false,
            'student' => $this->serializeStudent($student),
        ]);
    }

    private function serializeStudent(stdClass $student): array
    {
        return [
            'id' => (int) $student->id,
            'student_id' => $student->student_id ?? null,
            'email' => $student->email ?? null,
            'first_name' => $student->first_name ?? null,
            'last_name' => $student->last_name ?? null,
            'phone' => $student->phone ?? null,
        ];
    }

    private function studentPasswordMatches(stdClass $student, string $plain): bool
    {
        $stored = (string) ($student->password ?? '');
        if ($stored === '') {
            return false;
        }

        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
            return password_verify($plain, $stored);
        }

        return hash_equals($stored, $plain);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();
        if ($token) {
            ApiStudentAuth::clearToken($token);
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out',
        ]);
    }
}
