<?php

declare(strict_types=1);

/**
 * Manage Faculty runtime (legacy mysqli logic, Laravel-bootstrapped conn).
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

require_once app_path('Support/shs_schema.php');
ensure_shs_schema($conn);

use Illuminate\Pagination\LengthAwarePaginator;

if (!function_exists('mf_json_exit')) {
    function mf_json_exit(array $payload): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('mf_ensure_activity_logs_table')) {
    function mf_ensure_activity_logs_table(mysqli $conn): void
    {
        $conn->query("
            CREATE TABLE IF NOT EXISTS `faculty_activity_logs` (
                `id` int NOT NULL AUTO_INCREMENT,
                `faculty_id` varchar(20) NOT NULL,
                `action` varchar(100) NOT NULL,
                `details` text,
                `admin_id` int DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_faculty_id` (`faculty_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

// Only admin
if (!isset($_SESSION['admin_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        mf_json_exit([
            'success' => false,
            'message' => 'Session expired. Please login again.',
        ]);
    }

    return redirect()->route('login');
}

// Ensure mobile_phone column exists
$colMobileCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'mobile_phone'");
$has_mobile = $colMobileCheck && $colMobileCheck->num_rows > 0;

if (!$has_mobile) {
    $conn->query("ALTER TABLE users ADD COLUMN mobile_phone VARCHAR(20) DEFAULT NULL AFTER email");
    $has_mobile = true;
}

// ===================================================================
// AJAX Handlers for Faculty Management
// ===================================================================

$ajax = (string) $request->input('ajax', '');

if ($ajax !== '') {
    // ---------------------------------------------------------------
    // Get single faculty data
    // ---------------------------------------------------------------
    if ($ajax === 'get_faculty') {
        $faculty_id = trim((string) $request->input('id', ''));

        $stmt = $conn->prepare("
            SELECT user_id, name, email, mobile_phone, status, school_id, program_id
            FROM users
            WHERE user_id = ? AND account_type = 2
        ");

        if (!$stmt) {
            mf_json_exit(['success' => false, 'message' => 'Database error']);
        }

        $stmt->bind_param('s', $faculty_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;

        $stmt->close();

        if ($row) {
            mf_json_exit(['success' => true, 'faculty' => $row]);
        }

        mf_json_exit(['success' => false, 'message' => 'Faculty not found']);
    }

    // ---------------------------------------------------------------
    // Get faculty activity logs
    // ---------------------------------------------------------------
    if ($ajax === 'get_activity_logs') {
        $faculty_id = trim((string) $request->input('id', ''));

        mf_ensure_activity_logs_table($conn);

        $stmt = $conn->prepare("
            SELECT *
            FROM faculty_activity_logs
            WHERE faculty_id = ?
            ORDER BY created_at DESC
            LIMIT 50
        ");

        if (!$stmt) {
            mf_json_exit(['success' => false, 'message' => 'Database error']);
        }

        $stmt->bind_param('s', $faculty_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $logs = [];

        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }

        $stmt->close();

        mf_json_exit(['success' => true, 'logs' => $logs]);
    }

    // ---------------------------------------------------------------
    // Get assignment for editing
    // ---------------------------------------------------------------
    if ($ajax === 'get_assignment') {
        $assignment_id = (int) $request->input('id', 0);

        $stmt = $conn->prepare("
            SELECT
                fa.*,
                u.name AS faculty_name,
                u.email AS faculty_email
            FROM faculty_assignments fa
            LEFT JOIN users u ON fa.faculty_id = u.user_id
            WHERE fa.assignment_id = ?
        ");

        if (!$stmt) {
            mf_json_exit(['success' => false, 'message' => 'Database error']);
        }

        $stmt->bind_param('i', $assignment_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;

        $stmt->close();

        if ($row) {
            mf_json_exit(['success' => true, 'assignment' => $row]);
        }

        mf_json_exit(['success' => false, 'message' => 'Assignment not found']);
    }

    // ---------------------------------------------------------------
    // Update assignment
    // ---------------------------------------------------------------
    if ($ajax === 'update_assignment') {
        $assignment_id = (int) $request->input('id', 0);
        $program_id = (int) $request->input('program_id', 0);
        $grade_level = trim((string) $request->input('grade_level', ''));
        $section_id = (int) $request->input('section_id', 0);
        $subject_id = (int) $request->input('subject_id', 0);
        $schedule_time = trim((string) $request->input('schedule_time', ''));
        $grading_period = trim((string) $request->input('grading_period', ''));
        $academic_year_id = (int) $request->input('academic_year_id', 0);

        $section_name = '';
        $subject_name = '';

        $secInfo = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
        if ($secInfo) {
            $secInfo->bind_param('i', $section_id);
            $secInfo->execute();

            $secResult = $secInfo->get_result();
            $secRow = $secResult ? $secResult->fetch_assoc() : null;
            $section_name = $secRow['section_name'] ?? '';

            $secInfo->close();
        }

        $subInfo = $conn->prepare("SELECT subject_code, subject_name FROM subjects WHERE id = ?");
        if ($subInfo) {
            $subInfo->bind_param('i', $subject_id);
            $subInfo->execute();

            $subResult = $subInfo->get_result();
            $subRow = $subResult ? $subResult->fetch_assoc() : null;
            $subject_name = trim(($subRow['subject_code'] ?? '') . ' - ' . ($subRow['subject_name'] ?? ''), ' -');

            $subInfo->close();
        }

        $update = $conn->prepare("
            UPDATE faculty_assignments
            SET
                program_id = ?,
                year_level = ?,
                section_id = ?,
                subject_id = ?,
                section = ?,
                subject = ?,
                schedule = ?,
                grading_period = ?,
                academic_year_id = ?
            WHERE assignment_id = ?
        ");

        if (!$update) {
            mf_json_exit(['success' => false, 'message' => 'Database error']);
        }

        $update->bind_param(
            'isiissssii',
            $program_id,
            $grade_level,
            $section_id,
            $subject_id,
            $section_name,
            $subject_name,
            $schedule_time,
            $grading_period,
            $academic_year_id,
            $assignment_id
        );

        if ($update->execute()) {
            $update->close();

            mf_json_exit([
                'success' => true,
                'message' => 'Assignment updated successfully',
            ]);
        }

        $error = $conn->error;
        $update->close();

        mf_json_exit([
            'success' => false,
            'message' => 'Update failed: ' . $error,
        ]);
    }

    // ---------------------------------------------------------------
    // Clear all assignments
    // ---------------------------------------------------------------
    if ($ajax === 'clear_all_assignments') {
        $delete = $conn->prepare("DELETE FROM faculty_assignments");

        if ($delete && $delete->execute()) {
            $delete->close();

            $conn->query("UPDATE users SET program_id = NULL, school_id = NULL WHERE account_type = 2");

            mf_json_exit([
                'success' => true,
                'message' => 'All assignments cleared',
            ]);
        }

        if ($delete) {
            $delete->close();
        }

        mf_json_exit([
            'success' => false,
            'message' => 'Failed to clear assignments',
        ]);
    }
}

// ===================================================================
// Handle Faculty Assignment via POST
// ===================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_faculty') {
    $faculty_id = trim((string) ($_POST['faculty_id'] ?? ''));
    $program_id = (int) ($_POST['program_id'] ?? 0);
    $grade_level = trim((string) ($_POST['grade_level'] ?? ''));
    $section_id = (int) ($_POST['section_id'] ?? 0);
    $subject_id = (int) ($_POST['subject_id'] ?? 0);
    $room_id = (int) ($_POST['room_id'] ?? 0);
    $schedule_time = trim((string) ($_POST['schedule_time'] ?? ''));
    $grading_period = trim((string) ($_POST['grading_period'] ?? '1st Semester'));
    $academic_year_id = (int) ($_POST['academic_year_id'] ?? 0);

    $errors = [];

    if ($faculty_id === '') {
        $errors[] = 'Invalid faculty';
    }
    if ($program_id <= 0) {
        $errors[] = 'Program is required';
    }
    if ($grade_level === '') {
        $errors[] = 'Grade level is required';
    }
    if ($section_id <= 0) {
        $errors[] = 'Section is required';
    }
    if ($subject_id <= 0) {
        $errors[] = 'Subject is required';
    }

    $section_name = '';
    $subject_name = '';
    $room_name = '';
    $program_name = '';
    $school_id = 0;

    $sectionInfo = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
    if ($sectionInfo) {
        $sectionInfo->bind_param('i', $section_id);
        $sectionInfo->execute();

        $sectionResult = $sectionInfo->get_result();
        $sectionRow = $sectionResult ? $sectionResult->fetch_assoc() : null;
        $section_name = $sectionRow['section_name'] ?? '';

        $sectionInfo->close();
    }

    $subjectInfo = $conn->prepare("SELECT subject_code, subject_name FROM subjects WHERE id = ?");
    if ($subjectInfo) {
        $subjectInfo->bind_param('i', $subject_id);
        $subjectInfo->execute();

        $subjectResult = $subjectInfo->get_result();
        $subjectRow = $subjectResult ? $subjectResult->fetch_assoc() : null;
        $subject_name = trim(($subjectRow['subject_code'] ?? '') . ' - ' . ($subjectRow['subject_name'] ?? ''), ' -');

        $subjectInfo->close();
    }

    if ($room_id > 0) {
        $roomInfo = $conn->prepare("SELECT room_number, building FROM rooms WHERE id = ?");
        if ($roomInfo) {
            $roomInfo->bind_param('i', $room_id);
            $roomInfo->execute();

            $roomResult = $roomInfo->get_result();
            $roomRow = $roomResult ? $roomResult->fetch_assoc() : null;
            $room_name = trim(($roomRow['room_number'] ?? '') . ' - ' . ($roomRow['building'] ?? ''), ' -');

            $roomInfo->close();
        }
    }

    $progInfo = $conn->prepare("SELECT program_name, school_id FROM programs WHERE id = ?");
    if ($progInfo) {
        $progInfo->bind_param('i', $program_id);
        $progInfo->execute();

        $progResult = $progInfo->get_result();
        $progRow = $progResult ? $progResult->fetch_assoc() : null;
        $program_name = $progRow['program_name'] ?? '';
        $school_id = (int) ($progRow['school_id'] ?? 0);

        $progInfo->close();
    }

    if (!empty($errors)) {
        mf_json_exit([
            'success' => false,
            'message' => implode(', ', $errors),
        ]);
    }

    $insert = $conn->prepare("
        INSERT INTO faculty_assignments
        (
            faculty_id,
            assignment_type,
            school_id,
            program_id,
            year_level,
            section_id,
            subject_id,
            section,
            subject,
            room_id,
            room,
            schedule,
            grading_period,
            academic_year_id,
            assigned_by,
            status
        )
        VALUES (?, 'class', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    if (!$insert) {
        mf_json_exit([
            'success' => false,
            'message' => 'Database error: Unable to prepare assignment insert.',
        ]);
    }

    $assigned_by = (int) ($_SESSION['admin_id'] ?? 0);

    $insert->bind_param(
        'siisiississsii',
        $faculty_id,
        $school_id,
        $program_id,
        $grade_level,
        $section_id,
        $subject_id,
        $section_name,
        $subject_name,
        $room_id,
        $room_name,
        $schedule_time,
        $grading_period,
        $academic_year_id,
        $assigned_by
    );

    if ($insert->execute()) {
        $insert->close();

        $updateUser = $conn->prepare("
            UPDATE users
            SET program_id = ?, school_id = ?
            WHERE user_id = ?
        ");

        if ($updateUser) {
            $updateUser->bind_param('iis', $program_id, $school_id, $faculty_id);
            $updateUser->execute();
            $updateUser->close();
        }

        mf_ensure_activity_logs_table($conn);

        $logStmt = $conn->prepare("
            INSERT INTO faculty_activity_logs (faculty_id, action, details, admin_id)
            VALUES (?, ?, ?, ?)
        ");

        if ($logStmt) {
            $action = 'Assignment Created';
            $log_details = "Assigned to {$section_name} - {$subject_name} (Grade {$grade_level})";
            if ($room_name !== '') {
                $log_details .= " - Room: {$room_name}";
            }

            $logStmt->bind_param('sssi', $faculty_id, $action, $log_details, $assigned_by);
            $logStmt->execute();
            $logStmt->close();
        }

        mf_json_exit([
            'success' => true,
            'message' => 'Assignment saved successfully',
        ]);
    }

    $error = $conn->error;
    $insert->close();

    mf_json_exit([
        'success' => false,
        'message' => 'Database error: ' . $error,
    ]);
}

// ===================================================================
// Handle faculty update via POST
// ===================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_faculty') {
    $user_id = trim((string) ($_POST['user_id'] ?? ''));

    if ($user_id === '') {
        mf_json_exit([
            'success' => false,
            'message' => 'Invalid faculty.',
        ]);
    }

    $status = isset($_POST['status']) ? trim((string) $_POST['status']) : 'Active';
    $mobile_phone = isset($_POST['mobile_phone']) ? trim((string) $_POST['mobile_phone']) : '';

    if ($status !== 'Active' && $status !== 'Inactive') {
        mf_json_exit([
            'success' => false,
            'message' => 'Invalid status.',
        ]);
    }

    if ($mobile_phone !== '' && !preg_match('/^09\d{9}$/', $mobile_phone)) {
        mf_json_exit([
            'success' => false,
            'message' => 'Phone number must start with 09 and have exactly 11 digits.',
        ]);
    }

    $stmt = $conn->prepare("
        UPDATE users
        SET status = ?, mobile_phone = ?
        WHERE user_id = ? AND account_type = 2
    ");

    if (!$stmt) {
        mf_json_exit([
            'success' => false,
            'message' => 'Database error.',
        ]);
    }

    $stmt->bind_param('sss', $status, $mobile_phone, $user_id);

    if ($stmt->execute()) {
        $stmt->close();

        mf_ensure_activity_logs_table($conn);

        $logStmt = $conn->prepare("
            INSERT INTO faculty_activity_logs (faculty_id, action, details, admin_id)
            VALUES (?, ?, ?, ?)
        ");

        if ($logStmt) {
            $action = 'Profile Updated';
            $details = 'Status changed to ' . $status;

            if ($mobile_phone !== '') {
                $details .= ', phone updated';
            }

            $admin_id = (int) ($_SESSION['admin_id'] ?? 0);

            $logStmt->bind_param('sssi', $user_id, $action, $details, $admin_id);
            $logStmt->execute();
            $logStmt->close();
        }

        mf_json_exit([
            'success' => true,
            'message' => 'Faculty status updated successfully.',
        ]);
    }

    $stmt->close();

    mf_json_exit([
        'success' => false,
        'message' => 'Failed to update faculty status.',
    ]);
}

// ===================================================================
// Faculty Stats Calculation
// ===================================================================

$total_faculty = 0;
$active_faculty = 0;
$grade11_faculty = 0;
$grade12_faculty = 0;

$stats_query = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE account_type = 2
");

if ($stats_query && $stats_row = $stats_query->fetch_assoc()) {
    $total_faculty = (int) ($stats_row['total'] ?? 0);
}

$active_query = $conn->query("
    SELECT COUNT(*) AS active
    FROM users
    WHERE account_type = 2
      AND (status = 'Active' OR status IS NULL)
");

if ($active_query && $active_row = $active_query->fetch_assoc()) {
    $active_faculty = (int) ($active_row['active'] ?? 0);
}

$grade_query = $conn->query("
    SELECT
        SUM(CASE WHEN year_level = '11' THEN 1 ELSE 0 END) AS grade11,
        SUM(CASE WHEN year_level = '12' THEN 1 ELSE 0 END) AS grade12
    FROM faculty_assignments
    WHERE assignment_type = 'class'
      AND (status = 'active' OR status IS NULL)
");

if ($grade_query && $grade_row = $grade_query->fetch_assoc()) {
    $grade11_faculty = (int) ($grade_row['grade11'] ?? 0);
    $grade12_faculty = (int) ($grade_row['grade12'] ?? 0);
}

// ===================================================================
// Get Faculty List
// ===================================================================

$page = (int) $request->input('page', 1);
$perPage = 15;
$offset = ($page - 1) * $perPage;

$faculty_sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        u.mobile_phone,
        u.status
    FROM users u
    WHERE u.account_type = 2
    ORDER BY u.name ASC
    LIMIT ? OFFSET ?
";

$faculty_list = [];
$total_count = 0;

$faculty_stmt = $conn->prepare($faculty_sql);

if ($faculty_stmt) {
    $faculty_stmt->bind_param('ii', $perPage, $offset);
    $faculty_stmt->execute();

    $faculty_result = $faculty_stmt->get_result();

    while ($row = $faculty_result->fetch_assoc()) {
        $program_name = '';
        $grade_level_display = '';

        $assign_query = $conn->prepare("
            SELECT p.program_name, fa.year_level
            FROM faculty_assignments fa
            LEFT JOIN programs p ON fa.program_id = p.id
            WHERE fa.faculty_id = ?
              AND fa.assignment_type = 'class'
              AND (fa.status = 'active' OR fa.status IS NULL)
            ORDER BY fa.assignment_id DESC
            LIMIT 1
        ");

        if ($assign_query) {
            $assign_query->bind_param('s', $row['user_id']);
            $assign_query->execute();

            $assign_result = $assign_query->get_result();
            if ($assign_row = $assign_result->fetch_assoc()) {
                $program_name = $assign_row['program_name'] ?? '';
                $grade_level_display = !empty($assign_row['year_level'])
                    ? 'Grade ' . $assign_row['year_level']
                    : 'N/A';
            }

            $assign_query->close();
        }

        $row['program_name'] = $program_name ?: 'Not Assigned';
        $row['grade_level'] = $grade_level_display ?: 'N/A';
        $row['status'] = $row['status'] ?? 'Active';

        $faculty_list[] = $row;
    }

    $faculty_stmt->close();
}

$count_result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE account_type = 2
");

$total_count = $count_result
    ? (int) ($count_result->fetch_assoc()['total'] ?? 0)
    : 0;

$faculty_paginator = new LengthAwarePaginator(
    collect($faculty_list),
    $total_count,
    $perPage,
    $page,
    [
        'path' => request()->url(),
        'query' => request()->query(),
    ]
);

// ===================================================================
// Get data for filters and assign modal
// ===================================================================

$schools = [];
$schools_query = $conn->query("
    SELECT id, name
    FROM schools
    ORDER BY name
");

if ($schools_query) {
    while ($row = $schools_query->fetch_assoc()) {
        $schools[] = $row;
    }
}

$programs = [];
$programs_query = $conn->query("
    SELECT
        p.id,
        p.program_name,
        s.name AS school_name
    FROM programs p
    JOIN schools s ON p.school_id = s.id
    ORDER BY s.name, p.program_name
");

if ($programs_query) {
    while ($row = $programs_query->fetch_assoc()) {
        $programs[] = $row;
    }
}

$sections = [];
$sections_query = $conn->query("
    SELECT id, section_name, track_type, grade_level
    FROM sections
    WHERE status = 'Active'
    ORDER BY track_type, grade_level, section_name
");

if ($sections_query) {
    while ($row = $sections_query->fetch_assoc()) {
        $sections[] = $row;
    }
}

$subjects = [];
$subjects_query = $conn->query("
    SELECT id, subject_code, subject_name, program_id, grade_level
    FROM subjects
    WHERE status = 'active'
    ORDER BY subject_code
");

if ($subjects_query) {
    while ($row = $subjects_query->fetch_assoc()) {
        $subjects[] = $row;
    }
}

$rooms = [];
$rooms_query = $conn->query("
    SELECT id, room_number, room_code, building
    FROM rooms
    WHERE status = 'active'
    ORDER BY building, room_number
");

if ($rooms_query) {
    while ($row = $rooms_query->fetch_assoc()) {
        $rooms[] = $row;
    }
}

$academic_years = [];
$ay_query = $conn->query("
    SELECT id, academic_year, semester
    FROM academic_years
    ORDER BY start_date DESC
");

if ($ay_query) {
    while ($row = $ay_query->fetch_assoc()) {
        $academic_years[] = $row;
    }
}

// ===================================================================
// User data for header
// ===================================================================

$user_name = 'Admin';
$user_role = 'Administrator';
$user_data = [];

if (isset($_SESSION['admin_id'])) {
    $admin_id = (int) $_SESSION['admin_id'];

    $user_query = $conn->prepare("
        SELECT name, email, profile_picture, account_type, school_id
        FROM users
        WHERE user_id = ? AND account_type IN (1, 3)
    ");

    if ($user_query) {
        $user_query->bind_param('i', $admin_id);
        $user_query->execute();

        $user_result = $user_query->get_result();

        if ($user_result && $user_result->num_rows === 1) {
            $user_data = $user_result->fetch_assoc();

            $user_name = $user_data['name'] ?? 'Admin';
            $user_role = ((int) ($user_data['account_type'] ?? 1) === 3)
                ? 'Dean'
                : 'Administrator';

            $_SESSION['account_type'] = (int) ($user_data['account_type'] ?? 1);

            if (!isset($_SESSION['school_id']) && isset($user_data['school_id'])) {
                $_SESSION['school_id'] = (int) $user_data['school_id'];
            }
        }

        $user_query->close();
    }
}

// ===================================================================
// Additional data for assign modal
// ===================================================================

$has_status = true;
$has_id_number = false;
$sort_school = '';
$sort_program = '';
$dean_fixed_school = false;
$filtered_programs = $programs;
$list = null;

$grading_period_options = [
    '1st Semester',
    '2nd Semester',
    '3rd Semester + Summer Class',
];

$assign_academic_year_options = [];

$shs_grade_level_options = [
    ['value' => '11', 'label' => 'Grade 11'],
    ['value' => '12', 'label' => 'Grade 12'],
    ['value' => 'both', 'label' => 'All grades (11 & 12)'],
];

// ===================================================================
// Return all data for the view
// ===================================================================

return [
    'has_mobile' => $has_mobile,
    'has_status' => $has_status,
    'has_id_number' => $has_id_number,
    'sort_school' => $sort_school,
    'sort_program' => $sort_program,
    'dean_fixed_school' => $dean_fixed_school,
    'user_data' => $user_data,
    'user_name' => $user_name,
    'user_role' => $user_role,
    'schools' => $schools,
    'programs' => $programs,
    'sections' => $sections,
    'subjects' => $subjects,
    'rooms' => $rooms,
    'academic_years' => $academic_years,
    'filtered_programs' => $filtered_programs,
    'list' => $list,
    'total_faculty' => $total_faculty,
    'active_faculty' => $active_faculty,
    'grade11_faculty' => $grade11_faculty,
    'grade12_faculty' => $grade12_faculty,
    'faculty_list' => $faculty_paginator,
    'grading_period_options' => $grading_period_options,
    'assign_academic_year_options' => $assign_academic_year_options,
    'shs_grade_level_options' => $shs_grade_level_options,
];