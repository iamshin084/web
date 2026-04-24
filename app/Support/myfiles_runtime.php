<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$isFaculty = isset($_SESSION['faculty_id']);
$user_id = $isFaculty ? (int) $_SESSION['faculty_id'] : (int) (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : $_SESSION['dean_id']);

if ($isFaculty) {
    $user_query = $conn->prepare('SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type = 2');
    $user_role = 'Faculty';
} else {
    $user_query = $conn->prepare('SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
    $user_role = 'Administrator';
}

if (!$user_query) {
    return redirect()->route('dashboard')->with('error', 'Unable to load user profile.');
}

$user_query->bind_param('i', $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user_data = $user_result ? $user_result->fetch_assoc() : null;
$user_query->close();

if (!$user_data) {
    return redirect()->route('login');
}

$user_name = (string) ($user_data['name'] ?? 'User');
if (!$isFaculty) {
    $user_role = ((int) ($user_data['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';
    $_SESSION['account_type'] = (int) ($user_data['account_type'] ?? 1);
    $_SESSION['school_id'] = (int) ($user_data['school_id'] ?? 0);
}

$sort = (string) $request->query('sort', 'date_desc');
$selected_program_id = (int) $request->query('program_id', 0);
$selected_folder_id = (int) $request->query('folder_id', 0);
$orderBy = match ($sort) {
    'date_asc' => 'f.uploaded_at ASC',
    'name_asc' => 'f.file_name ASC',
    'name_desc' => 'f.file_name DESC',
    default => 'f.uploaded_at DESC',
};

$faculty_program_id = 0;
if ($isFaculty) {
    $prog_q = $conn->prepare('SELECT program_id FROM users WHERE user_id = ? AND account_type = 2 LIMIT 1');
    if ($prog_q) {
        $prog_q->bind_param('i', $user_id);
        $prog_q->execute();
        $prog_r = $prog_q->get_result()->fetch_assoc();
        $faculty_program_id = (int) ($prog_r['program_id'] ?? 0);
    }
}

$current_folder = null;
if ($selected_folder_id > 0) {
    $folder_lookup = $conn->prepare("
        SELECT f.id, f.folder_name, f.program_id, p.program_name
        FROM folders f
        JOIN programs p ON f.program_id = p.id
        WHERE f.id = ?
        LIMIT 1
    ");
    if ($folder_lookup) {
        $folder_lookup->bind_param('i', $selected_folder_id);
        $folder_lookup->execute();
        $folder_result = $folder_lookup->get_result();
        $current_folder = $folder_result ? $folder_result->fetch_assoc() : null;
        if ($current_folder) {
            $selected_program_id = (int) ($current_folder['program_id'] ?? $selected_program_id);
        } else {
            $selected_folder_id = 0;
        }
    }
}

if ($request->isMethod('post') && $request->boolean('create_folder')) {
    $program_id = (int) $request->input('program_id', 0);
    $folder_name = trim((string) $request->input('folder_name', ''));

    if ($folder_name === '' || $program_id <= 0) {
        return redirect()->route('admin.myfiles')->with('error', 'Please provide both program and folder name.');
    }

    if ($isFaculty && $program_id !== $faculty_program_id) {
        return redirect()->route('admin.myfiles')->with('error', 'You cannot create folders outside your assigned program.');
    }

    $folder_user_type = $isFaculty ? 'faculty' : 'admin';
    $insert_sql = 'INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, ?, ?, ?)';
    $insert_stmt = $conn->prepare($insert_sql);
    if (!$insert_stmt) {
        return redirect()->route('admin.myfiles')->with('error', 'Error creating folder.');
    }
    $insert_stmt->bind_param('isis', $program_id, $folder_user_type, $user_id, $folder_name);

    if ($insert_stmt->execute()) {
        return redirect()->route('admin.myfiles')->with('success', "Folder '{$folder_name}' has been created successfully!");
    }

    return redirect()->route('admin.myfiles')->with('error', 'Error creating folder: ' . $conn->error);
}

$files = [];
if ($isFaculty) {
    $sql = "
        SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.program_id, f.folder_id, p.program_name
        FROM files f
        JOIN programs p ON f.program_id = p.id
        WHERE ((f.user_type = 'faculty' AND f.user_id = ?) OR (f.user_type = 'admin' AND f.program_id = ?))
          AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
          AND (f.document_type IS NULL OR f.document_type <> 'Form')
        ORDER BY {$orderBy}
    ";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ii', $user_id, $faculty_program_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $files[] = $row;
        }
    }
} else {
    $session_account_type = (int) ($_SESSION['account_type'] ?? 1);
    if ($session_account_type === 3 && isset($_SESSION['school_id'])) {
        $sql = "
            SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.program_id, f.folder_id, p.program_name, u.name as faculty_name
            FROM files f
            JOIN programs p ON f.program_id = p.id
            LEFT JOIN users u ON f.user_id = u.user_id
            WHERE ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
              AND p.school_id = ?
            ORDER BY {$orderBy}
        ";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $school_id = (int) $_SESSION['school_id'];
            $stmt->bind_param('i', $school_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $files[] = $row;
            }
        }
    } else {
        $sql = "
            SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.program_id, f.folder_id, p.program_name, u.name as faculty_name
            FROM files f
            JOIN programs p ON f.program_id = p.id
            LEFT JOIN users u ON f.user_id = u.user_id
            WHERE ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
            ORDER BY {$orderBy}
        ";
        $result = $conn->query($sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $files[] = $row;
            }
        }
    }
}

if ($selected_program_id > 0) {
    $files = array_values(array_filter($files, static function (array $row) use ($selected_program_id): bool {
        return (int) ($row['program_id'] ?? 0) === $selected_program_id;
    }));
}
if ($selected_folder_id > 0) {
    $files = array_values(array_filter($files, static function (array $row) use ($selected_folder_id): bool {
        return (int) ($row['folder_id'] ?? 0) === $selected_folder_id;
    }));
}

$folders = [];
if ($isFaculty) {
    $folder_sql = "
        SELECT f.id, f.folder_name, f.created_at, p.program_name, p.id AS program_id
        FROM folders f
        JOIN programs p ON f.program_id = p.id
        WHERE ((f.user_type = 'faculty' AND f.user_id = ?) OR (f.user_type = 'admin' AND f.program_id = ?))
          AND (f.is_archived <> 1 OR f.is_archived IS NULL)
          AND (LOWER(f.status) <> 'archived' OR f.status IS NULL)
        ORDER BY f.created_at DESC
        LIMIT 5
    ";
    $folder_stmt = $conn->prepare($folder_sql);
    if ($folder_stmt) {
        $folder_stmt->bind_param('ii', $user_id, $faculty_program_id);
        $folder_stmt->execute();
        $folder_result = $folder_stmt->get_result();
        while ($folder = $folder_result->fetch_assoc()) {
            $folders[] = $folder;
        }
    }
} else {
    $session_account_type = (int) ($_SESSION['account_type'] ?? 1);
    if ($session_account_type === 3 && isset($_SESSION['school_id'])) {
        $folder_sql = "
            SELECT f.id, f.folder_name, f.created_at, p.program_name, p.id AS program_id, COALESCE(u.name, 'Unknown User') as faculty_name
            FROM folders f
            JOIN programs p ON f.program_id = p.id
            LEFT JOIN users u ON f.user_id = u.user_id
            WHERE p.school_id = ?
              AND (f.is_archived <> 1 OR f.is_archived IS NULL)
              AND (LOWER(f.status) <> 'archived' OR f.status IS NULL)
            ORDER BY f.created_at DESC
            LIMIT 5
        ";
        $folder_stmt = $conn->prepare($folder_sql);
        if ($folder_stmt) {
            $school_id = (int) $_SESSION['school_id'];
            $folder_stmt->bind_param('i', $school_id);
            $folder_stmt->execute();
            $folder_result = $folder_stmt->get_result();
            while ($folder = $folder_result->fetch_assoc()) {
                $folders[] = $folder;
            }
        }
    } else {
        $folder_sql = "
            SELECT f.id, f.folder_name, f.created_at, p.program_name, p.id AS program_id, COALESCE(u.name, 'Unknown User') as faculty_name
            FROM folders f
            JOIN programs p ON f.program_id = p.id
            LEFT JOIN users u ON f.user_id = u.user_id
            WHERE (f.is_archived <> 1 OR f.is_archived IS NULL)
              AND (LOWER(f.status) <> 'archived' OR f.status IS NULL)
            ORDER BY f.created_at DESC
            LIMIT 5
        ";
        $folder_result = $conn->query($folder_sql);
        if ($folder_result) {
            while ($folder = $folder_result->fetch_assoc()) {
                $folders[] = $folder;
            }
        }
    }
}

$schools = [];
$schools_result = $conn->query('SELECT id, name FROM schools ORDER BY name');
if ($schools_result) {
    while ($school = $schools_result->fetch_assoc()) {
        $schools[] = $school;
    }
}

$programs = [];
if ($isFaculty) {
    $pstmt = $conn->prepare('SELECT id, program_name, school_id FROM programs WHERE id = ? ORDER BY program_name');
    if ($pstmt) {
        $pstmt->bind_param('i', $faculty_program_id);
        $pstmt->execute();
        $pr = $pstmt->get_result();
        while ($p = $pr->fetch_assoc()) {
            $programs[] = $p;
        }
    }
} else {
    $programs_result = $conn->query('SELECT id, program_name, school_id FROM programs ORDER BY program_name');
    if ($programs_result) {
        while ($program = $programs_result->fetch_assoc()) {
            $programs[] = $program;
        }
    }
}

return [
    'user_data' => $user_data,
    'user_name' => $user_name,
    'user_role' => $user_role,
    'is_faculty' => $isFaculty,
    'sort' => $sort,
    'selected_program_id' => $selected_program_id,
    'selected_folder_id' => $selected_folder_id,
    'current_folder' => $current_folder,
    'files' => $files,
    'folders' => $folders,
    'schools' => $schools,
    'programs' => $programs,
];
