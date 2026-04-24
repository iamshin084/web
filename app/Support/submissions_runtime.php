<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

require_once __DIR__.'/submission_paths.php';

/**
 * Page-load runtime for /submissions (faculty only).
 * Returns an array, a RedirectResponse, or a JsonResponse (for AJAX AI check).
 */
function learnova_submissions_run(Request $request, mysqli $conn)
{
    if (!isset($_SESSION['faculty_id'])) {
        return redirect()->route('login');
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

    $uq = $conn->prepare(
        'SELECT id, user_id, name, email, department, profile_picture
         FROM users WHERE user_id = ? AND account_type = 2'
    );
    $uq->bind_param('i', $faculty_id);
    $uq->execute();
    $user_data = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$user_data) {
        return redirect()->route('login');
    }

    $user_db_id      = (int) ($user_data['id'] ?? 0);
    $user_name       = (string) ($user_data['name'] ?? '');
    $user_department = (string) ($user_data['department'] ?? 'Faculty');
    $profile_picture = $user_data['profile_picture'] ?? null;

    // ── AJAX: AI check for a submission ──
    if ($request->query('ajax') === 'check_submission') {
        $submission_id = (int) $request->query('submission_id', 0);
        $type          = (string) $request->query('type', 'assignment');

        $content = '';
        if ($type === 'assignment') {
            $cq = $conn->prepare('SELECT submission_text FROM assignment_submissions WHERE id = ?');
        } else {
            $cq = $conn->prepare('SELECT answers AS submission_text FROM quiz_submissions WHERE id = ?');
        }
        if ($cq) {
            $cq->bind_param('i', $submission_id);
            $cq->execute();
            $row = $cq->get_result()->fetch_assoc();
            $cq->close();
            $content = (string) ($row['submission_text'] ?? '');
            if ($type === 'quiz') {
                $decoded = json_decode($content, true);
                $content = is_array($decoded) ? json_encode($decoded) : $content;
            }
        }

        $analysis = learnova_submissions_ai_analyze($content, $type, $conn);
        return response()->json($analysis);
    }

    // ── Faculty classes ──
    $cq2 = $conn->prepare(
        'SELECT s.id AS schedule_id, s.course_code, s.course_name, s.section
         FROM schedules s WHERE s.faculty_id = ? ORDER BY s.course_code'
    );
    $cq2->bind_param('i', $user_db_id);
    $cq2->execute();
    $faculty_classes = $cq2->get_result()->fetch_all(MYSQLI_ASSOC);
    $cq2->close();

    // ── Filters ──
    $filter_class = (int) $request->query('class', 0);
    $filter_type  = (string) $request->query('type', '');
    $search       = trim((string) $request->query('search', ''));

    // ── Check tables exist ──
    $tables_exist = true;
    $table_error  = null;

    $tc1 = $conn->query("SHOW TABLES LIKE 'assignment_submissions'");
    if (!$tc1 || $tc1->num_rows === 0) {
        $tables_exist = false;
        $table_error  = 'Assignment submissions table not found. Please run the database setup.';
    }
    $tc2 = $conn->query("SHOW TABLES LIKE 'quiz_submissions'");
    if ($tc2 && $tc2->num_rows === 0) {
        $tables_exist = false;
        $table_error  = 'Quiz submissions table not found. Please run the database setup.';
    }

    $submissions = [];

    if ($tables_exist) {
        $base_params = [$user_db_id];
        $base_types  = 'i';

        $assignment_sql = "
            SELECT a.id AS submission_id, a.assignment_id, a.student_id,
                   a.submission_text, a.file_path, a.submitted_at,
                   a.score, a.feedback, a.status AS submission_status,
                   ass.title AS item_title, ass.due_date, ass.max_score,
                   'assignment' AS type,
                   s.id AS schedule_id, s.course_code, s.course_name, s.section,
                   st.student_id AS student_number, st.first_name, st.last_name, st.email
            FROM assignment_submissions a
            INNER JOIN assignments ass ON a.assignment_id = ass.id
            INNER JOIN schedules s ON ass.schedule_id = s.id
            INNER JOIN students st ON a.student_id = st.id
            WHERE s.faculty_id = ?";

        $quiz_sql = "
            SELECT qs.id AS submission_id, qs.quiz_id AS assignment_id, qs.student_id,
                   qs.answers AS submission_text, NULL AS file_path, qs.completed_at AS submitted_at,
                   qs.score, NULL AS feedback, qs.status AS submission_status,
                   q.title AS item_title, q.due_date, q.max_score,
                   'quiz' AS type,
                   s.id AS schedule_id, s.course_code, s.course_name, s.section,
                   st.student_id AS student_number, st.first_name, st.last_name, st.email
            FROM quiz_submissions qs
            INNER JOIN quizzes q ON qs.quiz_id = q.id
            INNER JOIN schedules s ON q.schedule_id = s.id
            INNER JOIN students st ON qs.student_id = st.id
            WHERE s.faculty_id = ?";

        $extra_params = [];
        $extra_types  = '';

        if ($filter_class > 0) {
            $assignment_sql .= ' AND s.id = ?';
            $quiz_sql       .= ' AND s.id = ?';
            $extra_params[]  = $filter_class;
            $extra_types    .= 'i';
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $assignment_sql .= ' AND (st.first_name LIKE ? OR st.last_name LIKE ? OR st.student_id LIKE ? OR ass.title LIKE ?)';
            $quiz_sql       .= ' AND (st.first_name LIKE ? OR st.last_name LIKE ? OR st.student_id LIKE ? OR q.title LIKE ?)';
            $extra_params    = array_merge($extra_params, [$like, $like, $like, $like]);
            $extra_types    .= 'ssss';
        }

        $params = array_merge($base_params, $extra_params);
        $types  = $base_types . $extra_types;

        if ($filter_type !== 'quiz') {
            $assignment_sql .= ' ORDER BY a.submitted_at DESC';
            $as = $conn->prepare($assignment_sql);
            if ($as) {
                $as->bind_param($types, ...$params);
                if ($as->execute()) {
                    $res = $as->get_result();
                    while ($row = $res->fetch_assoc()) {
                        $row['file_public_url'] = learnova_submissions_public_file_url($row['file_path'] ?? null);
                        $submissions[] = $row;
                    }
                }
                $as->close();
            }
        }

        if ($filter_type !== 'assignment') {
            $quiz_sql .= ' ORDER BY qs.completed_at DESC';
            $qs = $conn->prepare($quiz_sql);
            if ($qs) {
                $qs->bind_param($types, ...$params);
                if ($qs->execute()) {
                    $res = $qs->get_result();
                    while ($row = $res->fetch_assoc()) {
                        $row['file_public_url'] = learnova_submissions_public_file_url($row['file_path'] ?? null);
                        $submissions[] = $row;
                    }
                }
                $qs->close();
            }
        }

        usort($submissions, fn($a, $b) => strtotime((string) ($b['submitted_at'] ?? '')) - strtotime((string) ($a['submitted_at'] ?? '')));
    }

    // ── POST: grade submission ──
    $success_message = session()->pull('sub_success');
    $error_message   = session()->pull('sub_error');

    if ($request->isMethod('POST') && $request->has('grade_submission')) {
        $submission_id = (int) $request->input('submission_id', 0);
        $sub_type      = (string) $request->input('type', 'assignment');
        $score         = (int) $request->input('score', 0);
        $feedback      = trim((string) $request->input('feedback', ''));

        if ($sub_type === 'assignment') {
            $uq2 = $conn->prepare(
                "UPDATE assignment_submissions SET score = ?, feedback = ?, status = 'graded', graded_at = NOW() WHERE id = ?"
            );
            if ($uq2) {
                $uq2->bind_param('isi', $score, $feedback, $submission_id);
                if ($uq2->execute()) {
                    session()->flash('sub_success', 'Submission graded successfully!');
                } else {
                    session()->flash('sub_error', 'Error grading submission.');
                }
                $uq2->close();
            }
        } else {
            $uq2 = $conn->prepare(
                "UPDATE quiz_submissions SET score = ?, status = 'completed' WHERE id = ?"
            );
            if ($uq2) {
                $uq2->bind_param('ii', $score, $submission_id);
                if ($uq2->execute()) {
                    session()->flash('sub_success', 'Quiz graded successfully!');
                } else {
                    session()->flash('sub_error', 'Error grading quiz submission.');
                }
                $uq2->close();
            }
        }

        $query = array_filter([
            'class'  => $filter_class ?: null,
            'type'   => $filter_type ?: null,
            'search' => $search ?: null,
        ]);
        return redirect()->route('faculty.submissions', $query);
    }

    return [
        'user_name'       => $user_name,
        'user_department' => $user_department,
        'profile_picture' => $profile_picture,
        'faculty_classes' => $faculty_classes,
        'submissions'     => $submissions,
        'filter_class'    => $filter_class,
        'filter_type'     => $filter_type,
        'search'          => $search,
        'tables_exist'    => $tables_exist,
        'table_error'     => $table_error,
        'success_message' => $success_message,
        'error_message'   => $error_message,
    ];
}

/**
 * Simple AI-style analysis for a submission (simulated).
 */
function learnova_submissions_ai_analyze(string $content, string $type, mysqli $conn): array
{
    $word_count = str_word_count($content);
    $char_count = strlen($content);

    $analysis = [
        'ai_detection' => [
            'score'      => rand(10, 70),
            'confidence' => rand(60, 95),
            'indicators' => [
                'repetitive_patterns' => rand(0, 30),
                'unusual_vocabulary'  => rand(0, 25),
                'perfect_grammar'     => rand(0, 40),
                'lack_of_personal_voice' => rand(0, 35),
            ],
        ],
        'grammar' => [
            'score'       => rand(65, 98),
            'errors'      => rand(0, 15),
            'suggestions' => [
                'Consider varying sentence structure',
                'Check subject-verb agreement',
                'Review punctuation usage',
                'Use more specific vocabulary',
            ],
        ],
        'plagiarism' => [
            'score'              => rand(75, 100),
            'similarity'         => rand(0, 25),
            'unique_percentage'  => rand(75, 100),
        ],
        'word_count'    => $word_count,
        'char_count'    => $char_count,
        'analysis_date' => date('Y-m-d H:i:s'),
    ];

    $analysis['overall_score'] = (int) round(
        ($analysis['ai_detection']['score'] + $analysis['grammar']['score'] + $analysis['plagiarism']['score']) / 3
    );

    // Log to DB (non-critical)
    $tc = $conn->query("SHOW TABLES LIKE 'content_analysis_logs'");
    if ($tc && $tc->num_rows > 0) {
        $sq = $conn->prepare(
            'INSERT INTO content_analysis_logs (content_type, content_text, analysis_results, ai_score, feedback) VALUES (?, ?, ?, ?, ?)'
        );
        if ($sq) {
            $json     = json_encode($analysis);
            $feedback = $analysis['grammar']['suggestions'][0] ?? 'No feedback';
            $sq->bind_param('sssss', $type, $content, $json, $analysis['overall_score'], $feedback);
            $sq->execute();
            $sq->close();
        }
    }

    return $analysis;
}
