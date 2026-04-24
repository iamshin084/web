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

if ($request->isMethod('post')) {
    $programIdRaw = $request->input('program_id');
    $programId = ($programIdRaw === null || $programIdRaw === '') ? null : (int) $programIdRaw;
    $folderIdInput = (int) $request->input('folder_id', 0);
    $folderId = $folderIdInput > 0 ? $folderIdInput : null;
    $returnTo = trim((string) $request->input('return_to', ''));
    $documentType = trim((string) $request->input('document_type', 'General'));
    $file = $request->file('file');

    if (!$file || !$file->isValid()) {
        return redirect()->route('admin.upload')->with('upload_message', 'Please select a valid file.');
    }
    if ($programId === null) {
        return redirect()->route('admin.upload')->with('upload_message', 'Please select a program.');
    }

    if ($folderId !== null) {
        $folderCheck = $conn->prepare('SELECT id, program_id FROM folders WHERE id = ? LIMIT 1');
        if (!$folderCheck) {
            return redirect()->route('admin.upload')->with('upload_message', 'Unable to validate selected folder.');
        }
        $folderCheck->bind_param('i', $folderId);
        $folderCheck->execute();
        $folderRow = $folderCheck->get_result()->fetch_assoc();
        if (!$folderRow || (int) $folderRow['program_id'] !== (int) $programId) {
            return redirect()->route('admin.upload')->with('upload_message', 'Selected folder is invalid for the chosen program.');
        }
    }

    if ($isDean) {
        $programCheck = $conn->prepare('SELECT school_id FROM programs WHERE id = ? LIMIT 1');
        if ($programCheck) {
            $programCheck->bind_param('i', $programId);
            $programCheck->execute();
            $programRow = $programCheck->get_result()->fetch_assoc();
            if (!$programRow || (int) $programRow['school_id'] !== $deanSchoolId) {
                return redirect()->route('admin.upload')->with('upload_message', 'Invalid program selected for your school.');
            }
        }
    }

    $uploadDir = public_path('uploads');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $originalName = $file->getClientOriginalName();
    $safeName = uniqid('file_', true) . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
    $relativePath = 'uploads/' . $safeName;
    $fullPath = public_path($relativePath);

    if (!$file->move($uploadDir, $safeName)) {
        return redirect()->route('admin.upload')->with('upload_message', 'Failed to upload file.');
    }

    $schoolId = 0;
    $programSchoolStmt = $conn->prepare('SELECT school_id FROM programs WHERE id = ? LIMIT 1');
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

    if ($documentType === '') {
        $documentType = 'General';
    }

    $docTypeMeta = $conn->query("SHOW COLUMNS FROM files LIKE 'document_type'");
    if ($docTypeMeta && $docTypeMeta->num_rows > 0) {
        $docTypeCol = $docTypeMeta->fetch_assoc();
        $typeDef = strtolower((string) ($docTypeCol['Type'] ?? ''));
        if (str_starts_with($typeDef, 'enum(')) {
            $enumRaw = substr((string) $docTypeCol['Type'], 5, -1);
            $allowed = str_getcsv($enumRaw, ',', "'");
            $allowed = array_values(array_filter(array_map('trim', $allowed), static fn ($v) => $v !== ''));

            if (!empty($allowed)) {
                $matched = null;
                foreach ($allowed as $option) {
                    if (strcasecmp($option, $documentType) === 0) {
                        $matched = $option;
                        break;
                    }
                }

                if ($matched === null) {
                    $input = strtolower($documentType);
                    foreach ($allowed as $option) {
                        $opt = strtolower($option);
                        if (
                            (str_contains($input, 'form') && str_contains($opt, 'form')) ||
                            (str_contains($input, 'quiz') && str_contains($opt, 'quiz')) ||
                            (str_contains($input, 'assign') && str_contains($opt, 'assign')) ||
                            (str_contains($input, 'exam') && str_contains($opt, 'exam')) ||
                            (str_contains($input, 'module') && str_contains($opt, 'module')) ||
                            (str_contains($input, 'report') && str_contains($opt, 'report'))
                        ) {
                            $matched = $option;
                            break;
                        }
                    }
                }

                // Fallback to first enum option to prevent SQL truncation errors.
                $documentType = $matched ?? $allowed[0];
            }
        }
    }
    $userType = 'admin';

    $insert = $conn->prepare('INSERT INTO files (program_id, ay_id, user_id, user_type, file_name, document_type, file_path, folder_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$insert) {
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        return redirect()->route('admin.upload')->with('upload_message', 'Database prepare failed.');
    }
    $insert->bind_param('iiissssi', $programId, $ayId, $adminId, $userType, $originalName, $documentType, $relativePath, $folderId);
    $ok = $insert->execute();
    if (!$ok && file_exists($fullPath)) {
        unlink($fullPath);
    }

    if ($ok && $returnTo !== '') {
        return redirect($returnTo)->with('success', 'File uploaded successfully!');
    }

    return redirect()->route('admin.upload')->with('upload_message', $ok ? 'File uploaded successfully!' : ('Database Error: ' . $insert->error));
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
    'upload_message' => session('upload_message'),
    'departments' => $departments,
    'programs' => $programs,
];
