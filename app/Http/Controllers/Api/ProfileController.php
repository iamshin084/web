<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $userId = $request->attributes->get('api_user_id');
        $studentPk = (int) $request->attributes->get('api_student_pk');

        if ($userId) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:255'],
                'mobile_phone' => ['nullable', 'string', 'max:50'],
            ]);

            $user = User::query()->find((int) $userId);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            $user->name = $data['name'];
            $user->username = $data['username'];
            $user->mobile_phone = $data['mobile_phone'] ?? '';
            $user->save();
        } else {
            $data = $request->validate([
                'first_name' => ['sometimes', 'string', 'max:255'],
                'last_name' => ['sometimes', 'string', 'max:255'],
                'email' => ['sometimes', 'string', 'email', 'max:255'],
                'phone' => ['sometimes', 'string', 'max:50'],
            ]);

            $update = array_intersect_key($data, array_flip(['first_name', 'last_name', 'email', 'phone']));
            if ($update !== []) {
                DB::table('students')->where('id', $studentPk)->update($update);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
        ]);
    }
}
