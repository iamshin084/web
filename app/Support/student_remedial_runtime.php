<?php

use Illuminate\Http\Request;

/**
 * Page-load runtime for /student-remedial (faculty preview).
 * Faculty must provide ?student_id= to preview a student's remedial portal.
 * Returns an array consumed by faculty.student-remedial Blade view.
 */
function learnova_student_remedial_run(Request $request, mysqli $conn)
{
    if (!isset($_SESSION['faculty_id'])) {
        return redirect()->route('login');
    }

    $student_id = (int) $request->query('student_id', 0);

    if ($student_id <= 0) {
        // No student selected — redirect to proficiency analyzer
        return redirect()->route('faculty.content')
            ->with('error', 'Please select a student to preview their Remedial Portal.');
    }

    // Get student info
    $snq = $conn->prepare(
        "SELECT id,
                TRIM(CONCAT_WS(' ', first_name, NULLIF(middle_name, ''), last_name)) AS name,
                email
         FROM students WHERE id = ?"
    );
    $snq->bind_param('i', $student_id);
    $snq->execute();
    $student_info = $snq->get_result()->fetch_assoc();
    $snq->close();

    if (!$student_info) {
        return redirect()->route('faculty.content')
            ->with('error', 'Student not found.');
    }

    $student_db_id = (int) $student_info['id'];
    $student_name  = (string) ($student_info['name'] ?? 'Student');

    // ── AI Reviewers for this student ──
    $reviewers = [];
    $rev_q = $conn->prepare(
        "SELECT agc.id, agc.reviewer_title, agc.generated_content, agc.faculty_modified_content,
                agc.weakness_focus, agc.lots_score, agc.hots_score, agc.reviewed_at,
                agc.schedule_id,
                s.course_name, s.course_code, s.section
         FROM ai_generated_content agc
         LEFT JOIN schedules s ON agc.schedule_id = s.id
         WHERE agc.student_id = ? AND agc.status IN ('approved', 'modified')
           AND agc.content_type = 'reviewer'
         ORDER BY agc.reviewed_at DESC"
    );
    if ($rev_q) {
        $rev_q->bind_param('i', $student_db_id);
        $rev_q->execute();
        $reviewers = $rev_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $rev_q->close();
    }

    // ── Proficiency data ──
    $proficiency_data = [];
    $prof_q = $conn->prepare(
        'SELECT subject, cognitive_level, proficiency_score, total_attempts, correct_attempts, last_assessment_date
         FROM student_proficiency
         WHERE student_id = ?
         ORDER BY subject, cognitive_level'
    );
    if ($prof_q) {
        $prof_q->bind_param('i', $student_db_id);
        $prof_q->execute();
        $rows = $prof_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $prof_q->close();
        foreach ($rows as $row) {
            $proficiency_data[$row['subject']][$row['cognitive_level']] = $row;
        }
    }

    // ── Pending remedial assessments ──
    $remedials = [];
    $rem_q = $conn->prepare(
        "SELECT ra.*, s.course_name, s.course_code
         FROM remedial_assessments ra
         LEFT JOIN schedules s ON ra.schedule_id = s.id
         WHERE ra.student_id = ? AND ra.status = 'pending'
         ORDER BY ra.created_at DESC"
    );
    if ($rem_q) {
        $rem_q->bind_param('i', $student_db_id);
        $rem_q->execute();
        $remedials = $rem_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $rem_q->close();
    }

    // ── Completed remedial attempts ──
    $completed_attempts = [];
    $done_q = $conn->prepare(
        'SELECT ra2.score, ra2.proficiency_improvement, ra2.completed_at,
                ra.title AS quiz_title, ra.cognitive_focus
         FROM remedial_attempts ra2
         JOIN remedial_assessments ra ON ra2.remedial_id = ra.id
         WHERE ra2.student_id = ?
         ORDER BY ra2.completed_at DESC
         LIMIT 10'
    );
    if ($done_q) {
        $done_q->bind_param('i', $student_db_id);
        $done_q->execute();
        $completed_attempts = $done_q->get_result()->fetch_all(MYSQLI_ASSOC);
        $done_q->close();
    }

    // Faculty user info (for the header)
    $faculty_id = (int) $_SESSION['faculty_id'];
    $fuq = $conn->prepare('SELECT name, department FROM users WHERE user_id = ? AND account_type = 2');
    $fuq->bind_param('i', $faculty_id);
    $fuq->execute();
    $faculty_info = $fuq->get_result()->fetch_assoc() ?? [];
    $fuq->close();

    return [
        'user_name'          => (string) ($faculty_info['name'] ?? 'Faculty'),
        'user_department'    => (string) ($faculty_info['department'] ?? ''),
        'student_db_id'      => $student_db_id,
        'student_name'       => $student_name,
        'student_email'      => (string) ($student_info['email'] ?? ''),
        'reviewers'          => $reviewers,
        'proficiency_data'   => $proficiency_data,
        'remedials'          => $remedials,
        'completed_attempts' => $completed_attempts,
    ];
}
