<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

// Determine who is logged in: admin/dean or faculty
$isFaculty = isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id']);
$userId    = $isFaculty
    ? (int) $_SESSION['faculty_id']
    : (int) ($_SESSION['admin_id'] ?? 0);

if ($userId === 0) {
    return redirect()->route('login');
}

$accountTypeFilter = $isFaculty ? 'AND account_type = 2' : 'AND account_type IN (1,3)';
$userStmt = $conn->prepare("SELECT name, email, profile_picture, account_type, school_id, program_id FROM users WHERE user_id = ? {$accountTypeFilter}");
if (!$userStmt) {
    return redirect()->route('login');
}
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();
if (!$user) {
    return redirect()->route('login');
}

$_SESSION['account_type'] = (int) $user['account_type'];
if (!isset($_SESSION['school_id']) && isset($user['school_id'])) {
    $_SESSION['school_id'] = (int) $user['school_id'];
}

$isDean          = (int) ($_SESSION['account_type'] ?? 1) === 3;
$deanSchoolId    = (int) ($_SESSION['school_id'] ?? 0);
$facultyProgramId = $isFaculty ? (int) ($user['program_id'] ?? 0) : 0;

// Only admins/deans can archive/restore forms — faculty is read-only
if ($request->isMethod('post') && !$isFaculty) {
    $action = (string) $request->input('action', '');
    $fileId = (int) $request->input('file_id', 0);

    if ($fileId > 0 && in_array($action, ['archive', 'retrieve'], true)) {
        if ($action === 'archive') {
            $q = $conn->prepare("UPDATE files SET status = 'Archived' WHERE id = ?");
            $successMessage = 'Form archived successfully.';
            $errorMessage = 'Error archiving form.';
        } else {
            $q = $conn->prepare('UPDATE files SET status = NULL WHERE id = ?');
            $successMessage = 'Form restored successfully.';
            $errorMessage = 'Error restoring form.';
        }

        if ($q) {
            $q->bind_param('i', $fileId);
            $ok = $q->execute();
            return redirect()->route('admin.view-forms')->with('view_forms_message', $ok ? $successMessage : $errorMessage);
        }
    }

    return redirect()->route('admin.view-forms')->with('view_forms_message', 'Invalid request.');
}

$forms = [];
$formsSql = "
    SELECT f.id, f.file_name, f.form_name, f.file_path, f.uploaded_at, f.status,
           p.program_name, s.name as school_name, ay.academic_year, ay.semester, u.name as uploader_name
    FROM files f
    LEFT JOIN programs p ON f.program_id = p.id
    LEFT JOIN schools s ON p.school_id = s.id
    LEFT JOIN academic_years ay ON f.ay_id = ay.id
    LEFT JOIN users u ON f.user_id = u.user_id
    WHERE f.document_type = 'Form'
      AND (f.status IS NULL OR LOWER(f.status) != 'archived')
";

if ($isFaculty && $facultyProgramId > 0) {
    $formsSql .= ' AND (f.program_id = ? OR f.program_id IS NULL) ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($formsSql);
    if ($stmt) { $stmt->bind_param('i', $facultyProgramId); $stmt->execute(); $res = $stmt->get_result(); if ($res) { $forms = $res->fetch_all(MYSQLI_ASSOC); } }
} elseif ($isDean && $deanSchoolId > 0) {
    $formsSql .= ' AND p.school_id = ? ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($formsSql);
    if ($stmt) { $stmt->bind_param('i', $deanSchoolId); $stmt->execute(); $res = $stmt->get_result(); if ($res) { $forms = $res->fetch_all(MYSQLI_ASSOC); } }
} else {
    $formsSql .= ' ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($formsSql);
    if ($stmt) { $stmt->execute(); $res = $stmt->get_result(); if ($res) { $forms = $res->fetch_all(MYSQLI_ASSOC); } }
}

// Faculty see no archived forms (read-only, no archive management)
$archivedForms = [];
if (!$isFaculty) {
    $archSql = "
        SELECT f.id, f.file_name, f.form_name, f.file_path, f.uploaded_at, f.status,
               p.program_name, s.name as school_name, ay.academic_year, ay.semester, u.name as uploader_name
        FROM files f
        LEFT JOIN programs p ON f.program_id = p.id
        LEFT JOIN schools s ON p.school_id = s.id
        LEFT JOIN academic_years ay ON f.ay_id = ay.id
        LEFT JOIN users u ON f.user_id = u.user_id
        WHERE f.document_type = 'Form'
          AND f.status = 'Archived'
    ";
    if ($isDean && $deanSchoolId > 0) {
        $archSql .= ' AND p.school_id = ? ORDER BY f.uploaded_at DESC';
        $stmt = $conn->prepare($archSql);
        if ($stmt) { $stmt->bind_param('i', $deanSchoolId); $stmt->execute(); $res = $stmt->get_result(); if ($res) { $archivedForms = $res->fetch_all(MYSQLI_ASSOC); } }
    } else {
        $archSql .= ' ORDER BY f.uploaded_at DESC';
        $stmt = $conn->prepare($archSql);
        if ($stmt) { $stmt->execute(); $res = $stmt->get_result(); if ($res) { $archivedForms = $res->fetch_all(MYSQLI_ASSOC); } }
    }
}

$accountType = (int) ($user['account_type'] ?? 2);
$userRole = match($accountType) { 3 => 'Dean', 2 => 'Faculty', default => 'Administrator' };

return [
    'user_data'          => $user,
    'user_name'          => (string) ($user['name'] ?? 'User'),
    'user_role'          => $userRole,
    'is_faculty'         => $isFaculty,
    'view_forms_message' => session('view_forms_message'),
    'forms'              => $forms,
    'archived_forms'     => $archivedForms,
];
