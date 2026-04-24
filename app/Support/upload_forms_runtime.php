<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['admin_id'])) {
    return redirect()->route('login');
}

$adminId = (int) $_SESSION['admin_id'];
$userStmt = $conn->prepare('SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
if (!$userStmt) {
    return redirect()->route('dashboard')->with('error', 'Unable to load user profile.');
}
$userStmt->bind_param('i', $adminId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

if (!$user) {
    unset($_SESSION['admin_id']);
    return redirect()->route('login');
}

$_SESSION['account_type'] = (int) $user['account_type'];
if (!isset($_SESSION['school_id']) && isset($user['school_id'])) {
    $_SESSION['school_id'] = (int) $user['school_id'];
}

$sessionAccountType = (int) ($_SESSION['account_type'] ?? 1);
$isDean = $sessionAccountType === 3;
$deanSchoolId = (int) ($_SESSION['school_id'] ?? 0);

$uploadMessage = session('upload_forms_message');

if ($request->isMethod('post')) {
    $programIdRaw = $request->input('program_id');
    $programId = ($programIdRaw === null || $programIdRaw === '') ? null : (int) $programIdRaw;
    $file = $request->file('file');

    if (!$file || !$file->isValid()) {
        return redirect()->route('admin.upload-forms')->with('upload_forms_message', 'Please select a valid file.');
    }
    if ($programId === null) {
        return redirect()->route('admin.upload-forms')->with('upload_forms_message', 'Please select a school and program when uploading forms.');
    }

    if ($isDean) {
        $programCheck = $conn->prepare('SELECT school_id FROM programs WHERE id = ? LIMIT 1');
        if ($programCheck) {
            $programCheck->bind_param('i', $programId);
            $programCheck->execute();
            $programRow = $programCheck->get_result()->fetch_assoc();
            if (!$programRow || (int) $programRow['school_id'] !== $deanSchoolId) {
                return redirect()->route('admin.upload-forms')->with('upload_forms_message', 'Invalid program selected for your school.');
            }
        }
    }

    $uploadDir = public_path('uploads');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $originalName = $file->getClientOriginalName();
    $safeName = uniqid('form_', true) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
    $relativePath = 'uploads/' . $safeName;
    $fullPath = public_path($relativePath);

    if (!$file->move($uploadDir, $safeName)) {
        return redirect()->route('admin.upload-forms')->with('upload_forms_message', 'Failed to upload file.');
    }

    $programSchoolStmt = $conn->prepare('SELECT school_id FROM programs WHERE id = ? LIMIT 1');
    $schoolId = 0;
    if ($programSchoolStmt) {
        $programSchoolStmt->bind_param('i', $programId);
        $programSchoolStmt->execute();
        $schoolRow = $programSchoolStmt->get_result()->fetch_assoc();
        $schoolId = (int) ($schoolRow['school_id'] ?? 0);
    }

    $ayId = null;
    if ($schoolId > 0) {
        $ayStmt = $conn->prepare("
            SELECT id
            FROM academic_years
            WHERE school_id = ?
              AND status = 'Active'
              AND (start_date IS NULL OR start_date <= CURDATE())
              AND (end_date IS NULL OR end_date >= CURDATE())
            ORDER BY start_date DESC
            LIMIT 1
        ");
        if ($ayStmt) {
            $ayStmt->bind_param('i', $schoolId);
            $ayStmt->execute();
            $ayRow = $ayStmt->get_result()->fetch_assoc();
            $ayId = $ayRow ? (int) $ayRow['id'] : null;
        }
    }

    $formName = pathinfo($originalName, PATHINFO_FILENAME);
    $documentType = 'Form';
    $userType = 'admin';

    $insert = $conn->prepare('INSERT INTO files (program_id, ay_id, user_id, user_type, file_name, form_name, document_type, file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$insert) {
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        return redirect()->route('admin.upload-forms')->with('upload_forms_message', 'Database prepare failed.');
    }
    $insert->bind_param('iiisssss', $programId, $ayId, $adminId, $userType, $originalName, $formName, $documentType, $relativePath);
    $ok = $insert->execute();

    if (!$ok && file_exists($fullPath)) {
        unlink($fullPath);
    }

    return redirect()->route('admin.upload-forms')->with(
        'upload_forms_message',
        $ok ? 'Form uploaded successfully!' : ('Database Error: ' . $insert->error)
    );
}

if ($isDean && $deanSchoolId > 0) {
    $deptStmt = $conn->prepare('SELECT id, name FROM schools WHERE id = ? ORDER BY name');
    $deptStmt->bind_param('i', $deanSchoolId);
    $deptStmt->execute();
    $departments = $deptStmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $progStmt = $conn->prepare('SELECT id, school_id, program_name FROM programs WHERE school_id = ? ORDER BY program_name');
    $progStmt->bind_param('i', $deanSchoolId);
    $progStmt->execute();
    $programs = $progStmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $deptResult = $conn->query('SELECT id, name FROM schools ORDER BY name');
    $departments = $deptResult ? $deptResult->fetch_all(MYSQLI_ASSOC) : [];

    $progResult = $conn->query('SELECT id, school_id, program_name FROM programs ORDER BY program_name');
    $programs = $progResult ? $progResult->fetch_all(MYSQLI_ASSOC) : [];
}

return [
    'user_data' => $user,
    'user_name' => (string) ($user['name'] ?? 'Admin'),
    'user_role' => ((int) ($user['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator',
    'session_account_type' => $sessionAccountType,
    'dean_school_id' => $deanSchoolId,
    'upload_message' => $uploadMessage,
    'departments' => $departments,
    'programs' => $programs,
];
