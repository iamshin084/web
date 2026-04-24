<?php

use Illuminate\Http\Request;

/**
 * Page-load runtime for /ai-checker (faculty only).
 * Returns an array of variables consumed by faculty.ai-checker Blade view.
 */
function learnova_ai_checker_run(Request $request, mysqli $conn): array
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

    return [
        'user_name'       => $row['name'],
        'user_db_id'      => $row['id'],
        'user_department' => $row['department'] ?? '',
        'active_nav'      => 'ai-checker',
    ];
}
