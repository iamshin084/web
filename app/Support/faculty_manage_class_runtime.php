<?php

declare(strict_types=1);

/**
 * Runtime for GET/POST /manage-class (faculty).
 *
 * Expects:
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

/**
 * Resolve grade / track / program for "Add Students" from a class row or schedule meta row.
 *
 * @param array<string,mixed> $classRow
 * @return array{grade:?string,track:?string,program_id:int}
 */
function learnova_manage_class_resolve_fetch_filters(array $classRow): array
{
    $grade = null;
    $track = null;
    $programId = 0;

    $subjectId = (int) ($classRow['subject_id'] ?? 0);
    if ($subjectId > 0) {
        $g = $classRow['subject_grade_level'] ?? null;
        $t = $classRow['subject_track_type'] ?? null;
        if ($g !== null && $g !== '') {
            $grade = (string) $g;
        }
        if ($t !== null && $t !== '') {
            $track = (string) $t;
        }
        $programId = (int) ($classRow['subject_program_id'] ?? 0);
    }

    if ($grade === null || $grade === '') {
        $g = $classRow['assignment_section_grade'] ?? null;
        if ($g !== null && $g !== '') {
            $grade = (string) $g;
        }
    }
    if ($track === null || $track === '') {
        $t = $classRow['assignment_section_track'] ?? null;
        if ($t !== null && $t !== '') {
            $track = (string) $t;
        }
    }
    if ($grade === null || $grade === '') {
        $yl = $classRow['assignment_year_level'] ?? null;
        if ($yl !== null && $yl !== '') {
            $ys = trim((string) $yl);
            if (in_array($ys, ['11', '12'], true)) {
                $grade = $ys;
            } elseif (preg_match('/(?:^|\D)(11|12)(?:\D|$)/', $ys, $m)) {
                $grade = $m[1];
            }
        }
    }
    if ($programId <= 0) {
        $programId = (int) ($classRow['assignment_program_id'] ?? 0);
    }

    return ['grade' => $grade, 'track' => $track, 'program_id' => $programId];
}

/**
 * Sections allowed for fetch filter (aligned with subject program + grade + track when possible).
 *
 * @return list<array<string,mixed>>
 */
function learnova_manage_class_load_sections_for_fetch(mysqli $conn, int $schoolId, ?string $grade, ?string $track, int $programId): array
{
    $out = [];
    if ($schoolId <= 0 || $grade === null || $grade === '' || $track === null || $track === '') {
        return $out;
    }

    if ($programId > 0) {
        $q = $conn->prepare(
            "SELECT sec.id, sec.section_name, sec.grade_level, sec.track_type
             FROM sections sec
             INNER JOIN shs_clusters sc ON sc.id = sec.cluster_id
             WHERE sec.school_id = ?
               AND sec.grade_level = ?
               AND sec.track_type = ?
               AND sc.program_id = ?
             ORDER BY sec.section_name"
        );
        if ($q) {
            $q->bind_param('issi', $schoolId, $grade, $track, $programId);
            $q->execute();
            $res = $q->get_result();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $out[] = $row;
                }
            }
            $q->close();
        }
    }

    if ($out === []) {
        $q2 = $conn->prepare(
            'SELECT id, section_name, grade_level, track_type FROM sections
             WHERE school_id = ? AND grade_level = ? AND track_type = ?
             ORDER BY section_name'
        );
        if ($q2) {
            $q2->bind_param('iss', $schoolId, $grade, $track);
            $q2->execute();
            $res2 = $q2->get_result();
            if ($res2) {
                while ($row = $res2->fetch_assoc()) {
                    $out[] = $row;
                }
            }
            $q2->close();
        }
    }

    return $out;
}

if (!isset($_SESSION['faculty_id'])) {
    return redirect()->route('login');
}

require_once app_path('Support/shs_schema_fixed.php');
require_once app_path('Support/faculty_schedule_bootstrap.php');
require_once app_path('Support/section_current_students_sync.php');
require_once app_path('Support/class_enrollment_helpers.php');

ensure_shs_schema($conn);

$faculty_id = (int) $_SESSION['faculty_id']; // users.user_id for account_type=2

$user_query = $conn->prepare(
    'SELECT id, user_id, name, email, department, profile_picture, school_id, program_id
     FROM users
     WHERE user_id = ? AND account_type = 2'
);
$user_query->bind_param('i', $faculty_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user_data = $user_result ? $user_result->fetch_assoc() : null;
$user_query->close();

if (!$user_data) {
    session()->forget(['folder_success', 'folder_error']);
    return redirect()->route('login');
}

$user_db_id = (int) ($user_data['id'] ?? 0); // users.id (PK)
$user_name = (string) ($user_data['name'] ?? '');
$user_department = (string) ($user_data['department'] ?? 'Faculty');
$profile_picture = $user_data['profile_picture'] ?? null;
$school_id = (int) ($user_data['school_id'] ?? 0);
$program_id = (int) ($user_data['program_id'] ?? 0);

// Match legacy: if profile_picture is empty, re-fetch it and keep null if still missing.
if (empty($profile_picture)) {
    $picture_query = $conn->prepare('SELECT profile_picture FROM users WHERE user_id = ?');
    $picture_query->bind_param('i', $faculty_id);
    $picture_query->execute();
    $picture_result = $picture_query->get_result();
    if ($picture_result && $picture_result->num_rows === 1) {
        $picture_data = $picture_result->fetch_assoc();
        $profile_picture = $picture_data['profile_picture'] ?? null;
    }
    $picture_query->close();
}

// Initials for avatar.
$initials = '';
if (is_string($user_name) && trim($user_name) !== '') {
    $name_parts = preg_split('/\s+/', trim($user_name));
    if (is_array($name_parts) && count($name_parts) >= 2) {
        $initials = strtoupper(
            (string) substr($name_parts[0] ?? '', 0, 1) . (string) substr($name_parts[count($name_parts) - 1] ?? '', 0, 1)
        );
    } else {
        $initials = strtoupper((string) substr($user_name, 0, 2));
    }
}

// Get current academic year (for badge + academic_year_id inserts).
$current_academic_year = null;
$academic_year_id = null;
$academic_year_name = 'Current Academic Year';

$ay_query = $conn->query(
    "SELECT id, academic_year
     FROM academic_years
     WHERE status = 'Active'
     ORDER BY start_date DESC
     LIMIT 1"
);

if ($ay_query && $ay_query->num_rows > 0) {
    $current_academic_year = $ay_query->fetch_assoc();
    $academic_year_id = (int) ($current_academic_year['id'] ?? 0);
    $academic_year_name = (string) ($current_academic_year['academic_year'] ?? $academic_year_name);
}

$semester = (string) $request->query('semester', '1st Semester'); // legacy default

$programs_list = [];
$programs_query = $conn->prepare('SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC');
$programs_query->bind_param('i', $school_id);
$programs_query->execute();
$programs_res = $programs_query->get_result();
if ($programs_res) {
    while ($r = $programs_res->fetch_assoc()) {
        $programs_list[] = $r;
    }
}
$programs_query->close();

// Ensure schedule exists in schedules table (legacy helper).
/**
 * @param array<string,mixed> $class
 */
$ensureScheduleExists = static function (mysqli $c, array $class, int $facultyDbId, ?int $ayId) {
    return learnova_ensure_schedule_row_for_class($c, $class, $facultyDbId, $ayId);
};

learnova_ensure_class_enrollments_table($conn);

// Fetch faculty classes.
$faculty_classes = [];

learnova_ensure_default_faculty_schedules($conn, $faculty_id, $academic_year_id);

$classes_query = $conn->prepare(
    "SELECT 
        fs.schedule_id,
        fa.subject as course_code,
        fa.subject as course_name,
        fa.section,
        fa.section_id AS assignment_section_id,
        fa.subject_id,
        fa.program_id AS assignment_program_id,
        fa.year_level AS assignment_year_level,
        subj.grade_level AS subject_grade_level,
        subj.track_type AS subject_track_type,
        subj.program_id AS subject_program_id,
        sec.grade_level AS assignment_section_grade,
        sec.track_type AS assignment_section_track,
        COALESCE(sec.max_students, 45) AS section_max_students,
        fs.day_of_week,
        fs.start_time,
        fs.end_time,
        fs.room,
        'Lecture' as type,
        COALESCE(subj.units, 3) AS units,
        fs.academic_year_id,
        fa.assignment_id,
        fs.faculty_id
    FROM faculty_schedules fs
    INNER JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
    LEFT JOIN sections sec ON sec.id = fa.section_id
    LEFT JOIN subjects subj ON subj.id = fa.subject_id
    WHERE fs.faculty_id = ? AND fs.status = 'active' AND fa.status = 'active'
    ORDER BY FIELD(fs.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), fs.start_time"
);
$classes_query->bind_param('i', $faculty_id);
$classes_query->execute();
$classes_result = $classes_query->get_result();
if ($classes_result) {
    $faculty_classes = $classes_result->fetch_all(MYSQLI_ASSOC);
}
$classes_query->close();

// Fallback to schedules table.
if (empty($faculty_classes)) {
    $classes_query2 = $conn->prepare(
        "SELECT 
            s.id as schedule_id, s.course_code, s.course_name, s.section, s.day_of_week,
            s.start_time, s.end_time, s.room, s.type,
            COALESCE(subj2.units, s.units, 3) AS units,
            s.student_count,
            s.academic_year_id, s.faculty_id,
            fa2.section_id AS assignment_section_id,
            fa2.subject_id,
            fa2.program_id AS assignment_program_id,
            fa2.year_level AS assignment_year_level,
            subj2.grade_level AS subject_grade_level,
            subj2.track_type AS subject_track_type,
            subj2.program_id AS subject_program_id,
            sec.grade_level AS assignment_section_grade,
            sec.track_type AS assignment_section_track,
            fa2.assignment_id,
            COALESCE(sec.max_students, 45) AS section_max_students
        FROM schedules s
        LEFT JOIN faculty_schedules fs2 ON fs2.schedule_id = s.id
        LEFT JOIN faculty_assignments fa2 ON fa2.assignment_id = fs2.assignment_id
        LEFT JOIN sections sec ON sec.id = fa2.section_id
        LEFT JOIN subjects subj2 ON subj2.id = fa2.subject_id
        WHERE s.faculty_id = ?
        ORDER BY s.day_of_week, s.start_time"
    );
    $classes_query2->bind_param('i', $user_db_id);
    $classes_query2->execute();
    $classes_result2 = $classes_query2->get_result();
    $faculty_classes = $classes_result2 ? $classes_result2->fetch_all(MYSQLI_ASSOC) : [];
    $classes_query2->close();
}

$faculty_classes = array_values(array_filter($faculty_classes, static function ($row) {
    return isset($row['schedule_id']) && (int) $row['schedule_id'] > 0;
}));

foreach ($faculty_classes as $idx => $class) {
    $ensureScheduleExists($conn, $class, $user_db_id, $academic_year_id);
    $faculty_classes[$idx] = $class;
}

// For template: compute Students Enrolled count per class (legacy counted inside template).
$count_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM class_enrollments WHERE schedule_id = ? AND status = 'active'");
foreach ($faculty_classes as $idx => $class) {
    $scheduleId = (int) ($class['schedule_id'] ?? 0);
    $count_stmt->bind_param('i', $scheduleId);
    $count_stmt->execute();
    $cnt_res = $count_stmt->get_result();
    $cnt_row = $cnt_res ? $cnt_res->fetch_assoc() : null;
    $faculty_classes[$idx]['student_count'] = (int) ($cnt_row['cnt'] ?? 0);
}
$count_stmt->close();

// Selected class.
$selected_class_id = (int) $request->query('class_id', 0);
$valid_ids = array_map('intval', array_column($faculty_classes, 'schedule_id'));
if ($selected_class_id <= 0 || !in_array($selected_class_id, $valid_ids, true)) {
    $selected_class_id = count($faculty_classes) > 0 ? (int) ($faculty_classes[0]['schedule_id'] ?? 0) : 0;
}

$selected_class = null;
foreach ($faculty_classes as $class) {
    if ((int) ($class['schedule_id'] ?? 0) === $selected_class_id) {
        $selected_class = $class;
        break;
    }
}

$fetch_filter_grade = null;
$fetch_filter_track = null;
$fetch_filter_program_id = 0;
$sections_for_fetch = [];
$fetch_filters_ready = false;

if ($selected_class) {
    $rf = learnova_manage_class_resolve_fetch_filters($selected_class);
    $fetch_filter_grade = $rf['grade'];
    $fetch_filter_track = $rf['track'];
    $fetch_filter_program_id = $rf['program_id'];
    if ($fetch_filter_grade !== null && $fetch_filter_grade !== '' && $fetch_filter_track !== null && $fetch_filter_track !== '') {
        $fetch_filters_ready = true;
        $sections_for_fetch = learnova_manage_class_load_sections_for_fetch(
            $conn,
            $school_id,
            $fetch_filter_grade,
            $fetch_filter_track,
            $fetch_filter_program_id
        );
    }
}

// Handle POST actions.
if ($request->isMethod('post') && $request->input('action')) {
    $action = (string) $request->input('action');

    if ($action === 'create_folder') {
        $folder_name = trim((string) $request->input('folder_name', ''));
        $folder_program_id = (int) $request->input('program_id', 0);

        if (!empty($folder_name) && $folder_program_id > 0) {
            $program_check = $conn->prepare('SELECT id, program_name FROM programs WHERE id = ? AND school_id = ?');
            $program_check->bind_param('ii', $folder_program_id, $school_id);
            $program_check->execute();
            $program_data = $program_check->get_result()->fetch_assoc();
            $program_check->close();

            if ($program_data) {
                $insert_folder = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
                $insert_folder->bind_param('iis', $folder_program_id, $faculty_id, $folder_name);
                $ok = $insert_folder->execute();
                $insert_folder->close();

                if ($ok) {
                    session()->put('folder_success', "Folder '{$folder_name}' created successfully in " . (string) $program_data['program_name'] . '!');
                } else {
                    session()->put('folder_error', 'Error creating folder: ' . $conn->error);
                }
            } else {
                session()->put('folder_error', 'Invalid program selected.');
            }
        } else {
            session()->put('folder_error', 'Please enter a folder name and select a program.');
        }

        return redirect()->route('faculty.manage-class', $selected_class_id > 0 ? ['class_id' => $selected_class_id] : []);
    }

    if ($action === 'fetch_by_grade_track') {
        $grade  = (string) $request->input('grade_level', '');
        $track  = (string) $request->input('track_type', '');
        $sched  = (int)   $request->input('schedule_id', 0);
        $filter_section_id = (int) $request->input('section_id', 0);

        $allowed_grades = ['11', '12'];
        $allowed_tracks = ['Academic', 'TechPro'];

        if (!in_array($grade, $allowed_grades, true) || !in_array($track, $allowed_tracks, true) || $sched <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid parameters.']);
        }

        $meta_stmt = $conn->prepare(
            "SELECT fa.subject_id, fa.program_id, fa.year_level AS assignment_year_level,
                    subj.grade_level AS subject_grade_level, subj.track_type AS subject_track_type, subj.program_id AS subject_program_id,
                    sec.grade_level AS assignment_section_grade, sec.track_type AS assignment_section_track
             FROM faculty_schedules fs
             INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
             LEFT JOIN subjects subj ON subj.id = fa.subject_id
             LEFT JOIN sections sec ON sec.id = fa.section_id
             WHERE fs.schedule_id = ? AND fs.faculty_id = ? AND fs.status = 'active' AND fa.status = 'active'
             LIMIT 1"
        );
        if (! $meta_stmt) {
            return response()->json(['success' => false, 'message' => 'Database error.']);
        }
        $meta_stmt->bind_param('ii', $sched, $faculty_id);
        $meta_stmt->execute();
        $meta_row = $meta_stmt->get_result()->fetch_assoc();
        $meta_stmt->close();

        if (! $meta_row) {
            return response()->json(['success' => false, 'message' => 'Class not found or access denied.']);
        }

        $reqFilters = learnova_manage_class_resolve_fetch_filters($meta_row);
        if ($reqFilters['grade'] === null || $reqFilters['grade'] === '' || $reqFilters['track'] === null || $reqFilters['track'] === '') {
            return response()->json(['success' => false, 'message' => 'This class has no linked subject or section; cannot resolve grade and track for enrollment.']);
        }
        if ($grade !== $reqFilters['grade'] || $track !== $reqFilters['track']) {
            return response()->json(['success' => false, 'message' => 'Grade and track must match this class subject.']);
        }

        if ($filter_section_id > 0) {
            $allowedSections = learnova_manage_class_load_sections_for_fetch(
                $conn,
                $school_id,
                $reqFilters['grade'],
                $reqFilters['track'],
                $reqFilters['program_id']
            );
            $allowedIds = array_map('intval', array_column($allowedSections, 'id'));
            if (! in_array($filter_section_id, $allowedIds, true)) {
                return response()->json(['success' => false, 'message' => 'Invalid section for this class subject.']);
            }
        }

        if ($filter_section_id > 0) {
            $fetch_query = $conn->prepare(
                "SELECT s.id, s.student_id AS student_number, s.first_name, s.last_name, s.middle_name,
                        s.grade_level, s.track_type, sec.section_name
                 FROM students s
                 LEFT JOIN sections sec ON s.section_id = sec.id
                 WHERE s.grade_level = ? AND s.track_type = ?
                   AND s.section_id = ?
                   AND s.id NOT IN (
                       SELECT ce.student_id FROM class_enrollments ce
                       WHERE ce.schedule_id = ? AND ce.status = 'active'
                   )
                 ORDER BY s.last_name, s.first_name"
            );
            if ($fetch_query) {
                $fetch_query->bind_param('ssii', $grade, $track, $filter_section_id, $sched);
            }
        } else {
            $fetch_query = $conn->prepare(
                "SELECT s.id, s.student_id AS student_number, s.first_name, s.last_name, s.middle_name,
                        s.grade_level, s.track_type, sec.section_name
                 FROM students s
                 LEFT JOIN sections sec ON s.section_id = sec.id
                 WHERE s.grade_level = ? AND s.track_type = ?
                   AND s.id NOT IN (
                       SELECT ce.student_id FROM class_enrollments ce
                       WHERE ce.schedule_id = ? AND ce.status = 'active'
                   )
                 ORDER BY s.last_name, s.first_name"
            );
            if ($fetch_query) {
                $fetch_query->bind_param('ssi', $grade, $track, $sched);
            }
        }

        $students = [];
        if ($fetch_query) {
            $fetch_query->execute();
            $fetch_res = $fetch_query->get_result();
            $students = $fetch_res ? $fetch_res->fetch_all(MYSQLI_ASSOC) : [];
            $fetch_query->close();
        }

        return response()->json(['success' => true, 'students' => $students, 'count' => count($students)]);
    }

    if ($action === 'add_bulk') {
        $student_ids  = $request->input('student_ids', []);
        $schedule_id  = (int) $request->input('schedule_id', 0);

        if (!is_array($student_ids) || empty($student_ids) || $schedule_id <= 0) {
            return response()->json(['success' => false, 'message' => 'No students selected.']);
        }

        $class_info = null;
        foreach ($faculty_classes as $class) {
            if ((int) ($class['schedule_id'] ?? 0) === $schedule_id) {
                $class_info = $class;
                break;
            }
        }

        if (!$class_info) {
            return response()->json(['success' => false, 'message' => 'Class not found.']);
        }

        $ensureScheduleExists($conn, $class_info, $user_db_id, $academic_year_id);

        $verify_faculty = $conn->prepare('SELECT id FROM users WHERE id = ? AND account_type = 2');
        $verify_faculty->bind_param('i', $user_db_id);
        $verify_faculty->execute();
        $faculty_exists = $verify_faculty->get_result()->fetch_assoc();
        $verify_faculty->close();

        if (!$faculty_exists) {
            return response()->json(['success' => false, 'message' => 'Faculty record not found.']);
        }

        $class_section_id = learnova_resolve_class_section_id($conn, $class_info);

        $course_code  = mb_substr((string) ($class_info['course_code'] ?? 'Class'), 0, 20) ?: 'Class';
        $ay_id        = (int) ($class_info['academic_year_id'] ?? $academic_year_id);
        $added        = 0;
        $skipped      = 0;

        $insert_query = $conn->prepare(
            'INSERT IGNORE INTO class_enrollments (schedule_id, student_id, faculty_id, section_id, course_code, academic_year_id, semester)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $update_student_section = $conn->prepare('UPDATE students SET section_id = ? WHERE id = ?');

        foreach ($student_ids as $raw_id) {
            $sid = (int) $raw_id;
            if ($sid <= 0) { continue; }

            $sq = $conn->prepare('SELECT id, section_id FROM students WHERE id = ?');
            $sq->bind_param('i', $sid);
            $sq->execute();
            $srow = $sq->get_result()->fetch_assoc();
            $sq->close();

            if (!$srow) { $skipped++; continue; }

            $student_section = (int) ($srow['section_id'] ?? 0);
            $enrollment_section_id = $class_section_id > 0 ? $class_section_id : $student_section;
            if ($enrollment_section_id <= 0) { $skipped++; continue; }

            $insert_query->bind_param('iiisiss', $schedule_id, $sid, $user_db_id, $enrollment_section_id, $course_code, $ay_id, $semester);
            if ($insert_query->execute() && $conn->affected_rows > 0) {
                $added++;
                if ($class_section_id > 0 && $update_student_section) {
                    $update_student_section->bind_param('ii', $class_section_id, $sid);
                    $update_student_section->execute();
                    learnova_sync_section_current_students_many($conn, [$student_section, $class_section_id]);
                }
            } else {
                $skipped++;
            }
        }
        $insert_query->close();
        if ($update_student_section) {
            $update_student_section->close();
        }

        $msg = $added . ' student' . ($added !== 1 ? 's' : '') . ' added successfully.';
        if ($skipped > 0) {
            $msg .= ' ' . $skipped . ' skipped (no section or already enrolled).';
        }

        return response()->json(['success' => true, 'message' => $msg, 'added' => $added, 'skipped' => $skipped]);
    }

    if ($action === 'add_student') {
        $schedule_id = (int) $request->input('schedule_id', 0);
        $student_id = (int) $request->input('student_id', 0);

        // Find class_info (legacy iterates faculty_classes array).
        $class_info = null;
        foreach ($faculty_classes as $class) {
            if ((int) ($class['schedule_id'] ?? 0) === $schedule_id) {
                $class_info = $class;
                break;
            }
        }

        if ($class_info) {
            $ensureScheduleExists($conn, $class_info, $user_db_id, $academic_year_id);

            $student_query = $conn->prepare('SELECT id, section_id, grade_level, track_type FROM students WHERE id = ?');
            $student_query->bind_param('i', $student_id);
            $student_query->execute();
            $student_info = $student_query->get_result()->fetch_assoc();
            $student_query->close();

            if (!$student_info) {
                return response()->json(['success' => false, 'message' => 'Student not found']);
            }

            $class_section_id = learnova_resolve_class_section_id($conn, $class_info);
            $student_section = (int) ($student_info['section_id'] ?? 0);
            $enrollment_section_id = $class_section_id > 0 ? $class_section_id : $student_section;

            if ($enrollment_section_id <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'This class has no section on file, and the student is not assigned to a section yet.',
                ]);
            }

            $check_query = $conn->prepare("SELECT enrollment_id FROM class_enrollments WHERE schedule_id = ? AND student_id = ? AND status = 'active'");
            $check_query->bind_param('ii', $schedule_id, $student_id);
            $check_query->execute();
            $existing = $check_query->get_result();
            $check_query->close();

            if ($existing && $existing->num_rows > 0) {
                return response()->json(['success' => false, 'message' => 'Student is already enrolled in this class']);
            }

            $faculty_db_id = $user_db_id;

            $verify_faculty = $conn->prepare('SELECT id FROM users WHERE id = ? AND account_type = 2');
            $verify_faculty->bind_param('i', $faculty_db_id);
            $verify_faculty->execute();
            $faculty_exists = $verify_faculty->get_result()->fetch_assoc();
            $verify_faculty->close();

            if (!$faculty_exists) {
                return response()->json(['success' => false, 'message' => 'Faculty record not found in users table']);
            }

            $insert_query = $conn->prepare(
                'INSERT INTO class_enrollments (schedule_id, student_id, faculty_id, section_id, course_code, academic_year_id, semester)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $course_code = mb_substr((string) ($class_info['course_code'] ?? ''), 0, 20);
            if ($course_code === '') {
                $course_code = 'Class';
            }
            $academic_year = (int) ($class_info['academic_year_id'] ?? $academic_year_id);
            $insert_query->bind_param(
                'iiisiss',
                $schedule_id,
                $student_id,
                $faculty_db_id,
                $enrollment_section_id,
                $course_code,
                $academic_year,
                $semester
            );

            $ok = $insert_query->execute();
            $err = $insert_query->error;
            $insert_query->close();

            if ($ok) {
                if ($class_section_id > 0) {
                    $sync_section = $conn->prepare('UPDATE students SET section_id = ? WHERE id = ?');
                    $sync_section->bind_param('ii', $class_section_id, $student_id);
                    $sync_section->execute();
                    $sync_section->close();
                    learnova_sync_section_current_students_many($conn, [$student_section, $class_section_id]);
                }

                return response()->json(['success' => true, 'message' => 'Student added successfully']);
            }

            return response()->json(['success' => false, 'message' => 'Failed to add student: ' . $err]);
        }

        return response()->json(['success' => false, 'message' => 'Class not found']);
    }

    if ($action === 'remove_student') {
        $enrollment_id = (int) $request->input('enrollment_id', 0);

        $update_query = $conn->prepare("UPDATE class_enrollments SET status = 'dropped' WHERE enrollment_id = ?");
        $update_query->bind_param('i', $enrollment_id);
        $ok = $update_query->execute();
        $err = $update_query->error;
        $update_query->close();

        if ($ok) {
            return response()->json(['success' => true, 'message' => 'Student removed successfully']);
        }

        return response()->json(['success' => false, 'message' => 'Failed to remove student: ' . $err]);
    }

    return response()->json(['success' => false, 'message' => 'Unknown action'], 400);
}

// GET: enrolled students for selected class.
$enrolled_students = [];
if ($selected_class_id) {
    $students_query = $conn->prepare(
        "SELECT ce.enrollment_id, ce.student_id, ce.enrollment_date, ce.status,
                s.student_id as student_number, s.first_name, s.last_name, s.middle_name,
                s.email, s.gender, sec.section_name, s.grade_level, s.track_type
         FROM class_enrollments ce
         JOIN students s ON ce.student_id = s.id
         LEFT JOIN sections sec ON s.section_id = sec.id
         WHERE ce.schedule_id = ? AND ce.status = 'active'
         ORDER BY s.last_name, s.first_name"
    );
    $students_query->bind_param('i', $selected_class_id);
    $students_query->execute();
    $res = $students_query->get_result();
    $enrolled_students = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $students_query->close();
}

$total_enrolled = count($enrolled_students);
$class_capacity = (int) (($selected_class ?? [])['section_max_students'] ?? 0);
if ($class_capacity <= 0) {
    $class_capacity = 45;
}
$available_spots = max(0, $class_capacity - $total_enrolled);

// Flash messages.
$folder_success = session('folder_success');
$folder_error = session('folder_error');
session()->forget(['folder_success', 'folder_error']);

return [
    'faculty_id' => $faculty_id,
    'user_name' => $user_name,
    'user_department' => $user_department,
    'profile_picture' => $profile_picture,
    'initials' => $initials,
    'academic_year_id' => $academic_year_id,
    'academic_year_name' => $academic_year_name,
    'semester' => $semester,
    'programs_list' => $programs_list,
    'faculty_classes' => $faculty_classes,
    'selected_class_id' => $selected_class_id,
    'selected_class' => $selected_class,
    'enrolled_students' => $enrolled_students,
    'total_enrolled' => $total_enrolled,
    'class_capacity' => $class_capacity,
    'available_spots' => $available_spots,
    'sections_for_fetch' => $sections_for_fetch,
    'fetch_filter_grade' => $fetch_filter_grade,
    'fetch_filter_track' => $fetch_filter_track,
    'fetch_filter_program_id' => $fetch_filter_program_id,
    'fetch_filters_ready' => $fetch_filters_ready,
    'folder_success' => $folder_success,
    'folder_error' => $folder_error,
];

