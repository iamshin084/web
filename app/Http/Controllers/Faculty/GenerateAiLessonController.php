<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\AiHelper;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GenerateAiLessonController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        try {
            if (!isset($_SESSION['faculty_id'])) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
            }

            if (!$request->isMethod('post')) {
                return response()->json(['success' => false, 'message' => 'Invalid method.'], 405);
            }

            $facultyLoginId = (int) $_SESSION['faculty_id'];
            $scheduleId = (int) $request->input('schedule_id', 0);
            $lessonTitle = trim((string) $request->input('lesson_title', ''));
            $skillGaps = trim((string) $request->input('skill_gaps', ''));
            $cognitiveFocus = (string) $request->input('cognitive_focus', 'BOTH');
            if (!in_array($cognitiveFocus, ['LOTS', 'HOTS', 'BOTH'], true)) {
                $cognitiveFocus = 'BOTH';
            }

            $fu = $conn->prepare('SELECT id FROM users WHERE user_id = ? AND account_type = 2');
            $fu->bind_param('i', $facultyLoginId);
            $fu->execute();
            $frow = $fu->get_result()->fetch_assoc();
            $fu->close();
            $facultyDbId = $frow ? (int) $frow['id'] : 0;
            if ($facultyDbId <= 0) {
                return response()->json(['success' => false, 'message' => 'Faculty account not found.']);
            }

            if ($scheduleId <= 0) {
                return response()->json(['success' => false, 'message' => 'Select a class first.']);
            }

            $allowed = false;
            $fs = $conn->prepare("
                SELECT 1 FROM faculty_schedules fs
                INNER JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
                WHERE fs.faculty_id = ? AND fs.status = 'active' AND fa.status = 'active' AND fs.schedule_id = ?
                LIMIT 1
            ");
            if ($fs) {
                $fs->bind_param('ii', $facultyLoginId, $scheduleId);
                $fs->execute();
                if ($fs->get_result()->num_rows > 0) {
                    $allowed = true;
                }
                $fs->close();
            }

            if (!$allowed) {
                $sc = $conn->prepare('SELECT id FROM schedules WHERE id = ? AND faculty_id = ? LIMIT 1');
                if ($sc) {
                    $sc->bind_param('ii', $scheduleId, $facultyDbId);
                    $sc->execute();
                    if ($sc->get_result()->num_rows > 0) {
                        $allowed = true;
                    }
                    $sc->close();
                }
            }

            if (!$allowed) {
                return response()->json(['success' => false, 'message' => 'Invalid class or access denied.']);
            }

            $ci = $conn->prepare('SELECT course_code, course_name, section FROM schedules WHERE id = ? LIMIT 1');
            $courseLabel = 'this subject';
            if ($ci) {
                $ci->bind_param('i', $scheduleId);
                $ci->execute();
                $crow = $ci->get_result()->fetch_assoc();
                $ci->close();
                if ($crow) {
                    $courseLabel = trim(($crow['course_code'] ?? '') . ' ' . ($crow['course_name'] ?? '') . ' - Section ' . ($crow['section'] ?? ''));
                }
            }

            $focusLine = 'Balance LOTS (remember, understand, apply) and HOTS (analyze, evaluate, create).';
            if ($cognitiveFocus === 'LOTS') {
                $focusLine = 'Emphasize LOTS: definitions, key facts, worked examples, and guided practice at recall/understanding level.';
            } elseif ($cognitiveFocus === 'HOTS') {
                $focusLine = 'Emphasize HOTS: scenarios, analysis, comparing ideas, and open-ended prompts.';
            }

            $titleLine = $lessonTitle !== '' ? "Proposed lesson title: {$lessonTitle}" : 'The teacher has not fixed a title yet - start with a clear ## Lesson title line.';
            $gapsLine = $skillGaps !== '' ? "Skill gaps / topics to address: {$skillGaps}" : 'No specific gaps listed - infer reasonable objectives from the course context.';

            $system = "You are an expert teacher writing class-ready lesson notes for Senior High School (Philippines DepEd MATATAG style when relevant). "
                . "Output structured study material in Markdown: use ## headings, **bold** terms, bullet/numbered lists, and short examples. "
                . "Be accurate, concise, and appropriate for classroom use. Do not invent school-specific policies.";

            $user = "Course/class context: {$courseLabel}.\n{$titleLine}\n{$gapsLine}\n\nPedagogical focus: {$focusLine}\n\n"
                . "Write a complete lesson (roughly 800-2000 words) including: learning objectives, main explanation, 1-2 examples, common misconceptions (if any), "
                . "a brief summary, and 3-5 check-for-understanding questions with answers at the end.\n"
                . "If no title was given, your first heading must be the suggested lesson title.";

            $messages = [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ];

            $ai = AiHelper::call($messages, [
                'model'       => config('ai.models.chat', 'deepseek/deepseek-chat'),
                'max_tokens'  => 3500,
                'temperature' => 0.65,
            ]);

            if (!$ai['success']) {
                return response()->json(['success' => false, 'message' => $ai['error'] ?? 'AI request failed.']);
            }

            $text = trim((string) ($ai['content'] ?? ''));
            if ($text === '') {
                return response()->json(['success' => false, 'message' => 'AI returned empty content. Try again or shorten the request.']);
            }

            return response()->json(['success' => true, 'content' => $text]);
        } finally {
            $conn->close();
        }
    }
}

