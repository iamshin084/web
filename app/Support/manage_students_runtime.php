<?php

declare(strict_types=1);

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

require_once app_path('Support/section_current_students_sync.php');

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$admin_id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (int) $_SESSION['dean_id'];
$admin_query = $conn->prepare("SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
if (!$admin_query) {
    return redirect()->route('dashboard')->with('error', 'Unable to load admin profile.');
}
$admin_query->bind_param('i', $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin_data = $admin_result ? $admin_result->fetch_assoc() : null;
$admin_query->close();

if (!$admin_data) {
    return redirect()->route('dashboard')->with('error', 'Invalid admin session.');
}

$user_role = ((int) ($admin_data['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';

// ===================================================================
// Helper Functions
// ===================================================================

$validatePhone = static function (?string $phone): bool {
    $phone = (string) $phone;
    if ($phone === '') {
        return true;
    }
    $clean_phone = preg_replace('/[^0-9]/', '', $phone);
    return (bool) (preg_match('/^09\d{9}$/', (string) $clean_phone) && strlen((string) $clean_phone) === 11);
};

$validateEmail = static function (?string $email): bool {
    $email = (string) $email;
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $allowed_domains = ['gmail.com', 'yahoo.com', 'outlook.com', 'yahoo.com.ph', 'outlook.ph'];
    $domain = (string) substr((string) strrchr($email, '@'), 1);
    return in_array(strtolower($domain), $allowed_domains, true);
};

function logStudentActivity(mysqli $conn, int $studentId, string $action, ?string $details = null): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS `student_activity_logs` (
        `id` int NOT NULL AUTO_INCREMENT,
        `student_id` int NOT NULL,
        `action` varchar(100) NOT NULL,
        `details` text,
        `admin_id` int DEFAULT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_student_id` (`student_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    $adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (isset($_SESSION['dean_id']) ? (int) $_SESSION['dean_id'] : 0);
    
    $stmt = $conn->prepare("INSERT INTO student_activity_logs (student_id, action, details, admin_id) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param('issi', $studentId, $action, $details, $adminId);
        $stmt->execute();
        $stmt->close();
    }
}

$normalizeGradeBucket = static function (string $grade): string {
    $g = trim($grade);
    if ($g === '11' || $g === '12') return $g;
    if (preg_match('/\b12\b/', $g)) return '12';
    if (preg_match('/\b11\b/', $g)) return '11';
    return $g;
};

$normalizeTrackBucket = static function (string $track): string {
    $t = trim($track);
    if ($t === '') return $t;
    if (stripos($t, 'Academic') !== false) return 'Academic';
    if (preg_match('/tech\s*pro/i', $t)) return 'TechPro';
    return $t;
};

// ===================================================================
// AJAX Handlers
// ===================================================================

$ajax = (string) $request->query('ajax', '');
if ($ajax !== '') {
    if ($ajax === 'get_student') {
        $student_id = (int) $request->query('id', 0);
        $stmt = $conn->prepare('SELECT * FROM students WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $student_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            return response()->json($row ? ['success' => true, 'student' => $row] : ['success' => false]);
        }
        return response()->json(['success' => false, 'error' => 'Database error']);
    }
    
    if ($ajax === 'get_activity_logs') {
        $student_id = (int) $request->query('id', 0);
        $tableCheck = $conn->query("SHOW TABLES LIKE 'student_activity_logs'");
        if ($tableCheck && $tableCheck->num_rows > 0) {
            $stmt = $conn->prepare("SELECT * FROM student_activity_logs WHERE student_id = ? ORDER BY created_at DESC LIMIT 50");
            if ($stmt) {
                $stmt->bind_param('i', $student_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $logs = [];
                while ($row = $result->fetch_assoc()) {
                    $logs[] = $row;
                }
                return response()->json(['success' => true, 'logs' => $logs]);
            }
        }
        return response()->json(['success' => true, 'logs' => []]);
    }
}

// ===================================================================
// POST Handlers
// ===================================================================

$success_message = '';
$error_message = '';

if ($request->isMethod('post')) {
    $action = (string) $request->input('action', '');

    if ($action === 'update_student') {
        $student_id = (int) $request->input('student_id', 0);
        $first_name = trim((string) $request->input('first_name', ''));
        $last_name = trim((string) $request->input('last_name', ''));
        $email = trim((string) $request->input('email', ''));
        $phone = trim((string) preg_replace('/[^0-9]/', '', (string) $request->input('phone', '')));
        $parent_name = trim((string) $request->input('parent_name', ''));
        $parent_phone = trim((string) preg_replace('/[^0-9]/', '', (string) $request->input('parent_phone', '')));
        $enrollment_status = (string) $request->input('enrollment_status', 'Enrolled');
        $track_type = (string) $request->input('track_type', '');
        $grade_level = (string) $request->input('grade_level', '');
        $incoming_section = (int) $request->input('section_id', 0);
        
        $errors = [];
        if ($email === '') $errors[] = 'Email address is required';
        elseif (!$validateEmail($email)) $errors[] = 'Invalid email format';
        if ($phone !== '' && !$validatePhone($phone)) $errors[] = 'Phone must start with 09 and have 11 digits';
        if ($parent_phone !== '' && !$validatePhone($parent_phone)) $errors[] = 'Parent phone must start with 09 and have 11 digits';
        
        if (empty($errors)) {
            $email_check = $conn->prepare('SELECT id FROM students WHERE email = ? AND id != ?');
            if ($email_check) {
                $email_check->bind_param('si', $email, $student_id);
                $email_check->execute();
                if ($email_check->get_result()->num_rows > 0) {
                    $error_message = 'Email already exists for another student';
                } else {
                    $curStmt = $conn->prepare('SELECT section_id, enrollment_status FROM students WHERE id = ?');
                    $curStmt->bind_param('i', $student_id);
                    $curStmt->execute();
                    $curRow = $curStmt->get_result()->fetch_assoc();
                    $curStmt->close();
                    
                    if ($curRow) {
                        $old_section_id = (int) ($curRow['section_id'] ?? 0);
                        $old_status = (string) ($curRow['enrollment_status'] ?? 'Enrolled');
                        
                        $update_stmt = $conn->prepare('
                            UPDATE students SET 
                                first_name = ?, last_name = ?, email = ?, phone = ?, 
                                parent_name = ?, parent_phone = ?, enrollment_status = ?, 
                                section_id = ?, track_type = ?, grade_level = ?
                            WHERE id = ?
                        ');
                        if ($update_stmt) {
                            $update_stmt->bind_param('sssssssissi', 
                                $first_name, $last_name, $email, $phone, 
                                $parent_name, $parent_phone, $enrollment_status, 
                                $incoming_section, $track_type, $grade_level, $student_id
                            );
                            if ($update_stmt->execute()) {
                                $changes = [];
                                if ($incoming_section != $old_section_id) {
                                    $changes[] = "Section changed";
                                    if ($old_section_id > 0) learnova_sync_section_current_students($conn, $old_section_id);
                                    if ($incoming_section > 0) learnova_sync_section_current_students($conn, $incoming_section);
                                }
                                if ($enrollment_status != $old_status) {
                                    $changes[] = "Status changed from $old_status to $enrollment_status";
                                }
                                logStudentActivity($conn, $student_id, 'Profile Updated', implode(', ', $changes) ?: 'Profile information updated');
                                $success_message = 'Student updated successfully.';
                            } else {
                                $error_message = 'Error updating student: ' . $conn->error;
                            }
                        }
                    } else {
                        $error_message = 'Student not found';
                    }
                }
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }
}

// ===================================================================
// Load Data for View
// ===================================================================

// Stats
$total_students = 0;
$grade11_count = 0;
$grade12_count = 0;
$total_sections = 0;

$stats_query = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN grade_level = '11' THEN 1 ELSE 0 END) as grade11,
        SUM(CASE WHEN grade_level = '12' THEN 1 ELSE 0 END) as grade12
    FROM students
    WHERE enrollment_status = 'Enrolled'
");
if ($stats_query) {
    $stats_row = $stats_query->fetch_assoc();
    $total_students = (int) ($stats_row['total'] ?? 0);
    $grade11_count = (int) ($stats_row['grade11'] ?? 0);
    $grade12_count = (int) ($stats_row['grade12'] ?? 0);
}

$sections_query = $conn->query("SELECT COUNT(*) as total FROM sections WHERE status = 'Active'");
if ($sections_query) {
    $total_sections = (int) ($sections_query->fetch_assoc()['total'] ?? 0);
}

// Students with pagination
$page = (int) $request->input('page', 1);
$perPage = 15;
$offset = ($page - 1) * $perPage;

$students_sql = "
    SELECT s.*, sec.section_name
    FROM students s
    LEFT JOIN sections sec ON s.section_id = sec.id
    ORDER BY s.grade_level ASC, s.track_type ASC, s.last_name ASC
    LIMIT ? OFFSET ?
";
$students_stmt = $conn->prepare($students_sql);
$students_stmt->bind_param('ii', $perPage, $offset);
$students_stmt->execute();
$students_result = $students_stmt->get_result();

$students = [];
while ($row = $students_result->fetch_assoc()) {
    $students[] = $row;
}

// Total count for pagination
$count_result = $conn->query("SELECT COUNT(*) as total FROM students");
$total_count = $count_result ? (int) ($count_result->fetch_assoc()['total'] ?? 0) : 0;

use Illuminate\Pagination\LengthAwarePaginator;
$students_paginator = new LengthAwarePaginator(
    collect($students),
    $total_count,
    $perPage,
    $page,
    ['path' => request()->url(), 'query' => request()->query()]
);

// Section options for dropdown
$section_options = [];
$secOptQuery = $conn->query('SELECT id, section_name, track_type, grade_level FROM sections ORDER BY track_type, grade_level, section_name');
if ($secOptQuery) {
    while ($so = $secOptQuery->fetch_assoc()) {
        $section_options[] = [
            'id' => (int) ($so['id'] ?? 0),
            'section_name' => (string) ($so['section_name'] ?? ''),
            'track_norm' => $normalizeTrackBucket((string) ($so['track_type'] ?? '')),
            'grade_norm' => $normalizeGradeBucket((string) ($so['grade_level'] ?? '')),
        ];
    }
}

return [
    'admin_data' => $admin_data,
    'user_name' => $admin_data['name'] ?? 'Admin',
    'user_role' => $user_role,
    'success_message' => $success_message,
    'error_message' => $error_message,
    'total_students' => $total_students,
    'grade11_count' => $grade11_count,
    'grade12_count' => $grade12_count,
    'total_sections' => $total_sections,
    'students' => $students_paginator,
    'section_options' => $section_options,
];