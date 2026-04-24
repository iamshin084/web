<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ───────────────────────────────────────────────────────────────────────────
 *  GenerateGroupReviewerController
 *
 *  Generates ONE AI remedial reviewer for a GROUP of students who share the
 *  same weakness profile (DepEd tier + cognitive focus).
 *
 *  The reviewer is grounded in teacher-supplied lesson content, which can be:
 *    • Text pasted directly into the modal
 *    • A file from the teacher's "My Files" repository  (files.id supplied)
 *    • An uploaded file                                  (handled client-side
 *                                                         before this call)
 *
 *  After generation the reviewer is saved once to ai_generated_content and
 *  a row is inserted in group_reviewer_recipients for every student_id,
 *  making it visible in each student's remedial portal on the mobile app.
 *
 *  Route: POST /ajax/generate-group-reviewer
 *         → Route::post('/ajax/generate-group-reviewer',
 *                       [GenerateGroupReviewerController::class, 'handle'])
 *               ->name('faculty.generate-group-reviewer');
 * ───────────────────────────────────────────────────────────────────────────
 */
class GenerateGroupReviewerController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // ── Auth ─────────────────────────────────────────────────────────────
        if (!isset($_SESSION['faculty_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        [$conn] = LegacyDashboardBootstrap::boot();
        $faculty_id = (int) $_SESSION['faculty_id'];

        // ── Resolve faculty DB record ─────────────────────────────────────────
        $fq = $conn->prepare("SELECT id FROM users WHERE user_id = ? AND account_type = 2");
        $fq->bind_param("i", $faculty_id);
        $fq->execute();
        $fac = $fq->get_result()->fetch_assoc();
        $fq->close();
        $faculty_db_id = $fac ? (int) $fac['id'] : 0;

        // ── Input ─────────────────────────────────────────────────────────────
        $schedule_id    = (int)   $request->input('schedule_id', 0);
        $student_ids    =         $request->input('student_ids', []);   // array of students.id
        $group_tier     = trim(   $request->input('group_tier',  'Developing'));
        $group_focus    = trim(   $request->input('group_focus', 'BOTH'));
        $subject        = trim(   $request->input('subject',     'the subject'));
        $topic          = trim(   $request->input('topic',       ''));
        $lesson_source  = trim(   $request->input('lesson_source', 'paste')); // paste|myfiles|upload
        $lesson_content = trim(   $request->input('lesson_content', ''));
        $lesson_file_id = (int)   $request->input('lesson_file_id', 0);

        // Average scores for the group (sent by client from its proficiency data)
        $avg_lots = (float) $request->input('avg_lots', 0);
        $avg_hots = (float) $request->input('avg_hots', 0);

        // Validate
        if ($schedule_id <= 0) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Missing schedule_id.']);
        }
        if (empty($student_ids) || !is_array($student_ids)) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'No students in group.']);
        }

        // Sanitise student_ids to integers
        $student_ids = array_values(array_filter(array_map('intval', $student_ids)));
        if (empty($student_ids)) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'No valid student IDs.']);
        }

        // ── Resolve lesson content ────────────────────────────────────────────
        if ($lesson_source === 'myfiles' && $lesson_file_id > 0) {
            // Read file text from the database record (files table stores file_path)
            $fstmt = $conn->prepare("SELECT file_name, file_path FROM files WHERE id = ? LIMIT 1");
            $fstmt->bind_param("i", $lesson_file_id);
            $fstmt->execute();
            $file_row = $fstmt->get_result()->fetch_assoc();
            $fstmt->close();

            if ($file_row) {
                $full_path = public_path($file_row['file_path']);
                if (file_exists($full_path)) {
                    $ext = strtolower(pathinfo($file_row['file_name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['txt', 'md', 'html', 'htm'])) {
                        $lesson_content = file_get_contents($full_path);
                    } elseif ($ext === 'pdf') {
                        // Basic PDF text extraction (no library required for simple PDFs)
                        $raw = file_get_contents($full_path);
                        // Grab plain text chunks from PDF
                        preg_match_all('/\(([^\)]{10,})\)/', $raw, $m);
                        $lesson_content = implode(' ', $m[1] ?? []);
                    } else {
                        $lesson_content = '[File: ' . $file_row['file_name'] . ' — content not extractable as text]';
                    }
                }
                // Cap at 8,000 chars to fit in prompt safely
                $lesson_content = mb_substr($lesson_content, 0, 8000);
            }
        }

        // ── Ensure schema columns exist (runtime ALTER TABLE guard) ──────────
        $new_cols = [
            'is_group_reviewer'  => "ALTER TABLE ai_generated_content ADD COLUMN is_group_reviewer TINYINT(1) NOT NULL DEFAULT 0",
            'group_tier'         => "ALTER TABLE ai_generated_content ADD COLUMN group_tier VARCHAR(60) DEFAULT NULL",
            'group_focus'        => "ALTER TABLE ai_generated_content ADD COLUMN group_focus ENUM('LOTS','HOTS','BOTH') DEFAULT 'BOTH'",
            'group_student_ids'  => "ALTER TABLE ai_generated_content ADD COLUMN group_student_ids TEXT DEFAULT NULL",
            'lesson_content'     => "ALTER TABLE ai_generated_content ADD COLUMN lesson_content LONGTEXT DEFAULT NULL",
            'lesson_source'      => "ALTER TABLE ai_generated_content ADD COLUMN lesson_source VARCHAR(50) DEFAULT NULL",
            'lesson_file_id'     => "ALTER TABLE ai_generated_content ADD COLUMN lesson_file_id INT(11) DEFAULT NULL",
            'student_id'         => "ALTER TABLE ai_generated_content ADD COLUMN student_id INT(11) DEFAULT NULL",
            'lots_score'         => "ALTER TABLE ai_generated_content ADD COLUMN lots_score DECIMAL(5,2) DEFAULT NULL",
            'hots_score'         => "ALTER TABLE ai_generated_content ADD COLUMN hots_score DECIMAL(5,2) DEFAULT NULL",
            'weakness_focus'     => "ALTER TABLE ai_generated_content ADD COLUMN weakness_focus ENUM('LOTS','HOTS','BOTH') DEFAULT 'BOTH'",
            'reviewer_title'     => "ALTER TABLE ai_generated_content ADD COLUMN reviewer_title VARCHAR(255) DEFAULT NULL",
        ];
        foreach ($new_cols as $col => $sql) {
            $chk = $conn->query("SHOW COLUMNS FROM ai_generated_content LIKE '$col'");
            if ($chk && $chk->num_rows === 0) {
                $conn->query($sql);
            }
        }

        // Ensure recipients junction table exists
        $conn->query("
            CREATE TABLE IF NOT EXISTS `group_reviewer_recipients` (
                `id`          INT(11)    NOT NULL AUTO_INCREMENT,
                `reviewer_id` INT(11)    NOT NULL,
                `student_id`  INT(11)    NOT NULL,
                `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
                `read_at`     DATETIME   DEFAULT NULL,
                `created_at`  DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_reviewer_student` (`reviewer_id`, `student_id`),
                KEY `idx_reviewer_id` (`reviewer_id`),
                KEY `idx_student_id`  (`student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Build AI prompt ───────────────────────────────────────────────────
        $student_count  = count($student_ids);
        $topic_ctx      = !empty($topic) ? " on the topic of \"$topic\"" : '';
        $reviewer_title = "Group AI Reviewer: $subject" . (!empty($topic) ? " — $topic" : '')
                        . " | {$group_tier} / {$group_focus}";

        // Weakness description
        $weakness_desc = match ($group_focus) {
            'LOTS' => 'basic recall, definitions, and foundational understanding (Remembering, Understanding, Applying)',
            'HOTS' => 'application, analysis, critical thinking, and evaluation (Analyzing, Evaluating, Creating)',
            default => 'both foundational recall (LOTS) and higher-order application/analysis (HOTS)',
        };

        // Tier-specific instruction tone
        $tier_instruction = match (true) {
            str_contains($group_tier, 'Beginning')   => "Use very simple language. Break every concept into the smallest possible steps. Assume students have significant foundational gaps. Provide extensive worked examples.",
            str_contains($group_tier, 'Developing')  => "Use clear, accessible language. Include step-by-step explanations with examples. Bridge from what they know to what they need.",
            str_contains($group_tier, 'Approaching') => "Students are near proficiency. Focus on closing the final gap with targeted practice and clarifying common misconceptions.",
            default                                   => "Students are proficient. Provide enrichment and challenge tasks at the Creating and Evaluating levels of Bloom's Taxonomy.",
        };

        // Lesson grounding section
        $lesson_section = '';
        if (!empty($lesson_content)) {
            $lesson_section = "\n\n## Teacher-Provided Lesson Content (Ground your reviewer in this material)\n\n"
                . "---\n"
                . mb_substr($lesson_content, 0, 7500)
                . "\n---\n"
                . "Use the concepts, terms, and examples from this content as the primary basis for your reviewer.\n";
        } else {
            $lesson_section = "\n\n(No specific lesson content provided — generate based on standard DepEd K-12 MATATAG curriculum for $subject$topic_ctx.)\n";
        }

        $system_prompt = "You are an expert Filipino educator creating group remedial reviewers aligned to the DepEd K-12 MATATAG curriculum and the Philippine Senior High School framework. "
            . "Your reviewers must be clear, well-structured, and pedagogically sound. "
            . "Use numbered lists, bullet points, and **bold key terms** for readability. "
            . "Write in a warm, encouraging tone appropriate for SHS students. "
            . "Strictly follow Bloom's Taxonomy to separate LOTS (Remembering, Understanding, Applying) from HOTS (Analyzing, Evaluating, Creating) questions. "
            . "Format responses in markdown (##, **, *, numbered lists).";

        $user_prompt = "Create a GROUP remedial reviewer for {$student_count} Senior High School student(s) in **{$subject}**{$topic_ctx}.\n\n";
        $user_prompt .= "## Group Profile\n";
        $user_prompt .= "- **DepEd Tier:** {$group_tier}\n";
        $user_prompt .= "- **Group Size:** {$student_count} student(s)\n";
        $user_prompt .= "- **Cognitive Focus:** {$group_focus}\n";
        $user_prompt .= "- **Average LOTS Score:** " . number_format($avg_lots, 1) . "%\n";
        $user_prompt .= "- **Average HOTS Score:** " . number_format($avg_hots, 1) . "%\n";
        $user_prompt .= "- **Primary Weakness:** {$weakness_desc}\n\n";
        $user_prompt .= $lesson_section;
        $user_prompt .= "\n## Reviewer Requirements\n";
        $user_prompt .= "- **Tone:** {$tier_instruction}\n";
        $user_prompt .= "- **Structure:**\n";
        $user_prompt .= "  1. **Learning Objectives** — 3–5 bullet points stating what students should know/do after reviewing\n";
        $user_prompt .= "  2. **Key Concepts** — clear explanations of core terms and ideas from the lesson material\n";
        $user_prompt .= "  3. **Worked Examples** — 2–3 step-by-step solved examples (essential for Beginning/Developing tiers)\n";
        $user_prompt .= "  4. **Common Mistakes to Avoid** — 2–3 misconceptions specific to this topic\n";
        $user_prompt .= "  5. **LOTS Practice Questions** — 3 questions testing Remembering, Understanding, Applying (include answer key)\n";
        $user_prompt .= "  6. **HOTS Practice Questions** — 3 questions testing Analyzing, Evaluating, Creating (include sample answers)\n";
        $user_prompt .= "  7. **Study Tips** — 2–3 practical strategies for {$group_tier}-tier students\n\n";
        $user_prompt .= "Keep the total length to approximately 600–900 words. Write so that a student can study independently without needing additional materials.";

        // ── Call AI ───────────────────────────────────────────────────────────
        $ai_result = AiHelper::call(
            [
                ['role' => 'system', 'content' => $system_prompt],
                ['role' => 'user',   'content' => $user_prompt],
            ],
            ['model' => 'deepseek/deepseek-r1', 'max_tokens' => 2000, 'temperature' => 0.65]
        );

        if (!$ai_result['success']) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'AI Error: ' . $ai_result['error']]);
        }

        $reviewer_content = $ai_result['content'];
        $student_ids_json = json_encode($student_ids);

        $content_payload = json_encode([
            'reviewer'       => $reviewer_content,
            'group_tier'     => $group_tier,
            'group_focus'    => $group_focus,
            'avg_lots'       => $avg_lots,
            'avg_hots'       => $avg_hots,
            'subject'        => $subject,
            'topic'          => $topic,
            'student_count'  => $student_count,
            'lesson_source'  => $lesson_source,
        ]);

        // ── Save to ai_generated_content ──────────────────────────────────────
        $insert = $conn->prepare("
            INSERT INTO ai_generated_content
                (id, faculty_id, schedule_id, content_type, source_text, generated_content,
                 status, lots_score, hots_score, weakness_focus, reviewer_title,
                 is_group_reviewer, group_tier, group_focus, group_student_ids,
                 lesson_content, lesson_source, lesson_file_id)
            SELECT COALESCE(MAX(id), 0) + 1, ?, ?, 'group_reviewer', ?, ?, 'approved',
                   ?, ?, ?, ?,
                   1, ?, ?, ?,
                   ?, ?, ?
            FROM ai_generated_content
        ");

        if (!$insert) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'DB prepare error: ' . $conn->error]);
        }

        $lesson_for_db       = mb_substr($lesson_content, 0, 65535); // TEXT column limit
        $lesson_file_id_bind = $lesson_file_id > 0 ? $lesson_file_id : null;

        $insert->bind_param(
            "iisssddssssssi",
            $faculty_db_id,
            $schedule_id,
            $user_prompt,
            $content_payload,
            $avg_lots,
            $avg_hots,
            $group_focus,
            $reviewer_title,
            $group_tier,
            $group_focus,
            $student_ids_json,
            $lesson_for_db,
            $lesson_source,
            $lesson_file_id_bind
        );

        if (!$insert->execute()) {
            $err = $conn->error;
            $insert->close();
            $conn->close();
            return response()->json(['success' => false, 'message' => 'DB insert error: ' . $err]);
        }

        $reviewer_id = $conn->insert_id;
        $insert->close();

        // ── Distribute to all students in group ──────────────────────────────
        $rec_stmt = $conn->prepare("
            INSERT IGNORE INTO group_reviewer_recipients (reviewer_id, student_id)
            VALUES (?, ?)
        ");

        $distributed = 0;
        foreach ($student_ids as $sid) {
            $rec_stmt->bind_param("ii", $reviewer_id, $sid);
            if ($rec_stmt->execute()) {
                $distributed++;
            }
        }
        $rec_stmt->close();

        $conn->close();

        return response()->json([
            'success'          => true,
            'reviewer_id'      => $reviewer_id,
            'reviewer'         => $reviewer_content,
            'focus'            => $group_focus,
            'tier'             => $group_tier,
            'title'            => $reviewer_title,
            'students_reached' => $distributed,
            'message'          => "Group reviewer generated and distributed to {$distributed} student(s).",
        ]);
    }
}