<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubmitRemedialController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Require faculty or student session
        if (! isset($_SESSION['faculty_id']) && ! isset($_SESSION['user_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        if (! $request->isMethod('POST')) {
            return response()->json(['success' => false, 'message' => 'Invalid method.'], 405);
        }

        $remedial_id    = $request->integer('remedial_id', 0);
        $student_id     = $request->integer('student_id',  0);
        $answers_raw    = $request->input('answers', '{}');

        if ($remedial_id <= 0 || $student_id <= 0) {
            return response()->json(['success' => false, 'message' => 'Missing remedial_id or student_id.']);
        }

        $student_answers = json_decode($answers_raw, true);
        if (! is_array($student_answers)) {
            $student_answers = [];
        }

        [$conn] = LegacyDashboardBootstrap::boot();

        // ── Fetch the remedial quiz ───────────────────────────────────────────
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

        // ── Score the quiz ────────────────────────────────────────────────────
        $total_points  = 0;
        $earned_points = 0;
        $lots_total    = 0;
        $lots_correct  = 0;
        $hots_total    = 0;
        $hots_correct  = 0;
        $details       = [];

        foreach ($questions as $i => $qitem) {
            $points      = isset($qitem['points'])          ? (int)   $qitem['points']          : 1;
            $correct_ans = isset($qitem['correct_answer'])  ? strtolower(trim($qitem['correct_answer'])) : '';
            $student_ans = isset($student_answers[$i])      ? strtolower(trim($student_answers[$i]))      : '';
            $cog_level   = $qitem['cognitive_level']        ?? 'LOTS';
            $q_type      = $qitem['question_type']          ?? 'multiple_choice';
            $is_correct  = false;

            if (in_array($q_type, ['multiple_choice', 'true_false'], true)) {
                $is_correct = ($student_ans === $correct_ans);
            } else {
                // Essay / short answer — credit if not empty (manual grading later)
                $is_correct = $student_ans !== '';
            }

            $total_points  += $points;
            if ($is_correct) {
                $earned_points += $points;
            }

            if ($cog_level === 'LOTS') {
                $lots_total++;
                if ($is_correct) $lots_correct++;
            } else {
                $hots_total++;
                if ($is_correct) $hots_correct++;
            }

            $details[] = [
                'question'        => $qitem['question_text'] ?? ($qitem['text'] ?? ''),
                'correct'         => $is_correct,
                'student_answer'  => $student_answers[$i] ?? '',
                'correct_answer'  => $qitem['correct_answer'] ?? '',
                'cognitive_level' => $cog_level,
            ];
        }

        $score      = $total_points > 0 ? round(($earned_points / $total_points) * 100, 2) : 0.0;
        $lots_score = $lots_total   > 0 ? round(($lots_correct / $lots_total) * 100, 2)    : null;
        $hots_score = $hots_total   > 0 ? round(($hots_correct / $hots_total) * 100, 2)    : null;

        // ── Get subject name from schedules ───────────────────────────────────
        $subject_name = '';
        $sched_q = $conn->prepare("SELECT course_name FROM schedules WHERE id = ?");
        if ($sched_q) {
            $sched_q->bind_param('i', $remedial['schedule_id']);
            $sched_q->execute();
            $sched_data = $sched_q->get_result()->fetch_assoc();
            $sched_q->close();
            if ($sched_data) {
                $subject_name = (string) ($sched_data['course_name'] ?? '');
            }
        }

        // ── Previous proficiency score ────────────────────────────────────────
        $prev_score = 0.0;
        if ($subject_name !== '') {
            $focus = $remedial['cognitive_focus'] ?? '';
            $level = ($focus === 'LOTS') ? 'LOTS' : (($focus === 'HOTS') ? 'HOTS' : null);

            if ($level !== null) {
                $prev_q = $conn->prepare(
                    "SELECT proficiency_score FROM student_proficiency WHERE student_id = ? AND subject = ? AND cognitive_level = ?"
                );
                if ($prev_q) {
                    $prev_q->bind_param('iss', $student_id, $subject_name, $level);
                    $prev_q->execute();
                    $prev_data = $prev_q->get_result()->fetch_assoc();
                    $prev_q->close();
                    if ($prev_data) {
                        $prev_score = (float) $prev_data['proficiency_score'];
                    }
                }
            } else {
                $prev_q = $conn->prepare(
                    "SELECT AVG(proficiency_score) AS avg_score FROM student_proficiency WHERE student_id = ? AND subject = ?"
                );
                if ($prev_q) {
                    $prev_q->bind_param('is', $student_id, $subject_name);
                    $prev_q->execute();
                    $prev_data = $prev_q->get_result()->fetch_assoc();
                    $prev_q->close();
                    if ($prev_data) {
                        $prev_score = (float) ($prev_data['avg_score'] ?? 0);
                    }
                }
            }
        }

        $improvement = round($score - $prev_score, 2);

        // ── Save remedial attempt ─────────────────────────────────────────────
        $ins = $conn->prepare(
            "INSERT INTO remedial_attempts (remedial_id, student_id, answers, score, completed_at, proficiency_improvement)
             VALUES (?, ?, ?, ?, NOW(), ?)"
        );
        if ($ins) {
            $answers_json = json_encode($student_answers);
            $ins->bind_param('iisdd', $remedial_id, $student_id, $answers_json, $score, $improvement);
            $ins->execute();
            $ins->close();
        }

        // ── Mark quiz as completed ────────────────────────────────────────────
        $upd = $conn->prepare("UPDATE remedial_assessments SET status = 'completed' WHERE id = ?");
        if ($upd) {
            $upd->bind_param('i', $remedial_id);
            $upd->execute();
            $upd->close();
        }

        // ── Update student_proficiency ────────────────────────────────────────
        if ($subject_name !== '') {
            $levels_to_update = [];
            if ($lots_score !== null) $levels_to_update['LOTS'] = $lots_score;
            if ($hots_score !== null) $levels_to_update['HOTS'] = $hots_score;

            foreach ($levels_to_update as $lvl => $new_score) {
                $check = $conn->prepare(
                    "SELECT id, proficiency_score, total_attempts, correct_attempts
                     FROM   student_proficiency
                     WHERE  student_id = ? AND subject = ? AND cognitive_level = ?"
                );
                if (! $check) continue;
                $check->bind_param('iss', $student_id, $subject_name, $lvl);
                $check->execute();
                $existing = $check->get_result()->fetch_assoc();
                $check->close();

                $new_total   = ($lvl === 'LOTS') ? $lots_total   : $hots_total;
                $new_correct = ($lvl === 'LOTS') ? $lots_correct : $hots_correct;

                if ($existing) {
                    $merged_total   = (int) $existing['total_attempts']   + $new_total;
                    $merged_correct = (int) $existing['correct_attempts'] + $new_correct;
                    $merged_score   = $merged_total > 0
                        ? round(($merged_correct / $merged_total) * 100, 2)
                        : 0.0;

                    $u = $conn->prepare(
                        "UPDATE student_proficiency
                         SET    proficiency_score = ?, total_attempts = ?, correct_attempts = ?,
                                last_assessment_date = NOW()
                         WHERE  student_id = ? AND subject = ? AND cognitive_level = ?"
                    );
                    if ($u) {
                        $u->bind_param('diiiss', $merged_score, $merged_total, $merged_correct, $student_id, $subject_name, $lvl);
                        $u->execute();
                        $u->close();
                    }
                } else {
                    $ins2 = $conn->prepare(
                        "INSERT INTO student_proficiency
                             (student_id, subject, cognitive_level, proficiency_score, total_attempts, correct_attempts, last_assessment_date)
                         VALUES (?, ?, ?, ?, ?, ?, NOW())"
                    );
                    if ($ins2) {
                        $ins2->bind_param('issdii', $student_id, $subject_name, $lvl, $new_score, $new_total, $new_correct);
                        $ins2->execute();
                        $ins2->close();
                    }
                }
            }
        }

        $conn->close();

        $unlocked = $improvement >= 20;

        return response()->json([
            'success'     => true,
            'score'       => $score,
            'improvement' => $improvement,
            'unlocked'    => $unlocked,
            'lots_score'  => $lots_score,
            'hots_score'  => $hots_score,
            'details'     => $details,
            'message'     => $unlocked
                ? 'Congratulations! You improved by more than 20%. Next module unlocked!'
                : 'Quiz submitted. Keep practicing to unlock the next module.',
        ]);
    }
}
