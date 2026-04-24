<?php

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

function learnova_validate_ai_run(Request $request, mysqli $conn): array|RedirectResponse
{
    $faculty_id = $_SESSION['faculty_id'] ?? null;
    if (!$faculty_id) {
        return redirect()->route('login');
    }
    $faculty_id = (int)$faculty_id;

    $fq = $conn->prepare("SELECT id FROM users WHERE user_id = ? AND account_type = 2");
    $fq->bind_param("i", $faculty_id);
    $fq->execute();
    $faculty_user = $fq->get_result()->fetch_assoc();
    $fq->close();
    $faculty_db_id = $faculty_user ? (int)$faculty_user['id'] : 0;

    // Ensure extra columns exist
    $extra_cols = [
        'student_id'               => "ALTER TABLE ai_generated_content ADD COLUMN student_id INT(11) DEFAULT NULL",
        'lots_score'               => "ALTER TABLE ai_generated_content ADD COLUMN lots_score DECIMAL(5,2) DEFAULT NULL",
        'hots_score'               => "ALTER TABLE ai_generated_content ADD COLUMN hots_score DECIMAL(5,2) DEFAULT NULL",
        'weakness_focus'           => "ALTER TABLE ai_generated_content ADD COLUMN weakness_focus ENUM('LOTS','HOTS','BOTH') DEFAULT 'BOTH'",
        'faculty_feedback'         => "ALTER TABLE ai_generated_content ADD COLUMN faculty_feedback TEXT DEFAULT NULL",
        'faculty_modified_content' => "ALTER TABLE ai_generated_content ADD COLUMN faculty_modified_content LONGTEXT DEFAULT NULL",
        'reviewed_at'              => "ALTER TABLE ai_generated_content ADD COLUMN reviewed_at DATETIME DEFAULT NULL",
        'reviewer_title'           => "ALTER TABLE ai_generated_content ADD COLUMN reviewer_title VARCHAR(255) DEFAULT NULL",
    ];
    foreach ($extra_cols as $col => $sql) {
        $chk = $conn->query("SHOW COLUMNS FROM ai_generated_content LIKE '" . $conn->real_escape_string($col) . "'");
        if ($chk && $chk->num_rows === 0) {
            $conn->query($sql);
        }
    }
    // Ensure 'modified' status value exists
    $enum_row = $conn->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ai_generated_content' AND COLUMN_NAME = 'status'");
    if ($enum_row && ($et = $enum_row->fetch_assoc()) && strpos($et['COLUMN_TYPE'], 'modified') === false) {
        $conn->query("ALTER TABLE ai_generated_content MODIFY COLUMN status ENUM('pending','approved','rejected','modified') NOT NULL DEFAULT 'pending'");
    }

    // Approvals are handled by administrators only (see Admin → Lesson approvals).
    if ($request->isMethod('POST')) {
        session()->flash(
            'validate_ai_error',
            'Only an administrator can approve or reject AI content. Use Admin → Lesson approvals.'
        );

        return redirect()->route('faculty.validate-ai-content');
    }

    // Pending (same schedules as faculty-content: faculty_schedules + users.id)
    $pq = $conn->prepare("
        SELECT agc.*, fa.subject AS course_code, fa.subject AS course_name, fa.section AS section
        FROM ai_generated_content agc
        INNER JOIN faculty_schedules fs ON fs.schedule_id = agc.schedule_id
        INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id AND fa.status = 'active'
        INNER JOIN users u ON u.user_id = fs.faculty_id AND u.id = ?
        WHERE agc.status = 'pending'
        ORDER BY agc.created_at DESC
    ");
    $pending_content = [];
    if ($pq) {
        $pq->bind_param('i', $faculty_db_id);
        $pq->execute();
        $pending_content = $pq->get_result()->fetch_all(MYSQLI_ASSOC);
        $pq->close();
    }

    $aq = $conn->prepare("
        SELECT agc.*, fa.subject AS course_code, fa.subject AS course_name, fa.section AS section
        FROM ai_generated_content agc
        INNER JOIN faculty_schedules fs ON fs.schedule_id = agc.schedule_id
        INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id AND fa.status = 'active'
        INNER JOIN users u ON u.user_id = fs.faculty_id AND u.id = ?
        WHERE agc.status IN ('approved','modified')
        ORDER BY COALESCE(agc.reviewed_at, agc.created_at) DESC
        LIMIT 20
    ");
    $approved_content = [];
    if ($aq) {
        $aq->bind_param('i', $faculty_db_id);
        $aq->execute();
        $approved_content = $aq->get_result()->fetch_all(MYSQLI_ASSOC);
        $aq->close();
    }

    $success_msg = session()->pull('validate_ai_success', '');
    $error_msg   = session()->pull('validate_ai_error', '');

    return compact('pending_content', 'approved_content', 'success_msg', 'error_msg');
}

