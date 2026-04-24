<?php

use Illuminate\Http\Request;

/**
 * Page-load runtime for /test-bank (faculty only).
 * Returns an array consumed by faculty.test-bank Blade view,
 * or a RedirectResponse after POST handling.
 */
function learnova_test_bank_run(Request $request, mysqli $conn)
{
    if (!isset($_SESSION['faculty_id'])) {
        return redirect()->route('login');
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

    $uq = $conn->prepare('SELECT id, user_id, name FROM users WHERE user_id = ? AND account_type = 2');
    $uq->bind_param('i', $faculty_id);
    $uq->execute();
    $user_data = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$user_data) {
        return redirect()->route('login');
    }

    $user_db_id = (int) ($user_data['id'] ?? 0);
    $user_name  = (string) ($user_data['name'] ?? '');

    // ── Sync assignments into schedules ──
    require_once app_path('Support/faculty_schedule_helpers.php');
    $ay_id = learnova_active_ay_id($conn);
    learnova_sync_schedule_assignments($conn, $faculty_id, $user_db_id, $ay_id);

    // ── Faculty classes ──
    $cq = $conn->prepare(
        'SELECT s.id AS schedule_id, s.course_code, s.course_name
         FROM schedules s
         WHERE s.faculty_id = ?
         ORDER BY s.course_code'
    );
    $cq->bind_param('i', $user_db_id);
    $cq->execute();
    $faculty_classes = $cq->get_result()->fetch_all(MYSQLI_ASSOC);
    $cq->close();

    $selected_class_id = $request->query('class_id')
        ? (int) $request->query('class_id')
        : (isset($faculty_classes[0]) ? (int) $faculty_classes[0]['schedule_id'] : 0);

    // ── Handle POST: delete_question ──
    $success_message = session()->pull('tb_success');
    $error_message   = session()->pull('tb_error');

    if ($request->isMethod('POST') && $request->has('delete_question')) {
        $question_id = (int) $request->input('question_id', 0);
        if ($question_id > 0) {
            $dq = $conn->prepare('DELETE FROM test_bank WHERE id = ?');
            $dq->bind_param('i', $question_id);
            if ($dq->execute()) {
                session()->flash('tb_success', 'Question deleted successfully.');
            } else {
                session()->flash('tb_error', 'Error deleting question.');
            }
            $dq->close();
        }
        $redirect_class = $selected_class_id > 0 ? "?class_id={$selected_class_id}" : '';
        return redirect()->route('faculty.test-bank', $selected_class_id > 0 ? ['class_id' => $selected_class_id] : []);
    }

    // ── Fetch questions (test_bank.faculty_id = users.id, NOT session faculty_id / users.user_id)
    $questions = [];
    if ($selected_class_id > 0) {
        $qq = $conn->prepare(
            'SELECT * FROM test_bank WHERE faculty_id = ? ORDER BY created_at DESC'
        );
        $qq->bind_param('i', $user_db_id);
        $qq->execute();
        $questions = $qq->get_result()->fetch_all(MYSQLI_ASSOC);
        $qq->close();
    }

    // ── Stats ──
    $stats = [
        'total'           => count($questions),
        'multiple_choice' => 0,
        'true_false'      => 0,
        'short_answer'    => 0,
        'easy'            => 0,
        'medium'          => 0,
        'hard'            => 0,
    ];
    foreach ($questions as $q) {
        $type = (string) ($q['question_type'] ?? '');
        $diff = (string) ($q['difficulty'] ?? '');
        if (isset($stats[$type])) {
            $stats[$type]++;
        }
        if (isset($stats[$diff])) {
            $stats[$diff]++;
        }
    }

    return [
        'user_name'         => $user_name,
        'faculty_classes'   => $faculty_classes,
        'selected_class_id' => $selected_class_id,
        'questions'         => $questions,
        'stats'             => $stats,
        'success_message'   => $success_message,
        'error_message'     => $error_message,
    ];
}
