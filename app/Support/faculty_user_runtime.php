<?php

declare(strict_types=1);

/**
 * Faculty Dashboard runtime — Phase F1 rebuild.
 *
 * @var mysqli                  $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['faculty_id'])) {
    return redirect()->route('login');
}

$faculty_id = (int) $_SESSION['faculty_id'];

$user_query = $conn->prepare(
    "SELECT id, name, email, profile_picture, department, school_id, program_id
     FROM users
     WHERE user_id = ? AND account_type = 2"
);
$user_query->bind_param('i', $faculty_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user_data = $user_result ? $user_result->fetch_assoc() : null;
$user_query->close();

if (!$user_data) {
    return redirect()->route('logout');
}

$user_db_id = (int) ($user_data['id'] ?? 0);
$user_name = (string) ($user_data['name'] ?? 'Faculty');
$user_email = (string) ($user_data['email'] ?? '');
$user_department = (string) ($user_data['department'] ?? '');
$profile_picture = $user_data['profile_picture'] ?? null;
$school_id = (int) ($user_data['school_id'] ?? 0);
$program_id = (int) ($user_data['program_id'] ?? 0);

// ─────────────────────────────────────────────────────────────
//  Academic year resolution — ONLY CURRENT ACTIVE YEAR
// ─────────────────────────────────────────────────────────────
// Get the current active academic year (any school, just the active one)
$current_academic_year = null;

// First try: get any active academic year
$current_ay_query = $conn->prepare(
    "SELECT id, academic_year, status, start_date, end_date 
     FROM academic_years 
     WHERE status = 'Active' 
     ORDER BY id DESC LIMIT 1"
);
if ($current_ay_query) {
    $current_ay_query->execute();
    $current_ay_result = $current_ay_query->get_result();
    $current_academic_year = $current_ay_result->fetch_assoc();
    $current_ay_query->close();
}

// If no active year, get the most recent one
if (!$current_academic_year) {
    $current_ay_query = $conn->prepare(
        "SELECT id, academic_year, status, start_date, end_date 
         FROM academic_years 
         ORDER BY id DESC LIMIT 1"
    );
    if ($current_ay_query) {
        $current_ay_query->execute();
        $current_ay_result = $current_ay_query->get_result();
        $current_academic_year = $current_ay_result->fetch_assoc();
        $current_ay_query->close();
    }
}

// Set selected_ay_id for other queries that need it
$selected_ay_id = $current_academic_year ? (int) $current_academic_year['id'] : 0;

// No dropdown - just a single value for display
$all_academic_years = [];
if ($current_academic_year) {
    $all_academic_years[] = $current_academic_year;
}

$school_name = 'Unknown School';
$school_query = $conn->prepare('SELECT id, name FROM schools WHERE id = ?');
if ($school_query) {
    $school_query->bind_param('i', $school_id);
    $school_query->execute();
    $school_row = $school_query->get_result()->fetch_assoc();
    if ($school_row && !empty($school_row['name'])) {
        $school_name = (string) $school_row['name'];
    }
    $school_query->close();
}

// ─────────────────────────────────────────────────────────────
//  POST: Create Folder
// ─────────────────────────────────────────────────────────────
if ($request->isMethod('post') && $request->has('create_folder')) {
    $folder_name = trim((string) $request->input('folder_name', ''));
    $folder_program_id = (int) $request->input('program_id', 0);

    if ($folder_name === '' || $folder_program_id <= 0) {
        return redirect()->route('faculty.user-dashboard')
            ->with('error_message', 'Please enter a folder name and select a program.');
    }

    $program_check = $conn->prepare('SELECT p.id, p.program_name FROM programs p WHERE p.id = ? AND p.school_id = ?');
    if (!$program_check) {
        return redirect()->route('faculty.user-dashboard')
            ->with('error_message', 'Unable to validate program.');
    }
    $program_check->bind_param('ii', $folder_program_id, $school_id);
    $program_check->execute();
    $program_row = $program_check->get_result()->fetch_assoc();
    $program_check->close();

    if (!$program_row) {
        return redirect()->route('faculty.user-dashboard')
            ->with('error_message', 'Invalid program selected.');
    }

    $insert_stmt = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
    if (!$insert_stmt) {
        return redirect()->route('faculty.user-dashboard')
            ->with('error_message', 'Error creating folder: ' . $conn->error);
    }
    $insert_stmt->bind_param('iis', $folder_program_id, $faculty_id, $folder_name);
    $ok = $insert_stmt->execute();
    $insert_stmt->close();

    if (!$ok) {
        return redirect()->route('faculty.user-dashboard')
            ->with('error_message', 'Error creating folder: ' . $conn->error);
    }

    return redirect()->route(
        'faculty.user-dashboard',
        $selected_ay_id > 0 ? ['ay_id' => $selected_ay_id] : []
    )->with('success_message', "Folder '{$folder_name}' has been created successfully in " . (string) $program_row['program_name'] . '!');
}

// ─────────────────────────────────────────────────────────────
//  Programs
// ─────────────────────────────────────────────────────────────
$programs = [];
$programs_query = $conn->prepare('SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC');
if ($programs_query) {
    $programs_query->bind_param('i', $school_id);
    $programs_query->execute();
    $programs_res = $programs_query->get_result();
    while ($r = $programs_res->fetch_assoc()) {
        $programs[] = $r;
    }
    $programs_query->close();
}

// ─────────────────────────────────────────────────────────────
//  Recent uploaded files
// ─────────────────────────────────────────────────────────────
$recent_files = [];
$files_sql = "
    SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, s.name as school_name
    FROM files f
    LEFT JOIN programs p ON f.program_id = p.id
    LEFT JOIN schools s ON p.school_id = s.id
    WHERE f.user_type = 'faculty' AND f.user_id = ? AND p.school_id = ?
      AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
";
if ($selected_ay_id > 0) {
    $files_sql .= ' AND f.ay_id = ?';
}
$files_sql .= ' ORDER BY f.uploaded_at DESC LIMIT 5';
$files_stmt = $conn->prepare($files_sql);
if ($files_stmt) {
    if ($selected_ay_id > 0) {
        $files_stmt->bind_param('iii', $faculty_id, $school_id, $selected_ay_id);
    } else {
        $files_stmt->bind_param('ii', $faculty_id, $school_id);
    }
    $files_stmt->execute();
    $files_res = $files_stmt->get_result();
    while ($r = $files_res->fetch_assoc()) {
        $recent_files[] = $r;
    }
    $files_stmt->close();
}

// ─────────────────────────────────────────────────────────────
//  Program folders
// ─────────────────────────────────────────────────────────────
$faculty_programs = [];
$faculty_programs_sql = "
    SELECT p.id, p.program_name,
           COALESCE(COUNT(f.id), 0) as total_files,
           COALESCE(SUM(CASE WHEN f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) as recent_files
    FROM programs p
    LEFT JOIN files f ON p.id = f.program_id
         AND f.user_type = 'faculty' AND f.user_id = ?
         AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
";
if ($selected_ay_id > 0) {
    $faculty_programs_sql .= ' AND f.ay_id = ?';
}
$faculty_programs_sql .= ' WHERE p.school_id = ? GROUP BY p.id, p.program_name ORDER BY p.program_name';
$faculty_programs_stmt = $conn->prepare($faculty_programs_sql);
if ($faculty_programs_stmt) {
    if ($selected_ay_id > 0) {
        $faculty_programs_stmt->bind_param('iii', $faculty_id, $selected_ay_id, $school_id);
    } else {
        $faculty_programs_stmt->bind_param('ii', $faculty_id, $school_id);
    }
    $faculty_programs_stmt->execute();
    $fp_res = $faculty_programs_stmt->get_result();
    while ($r = $fp_res->fetch_assoc()) {
        $faculty_programs[] = $r;
    }
    $faculty_programs_stmt->close();
}

// ─────────────────────────────────────────────────────────────
//  Today's classes
// ─────────────────────────────────────────────────────────────
$today_name = date('l');
$today_date = date('F j, Y');

$today_classes = [];
$today_stmt = $conn->prepare(
    "SELECT
        fs.schedule_id,
        fs.day_of_week,
        fs.start_time,
        fs.end_time,
        fs.room,
        fa.subject,
        fa.section,
        fa.assignment_id,
        sec.id AS section_id,
        sec.grade_level,
        sec.track_type,
        p.program_name
     FROM faculty_schedules fs
     INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id AND fa.status = 'active'
     LEFT JOIN sections sec ON sec.id = fa.section_id
     LEFT JOIN programs p ON p.id = fa.program_id
     WHERE fs.faculty_id = ? AND fs.status = 'active' AND fs.day_of_week = ?
     ORDER BY fs.start_time ASC"
);
if ($today_stmt) {
    $today_stmt->bind_param('is', $faculty_id, $today_name);
    $today_stmt->execute();
    $today_res = $today_stmt->get_result();
    while ($row = $today_res->fetch_assoc()) {
        $today_classes[] = $row;
    }
    $today_stmt->close();
}

// Student counts
if (!empty($today_classes)) {
    $ec = $conn->prepare("SELECT COUNT(*) AS c FROM class_enrollments WHERE schedule_id = ? AND status = 'active'");
    if ($ec) {
        foreach ($today_classes as $idx => $tc) {
            $sid = (int) ($tc['schedule_id'] ?? 0);
            $count = 0;
            if ($sid > 0) {
                $ec->bind_param('i', $sid);
                $ec->execute();
                $crow = $ec->get_result()->fetch_assoc();
                $count = (int) ($crow['c'] ?? 0);
            }
            $today_classes[$idx]['student_count'] = $count;
        }
        $ec->close();
    }
}

// Flag "now" classes
$now_hhmm = date('H:i:s');
foreach ($today_classes as $idx => $tc) {
    $st = (string) ($tc['start_time'] ?? '');
    $et = (string) ($tc['end_time'] ?? '');
    $today_classes[$idx]['is_now'] = ($st !== '' && $et !== '' && $st <= $now_hhmm && $now_hhmm < $et);
}

// ─────────────────────────────────────────────────────────────
//  My classes (keeping for stats only)
// ─────────────────────────────────────────────────────────────
$my_classes = [];
$classes_query = $conn->prepare(
    "SELECT DISTINCT
        fs.schedule_id,
        fa.subject AS course_code,
        fa.section AS section_label
     FROM faculty_schedules fs
     INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
     WHERE fs.faculty_id = ? AND fs.status = 'active' AND fa.status = 'active'"
);
if ($classes_query) {
    $classes_query->bind_param('i', $faculty_id);
    $classes_query->execute();
    $cres = $classes_query->get_result();
    while ($row = $cres->fetch_assoc()) {
        $my_classes[] = $row;
    }
    $classes_query->close();
}

// Total students taught
$total_students_taught = 0;
if (!empty($my_classes)) {
    $ec2 = $conn->prepare("SELECT COUNT(*) AS c FROM class_enrollments WHERE schedule_id = ? AND status = 'active'");
    if ($ec2) {
        foreach ($my_classes as $idx => $mc) {
            $sid = (int) ($mc['schedule_id'] ?? 0);
            $count = 0;
            if ($sid > 0) {
                $ec2->bind_param('i', $sid);
                $ec2->execute();
                $crow = $ec2->get_result()->fetch_assoc();
                $count = (int) ($crow['c'] ?? 0);
                $total_students_taught += $count;
            }
        }
        $ec2->close();
    }
}

// ─────────────────────────────────────────────────────────────
//  Lesson approval stats + recent activity
// ─────────────────────────────────────────────────────────────
$lessons_pending = 0;
$ai_pending = 0;
$recent_lesson_activity = [];

$hasLessons = false;
$lt = $conn->query("SHOW TABLES LIKE 'lessons'");
$hasLessons = $lt && $lt->num_rows > 0;

if ($hasLessons) {
    $approvalCol = $conn->query("SHOW COLUMNS FROM lessons LIKE 'approval_status'");
    $lessonsHasApproval = $approvalCol && $approvalCol->num_rows > 0;

    if ($lessonsHasApproval) {
        $lp = $conn->prepare(
            "SELECT COUNT(*) AS c
             FROM lessons l
             INNER JOIN faculty_schedules fs ON fs.schedule_id = l.schedule_id
             WHERE fs.faculty_id = ? AND l.approval_status = 'pending'"
        );
        if ($lp) {
            $lp->bind_param('i', $faculty_id);
            $lp->execute();
            $row = $lp->get_result()->fetch_assoc();
            $lessons_pending = (int) ($row['c'] ?? 0);
            $lp->close();
        }
    }

    $rlQuery = $lessonsHasApproval
        ? "SELECT l.id, l.title, l.created_at, l.approval_status,
                  fa.subject AS course_code, fa.section AS section_label
             FROM lessons l
             INNER JOIN faculty_schedules fs ON fs.schedule_id = l.schedule_id
             LEFT JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
             WHERE fs.faculty_id = ?
             ORDER BY l.created_at DESC
             LIMIT 10"
        : "SELECT l.id, l.title, l.created_at,
                  NULL AS approval_status,
                  fa.subject AS course_code, fa.section AS section_label
             FROM lessons l
             INNER JOIN faculty_schedules fs ON fs.schedule_id = l.schedule_id
             LEFT JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
             WHERE fs.faculty_id = ?
             ORDER BY l.created_at DESC
             LIMIT 10";

    $rl = $conn->prepare($rlQuery);
    if ($rl) {
        $rl->bind_param('i', $faculty_id);
        $rl->execute();
        $rlres = $rl->get_result();
        while ($row = $rlres->fetch_assoc()) {
            $recent_lesson_activity[] = $row;
        }
        $rl->close();
    }
}

$hasAi = false;
$at = $conn->query("SHOW TABLES LIKE 'ai_generated_content'");
$hasAi = $at && $at->num_rows > 0;

if ($hasAi) {
    $ap = $conn->prepare(
        "SELECT COUNT(*) AS c
         FROM ai_generated_content agc
         INNER JOIN faculty_schedules fs ON fs.schedule_id = agc.schedule_id
         WHERE fs.faculty_id = ? AND agc.status = 'pending'"
    );
    if ($ap) {
        $ap->bind_param('i', $faculty_id);
        $ap->execute();
        $row = $ap->get_result()->fetch_assoc();
        $ai_pending = (int) ($row['c'] ?? 0);
        $ap->close();
    }
}

// ─────────────────────────────────────────────────────────────
//  Submissions to grade
// ─────────────────────────────────────────────────────────────
$submissions_pending = 0;
$ast = $conn->query("SHOW TABLES LIKE 'assignment_submissions'");
$hasAssignments = $ast && $ast->num_rows > 0;
if ($hasAssignments) {
    $sp = $conn->prepare(
        "SELECT COUNT(*) AS c
         FROM assignment_submissions a
         INNER JOIN assignments ass ON a.assignment_id = ass.id
         INNER JOIN schedules s ON ass.schedule_id = s.id
         WHERE s.faculty_id = ? AND (a.status IS NULL OR a.status <> 'graded')"
    );
    if ($sp) {
        $sp->bind_param('i', $user_db_id);
        $sp->execute();
        $row = $sp->get_result()->fetch_assoc();
        $submissions_pending = (int) ($row['c'] ?? 0);
        $sp->close();
    }
}

// ─────────────────────────────────────────────────────────────
//  Stats bundle
// ─────────────────────────────────────────────────────────────
$dashboard_stats = [
    'classes' => count($my_classes),
    'students' => $total_students_taught,
    'lessons_pending' => $lessons_pending,
    'ai_pending' => $ai_pending,
    'submissions_pending' => $submissions_pending,
];

// ─────────────────────────────────────────────────────────────
//  Top 5 Students Leaderboard
// ─────────────────────────────────────────────────────────────
$top_students = [];

// Try to get from quiz_attempts if available
$hasQuizAttempts = false;
$qa = $conn->query("SHOW TABLES LIKE 'quiz_attempts'");
$hasQuizAttempts = $qa && $qa->num_rows > 0;

if ($hasQuizAttempts) {
    $leaderboard_query = $conn->prepare("
        SELECT 
            u.name,
            u.user_id,
            ROUND(AVG(qa.score), 2) as average_score,
            COUNT(qa.id) as total_attempts
        FROM quiz_attempts qa
        INNER JOIN users u ON qa.student_id = u.id
        WHERE u.account_type = 3 AND u.school_id = ?
        GROUP BY u.id, u.name, u.user_id
        ORDER BY average_score DESC
        LIMIT 5
    ");
    if ($leaderboard_query) {
        $leaderboard_query->bind_param('i', $school_id);
        $leaderboard_query->execute();
        $leaderboard_result = $leaderboard_query->get_result();
        while ($row = $leaderboard_result->fetch_assoc()) {
            $top_students[] = $row;
        }
        $leaderboard_query->close();
    }
}

// ─────────────────────────────────────────────────────────────
//  Recent Activities - USING ONLY REAL DATABASE LOGS
// ─────────────────────────────────────────────────────────────
$recent_activities = [];

// 1. Get logs from faculty_activity_logs table (this is your main activity log)
$hasActivityLogs = false;
$al_check = $conn->query("SHOW TABLES LIKE 'faculty_activity_logs'");
$hasActivityLogs = $al_check && $al_check->num_rows > 0;

if ($hasActivityLogs) {
    $activity_log_query = $conn->prepare("
        SELECT 
            'activity_log' as activity_type,
            action as action,
            details as details,
            created_at as created_at
        FROM faculty_activity_logs
        WHERE faculty_id = ?
        ORDER BY created_at DESC
        LIMIT 15
    ");
    if ($activity_log_query) {
        $activity_log_query->bind_param('i', $faculty_id);
        $activity_log_query->execute();
        $activity_log_result = $activity_log_query->get_result();
        while ($row = $activity_log_result->fetch_assoc()) {
            // Map action to icon
            $action_lower = strtolower($row['action']);
            if (strpos($action_lower, 'lesson') !== false || strpos($action_lower, 'upload') !== false) {
                $row['icon'] = 'bi-cloud-upload';
            } elseif (strpos($action_lower, 'quiz') !== false) {
                $row['icon'] = 'bi-puzzle';
            } elseif (strpos($action_lower, 'assignment') !== false) {
                $row['icon'] = 'bi-pencil-square';
            } elseif (strpos($action_lower, 'login') !== false) {
                $row['icon'] = 'bi-box-arrow-in-right';
            } elseif (strpos($action_lower, 'folder') !== false) {
                $row['icon'] = 'bi-folder-plus';
            } else {
                $row['icon'] = 'bi-bell';
            }
            $recent_activities[] = $row;
        }
        $activity_log_query->close();
    }
}

// 2. If no activity logs found, get real data from other tables
if (empty($recent_activities)) {
    
    // Get lesson uploads
    $lesson_query = $conn->prepare("
        SELECT 
            'lesson_upload' as activity_type,
            CONCAT('Uploaded lesson: ', l.title) as action,
            l.created_at as created_at
        FROM lessons l
        INNER JOIN faculty_schedules fs ON fs.schedule_id = l.schedule_id
        WHERE fs.faculty_id = ?
        ORDER BY l.created_at DESC
        LIMIT 10
    ");
    if ($lesson_query) {
        $lesson_query->bind_param('i', $faculty_id);
        $lesson_query->execute();
        $lesson_result = $lesson_query->get_result();
        while ($row = $lesson_result->fetch_assoc()) {
            $row['icon'] = 'bi-cloud-upload';
            $row['details'] = '';
            $recent_activities[] = $row;
        }
        $lesson_query->close();
    }
    
    // Get quiz creations
    $quiz_query = $conn->prepare("
        SELECT 
            'quiz_created' as activity_type,
            CONCAT('Created quiz: ', q.title) as action,
            q.created_at as created_at
        FROM quizzes q
        WHERE q.teacher_id = ?
        ORDER BY q.created_at DESC
        LIMIT 10
    ");
    if ($quiz_query) {
        $quiz_query->bind_param('i', $user_db_id);
        $quiz_query->execute();
        $quiz_result = $quiz_query->get_result();
        while ($row = $quiz_result->fetch_assoc()) {
            $row['icon'] = 'bi-puzzle';
            $row['details'] = '';
            $recent_activities[] = $row;
        }
        $quiz_query->close();
    }
    
    // Get file uploads
    $file_query = $conn->prepare("
        SELECT 
            'file_upload' as activity_type,
            CONCAT('Uploaded file: ', f.file_name) as action,
            f.uploaded_at as created_at
        FROM files f
        WHERE f.user_type = 'faculty' AND f.user_id = ?
        ORDER BY f.uploaded_at DESC
        LIMIT 10
    ");
    if ($file_query) {
        $file_query->bind_param('i', $faculty_id);
        $file_query->execute();
        $file_result = $file_query->get_result();
        while ($row = $file_result->fetch_assoc()) {
            $row['icon'] = 'bi-file-earmark-plus';
            $row['details'] = '';
            $recent_activities[] = $row;
        }
        $file_query->close();
    }
    
    // Get assignment creations
    $assign_query = $conn->prepare("
        SELECT 
            'assignment_created' as activity_type,
            CONCAT('Created assignment: ', a.title) as action,
            a.created_at as created_at
        FROM assignments a
        WHERE a.teacher_id = ?
        ORDER BY a.created_at DESC
        LIMIT 10
    ");
    if ($assign_query) {
        $assign_query->bind_param('i', $user_db_id);
        $assign_query->execute();
        $assign_result = $assign_query->get_result();
        while ($row = $assign_result->fetch_assoc()) {
            $row['icon'] = 'bi-pencil-square';
            $row['details'] = '';
            $recent_activities[] = $row;
        }
        $assign_query->close();
    }
    
    // Get logins
    $login_query = $conn->prepare("
        SELECT 
            'login' as activity_type,
            'Logged in' as action,
            login_time as created_at
        FROM faculty_logins
        WHERE faculty_id = ?
        ORDER BY login_time DESC
        LIMIT 10
    ");
    if ($login_query) {
        $login_query->bind_param('i', $faculty_id);
        $login_query->execute();
        $login_result = $login_query->get_result();
        while ($row = $login_result->fetch_assoc()) {
            $row['icon'] = 'bi-box-arrow-in-right';
            $row['details'] = '';
            $recent_activities[] = $row;
        }
        $login_query->close();
    }
    
    // Sort by created_at descending
    usort($recent_activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
}

// Limit to 10 activities
$recent_activities = array_slice($recent_activities, 0, 10);

// ─────────────────────────────────────────────────────────────
//  Initials for avatar
// ─────────────────────────────────────────────────────────────
$name_parts = preg_split('/\s+/', trim($user_name));
$initials = '';
if (is_array($name_parts) && count($name_parts) >= 2) {
    $initials = strtoupper(
        substr($name_parts[0] ?? 'F', 0, 1)
        . substr($name_parts[count($name_parts) - 1] ?? 'A', 0, 1)
    );
} else {
    $initials = strtoupper(substr($user_name, 0, 2));
}

// Password change flag
$force_password_change = false;
$fp_check = $conn->prepare("SELECT force_password_change FROM users WHERE user_id = ?");
if ($fp_check) {
    $fp_check->bind_param('i', $faculty_id);
    $fp_check->execute();
    $fp_result = $fp_check->get_result();
    $fp_row = $fp_result->fetch_assoc();
    $force_password_change = (bool) ($fp_row['force_password_change'] ?? false);
    $fp_check->close();
}

return [
    'faculty_id' => $faculty_id,
    'user_name' => $user_name,
    'user_email' => $user_email,
    'user_department' => $user_department,
    'profile_picture' => $profile_picture,
    'school_name' => $school_name,
    'selected_ay_id' => $selected_ay_id,
    'all_academic_years' => $all_academic_years,
    'current_academic_year' => $current_academic_year,
    'recent_files' => $recent_files,
    'faculty_programs' => $faculty_programs,
    'programs' => $programs,
    'require_password_change' => $force_password_change,
    'initials' => $initials,
    
    // Teacher-centric data
    'today_name' => $today_name,
    'today_date' => $today_date,
    'today_classes' => $today_classes,
    'my_classes' => $my_classes,
    'dashboard_stats' => $dashboard_stats,
    'recent_lesson_activity' => $recent_lesson_activity,
    
    // New variables for updated dashboard
    'top_students' => $top_students,
    'recent_activities' => $recent_activities,
];