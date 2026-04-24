<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiQuizController extends Controller
{
    public function show(Request $request)
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/ai_quiz_runtime.php');
        $data = learnova_ai_quiz_run($request, $conn);
        $conn->close();
        return view('faculty.ai-quiz-generator', $data);
    }

    public function generateQuiz(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/ai_quiz_runtime.php');
        $pageData = learnova_ai_quiz_run($request, $conn);

        $user_db_id        = $pageData['user_db_id'];
        $selected_class_id = (int) $request->input('class_id', $pageData['selected_class_id']);
        $source_type       = (string) $request->input('source_type', 'lesson');
        $source_id         = (int) $request->input('source_id', 0);
        $num_questions     = max(1, min(20, (int) $request->input('num_questions', 5)));
        $question_types    = $request->input('question_types', ['multiple_choice', 'true_false']);
        $difficulty        = (string) $request->input('difficulty', 'medium');

        if (!is_array($question_types) || empty($question_types)) {
            $question_types = ['multiple_choice', 'true_false'];
        }

        // Get source content
        $source_text = '';
        if ($source_type === 'lesson' && $source_id > 0) {
            $lq = $conn->prepare("SELECT title, content, description FROM lessons WHERE id = ?");
            $lq->bind_param('i', $source_id);
            $lq->execute();
            $lesson = $lq->get_result()->fetch_assoc();
            $lq->close();
            if ($lesson) {
                $source_text = $lesson['title'] . "\n" . $lesson['content'] . "\n" . $lesson['description'];
            }
        } elseif ($source_type === 'custom') {
            $source_text = (string) $request->input('custom_text', '');
        }

        if (empty(trim($source_text))) {
            $conn->close();
            return response()->json(['error' => 'No content available to generate quiz from.']);
        }

        $questions = $this->generateQuestions($source_text, $num_questions, $question_types, $difficulty);

        // Log to DB (non-critical)
        try {
            $sched_val = $selected_class_id > 0 ? $selected_class_id : null;
            $sq = $conn->prepare("
                INSERT INTO ai_generated_content (id, faculty_id, schedule_id, content_type, source_text, generated_content, status)
                SELECT COALESCE(MAX(id), 0) + 1, ?, ?, 'quiz', ?, ?, 'pending'
                FROM ai_generated_content
            ");
            if ($sq) {
                $gen_json = json_encode($questions);
                $sq->bind_param('iiss', $user_db_id, $sched_val, $source_text, $gen_json);
                $sq->execute();
                $sq->close();
            }
        } catch (\Exception $e) {
            \Log::warning('AI Quiz: save failed — ' . $e->getMessage());
        }

        $conn->close();
        return response()->json([
            'success'  => true,
            'questions'=> $questions,
            'message'  => 'Quiz generated successfully! You can now review and add to test bank.',
        ]);
    }

    public function saveToTestBank(Request $request): JsonResponse
    {
        try {
            [$conn] = LegacyDashboardBootstrap::boot();
            require_once app_path('Support/ai_quiz_runtime.php');
            $pageData = learnova_ai_quiz_run($request, $conn);

            $user_db_id = $pageData['user_db_id'];
            $questions  = json_decode((string) $request->input('questions', '[]'), true);

            if (!is_array($questions) || empty($questions)) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'No questions to save.']);
            }

            // Get faculty program_id — required by test_bank table (same shape as faculty_content_runtime)
            $program_id = 0;
            $uq = $conn->prepare('SELECT id, program_id FROM users WHERE user_id = ? AND account_type = 2 LIMIT 1');
            if ($uq) {
                $faculty_session_id = (int) ($_SESSION['faculty_id'] ?? 0);
                $uq->bind_param('i', $faculty_session_id);
                $uq->execute();
                $urow = $uq->get_result()->fetch_assoc();
                $uq->close();
                $program_id = (int) ($urow['program_id'] ?? 0);
            }

            // Get subject from selected class (optional, falls back to empty)
            $subject    = (string) $request->input('subject', '');
            $class_id   = (int) $request->input('class_id', 0);
            if (empty($subject) && $class_id > 0) {
                $sq = $conn->prepare("SELECT course_name FROM schedules WHERE id = ? LIMIT 1");
                if ($sq) {
                    $sq->bind_param("i", $class_id);
                    $sq->execute();
                    $srow = $sq->get_result()->fetch_assoc();
                    $sq->close();
                    $subject = (string) ($srow['course_name'] ?? '');
                }
            }

            $saved = 0;
            $errors = [];

            foreach ($questions as $idx => $q) {
                $question_text  = (string) ($q['text'] ?? '');
                $question_type  = (string) ($q['type'] ?? 'multiple_choice');
                $correct_answer = (string) ($q['correct_answer'] ?? '');
                $difficulty     = (string) ($q['difficulty'] ?? 'medium');
                $topic          = (string) ($q['topic'] ?? '');
                $points         = (int)   ($q['points'] ?? 1);
                $opts = (! empty($q['options']) && is_array($q['options']))
                    ? json_encode($q['options'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : null;

                // Map difficulty to cognitive_level
                $cognitive_level = ($difficulty === 'hard') ? 'HOTS' : 'LOTS';

                // Validate question_type against ENUM
                $allowed_types = ['multiple_choice', 'true_false', 'essay', 'short_answer'];
                if (!in_array($question_type, $allowed_types, true)) {
                    $question_type = 'short_answer';
                }

                // Validate difficulty against ENUM
                $allowed_diff = ['easy', 'medium', 'hard'];
                if (!in_array($difficulty, $allowed_diff, true)) {
                    $difficulty = 'medium';
                }

                if (empty($question_text)) {
                    continue;
                }

                $skill_category = '';
                $explanation    = '';

                // Column `options` has CHECK (json_valid(options)) — empty string '' fails; use valid JSON or NULL.
                if ($opts !== null && $opts !== '') {
                    $opts_sql = $opts;
                } elseif ($question_type === 'multiple_choice') {
                    $opts_sql = '[]';
                } else {
                    // JSON null literal — valid for CHECK (json_valid(options)); avoids '' which fails the check
                    $opts_sql = 'null';
                }

                // Must match INSERT in faculty_content_runtime.php (skill_category, explanation)
                $iq = $conn->prepare(
                    'INSERT INTO test_bank (faculty_id, program_id, subject, topic, difficulty, cognitive_level, skill_category, question_type, question_text, options, correct_answer, explanation, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                if (!$iq) {
                    $errors[] = 'Prepare failed: '.$conn->error;
                    continue;
                }

                $iq->bind_param(
                    'iissssssssssi',
                    $user_db_id,
                    $program_id,
                    $subject,
                    $topic,
                    $difficulty,
                    $cognitive_level,
                    $skill_category,
                    $question_type,
                    $question_text,
                    $opts_sql,
                    $correct_answer,
                    $explanation,
                    $points
                );

                if ($iq->execute()) {
                    $saved++;
                } else {
                    $errors[] = "Row {$idx}: " . $iq->error;
                }
                $iq->close();
            }

            $conn->close();

            if ($saved === 0) {
                return response()->json([
                    'success' => false,
                    'message' => ! empty($errors)
                        ? 'Save failed: '.implode('; ', $errors)
                        : 'No questions could be saved. Check that question text is not empty.',
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => "{$saved} question(s) saved to test bank.".(! empty($errors) ? ' ('.count($errors).' failed)' : ''),
            ]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    private function generateQuestions(string $content, int $num, array $types, string $difficulty): array
    {
        $types_str = implode(', ', $types);
        $diff_desc = [
            'easy'   => 'LOTS (Lower Order Thinking Skills) - Remembering and Understanding',
            'medium' => 'Mix of LOTS (Remembering, Understanding, Applying) and HOTS (Analyzing)',
            'hard'   => 'HOTS (Higher Order Thinking Skills) - Analyzing, Evaluating, Creating',
        ];
        $diff_guidance = $diff_desc[$difficulty] ?? $diff_desc['medium'];

        $prompt = "You are an expert educational assessment designer. Generate exactly {$num} quiz questions based on the following lesson content.\n\n"
            . "RULES:\n"
            . "- Question types to include: {$types_str}\n"
            . "- Difficulty level: {$difficulty} ({$diff_guidance})\n"
            . "- Questions must directly relate to the provided content\n"
            . "- For multiple_choice: provide exactly 4 options with one correct answer\n"
            . "- For true_false: the correct_answer must be exactly \"True\" or \"False\"\n"
            . "- For short_answer: provide a concise model answer\n"
            . "- Each question should test a different concept from the content\n"
            . "- Include a relevant topic label for each question\n\n"
            . "Return ONLY a JSON array (no markdown, no code fences) with this structure:\n"
            . "[\n  {\n    \"text\": \"question text\",\n    \"type\": \"multiple_choice\",\n    \"difficulty\": \"{$difficulty}\",\n"
            . "    \"options\": [\"A\", \"B\", \"C\", \"D\"],\n    \"correct_answer\": \"correct answer text\",\n"
            . "    \"points\": 1,\n    \"topic\": \"relevant topic label\"\n  }\n]\n\n"
            . "LESSON CONTENT:\n" . substr($content, 0, 4000);

        $messages = [
            ['role' => 'system', 'content' => 'You are a precise quiz generation tool for educational assessments. Always respond with valid JSON arrays only. No markdown formatting, no code fences, no explanations outside the JSON array.'],
            ['role' => 'user',   'content' => $prompt],
        ];

        $response = AiHelper::call($messages, [
            'model'       => 'deepseek/deepseek-chat',
            'max_tokens'  => 2048,
            'temperature' => 0.5,
        ]);

        if ($response['success']) {
            $text = preg_replace('/^```(?:json)?\s*/m', '', (string) $response['content']);
            $text = preg_replace('/\s*```$/m', '', $text);
            $text = trim($text);
            $parsed = json_decode($text, true);
            if ($parsed && is_array($parsed) && count($parsed) > 0) {
                foreach ($parsed as &$q) {
                    $q['text']           = $q['text'] ?? 'Question text missing';
                    $q['type']           = $q['type'] ?? 'multiple_choice';
                    $q['difficulty']     = $q['difficulty'] ?? $difficulty;
                    $q['correct_answer'] = $q['correct_answer'] ?? '';
                    $q['points']         = $q['points'] ?? 1;
                    $q['topic']          = $q['topic'] ?? '';
                    if ($q['type'] === 'multiple_choice' && empty($q['options'])) {
                        $q['options'] = ['Option A', 'Option B', 'Option C', 'Option D'];
                    }
                }
                return $parsed;
            }
        }

        return $this->fallbackQuestions($content, $num, $types, $difficulty);
    }

    private function fallbackQuestions(string $content, int $num, array $types, string $difficulty): array
    {
        $sentences = preg_split('/[.!?]+/', $content);
        $sentences = array_values(array_filter(array_map('trim', $sentences), fn($s) => strlen($s) > 20));
        $questions = [];
        for ($i = 0; $i < $num; $i++) {
            $type     = $types[array_rand($types)];
            $sentence = $sentences[$i] ?? 'the content provided';
            $short    = mb_strimwidth($sentence, 0, 80, '...');
            $questions[] = [
                'text'           => "[AI Unavailable] Review: \"{$short}\" — What is its significance?",
                'type'           => $type,
                'difficulty'     => $difficulty,
                'options'        => $type === 'multiple_choice' ? ['Option A', 'Option B', 'Option C', 'Option D'] : null,
                'correct_answer' => $type === 'true_false' ? 'True' : 'Please review manually',
                'points'         => $difficulty === 'hard' ? 3 : ($difficulty === 'medium' ? 2 : 1),
                'topic'          => 'AI generation unavailable - please retry',
            ];
        }
        return $questions;
    }
}
