<?php

declare(strict_types=1);

/**
 * Faculty Assignments Runtime
 * 
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$admin_id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (int) $_SESSION['dean_id'];
$admin_query = $conn->prepare("SELECT name, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
if (!$admin_query) {
    return redirect()->route('dashboard');
}
$admin_query->bind_param('i', $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();
$admin_query->close();

$is_dean = ($admin_data['account_type'] ?? 1) == 3;
$dean_school_id = $is_dean ? (int) ($admin_data['school_id'] ?? 0) : 0;

$filter_type = $request->input('type', 'all');

// Handle POST requests
if ($request->isMethod('post')) {
    $action = (string) $request->input('form_action', '');
    
    if ($action === 'delete_assignment') {
        $assignment_id = (int) $request->input('assignment_id', 0);
        $delete = $conn->prepare("DELETE FROM faculty_assignments WHERE assignment_id = ?");
        $delete->bind_param('i', $assignment_id);
        if ($delete->execute()) {
            return redirect()->route('admin.faculty-assignments', ['type' => $filter_type])
                ->with('success', 'Assignment deleted successfully');
        } else {
            return redirect()->route('admin.faculty-assignments', ['type' => $filter_type])
                ->with('error', 'Error deleting assignment');
        }
    }
}

// Get faculty assignments list
$query = "
    SELECT 
        fa.*,
        u.name as faculty_name,
        u.email as faculty_email,
        s.name as school_name,
        p.program_name
    FROM faculty_assignments fa
    LEFT JOIN users u ON fa.faculty_id = u.user_id
    LEFT JOIN schools s ON fa.school_id = s.id
    LEFT JOIN programs p ON fa.program_id = p.id
    WHERE 1=1
";

if ($filter_type !== 'all') {
    $query .= " AND fa.assignment_type = '" . $conn->real_escape_string($filter_type) . "'";
}

$query .= " ORDER BY fa.assigned_date DESC";

$result = $conn->query($query);
$rows = [];
if ($result) {
    while ($row = $result->fetch_object()) {
        $rows[] = $row;
    }
}

// Get schools for dropdown
$schools = [];
$schools_query = $conn->query("SELECT id, name FROM schools ORDER BY name");
if ($schools_query) {
    while ($row = $schools_query->fetch_assoc()) {
        $schools[] = $row;
    }
}

// Get programs for dropdown
$programs = [];
$programs_query = $conn->query("SELECT id, program_name FROM programs ORDER BY program_name");
if ($programs_query) {
    while ($row = $programs_query->fetch_assoc()) {
        $programs[] = $row;
    }
}

$has_shs = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE 'grading_period'")->num_rows > 0;
$grading_period_options = ['1st Semester', '2nd Semester', '3rd Semester + Summer Class'];

return [
    'filter_type' => $filter_type,
    'rows' => $rows,
    'schools' => $schools,
    'programs' => $programs,
    'has_shs' => $has_shs,
    'grading_period_options' => $grading_period_options,
    'fa_exists' => true,
    'user_name' => $admin_data['name'] ?? 'Admin',
    'user_role' => $is_dean ? 'Dean' : 'Administrator',
];