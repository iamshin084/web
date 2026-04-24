<?php

use Illuminate\Http\Request;

/**
 * Page-load runtime for /ai-quiz-generator (faculty only).
 * Returns an array of variables consumed by faculty.ai-quiz-generator Blade view.
 */
function learnova_ai_quiz_run(Request $request, mysqli $conn): array
{
    if (!isset($_SESSION['faculty_id'])) {
        abort(redirect()->to(url('auth/login.php')));
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

    $uq = $conn->prepare("SELECT id, user_id, name, email, department FROM users WHERE user_id = ? AND account_type = 2");
    $uq->bind_param('i', $faculty_id);
    $uq->execute();
    $row = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$row) {
        session_unset();
        session_destroy();
        abort(redirect()->to(url('auth/login.php')));
    }

    $user_db_id = (int) $row['id'];

    // Sync faculty assignments into schedules
    require_once app_path('Support/faculty_schedule_helpers.php');
    $ay_id = learnova_active_ay_id($conn);
    learnova_sync_schedule_assignments($conn, $faculty_id, $user_db_id, $ay_id);

    // Get faculty classes
    $cq = $conn->prepare("
        SELECT s.id as schedule_id, s.course_code, s.course_name, s.section
        FROM schedules s
        WHERE s.faculty_id = ?
        ORDER BY s.course_code
    ");
    $cq->bind_param('i', $user_db_id);
    $cq->execute();
    $faculty_classes = $cq->get_result()->fetch_all(MYSQLI_ASSOC);
    $cq->close();

    // Selected class
    $selected_class_id = $request->query('class_id')
        ? (int) $request->query('class_id')
        : (isset($faculty_classes[0]) ? (int) $faculty_classes[0]['schedule_id'] : 0);

    // Lessons for selected class
    $lessons = [];
    if ($selected_class_id > 0) {
        $lq = $conn->prepare("
            SELECT id, title, content, description
            FROM lessons
            WHERE schedule_id = ?
              AND (approval_status IS NULL OR approval_status = 'approved')
            ORDER BY created_at DESC
        ");
        $lq->bind_param('i', $selected_class_id);
        $lq->execute();
        $lessons = $lq->get_result()->fetch_all(MYSQLI_ASSOC);
        $lq->close();
    }

    return [
        'user_name'         => $row['name'],
        'user_db_id'        => $user_db_id,
        'faculty_classes'   => $faculty_classes,
        'selected_class_id' => $selected_class_id,
        'lessons'           => $lessons,
        'active_nav'        => 'quiz-generator',
    ];
}
