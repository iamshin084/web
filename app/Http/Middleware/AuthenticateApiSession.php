<?php

namespace App\Http\Middleware;

use App\Support\ApiStudentAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiSession
{
    /**
     * Resolve Bearer token against students.api_token (expires api_token_expires_at).
     * Linked users row is optional — student-only accounts set api_user_id only when a users row exists.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $student = DB::table('students')
            ->where('api_token', $token)
            ->where('api_token_expires_at', '>', now())
            ->first();

        if ($student === null) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired session',
            ], 401);
        }

        $user = ApiStudentAuth::resolveUserFromStudent($student);

        if ($user !== null) {
            $request->attributes->set('api_user_id', (int) $user->id);
        }
        $request->attributes->set('api_student_pk', (int) $student->id);

        return $next($request);
    }
}
