<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetRemedialQuizController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Require faculty or student session
        if (! isset($_SESSION['faculty_id']) && ! isset($_SESSION['user_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $remedial_id = $request->integer('remedial_id', 0);
        if ($remedial_id <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid remedial_id.']);
        }

        [$conn] = LegacyDashboardBootstrap::boot();

        $q = $conn->prepare("SELECT * FROM remedial_assessments WHERE id = ?");
        $q->bind_param('i', $remedial_id);
        $q->execute();
        $remedial = $q->get_result()->fetch_assoc();
        $q->close();

        if (! $remedial) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Remedial quiz not found.']);
        }

        $questions = json_decode($remedial['questions'], true);
        if (! $questions) {
            $questions = [];
        }

        // Strip correct_answer before sending to client
        $sanitized = [];
        foreach ($questions as $qitem) {
            $sanitized[] = [
                'question_text'   => $qitem['question_text'] ?? ($qitem['text'] ?? ''),
                'question_type'   => $qitem['question_type'] ?? 'multiple_choice',
                'options'         => $qitem['options']        ?? [],
                'cognitive_level' => $qitem['cognitive_level'] ?? '',
                'points'          => isset($qitem['points']) ? (int) $qitem['points'] : 1,
            ];
        }

        $conn->close();

        return response()->json([
            'success'         => true,
            'title'           => $remedial['title'],
            'description'     => $remedial['description'],
            'time_limit'      => (int) $remedial['time_limit'],
            'cognitive_focus' => $remedial['cognitive_focus'],
            'questions'       => $sanitized,
        ]);
    }
}
