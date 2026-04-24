<?php

use Illuminate\Http\Request;

function learnova_faculty_remedial_run(Request $request, mysqli $conn): array
{
    $faculty_id = $_SESSION['faculty_id'] ?? null;
    if (!$faculty_id) {
        return ['redirect' => route('login')];
    }
    $faculty_id = (int)$faculty_id;

    $fq = $conn->prepare("SELECT id, name FROM users WHERE user_id = ? AND account_type = 2");
    $fq->bind_param("i", $faculty_id);
    $fq->execute();
    $faculty_data = $fq->get_result()->fetch_assoc();
    $fq->close();

    if (!$faculty_data) {
        return ['redirect' => route('login')];
    }

    $faculty_db_id = (int)$faculty_data['id'];

    // Get all classes this faculty handles
    $classes_q = $conn->prepare("
        SELECT DISTINCT s.id AS schedule_id, s.course_code, s.course_name, s.section, s.academic_year_id AS ay_id
        FROM schedules s
        WHERE s.faculty_id = ?
        ORDER BY s.course_code, s.section
    ");
    $classes = [];
    if ($classes_q) {
        $classes_q->bind_param("i", $faculty_db_id);
        $classes_q->execute();
        $classes = $classes_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $classes_q->close();
    }

    $schedule_ids = array_column($classes, 'schedule_id');

    // Force general_ci so all string literals match table column collations.
    // The cross-table comparison sp.subject = s.course_name uses explicit COLLATE
    // to handle any remaining mismatch between student_proficiency and schedules.
    $conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

    // Get students with remedial data per class
    $students_with_remedial = [];
    if (!empty($schedule_ids)) {
        $placeholders = implode(',', array_fill(0, count($schedule_ids), '?'));
        $types        = str_repeat('i', count($schedule_ids));

        $sq = $conn->prepare("
            SELECT DISTINCT st.id,
                st.last_name, st.first_name,
                TRIM(CONCAT_WS(' ', st.first_name, NULLIF(st.middle_name, ''), st.last_name)) AS name,
                st.email,
                ce.schedule_id,
                s.course_code, s.course_name, s.section,
                (SELECT COUNT(*) FROM ai_generated_content agc
                    WHERE agc.student_id = st.id AND agc.content_type = 'reviewer'
                      AND agc.status IN ('approved','modified')) AS reviewer_count,
                (SELECT COUNT(*) FROM remedial_assessments ra
                    WHERE ra.student_id = st.id AND ra.status = 'pending') AS pending_quizzes,
                (SELECT COUNT(*) FROM remedial_attempts rat
                    WHERE rat.student_id = st.id) AS completed_attempts,
                (SELECT sp.proficiency_score FROM student_proficiency sp
                    WHERE sp.student_id = st.id
                      AND sp.subject COLLATE utf8mb4_general_ci = s.course_name COLLATE utf8mb4_general_ci
                      AND sp.cognitive_level = 'LOTS' LIMIT 1) AS lots_score,
                (SELECT sp2.proficiency_score FROM student_proficiency sp2
                    WHERE sp2.student_id = st.id
                      AND sp2.subject COLLATE utf8mb4_general_ci = s.course_name COLLATE utf8mb4_general_ci
                      AND sp2.cognitive_level = 'HOTS' LIMIT 1) AS hots_score
            FROM class_enrollments ce
            JOIN students st ON ce.student_id = st.id
            JOIN schedules s ON ce.schedule_id = s.id
            WHERE ce.status = 'active' AND ce.schedule_id IN ($placeholders)
            ORDER BY s.course_code, s.section, st.last_name, st.first_name
        ");
        if ($sq) {
            $sq->bind_param($types, ...$schedule_ids);
            $sq->execute();
            $students_with_remedial = $sq->get_result()->fetch_all(MYSQLI_ASSOC);
            $sq->close();
        }
    }

    // Group by class
    $by_class = [];
    foreach ($students_with_remedial as $st) {
        $key = $st['course_code'] . ' - ' . $st['section'];
        $by_class[$key][] = $st;
    }

    // Overall stats
    $total_students  = count(array_unique(array_column($students_with_remedial, 'id')));
    $total_reviewers = (int)array_sum(array_column($students_with_remedial, 'reviewer_count'));
    $total_pending   = (int)array_sum(array_column($students_with_remedial, 'pending_quizzes'));
    $total_done      = (int)array_sum(array_column($students_with_remedial, 'completed_attempts'));

    return compact(
        'classes',
        'by_class',
        'total_students',
        'total_reviewers',
        'total_pending',
        'total_done'
    );
}
