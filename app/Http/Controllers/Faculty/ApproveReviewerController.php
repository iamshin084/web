<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApproveReviewerController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (!isset($_SESSION['faculty_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        [$conn] = LegacyDashboardBootstrap::boot();

        $content_id       = (int)$request->input('content_id', 0);
        $action           = trim($request->input('action', 'approve'));
        $feedback         = trim($request->input('feedback', ''));
        $modified_content = trim($request->input('modified_content', ''));

        if ($content_id <= 0) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Invalid content_id.']);
        }

        // Ensure required columns exist
        foreach ([
            'reviewed_at'              => "ALTER TABLE ai_generated_content ADD COLUMN reviewed_at DATETIME DEFAULT NULL",
            'faculty_feedback'         => "ALTER TABLE ai_generated_content ADD COLUMN faculty_feedback TEXT DEFAULT NULL",
            'faculty_modified_content' => "ALTER TABLE ai_generated_content ADD COLUMN faculty_modified_content LONGTEXT DEFAULT NULL",
        ] as $col => $sql) {
            $chk = $conn->query("SHOW COLUMNS FROM ai_generated_content LIKE '$col'");
            if ($chk && $chk->num_rows === 0) {
                $conn->query($sql);
            }
        }

        if ($action === 'approve') {
            $stmt = $conn->prepare("UPDATE ai_generated_content SET status = 'approved', faculty_feedback = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $feedback, $content_id);
        } elseif ($action === 'modify') {
            $stmt = $conn->prepare("UPDATE ai_generated_content SET status = 'approved', faculty_modified_content = ?, faculty_feedback = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param("ssi", $modified_content, $feedback, $content_id);
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE ai_generated_content SET status = 'rejected', faculty_feedback = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->bind_param("si", $feedback, $content_id);
        } else {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Unknown action.']);
        }

        if (!$stmt) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'DB error: ' . $conn->error]);
        }

        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            return response()->json(['success' => true, 'message' => "Reviewer {$action}d successfully."]);
        }

        $err = $stmt->error;
        $stmt->close();
        $conn->close();
        return response()->json(['success' => false, 'message' => 'Update failed: ' . $err]);
    }
}
