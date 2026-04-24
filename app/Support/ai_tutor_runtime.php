<?php

use Illuminate\Http\Request;

/**
 * Page-load runtime for /ai-tutor (faculty + student).
 * Returns an array of variables consumed by faculty.ai-tutor Blade view.
 */
function learnova_ai_tutor_run(Request $request, mysqli $conn): array
{
    $is_faculty = isset($_SESSION['faculty_id']);
    $is_student = isset($_SESSION['user_id']);

    if (!$is_faculty && !$is_student) {
        abort(redirect()->to(url('auth/login.php')));
    }

    $user_session_id = $is_faculty ? (int) $_SESSION['faculty_id'] : (int) $_SESSION['user_id'];
    $account_type    = $is_faculty ? 2 : 3;

    $uq = $conn->prepare("SELECT id, user_id, name, email FROM users WHERE user_id = ? AND account_type = ?");
    $uq->bind_param('ii', $user_session_id, $account_type);
    $uq->execute();
    $row = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$row) {
        session_unset();
        session_destroy();
        abort(redirect()->to(url('auth/login.php')));
    }

    $user_db_id = (int) $row['id'];

    // Sync schedule assignments for faculty
    if ($is_faculty) {
        require_once app_path('Support/faculty_schedule_helpers.php');
        $ay_id = learnova_active_ay_id($conn);
        learnova_sync_schedule_assignments($conn, $user_session_id, $user_db_id, $ay_id);

        $cq = $conn->prepare("
            SELECT s.id as schedule_id, s.course_code, s.course_name, s.section
            FROM schedules s
            WHERE s.faculty_id = ?
            ORDER BY s.course_code
        ");
        $cq->bind_param('i', $user_db_id);
    } else {
        // Student: enrolled classes
        $cq = $conn->prepare("
            SELECT s.id as schedule_id, s.course_code, s.course_name, s.section
            FROM schedules s
            JOIN enrollments e ON e.schedule_id = s.id
            WHERE e.student_id = ?
            ORDER BY s.course_code
        ");
        $cq->bind_param('i', $user_db_id);
    }

    $cq->execute();
    $user_classes = $cq->get_result()->fetch_all(MYSQLI_ASSOC);
    $cq->close();

    // Selected class and lesson context
    $selected_class_id = (int) $request->query('class_id', 0);
    $lessons    = [];
    $course_name = '';

    if ($selected_class_id > 0) {
        foreach ($user_classes as $c) {
            if ((int) $c['schedule_id'] === $selected_class_id) {
                $course_name = $c['course_code'] . ' - ' . $c['course_name'];
                break;
            }
        }

        $lq = $conn->prepare("
            SELECT id, title, content, description
            FROM lessons
            WHERE schedule_id = ?
              AND (approval_status IS NULL OR approval_status = 'approved')
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $lq->bind_param('i', $selected_class_id);
        $lq->execute();
        $lessons = $lq->get_result()->fetch_all(MYSQLI_ASSOC);
        $lq->close();
    }

    return [
        'user_name'         => $row['name'],
        'user_db_id'        => $user_db_id,
        'is_faculty'        => $is_faculty,
        'user_classes'      => $user_classes,
        'selected_class_id' => $selected_class_id,
        'course_name'       => $course_name,
        'lessons'           => $lessons,
        'active_nav'        => 'ai-tutor',
    ];
}
