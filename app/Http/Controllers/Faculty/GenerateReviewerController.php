<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GenerateReviewerController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (!isset($_SESSION['faculty_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        [$conn] = LegacyDashboardBootstrap::boot();

        $faculty_id  = (int)$_SESSION['faculty_id'];
        $student_id  = (int)$request->input('student_id', 0);
        $schedule_id = (int)$request->input('schedule_id', 0);
        $lots_score  = (float)$request->input('lots_score', 0);
        $hots_score  = (float)$request->input('hots_score', 0);
        $subject     = trim($request->input('subject', 'the subject'));
        $topic       = trim($request->input('topic', ''));

        if ($student_id <= 0 || $schedule_id <= 0) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Missing student_id or schedule_id.']);
        }

        $fq = $conn->prepare("SELECT id FROM users WHERE user_id = ? AND account_type = 2");
        $fq->bind_param("i", $faculty_id);
        $fq->execute();
        $fac_data      = $fq->get_result()->fetch_assoc();
        $fq->close();
        $faculty_db_id = $fac_data ? (int)$fac_data['id'] : 0;

        // Ensure extra columns exist
        $extra_cols = [
            'student_id'               => "ALTER TABLE ai_generated_content ADD COLUMN student_id INT(11) DEFAULT NULL",
            'lots_score'               => "ALTER TABLE ai_generated_content ADD COLUMN lots_score DECIMAL(5,2) DEFAULT NULL",
            'hots_score'               => "ALTER TABLE ai_generated_content ADD COLUMN hots_score DECIMAL(5,2) DEFAULT NULL",
            'weakness_focus'           => "ALTER TABLE ai_generated_content ADD COLUMN weakness_focus ENUM('LOTS','HOTS','BOTH') DEFAULT 'BOTH'",
            'faculty_feedback'         => "ALTER TABLE ai_generated_content ADD COLUMN faculty_feedback TEXT DEFAULT NULL",
            'faculty_modified_content' => "ALTER TABLE ai_generated_content ADD COLUMN faculty_modified_content LONGTEXT DEFAULT NULL",
            'reviewed_at'              => "ALTER TABLE ai_generated_content ADD COLUMN reviewed_at DATETIME DEFAULT NULL",
            'reviewer_title'           => "ALTER TABLE ai_generated_content ADD COLUMN reviewer_title VARCHAR(255) DEFAULT NULL",
        ];
        foreach ($extra_cols as $col => $sql) {
            $chk = $conn->query("SHOW COLUMNS FROM ai_generated_content LIKE '$col'");
            if ($chk && $chk->num_rows === 0) {
                $conn->query($sql);
            }
        }

        // Determine weakness focus
        if ($lots_score < 50 && $hots_score < 50) {
            $weakness_focus = 'BOTH';
            $weakness_label = 'both basic recall (LOTS) and application (HOTS)';
        } elseif ($lots_score < 60) {
            $weakness_focus = 'LOTS';
            $weakness_label = 'basic definitions, recall, and understanding';
        } elseif ($hots_score < 60) {
            $weakness_focus = 'HOTS';
            $weakness_label = 'application, analysis, and critical thinking';
        } else {
            $weakness_focus = 'BOTH';
            $weakness_label = 'general comprehension';
        }

        // Allow manual override
        $override = trim($request->input('weakness_override', ''));
        if (in_array($override, ['LOTS', 'HOTS', 'BOTH'], true)) {
            $weakness_focus = $override;
            $weakness_label = match ($override) {
                'LOTS' => 'basic definitions, recall, and understanding',
                'HOTS' => 'application, analysis, and critical thinking',
                default => 'both basic recall (LOTS) and application (HOTS)',
            };
        }

        $topic_context  = !empty($topic) ? " specifically about \"$topic\"" : '';
        $reviewer_title = "AI Remedial Reviewer: $subject" . (!empty($topic) ? " - $topic" : '') . " ($weakness_focus Focus)";

        $system_prompt = "You are an expert educator creating targeted remedial reviewers for high school students (Senior High School, Philippines DepEd MATATAG curriculum). Your reviewers must be clear, concise, and pedagogically effective. Use numbered lists, bullet points, and bold key terms for readability. Write in a friendly, encouraging tone appropriate for SHS students. Always end with 2-3 practice questions to reinforce learning.";

        $user_prompt = "Create a focused remedial reviewer for a student in {$subject}{$topic_context}.\n\n";
        $user_prompt .= "Student Profile:\n";
        $user_prompt .= "- LOTS Score: " . number_format($lots_score, 1) . "%\n";
        $user_prompt .= "- HOTS Score: " . number_format($hots_score, 1) . "%\n";
        $user_prompt .= "- Weakness Area: $weakness_label\n\n";
        $user_prompt .= "Instructions:\n";

        if ($weakness_focus === 'LOTS') {
            $user_prompt .= "- Student struggles with BASIC RECALL and UNDERSTANDING.\n";
            $user_prompt .= "- Create a reviewer with: simple definitions, key terms, basic facts, step-by-step explanations.\n";
            $user_prompt .= "- End with 2 recall-based practice questions.";
        } elseif ($weakness_focus === 'HOTS') {
            $user_prompt .= "- Student KNOWS basics but CANNOT APPLY or ANALYZE.\n";
            $user_prompt .= "- Create reviewer with: real-world scenarios, how-and-why questions, case studies.\n";
            $user_prompt .= "- End with 2 application/analysis practice questions.";
        } else {
            $user_prompt .= "- Student needs review on BOTH basic recall AND application.\n";
            $user_prompt .= "- Balanced reviewer: key definitions, then show how to apply them.\n";
            $user_prompt .= "- End with 1 recall and 1 application question.";
        }

        $user_prompt .= "\n\nFormat as a clear, 1-2 page study guide. Use markdown formatting (##, **, *, numbered lists).";

        $ai_result = AiHelper::call(
            [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user',   'content' => $user_prompt],
            ],
            ['model' => 'deepseek/deepseek-r1', 'max_tokens' => 1500, 'temperature' => 0.7]
        );

        if (!$ai_result['success']) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'AI Error: ' . $ai_result['error']]);
        }

        $reviewer_content = $ai_result['content'];
        $content_payload  = json_encode([
            'reviewer'      => $reviewer_content,
            'lots_score'    => $lots_score,
            'hots_score'    => $hots_score,
            'weakness_focus'=> $weakness_focus,
            'subject'       => $subject,
            'topic'         => $topic,
        ]);

        $insert = $conn->prepare("
            INSERT INTO ai_generated_content
                (id, faculty_id, student_id, schedule_id, content_type, source_text, generated_content, status, lots_score, hots_score, weakness_focus, reviewer_title)
            SELECT COALESCE(MAX(id), 0) + 1, ?, ?, ?, 'reviewer', ?, ?, 'pending', ?, ?, ?, ?
            FROM ai_generated_content
        ");

        if (!$insert) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'DB prepare error: ' . $conn->error]);
        }

        $insert->bind_param(
            "iiissddsss",
            $faculty_db_id,
            $student_id,
            $schedule_id,
            $user_prompt,
            $content_payload,
            $lots_score,
            $hots_score,
            $weakness_focus,
            $reviewer_title
        );
        $insert->execute();
        $new_id = $conn->insert_id;
        $insert->close();

        $conn->close();

        return response()->json([
            'success'    => true,
            'content_id' => $new_id,
            'reviewer'   => $reviewer_content,
            'focus'      => $weakness_focus,
            'title'      => $reviewer_title,
            'message'    => 'Reviewer generated successfully.',
        ]);
    }
}
