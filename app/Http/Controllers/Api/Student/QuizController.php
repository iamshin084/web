<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentContentScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class QuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if (! Schema::hasTable('quizzes') || $sectionId <= 0) {
            return response()->json([
                'success' => true,
                'data' => ['quizzes' => []],
            ]);
        }

        $quizzes = DB::table('quizzes as q')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'q.schedule_id')
                    ->where(function ($q0): void {
                        $q0->where('fs.status', 'active')
                            ->orWhereNull('fs.status');
                    });
            })
            ->leftJoin('faculty_assignments as fa', function ($j) use ($sectionId): void {
                $j->on('fa.assignment_id', '=', 'fs.assignment_id')
                    ->where('fa.section_id', $sectionId)
                    ->where('fa.status', 'active');
            })
            ->leftJoin('subjects as s', 's.id', '=', 'fa.subject_id')
            ->where(function ($q1) use ($sectionId): void {
                StudentContentScope::constrainQuizToStudentSection($q1, 'q', $sectionId);
            })
            ->orderBy('q.due_date')
            ->select([
                'q.id',
                'q.schedule_id',
                'q.title',
                'q.description',
                'q.due_date',
                'q.time_limit',
                'q.max_score',
                'q.questions',
                'q.cognitive_analysis',
                's.subject_name',
            ])
            ->get()
            ->all();

        return response()->json([
            'success' => true,
            'data' => ['quizzes' => $quizzes],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        if (! Schema::hasTable('quizzes')) {
            return response()->json([
                'success' => false,
                'message' => 'Quizzes not available',
            ], 404);
        }

        $studentPk = (int) $request->attributes->get('api_student_pk');
        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if ($sectionId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Student has no section',
            ], 403);
        }

        $quiz = DB::table('quizzes as q')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'q.schedule_id')
                    ->where(function ($q0): void {
                        $q0->where('fs.status', 'active')
                            ->orWhereNull('fs.status');
                    });
            })
            ->leftJoin('faculty_assignments as fa', function ($j) use ($sectionId): void {
                $j->on('fa.assignment_id', '=', 'fs.assignment_id')
                    ->where('fa.section_id', $sectionId)
                    ->where('fa.status', 'active');
            })
            ->leftJoin('subjects as s', 's.id', '=', 'fa.subject_id')
            ->where('q.id', $id)
            ->where(function ($q1) use ($sectionId): void {
                StudentContentScope::constrainQuizToStudentSection($q1, 'q', $sectionId);
            })
            ->select([
                'q.id',
                'q.schedule_id',
                'q.title',
                'q.description',
                'q.due_date',
                'q.time_limit',
                'q.max_score',
                'q.questions',
                'q.cognitive_analysis',
                's.subject_name',
            ])
            ->first();

        if ($quiz === null) {
            return response()->json([
                'success' => false,
                'message' => 'Quiz not found or not available for your section',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => ['quiz' => $quiz],
        ]);
    }

    /**
     * Submit quiz answers (JSON). Scoring uses `questions` stored on the quiz row
     * (`correct_answer` / `points` per question), aligned with faculty content format.
     *
     * Body: student_id (required, must match token), quiz_id (required), answers (object or JSON string —
     * keyed by question index "0","1",… or array of answers in order).
     *
     * Persists to `quiz_attempts` when that table exists (canonical), else `quiz_submissions` only.
     * If both tables exist, also upserts into `quiz_submissions` so faculty Submissions sees app attempts.
     */
    public function submit(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $sid = $request->input('student_id');
        $quizId = (int) $request->input('quiz_id', 0);

        if ($sid === null || $sid === '' || $quizId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Missing student_id or quiz_id',
            ], 422);
        }

        if ((int) $sid !== $studentPk) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $answersRaw = $request->input('answers');
        if ($answersRaw === null || $answersRaw === '') {
            return response()->json([
                'success' => false,
                'message' => 'answers is required',
            ], 422);
        }

        if (is_string($answersRaw)) {
            $decoded = json_decode($answersRaw, true);
            $answersRaw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($answersRaw)) {
            return response()->json([
                'success' => false,
                'message' => 'answers must be an object or array',
            ], 422);
        }

        if ($answersRaw === []) {
            return response()->json([
                'success' => false,
                'message' => 'answers cannot be empty',
            ], 422);
        }

        $norm = $this->normalizeAnswersPayload($answersRaw);
        if ($norm === []) {
            return response()->json([
                'success' => false,
                'message' => 'Could not parse answers. Send a JSON array of answers in order, or an object with numeric keys 0, 1, 2, …',
            ], 422);
        }

        $hasAttempts = Schema::hasTable('quiz_attempts');
        $hasSubs = Schema::hasTable('quiz_submissions');
        if (! $hasAttempts && ! $hasSubs) {
            return response()->json([
                'success' => false,
                'message' => 'Quiz submissions are not available on this server',
            ], 503);
        }

        if (! Schema::hasTable('quizzes')) {
            return response()->json([
                'success' => false,
                'message' => 'Quizzes not available',
            ], 404);
        }

        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;
        if ($sectionId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Student has no section',
            ], 403);
        }

        $quiz = DB::table('quizzes as q')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'q.schedule_id')
                    ->where(function ($q0): void {
                        $q0->where('fs.status', 'active')
                            ->orWhereNull('fs.status');
                    });
            })
            ->leftJoin('faculty_assignments as fa', function ($j) use ($sectionId): void {
                $j->on('fa.assignment_id', '=', 'fs.assignment_id')
                    ->where('fa.section_id', $sectionId)
                    ->where('fa.status', 'active');
            })
            ->where('q.id', $quizId)
            ->where(function ($q1) use ($sectionId): void {
                StudentContentScope::constrainQuizToStudentSection($q1, 'q', $sectionId);
            })
            ->select(['q.id', 'q.questions', 'q.max_score', 'q.due_date'])
            ->first();

        if ($quiz === null) {
            return response()->json([
                'success' => false,
                'message' => 'Quiz not found or not available for your section',
            ], 404);
        }

        if (! empty($quiz->due_date) && strtotime((string) $quiz->due_date) < time()) {
            return response()->json([
                'success' => false,
                'message' => 'This quiz is past its due date',
            ], 422);
        }

        $existingAttempt = $hasAttempts
            ? DB::table('quiz_attempts')->where('quiz_id', $quizId)->where('student_id', $studentPk)->first()
            : null;
        $existingSub = $hasSubs
            ? DB::table('quiz_submissions')->where('quiz_id', $quizId)->where('student_id', $studentPk)->first()
            : null;

        if ($existingAttempt && $this->quizRowIsLocked($existingAttempt, 'quiz_attempts')) {
            $graded = $this->isGradedAttempt('quiz_attempts', $existingAttempt);

            return response()->json([
                'success' => false,
                'message' => $graded
                    ? 'This quiz has already been graded'
                    : 'You have already submitted this quiz',
            ], 409);
        }
        if ($existingSub && $this->quizRowIsLocked($existingSub, 'quiz_submissions')) {
            return response()->json([
                'success' => false,
                'message' => 'You have already submitted this quiz',
            ], 409);
        }

        $table = $hasAttempts ? 'quiz_attempts' : 'quiz_submissions';
        $existing = $hasAttempts ? $existingAttempt : $existingSub;

        $scored = $this->scoreAgainstQuestions((string) ($quiz->questions ?? '[]'), $norm);

        $answersJson = json_encode($scored['answers_by_index'], JSON_UNESCAPED_UNICODE);
        $maxScore = (float) ($quiz->max_score ?? 0);
        $finalScore = $maxScore > 0 ? min($scored['score'], $maxScore) : $scored['score'];

        $payload = $this->buildInsertPayload($table, $quizId, $studentPk, $answersJson, $finalScore);
        if ($existing) {
            DB::table($table)->where('id', (int) $existing->id)->update($payload);
            $rowId = (int) $existing->id;
        } else {
            $rowId = (int) DB::table($table)->insertGetId($payload);
        }

        if ($hasAttempts && $table === 'quiz_attempts' && $hasSubs) {
            $this->mirrorIntoQuizSubmissions($quizId, $studentPk, $answersJson, $finalScore);
        }

        return response()->json([
            'success' => true,
            'message' => 'Quiz submitted successfully',
            'data' => [
                'submission_id' => $rowId,
                'quiz_id' => $quizId,
                'score' => $finalScore,
                'max_score' => $maxScore,
                'correct_count' => $scored['correct_count'],
                'total_questions' => $scored['total_questions'],
            ],
        ]);
    }

    /**
     * Row is considered locked if timestamps / status indicate a finished submission.
     */
    private function quizRowIsLocked(object $row, string $table): bool
    {
        foreach (['completed_at', 'submitted_at'] as $col) {
            if (Schema::hasColumn($table, $col)) {
                $at = $row->{$col} ?? null;
                if ($at !== null && (string) $at !== '') {
                    return true;
                }
            }
        }
        if (Schema::hasColumn($table, 'status')) {
            $st = strtolower(trim((string) ($row->status ?? '')));
            if (in_array($st, ['completed', 'graded', 'submitted'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mirror `quiz_attempts` into `quiz_submissions` for faculty Submissions UI (dual write).
     */
    private function mirrorIntoQuizSubmissions(
        int $quizId,
        int $studentPk,
        string $answersJson,
        float $finalScore,
    ): void {
        if (! Schema::hasTable('quiz_submissions')) {
            return;
        }

        $payload = $this->buildInsertPayload('quiz_submissions', $quizId, $studentPk, $answersJson, $finalScore);

        try {
            $row = DB::table('quiz_submissions')
                ->where('quiz_id', $quizId)
                ->where('student_id', $studentPk)
                ->first();
            if ($row !== null) {
                DB::table('quiz_submissions')->where('id', (int) $row->id)->update($payload);
            } else {
                DB::table('quiz_submissions')->insert($payload);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * @param  object|array<string,mixed>  $row
     */
    private function isGradedAttempt(string $table, object $row): bool
    {
        if (Schema::hasColumn($table, 'grade') && isset($row->grade) && $row->grade !== null && $row->grade !== '') {
            return true;
        }
        if (Schema::hasColumn($table, 'feedback') && filled($row->feedback ?? null)) {
            return true;
        }
        if (Schema::hasColumn($table, 'graded_at') && ! empty($row->graded_at ?? null)) {
            return true;
        }

        return false;
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array<int, string>
     */
    private function normalizeAnswersPayload(array $raw): array
    {
        $out = [];
        if (array_is_list($raw)) {
            foreach ($raw as $idx => $val) {
                $out[$idx] = trim((string) $val);
            }
        } else {
            foreach ($raw as $key => $val) {
                if (is_int($key) || (is_string($key) && preg_match('/^-?\d+$/', $key))) {
                    $out[(int) $key] = trim((string) $val);
                }
            }
        }
        ksort($out, SORT_NUMERIC);

        return $out;
    }

    /**
     * @param  array<int, string>  $answersByIndex
     * @return array{score: float, correct_count: int, total_questions: int, answers_by_index: array<int, string>}
     */
    private function scoreAgainstQuestions(string $questionsJson, array $answersByIndex): array
    {
        $questions = json_decode($questionsJson, true);
        if (! is_array($questions)) {
            $questions = [];
        }

        $score = 0.0;
        $correct = 0;
        $n = count($questions);
        $stored = [];

        foreach ($questions as $idx => $q) {
            if (! is_array($q)) {
                continue;
            }
            $pts = (float) ($q['points'] ?? 1);
            $correctAns = trim((string) ($q['correct_answer'] ?? ''));
            $given = $answersByIndex[$idx] ?? '';

            if ($correctAns !== '' && $given !== '' && $given === $correctAns) {
                $score += $pts;
                $correct++;
            }

            $stored[$idx] = $given;
        }

        ksort($stored, SORT_NUMERIC);

        return [
            'score' => $score,
            'correct_count' => $correct,
            'total_questions' => $n,
            'answers_by_index' => $stored,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInsertPayload(string $table, int $quizId, int $studentPk, string $answersJson, float $score): array
    {
        $now = now();
        $base = [
            'quiz_id' => $quizId,
            'student_id' => $studentPk,
        ];
        if (Schema::hasColumn($table, 'answers')) {
            $base['answers'] = $answersJson;
        }
        if (Schema::hasColumn($table, 'score')) {
            $base['score'] = $score;
        }

        if ($table === 'quiz_attempts') {
            if (Schema::hasColumn($table, 'submitted_at')) {
                $base['submitted_at'] = $now;
            }

            return $base;
        }

        if (Schema::hasColumn($table, 'completed_at')) {
            $base['completed_at'] = $now;
        }
        if (Schema::hasColumn($table, 'status')) {
            $base['status'] = 'completed';
        }

        return $base;
    }
}
