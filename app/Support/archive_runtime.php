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
$userStmt = $conn->prepare('SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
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

$isDean = (int) ($_SESSION['account_type'] ?? 1) === 3;
$schoolId = (int) ($_SESSION['school_id'] ?? 0);

$displayType = (string) $request->query('type', 'files');
$statusFilter = (string) $request->query('status', 'archived');

$action = (string) $request->query('action', '');
$fileId = (int) $request->query('id', 0);
$folderId = (int) $request->query('folder_id', 0);
$ayId = (int) $request->query('ay_id', 0);

if ($action !== '') {
    if (in_array($action, ['archive', 'retrieve'], true) && $fileId > 0) {
        if ($action === 'archive') {
            $stmt = $conn->prepare("UPDATE files SET status = 'Archived' WHERE id = ?");
            $okMsg = 'File archived successfully.';
            $errMsg = 'Error archiving file.';
        } else {
            $stmt = $conn->prepare("UPDATE files SET status = 'Retrieved', is_archived = 0 WHERE id = ?");
            $okMsg = 'File retrieved successfully.';
            $errMsg = 'Error retrieving file.';
        }
        if ($stmt) {
            $stmt->bind_param('i', $fileId);
            $ok = $stmt->execute();
            return redirect()->route('admin.archive', ['type' => $displayType, 'status' => $statusFilter])->with('archive_message', $ok ? $okMsg : $errMsg);
        }
    }

    if (in_array($action, ['archive', 'retrieve'], true) && $folderId > 0) {
        if ($action === 'archive') {
            $stmt = $conn->prepare("UPDATE folders SET is_archived = 1, status = 'Archived' WHERE id = ?");
            $okMsg = 'Folder archived successfully.';
            $errMsg = 'Error archiving folder.';
            $childStatus = 'Archived';
            $childArchived = 1;
        } else {
            $stmt = $conn->prepare("UPDATE folders SET is_archived = 0, status = NULL WHERE id = ?");
            $okMsg = 'Folder restored successfully.';
            $errMsg = 'Error restoring folder.';
            $childStatus = null;
            $childArchived = 0;
        }
        if ($stmt) {
            $stmt->bind_param('i', $folderId);
            $ok = $stmt->execute();
            if ($ok) {
                if ($action === 'archive') {
                    $childStmt = $conn->prepare("UPDATE files SET is_archived = 1, status = 'Archived' WHERE folder_id = ?");
                    if ($childStmt) {
                        $childStmt->bind_param('i', $folderId);
                        $childStmt->execute();
                    }
                } else {
                    $childStmt = $conn->prepare('UPDATE files SET is_archived = 0, status = NULL WHERE folder_id = ?');
                    if ($childStmt) {
                        $childStmt->bind_param('i', $folderId);
                        $childStmt->execute();
                    }
                }
            }
            return redirect()->route('admin.archive', ['type' => $displayType, 'status' => $statusFilter])->with('archive_message', $ok ? $okMsg : $errMsg);
        }
    }

    if (in_array($action, ['archive_ay', 'retrieve_ay'], true) && $ayId > 0) {
        if ($action === 'archive_ay') {
            $stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE id = ?");
            $okMsg = 'Academic year archived.';
            $errMsg = 'Error archiving academic year.';
        } else {
            $stmt = $conn->prepare("UPDATE academic_years SET status = 'Active' WHERE id = ?");
            $okMsg = 'Academic year retrieved.';
            $errMsg = 'Error retrieving academic year.';
        }
        if ($stmt) {
            $stmt->bind_param('i', $ayId);
            $ok = $stmt->execute();
            return redirect()->route('admin.archive', ['type' => 'academic_years', 'status' => $statusFilter])->with('archive_message', $ok ? $okMsg : $errMsg);
        }
    }
}

$statusSqlFiles = $statusFilter === 'archived'
    ? " AND LOWER(COALESCE(f.status,'')) = 'archived'"
    : ($statusFilter === 'retrieved'
        ? " AND LOWER(COALESCE(f.status,'')) = 'retrieved'"
        : " AND LOWER(COALESCE(f.status,'')) IN ('archived','retrieved')");

$statusSqlFolders = $statusFilter === 'archived'
    ? " AND (f.is_archived = 1 OR LOWER(COALESCE(f.status,'')) = 'archived')"
    : ($statusFilter === 'retrieved'
        ? " AND (f.is_archived = 0 AND LOWER(COALESCE(f.status,'')) = 'retrieved')"
        : '');

$files = [];
$folders = [];
$forms = [];
$academicYears = [];

$filesSql = "
    SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.status, p.program_name, COALESCE(u.name,'Unknown User') as owner_name
    FROM files f
    LEFT JOIN programs p ON f.program_id = p.id
    LEFT JOIN users u ON f.user_id = u.user_id
    WHERE 1=1
    {$statusSqlFiles}
";
if ($isDean && $schoolId > 0) {
    $filesSql .= ' AND p.school_id = ? ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($filesSql);
    if ($stmt) {
        $stmt->bind_param('i', $schoolId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $files = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
} else {
    $filesSql .= ' ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($filesSql);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $files = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$foldersSql = "
    SELECT f.id, f.folder_name, f.program_id, p.program_name, COALESCE(u.name,'Unknown') as owner_name, f.created_at, f.status, f.is_archived
    FROM folders f
    LEFT JOIN programs p ON f.program_id = p.id
    LEFT JOIN users u ON f.user_id = u.user_id
    WHERE 1=1
    {$statusSqlFolders}
";
if ($isDean && $schoolId > 0) {
    $foldersSql .= ' AND p.school_id = ? ORDER BY f.created_at DESC';
    $stmt = $conn->prepare($foldersSql);
    if ($stmt) {
        $stmt->bind_param('i', $schoolId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $folders = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
} else {
    $foldersSql .= ' ORDER BY f.created_at DESC';
    $stmt = $conn->prepare($foldersSql);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $folders = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$formStatusSql = $statusFilter === 'archived'
    ? " AND LOWER(COALESCE(f.status,'')) = 'archived'"
    : ($statusFilter === 'retrieved'
        ? " AND LOWER(COALESCE(f.status,'')) = 'retrieved'"
        : " AND LOWER(COALESCE(f.status,'')) IN ('archived','retrieved')");

$formsSql = "
    SELECT f.id, f.file_name, f.form_name, f.file_path, f.uploaded_at, f.status, p.program_name, COALESCE(u.name,'Unknown User') as uploader_name
    FROM files f
    LEFT JOIN programs p ON f.program_id = p.id
    LEFT JOIN users u ON f.user_id = u.user_id
    WHERE f.document_type = 'Form'
    {$formStatusSql}
";
if ($isDean && $schoolId > 0) {
    $formsSql .= ' AND p.school_id = ? ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($formsSql);
    if ($stmt) {
        $stmt->bind_param('i', $schoolId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $forms = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
} else {
    $formsSql .= ' ORDER BY f.uploaded_at DESC';
    $stmt = $conn->prepare($formsSql);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $forms = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$ayStatusSql = $statusFilter === 'archived'
    ? " WHERE ay.status = 'Archived'"
    : ($statusFilter === 'retrieved' ? " WHERE ay.status = 'Retrieved'" : " WHERE 1=1");

$aySql = "
    SELECT ay.id, ay.academic_year, ay.semester, ay.status, ay.created_at, s.name as school_name
    FROM academic_years ay
    LEFT JOIN schools s ON ay.school_id = s.id
    {$ayStatusSql}
";
if ($isDean && $schoolId > 0) {
    $aySql .= ' AND ay.school_id = ? ORDER BY ay.created_at DESC';
    $stmt = $conn->prepare($aySql);
    if ($stmt) {
        $stmt->bind_param('i', $schoolId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $academicYears = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
} else {
    $aySql .= ' ORDER BY ay.created_at DESC';
    $stmt = $conn->prepare($aySql);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $academicYears = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$pageTitleMap = [
    'files' => 'Archived Files',
    'folders' => 'Archived Folders',
    'forms' => 'Archived Forms',
    'academic_years' => 'Academic Years Archive',
];

return [
    'user_data' => $user,
    'user_name' => (string) ($user['name'] ?? 'Admin'),
    'user_role' => $isDean ? 'Dean' : 'Administrator',
    'archive_message' => session('archive_message'),
    'display_type' => $displayType,
    'status_filter' => $statusFilter,
    'page_title' => $pageTitleMap[$displayType] ?? 'Archive',
    'is_admin' => true,
    'files' => $files,
    'folders' => $folders,
    'forms' => $forms,
    'academic_years' => $academicYears,
];
