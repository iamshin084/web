<?php

declare(strict_types=1);

/**
 * Add Academic Year — procedural runtime (mysqli).
 * Expects $conn from LegacyDashboardBootstrap and $request.
 *
 * @var \mysqli                      $conn
 * @var \Illuminate\Http\Request     $request
 */

use Illuminate\Http\RedirectResponse;

if (! auth()->check()) {
    return redirect()->guest(route('login'));
}

$laravelUser = auth()->user();
$admin_id    = (int) ($laravelUser->user_id ?: $laravelUser->id);

// Verify admin access
$admin_query = $conn->prepare(
    "SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)"
);
$admin_query->bind_param('i', $admin_id);
$admin_query->execute();
$user_data = $admin_query->get_result()->fetch_assoc();

if (! $user_data) {
    return redirect()->guest(route('login'));
}

$user_name = $user_data['name'] ?? 'User';
$user_role = 'Administrator';

// ── GET: archive / retrieve ───────────────────────────────────────────────────
if ($request->has('action') && $request->has('id')) {
    $action = $request->input('action');
    $ay_id  = (int) $request->input('id');

    if ($action === 'archive') {
        $stmt = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE id = ?");
        $stmt->bind_param('i', $ay_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success_message'] = 'Academic year archived successfully.';
        } else {
            $_SESSION['error_message'] = 'Error archiving academic year.';
        }
        return redirect()->route('admin.add-academic-year');
    }

    if ($action === 'retrieve') {
        $stmt = $conn->prepare("UPDATE academic_years SET status = 'Active' WHERE id = ?");
        $stmt->bind_param('i', $ay_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success_message'] = 'Academic year retrieved successfully.';
        } else {
            $_SESSION['error_message'] = 'Error retrieving academic year.';
        }
        return redirect()->route('admin.add-academic-year');
    }
}

// ── Session flash messages ────────────────────────────────────────────────────
$success_message = $_SESSION['success_message'] ?? '';
$error_message   = $_SESSION['error_message']   ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$old_post = [];

// ── POST: add academic year ───────────────────────────────────────────────────
if ($request->isMethod('POST')) {
    $academic_year = trim($request->input('academic_year', ''));
    $grade_level   = $request->input('grade_level', '');
    $start_date    = $request->input('start_date', null) ?: null;
    $end_date      = $request->input('end_date',   null) ?: null;

    $old_post = compact('academic_year', 'grade_level', 'start_date', 'end_date');

    if (empty($academic_year) || empty($grade_level)) {
        $error_message = 'Please select both academic year and grade level.';
    } else {
        if (empty($start_date) || empty($end_date)) {
            $years = explode('-', $academic_year);
            if (count($years) === 2) {
                $start_year = trim($years[0]);
                $end_year   = trim($years[1]);
                $start_date = $start_year . '-08-01';
                $end_date   = $end_year   . '-07-31';
            }
        }

        $check = $conn->prepare("SELECT id FROM academic_years WHERE academic_year = ? AND grade_level = ?");
        $check->bind_param('ss', $academic_year, $grade_level);
        $check->execute();
        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {
            $error_message = 'This academic year already exists for the selected grade level.';
        } else {
            $insert = $conn->prepare(
                "INSERT INTO academic_years (academic_year, grade_level, start_date, end_date, status) VALUES (?, ?, ?, ?, 'Active')"
            );
            $insert->bind_param('ssss', $academic_year, $grade_level, $start_date, $end_date);

            if ($insert->execute()) {
                $success_message = "Academic year '{$academic_year}' has been successfully added for Grade {$grade_level}.";
                $old_post        = [];
            } else {
                $error_message = 'Error adding academic year. Please try again.';
            }
        }
    }
}

// ── Form data ─────────────────────────────────────────────────────────────────
$academic_years = [];
for ($year = 2025; $year <= 2029; $year++) {
    $academic_years[] = $year . '-' . ($year + 1);
}

$grade_levels = [
    '11' => 'Grade 11 (SHS)',
    '12' => 'Grade 12 (SHS)',
];

// ── Check grade_level column ──────────────────────────────────────────────────
$grade_column_exists = false;
$col_check = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'grade_level'");
if ($col_check && $col_check->num_rows > 0) {
    $grade_column_exists = true;
}

// ── Fetch existing academic years ─────────────────────────────────────────────
if ($grade_column_exists) {
    $existing_query = $conn->query("
        SELECT * FROM academic_years
        ORDER BY
            CASE WHEN grade_level = '11' THEN 1 WHEN grade_level = '12' THEN 2 ELSE 3 END,
            academic_year DESC
    ");
} else {
    $existing_query = $conn->query("SELECT * FROM academic_years ORDER BY academic_year DESC");
}

$existing_years = [];
if ($existing_query) {
    while ($row = $existing_query->fetch_assoc()) {
        $existing_years[] = $row;
    }
}

return compact(
    'user_name',
    'user_role',
    'user_data',
    'success_message',
    'error_message',
    'academic_years',
    'grade_levels',
    'existing_years',
    'grade_column_exists',
    'old_post'
);
