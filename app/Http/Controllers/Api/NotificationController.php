<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StudentNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function __construct(
        private readonly StudentNotificationService $notificationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $userId = $request->attributes->get('api_user_id');
        $uid = ($userId !== null && $userId !== '') ? (int) $userId : null;

        if ($studentPk <= 0) {
            return response()->json([
                'success' => true,
                'data' => [
                    'notifications' => [],
                    'unread_count' => 0,
                ],
            ]);
        }

        $this->notificationService->syncNotifications($studentPk, $uid);

        $data = $this->notificationService->listForStudent($uid, $studentPk);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $userId = $request->attributes->get('api_user_id');
        $uid = ($userId !== null && $userId !== '') ? (int) $userId : null;

        $q = DB::table('notifications')->where('id', $id);

        if (Schema::hasColumn('notifications', 'student_id')) {
            $q->where(function ($w) use ($uid, $studentPk): void {
                if ($uid !== null && $uid > 0 && $studentPk > 0) {
                    $w->where('user_id', $uid)->orWhere('student_id', $studentPk);
                } elseif ($uid !== null && $uid > 0) {
                    $w->where('user_id', $uid);
                } elseif ($studentPk > 0) {
                    $w->where('student_id', $studentPk);
                }
            });
        } elseif ($uid !== null && $uid > 0) {
            $q->where('user_id', $uid);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update notification (link student account to a user or run migrations).',
            ], 403);
        }

        $q->update(['is_read' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $userId = $request->attributes->get('api_user_id');
        $uid = ($userId !== null && $userId !== '') ? (int) $userId : null;

        $q = DB::table('notifications')->where('is_read', 0);

        if (Schema::hasColumn('notifications', 'student_id')) {
            $q->where(function ($w) use ($uid, $studentPk): void {
                if ($uid !== null && $uid > 0 && $studentPk > 0) {
                    $w->where('user_id', $uid)->orWhere('student_id', $studentPk);
                } elseif ($uid !== null && $uid > 0) {
                    $w->where('user_id', $uid);
                } elseif ($studentPk > 0) {
                    $w->where('student_id', $studentPk);
                }
            });
        } elseif ($uid !== null && $uid > 0) {
            $q->where('user_id', $uid);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Cannot update notifications (link student account to a user or run migrations).',
            ], 403);
        }

        $q->update(['is_read' => 1]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
        ]);
    }
}
