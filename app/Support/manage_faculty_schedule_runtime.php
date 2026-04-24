<?php

declare(strict_types=1);

/**
 * Manage Faculty Schedule — procedural runtime (mysqli).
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

// Verify admin access (account_type 1 = admin, 3 = dean)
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
$user_role = ((int) ($user_data['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';

require_once app_path('Support/shs_schema.php');
ensure_shs_schema($conn);

$is_dean = (int) ($user_data['account_type'] ?? 1) === 3;
$dean_school_id = $is_dean ? (int) ($user_data['school_id'] ?? 0) : 0;

$effective_school_id = 0;
if ($is_dean && $dean_school_id > 0) {
    $effective_school_id = $dean_school_id;
} else {
    $sid = (int) ($user_data['school_id'] ?? 0);
    if ($sid > 0) {
        $effective_school_id = $sid;
    } else {
        $firstSchool = $conn->query('SELECT id FROM schools ORDER BY id ASC LIMIT 1');
        if ($firstSchool && $fs = $firstSchool->fetch_assoc()) {
            $effective_school_id = (int) ($fs['id'] ?? 0);
        }
    }
}

// Ensure faculty_assignments table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'faculty_assignments'");
if ($tableCheck && $tableCheck->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS faculty_assignments (
        assignment_id  INT AUTO_INCREMENT PRIMARY KEY,
        faculty_id     INT NOT NULL,
        assignment_type ENUM('class', 'program', 'dean') NOT NULL,
        school_id      INT,
        program_id     INT,
        year_level     VARCHAR(20),
        section        VARCHAR(10),
        subject        VARCHAR(255),
        schedule       VARCHAR(255),
        notes          TEXT,
        assigned_by    INT,
        assigned_date  DATETIME DEFAULT CURRENT_TIMESTAMP,
        status         ENUM('active', 'inactive') DEFAULT 'active'
    )");
}

// Ensure faculty_schedules table exists
$scheduleTableCheck = $conn->query("SHOW TABLES LIKE 'faculty_schedules'");
if ($scheduleTableCheck && $scheduleTableCheck->num_rows == 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS faculty_schedules (
        schedule_id     INT AUTO_INCREMENT PRIMARY KEY,
        assignment_id   INT NOT NULL,
        faculty_id      INT NOT NULL,
        day_of_week     ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
        start_time      TIME NOT NULL,
        end_time        TIME NOT NULL,
        room            VARCHAR(50),
        academic_year_id INT,
        semester        VARCHAR(50),
        status          ENUM('active', 'inactive') DEFAULT 'active',
        created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
}

// ── POST: generate_schedules ─────────────────────────────────────────────────
if ($request->isMethod('POST') && $request->input('action') === 'generate_schedules') {
    $academic_year_id = (int) $request->input('academic_year_id');

    if ($academic_year_id <= 0) {
        $_SESSION['error_message'] = 'Select an academic period (school year + semester).';
        return redirect()->route('admin.manage-faculty-schedule');
    }

    $fa_ay_col = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE 'academic_year_id'");
    if (! $fa_ay_col || $fa_ay_col->num_rows === 0) {
        $_SESSION['error_message'] = 'Database is missing faculty_assignments.academic_year_id. Reload the app or open Manage Faculty once so the schema updates.';
        return redirect()->route('admin.manage-faculty-schedule');
    }

    $ay_has_school = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'school_id'");
    $ay_school_ok  = $ay_has_school && $ay_has_school->num_rows > 0;
    $ay_row        = null;
    if ($is_dean && $dean_school_id > 0 && $ay_school_ok) {
        $ayStmt = $conn->prepare('SELECT id, academic_year, semester FROM academic_years WHERE id = ? AND school_id = ? LIMIT 1');
        if ($ayStmt) {
            $ayStmt->bind_param('ii', $academic_year_id, $dean_school_id);
            $ayStmt->execute();
            $ay_row = $ayStmt->get_result()->fetch_assoc();
            $ayStmt->close();
        }
    } else {
        $ayStmt = $conn->prepare('SELECT id, academic_year, semester FROM academic_years WHERE id = ? LIMIT 1');
        if ($ayStmt) {
            $ayStmt->bind_param('i', $academic_year_id);
            $ayStmt->execute();
            $ay_row = $ayStmt->get_result()->fetch_assoc();
            $ayStmt->close();
        }
    }

    if (! $ay_row) {
        $_SESSION['error_message'] = 'Invalid academic period for your account, or that row was deleted.';
        return redirect()->route('admin.manage-faculty-schedule');
    }

    $grading_period = trim((string) ($ay_row['semester'] ?? ''));

    $clearStmt = $conn->prepare(
        'DELETE FROM faculty_schedules WHERE academic_year_id = ?'
    );
    if (! $clearStmt) {
        $_SESSION['error_message'] = 'Database error: ' . $conn->error;
        return redirect()->route('admin.manage-faculty-schedule');
    }
    $clearStmt->bind_param('i', $academic_year_id);
    $clearStmt->execute();
    $clearStmt->close();

    $assignmentsStmt = $conn->prepare("
        SELECT fa.*, u.name AS faculty_name, s.name AS school_name, p.program_name
        FROM   faculty_assignments fa
        JOIN   users u ON fa.faculty_id = u.user_id
        LEFT JOIN schools s ON fa.school_id = s.id
        LEFT JOIN programs p ON fa.program_id = p.id
        WHERE  fa.status = 'active' AND fa.assignment_type = 'class'
          AND  fa.academic_year_id = ?
        ORDER  BY fa.faculty_id
    ");
    if (! $assignmentsStmt) {
        $_SESSION['error_message'] = 'Database error: ' . $conn->error;
        return redirect()->route('admin.manage-faculty-schedule');
    }
    $assignmentsStmt->bind_param('i', $academic_year_id);
    $assignmentsStmt->execute();
    $assignments = $assignmentsStmt->get_result();

    if ($assignments->num_rows === 0) {
        $_SESSION['error_message'] = 'No class assignments for this academic period. In Manage Faculty, assign classes using the same “Academic year & semester” row (new assigns store academic_year_id).';
        return redirect()->route('admin.manage-faculty-schedule');
    }

    $schedule_hours_per_faculty = [];
    $schedules_generated        = 0;
    $total_hours                = 40;
    $days                       = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    $time_slots = [];
    for ($hour = 8; $hour <= 16; $hour++) {
        $time_slots[] = [
            'start' => sprintf('%02d:00:00', $hour),
            'end'   => sprintf('%02d:00:00', $hour + 1),
        ];
    }

    $roomPool = [];
    $roomsTbl = $conn->query("SHOW TABLES LIKE 'rooms'");
    if ($roomsTbl && $roomsTbl->num_rows > 0) {
        if ($is_dean && $dean_school_id > 0) {
            $rp = $conn->prepare('SELECT room_code FROM rooms WHERE status = ? AND school_id = ?');
            if ($rp) {
                $st = 'active';
                $rp->bind_param('si', $st, $dean_school_id);
                $rp->execute();
                $rpRes = $rp->get_result();
                if ($rpRes) {
                    while ($rr = $rpRes->fetch_assoc()) {
                        $code = trim((string) ($rr['room_code'] ?? ''));
                        if ($code !== '') {
                            $roomPool[] = $code;
                        }
                    }
                }
                $rp->close();
            }
        } else {
            $rp = $conn->prepare('SELECT room_code FROM rooms WHERE status = ?');
            if ($rp) {
                $st = 'active';
                $rp->bind_param('s', $st);
                $rp->execute();
                $rpRes = $rp->get_result();
                if ($rpRes) {
                    while ($rr = $rpRes->fetch_assoc()) {
                        $code = trim((string) ($rr['room_code'] ?? ''));
                        if ($code !== '') {
                            $roomPool[] = $code;
                        }
                    }
                }
                $rp->close();
            }
        }
    }
    if ($roomPool === []) {
        $roomPool = ['TBD'];
    }
    $occupied_slots = [];

    while ($assignment = $assignments->fetch_assoc()) {
        $faculty_id    = $assignment['faculty_id'];
        $assignment_id = $assignment['assignment_id'];
        $subject       = $assignment['subject'];
        $section       = $assignment['section'];

        if (! isset($schedule_hours_per_faculty[$faculty_id])) {
            $schedule_hours_per_faculty[$faculty_id] = [
                'total_hours'  => 0,
                'faculty_name' => $assignment['faculty_name'],
                'schedules'    => [],
            ];
        }

        $subject_hours = 3;
        $current_hours = $schedule_hours_per_faculty[$faculty_id]['total_hours'];
        if ($current_hours + $subject_hours > $total_hours) {
            continue;
        }

        $scheduled = false;
        $attempts  = 0;

        while (! $scheduled && $attempts < 50) {
            $day       = $days[array_rand($days)];
            $time_slot = $time_slots[array_rand($time_slots)];
            $room      = $roomPool[array_rand($roomPool)];
            $slot_key  = "{$day}_{$time_slot['start']}_{$room}";

            $conflict = false;
            foreach ($schedule_hours_per_faculty[$faculty_id]['schedules'] as $existing) {
                if ($existing['day'] === $day && $existing['start_time'] === $time_slot['start']) {
                    $conflict = true;
                    break;
                }
            }

            if (! isset($occupied_slots[$slot_key]) && ! $conflict) {
                $schedule_hours_per_faculty[$faculty_id]['schedules'][] = [
                    'day'           => $day,
                    'start_time'    => $time_slot['start'],
                    'end_time'      => $time_slot['end'],
                    'room'          => $room,
                    'subject'       => $subject,
                    'section'       => $section,
                    'assignment_id' => $assignment_id,
                ];
                $occupied_slots[$slot_key] = true;
                $schedule_hours_per_faculty[$faculty_id]['total_hours'] += 1;
                $scheduled = true;
            }
            $attempts++;
        }
    }

    if ($assignments instanceof mysqli_result) {
        $assignments->free();
    }
    if (isset($assignmentsStmt) && $assignmentsStmt instanceof mysqli_stmt) {
        $assignmentsStmt->close();
    }

    foreach ($schedule_hours_per_faculty as $fac_id => $data) {
        foreach ($data['schedules'] as $schedule) {
            $insertStmt = $conn->prepare("
                INSERT INTO faculty_schedules
                    (assignment_id, faculty_id, day_of_week, start_time, end_time, room, academic_year_id, semester)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if (! $insertStmt) {
                continue;
            }
            $insertStmt->bind_param(
                'iissssis',
                $schedule['assignment_id'],
                $fac_id,
                $schedule['day'],
                $schedule['start_time'],
                $schedule['end_time'],
                $schedule['room'],
                $academic_year_id,
                $grading_period
            );
            if ($insertStmt->execute()) {
                $schedules_generated++;
            }
        }
    }

    $_SESSION['success_message'] = "Generated {$schedules_generated} schedule slots for faculty members.";
    return redirect()->route('admin.manage-faculty-schedule');
}

// ── POST: update_schedule (AJAX) ─────────────────────────────────────────────
if ($request->isMethod('POST') && $request->input('action') === 'update_schedule') {
    $schedule_id = (int) $request->input('schedule_id');
    $day_of_week = $request->input('day_of_week', '');
    $start_time  = $request->input('start_time', '');
    $end_time    = $request->input('end_time', '');
    $room        = $request->input('room', '');

    $updateStmt = $conn->prepare(
        "UPDATE faculty_schedules SET day_of_week = ?, start_time = ?, end_time = ?, room = ? WHERE schedule_id = ?"
    );
    $updateStmt->bind_param('ssssi', $day_of_week, $start_time, $end_time, $room, $schedule_id);

    if ($updateStmt->execute()) {
        return response()->json(['success' => true,  'message' => 'Schedule updated successfully']);
    }
    return response()->json(['success' => false, 'message' => 'Failed to update schedule']);
}

// ── GET: delete_schedule ─────────────────────────────────────────────────────
if ($request->has('delete_schedule') && is_numeric($request->query('delete_schedule'))) {
    $schedule_id = (int) $request->query('delete_schedule');
    $deleteStmt  = $conn->prepare("DELETE FROM faculty_schedules WHERE schedule_id = ?");
    $deleteStmt->bind_param('i', $schedule_id);
    $deleteStmt->execute();
    return redirect()->route('admin.manage-faculty-schedule');
}

// ── Read-only: fetch view data ───────────────────────────────────────────────
$success_message = $_SESSION['success_message'] ?? '';
$error_message   = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$academicYears       = [];
$hasAySemSched       = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'semester'");
$hasAySemColSched    = $hasAySemSched && $hasAySemSched->num_rows > 0;
$hasAySchoolColSched = $conn->query("SHOW COLUMNS FROM academic_years LIKE 'school_id'");
$aySchoolOkSched     = $hasAySchoolColSched && $hasAySchoolColSched->num_rows > 0;

if ($is_dean && $dean_school_id > 0 && $aySchoolOkSched) {
    $ayListStmt = $conn->prepare(
        "SELECT id, academic_year, semester FROM academic_years WHERE school_id = ? ORDER BY COALESCE(start_date, '1900-01-01') DESC, id DESC"
    );
    if ($ayListStmt) {
        $ayListStmt->bind_param('i', $dean_school_id);
        $ayListStmt->execute();
        $ayListRes = $ayListStmt->get_result();
        if ($ayListRes) {
            while ($row = $ayListRes->fetch_assoc()) {
                $ay  = trim((string) ($row['academic_year'] ?? ''));
                $sem = $hasAySemColSched ? trim((string) ($row['semester'] ?? '')) : '';
                $academicYears[] = [
                    'id'        => (int) ($row['id'] ?? 0),
                    'year_name' => $sem !== '' ? ($ay . ' · ' . $sem) : ($ay !== '' ? $ay : ('ID ' . (int) ($row['id'] ?? 0))),
                ];
            }
        }
        $ayListStmt->close();
    }
} else {
    $academicYearsResult = $conn->query(
        "SELECT id, academic_year, semester FROM academic_years ORDER BY COALESCE(start_date, '1900-01-01') DESC, id DESC"
    );
    if ($academicYearsResult) {
        while ($row = $academicYearsResult->fetch_assoc()) {
            $ay  = trim((string) ($row['academic_year'] ?? ''));
            $sem = $hasAySemColSched ? trim((string) ($row['semester'] ?? '')) : '';
            $academicYears[] = [
                'id'        => (int) ($row['id'] ?? 0),
                'year_name' => $sem !== '' ? ($ay . ' · ' . $sem) : ($ay !== '' ? $ay : ('ID ' . (int) ($row['id'] ?? 0))),
            ];
        }
    }
}

$schedulesResult = $conn->query("
    SELECT fs.*, u.name AS faculty_name, fa.subject, fa.section, p.program_name
    FROM   faculty_schedules fs
    JOIN   users u ON fs.faculty_id = u.user_id
    LEFT JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
    LEFT JOIN programs p ON fa.program_id = p.id
    WHERE  fs.status = 'active'
    ORDER  BY u.name, fs.day_of_week, fs.start_time
");

$faculty_schedules = [];
if ($schedulesResult && $schedulesResult->num_rows > 0) {
    while ($row = $schedulesResult->fetch_assoc()) {
        $faculty_schedules[$row['faculty_name'] ?? 'Unknown Faculty'][] = $row;
    }
}

$rooms_catalog = [];
$rooms_cat_tbl = $conn->query("SHOW TABLES LIKE 'rooms'");
if ($rooms_cat_tbl && $rooms_cat_tbl->num_rows > 0) {
    $hasRoomNumberCol = false;
    $rnCheck = $conn->query("SHOW COLUMNS FROM `rooms` LIKE 'room_number'");
    if ($rnCheck && $rnCheck->num_rows > 0) {
        $hasRoomNumberCol = true;
    }
    $roomNumberSelect = $hasRoomNumberCol
        ? "COALESCE(NULLIF(TRIM(r.room_number), ''), r.room_code) AS room_number"
        : 'r.room_code AS room_number';
    $rc_q = $conn->query("
        SELECT r.room_code, r.building, r.school_id, {$roomNumberSelect}
        FROM rooms r
        WHERE r.status = 'active'
        ORDER BY r.room_code
    ");
    if ($rc_q) {
        while ($rr = $rc_q->fetch_assoc()) {
            // Dean: only rooms for their school. Administrator: all rooms (school_id on rows often
            // does not match users.school_id — filtering hid the catalog).
            if ($is_dean && $dean_school_id > 0 && (int) ($rr['school_id'] ?? 0) !== $dean_school_id) {
                continue;
            }
            $rooms_catalog[] = $rr;
        }
    }
}

return compact(
    'user_name',
    'user_role',
    'user_data',
    'academicYears',
    'faculty_schedules',
    'rooms_catalog',
    'success_message',
    'error_message'
);
