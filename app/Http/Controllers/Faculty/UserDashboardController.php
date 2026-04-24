<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/faculty_user_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('faculty.user-dashboard', $result);
    }

    public function firstChangePassword(Request $request): JsonResponse
    {
        if (!auth()->check()) {
            return response()->json(['success' => false, 'message' => 'Not authenticated.'], 401);
        }

        $user = $request->user();
        if ((bool) $user->force_password_change) {
            return response()->json([
                'success' => false,
                'message' => 'Password change with email verification is required. Use the “Set new password” page after login.',
            ], 422);
        }

        $new = trim((string) $request->input('new_password', ''));
        if ($new === '' || strlen($new) < 8) {
            return response()->json(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        }

        $user->password = $new;
        $user->force_password_change = false;
        $user->save();

        $request->session()->forget('force_password_change');

        return response()->json(['success' => true, 'message' => 'Password changed successfully.']);
    }
}

