<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$is_faculty = isset($_SESSION['faculty_id']);
$is_admin = !$is_faculty;
$user_id = $is_faculty ? (int) $_SESSION['faculty_id'] : (int) (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : $_SESSION['dean_id']);
$user_role = $is_faculty ? 'Faculty' : 'Administrator';
$faculty_school_id = 0;
$faculty_program_id = 0;
$dean_school_id = 0;

if ($is_faculty) {
    $user_query = $conn->prepare("SELECT u.user_id, u.name, u.email, u.department, u.profile_picture, u.program_id, u.school_id, p.program_name, s.id as school_id, s.name as school_name, u.account_type FROM users u LEFT JOIN programs p ON u.program_id = p.id LEFT JOIN schools s ON u.school_id = s.id WHERE u.user_id = ? AND u.account_type = 2");
} else {
    $user_query = $conn->prepare('SELECT user_id, name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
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
$profile_picture = $user_data['profile_picture'] ?? null;
$user_department = '';

if ($is_faculty) {
    $user_department = !empty($user_data['department']) ? (string) $user_data['department'] : (string) ($user_data['program_name'] ?? '');
    $faculty_school_id = (int) ($user_data['school_id'] ?? 0);
    $faculty_program_id = (int) ($user_data['program_id'] ?? 0);
} else {
    $account_type = (int) ($user_data['account_type'] ?? 1);
    $user_role = $account_type === 3 ? 'Dean' : 'Administrator';
    $dean_school_id = (int) ($user_data['school_id'] ?? 0);
    $_SESSION['school_id'] = $dean_school_id;
}

$np = explode(' ', trim($user_name));
$initials = ($user_role === 'Administrator' || $user_role === 'Dean')
    ? strtoupper(substr($np[0] ?? 'U', 0, 1))
    : (count($np) >= 2 ? strtoupper(substr($np[0], 0, 1) . substr($np[count($np) - 1], 0, 1)) : strtoupper(substr($user_name, 0, 2)));

$programs_list = [];
if ($is_faculty && $faculty_school_id > 0) {
    $programs_sql = 'SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name';
    $programs_stmt = $conn->prepare($programs_sql);
    if ($programs_stmt) {
        $programs_stmt->bind_param('i', $faculty_school_id);
        $programs_stmt->execute();
        $programs_result = $programs_stmt->get_result();
        $programs_list = $programs_result->fetch_all(MYSQLI_ASSOC);
        $programs_stmt->close();
    }
}

if ($request->isMethod('post') && $request->boolean('create_folder') && $is_faculty) {
    $program_id = (int) $request->input('program_id', 0);
    $folder_name = trim((string) $request->input('folder_name', ''));
    if ($folder_name === '' || $program_id <= 0) {
        return redirect()->route('admin.search')->with('error', 'Please provide both program and folder name.');
    }
    if ($program_id !== $faculty_program_id) {
        return redirect()->route('admin.search')->with('error', 'You cannot create folders outside your assigned program.');
    }
    $insert_stmt = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
    if ($insert_stmt) {
        $insert_stmt->bind_param('iis', $program_id, $user_id, $folder_name);
        if ($insert_stmt->execute()) {
            return redirect()->route('admin.search')->with('success', "Folder '{$folder_name}' created successfully!");
        }
    }
    return redirect()->route('admin.search')->with('error', 'Error creating folder: ' . $conn->error);
}

$searchTerm = trim((string) $request->query('q', ''));
$results = [];
if ($searchTerm !== '') {
    $like = '%' . $searchTerm . '%';
    if ($is_faculty) {
        $sql = "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name FROM files f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE (f.file_name LIKE ? OR p.program_name LIKE ?) AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived')) AND f.program_id = ? ORDER BY f.uploaded_at DESC";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ssi', $like, $like, $faculty_program_id);
        }
    } elseif ((int) ($user_data['account_type'] ?? 0) === 3) {
        $sql = "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name FROM files f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE (f.file_name LIKE ? OR p.program_name LIKE ?) AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived')) AND p.school_id = ? ORDER BY f.uploaded_at DESC";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ssi', $like, $like, $dean_school_id);
        }
    } else {
        $sql = "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name FROM files f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE (f.file_name LIKE ? OR p.program_name LIKE ?) AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived')) ORDER BY f.uploaded_at DESC";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ss', $like, $like);
        }
    }
    if (isset($stmt) && $stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $results[] = $row;
            }
        }
    }
}

return [
    'is_faculty' => $is_faculty,
    'is_admin' => $is_admin,
    'user_data' => $user_data,
    'user_name' => $user_name,
    'user_role' => $user_role,
    'user_department' => $user_department,
    'profile_picture' => $profile_picture,
    'initials' => $initials,
    'programs_list' => $programs_list,
    'searchTerm' => $searchTerm,
    'results' => $results,
];
