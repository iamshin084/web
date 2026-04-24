<?php

use Illuminate\Http\Request;

/**
 * True when a 1-hour grid slot [slot, slot+1h) overlaps [start, end).
 */
function learnova_schedule_slot_overlaps(string $slotHhMm, string $startTime, string $endTime): bool
{
    $startTime = trim($startTime);
    $endTime = trim($endTime);
    if ($startTime === '' || $endTime === '') {
        return false;
    }
    $toMin = static function (string $t): int {
        $t = substr($t, 0, 5);

        $p = explode(':', $t);

        return (int) ($p[0] ?? 0) * 60 + (int) ($p[1] ?? 0);
    };
    $slotStart = $toMin($slotHhMm);
    $slotEnd = $slotStart + 60;
    $cs = $toMin($startTime);
    $ce = $toMin($endTime);
    if ($ce <= $cs) {
        return false;
    }

    return $cs < $slotEnd && $ce > $slotStart;
}

/**
 * Page-load runtime for /my-schedule (faculty only).
 * Returns an array consumed by faculty.my-schedule Blade view,
 * or a RedirectResponse after POST handling.
 */
function learnova_my_schedule_run(Request $request, mysqli $conn)
{
    if (!isset($_SESSION['faculty_id'])) {
        return redirect()->route('login');
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

    $uq = $conn->prepare(
        'SELECT id, user_id, name, email, department, profile_picture, school_id, program_id
         FROM users WHERE user_id = ? AND account_type = 2'
    );
    $uq->bind_param('i', $faculty_id);
    $uq->execute();
    $user_data = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$user_data) {
        return redirect()->route('login');
    }

    $user_db_id        = (int) ($user_data['id'] ?? 0);
    $user_name         = (string) ($user_data['name'] ?? '');
    $user_department   = (string) ($user_data['department'] ?? 'Faculty');
    $profile_picture   = $user_data['profile_picture'] ?? null;
    $faculty_school_id = (int) ($user_data['school_id'] ?? 0);

    // ── Active academic year ──
    $current_academic_year = null;
    if ($faculty_school_id) {
        $ay_q = $conn->prepare(
            "SELECT id, academic_year FROM academic_years
             WHERE school_id = ? AND status = 'Active'
               AND (start_date IS NULL OR start_date <= CURDATE())
               AND (end_date IS NULL OR end_date >= CURDATE())
             LIMIT 1"
        );
        $ay_q->bind_param('i', $faculty_school_id);
        $ay_q->execute();
        $current_academic_year = $ay_q->get_result()->fetch_assoc();
        $ay_q->close();

        if (!$current_academic_year) {
            $fb_q = $conn->prepare(
                'SELECT id, academic_year FROM academic_years WHERE school_id = ? ORDER BY start_date DESC LIMIT 1'
            );
            $fb_q->bind_param('i', $faculty_school_id);
            $fb_q->execute();
            $current_academic_year = $fb_q->get_result()->fetch_assoc();
            $fb_q->close();
        }
    }

    if (!$current_academic_year) {
        $r = $conn->query("SELECT id, academic_year FROM academic_years WHERE status = 'Active' ORDER BY start_date DESC LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $current_academic_year = $r->fetch_assoc();
        }
    }

    $academic_year_name = (string) ($current_academic_year['academic_year'] ?? 'Current Academic Year');

    // ── Fetch schedule — primary: faculty_schedules ──
    $schedule_data = [];
    $sq = $conn->prepare(
        "SELECT fs.schedule_id, fs.day_of_week, fs.start_time, fs.end_time, fs.room,
                fa.subject, fa.section, p.program_name
         FROM faculty_schedules fs
         LEFT JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
         LEFT JOIN programs p ON fa.program_id = p.id
         WHERE fs.faculty_id = ? AND fs.status = 'active'
         ORDER BY FIELD(fs.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), fs.start_time"
    );
    if ($sq) {
        $sq->bind_param('i', $faculty_id);
        $sq->execute();
        foreach ($sq->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $schedule_data[] = [
                'schedule_id'   => $r['schedule_id'],
                'course_code'   => $r['subject'] ?? 'N/A',
                'course_name'   => $r['subject'] ?? 'Class',
                'room'          => $r['room'] ?? 'N/A',
                'start_time'    => $r['start_time'],
                'end_time'      => $r['end_time'],
                'day_of_week'   => $r['day_of_week'],
                'student_count' => 0,
                'section'       => $r['section'] ?? 'N/A',
                'type'          => 'Lecture',
                'units'         => 3,
                'program_name'  => $r['program_name'] ?? '',
            ];
        }
        $sq->close();
    }

    // ── Fallback: schedules table ──
    if (empty($schedule_data)) {
        $sq2 = $conn->prepare(
            "SELECT s.id AS schedule_id, s.course_code, s.course_name, s.room,
                    s.start_time, s.end_time, s.day_of_week,
                    COALESCE(s.student_count, 0) AS student_count,
                    s.section, s.type, COALESCE(s.units, 3) AS units,
                    p.program_name
             FROM schedules s
             LEFT JOIN programs p ON s.program_id = p.id
             WHERE s.faculty_id = ?
             ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time"
        );
        if ($sq2) {
            $sq2->bind_param('i', $user_db_id);
            $sq2->execute();
            $schedule_data = $sq2->get_result()->fetch_all(MYSQLI_ASSOC);
            $sq2->close();
        }
    }

    // Get student counts for each class
    if (!empty($schedule_data)) {
        require_once app_path('Support/class_enrollment_helpers.php');
        learnova_ensure_class_enrollments_table($conn);
        $cntStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM class_enrollments WHERE schedule_id = ? AND status = \'active\'');
        if ($cntStmt) {
            foreach ($schedule_data as $idx => $class) {
                $sid = (int) ($class['schedule_id'] ?? 0);
                if ($sid <= 0) {
                    continue;
                }
                $cntStmt->bind_param('i', $sid);
                $cntStmt->execute();
                $crow = $cntStmt->get_result()->fetch_assoc();
                $schedule_data[$idx]['student_count'] = (int) ($crow['cnt'] ?? 0);
            }
            $cntStmt->close();
        }
    }

    // Build schedule by day for easy access
    $days_order      = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $schedule_by_day = [];
    foreach ($days_order as $d) {
        $schedule_by_day[$d] = [];
    }
    foreach ($schedule_data as $class) {
        $d = $class['day_of_week'] ?? '';
        if (isset($schedule_by_day[$d])) {
            $schedule_by_day[$d][] = $class;
        }
    }

    $total_classes = count($schedule_data);
    $rooms_used    = array_unique(array_filter(array_column($schedule_data, 'room'), fn($r) => !empty($r) && $r !== 'N/A'));
    $total_rooms   = count($rooms_used);

    $time_slots = [];
    for ($h = 7; $h <= 21; $h++) {
        $time_slots[] = sprintf('%02d:00', $h);
    }

    // ── Programs for folder modal ──
    $programs = [];
    if ($faculty_school_id) {
        $pq = $conn->prepare('SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name ASC');
        $pq->bind_param('i', $faculty_school_id);
        $pq->execute();
        $programs = $pq->get_result()->fetch_all(MYSQLI_ASSOC);
        $pq->close();
    }

    // ── POST: create_folder ──
    $success_message = session()->pull('folder_success');
    $error_message   = session()->pull('folder_error');

    if ($request->isMethod('POST') && $request->has('create_folder')) {
        $folder_name = trim((string) $request->input('folder_name', ''));
        $program_id  = (int) $request->input('program_id', 0);

        if ($folder_name !== '' && $program_id > 0) {
            $pc = $conn->prepare('SELECT id, program_name FROM programs WHERE id = ? AND school_id = ?');
            $pc->bind_param('ii', $program_id, $faculty_school_id);
            $pc->execute();
            $program_row = $pc->get_result()->fetch_assoc();
            $pc->close();

            if ($program_row) {
                $ins = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
                $ins->bind_param('iis', $program_id, $faculty_id, $folder_name);
                if ($ins->execute()) {
                    session()->flash('folder_success', "Folder '{$folder_name}' created in " . htmlspecialchars((string) ($program_row['program_name'] ?? '')) . '!');
                } else {
                    session()->flash('folder_error', 'Error creating folder: ' . $conn->error);
                }
                $ins->close();
            } else {
                session()->flash('folder_error', 'Invalid program selected.');
            }
        } else {
            session()->flash('folder_error', 'Please enter a folder name and select a program.');
        }

        return redirect()->route('faculty.my-schedule');
    }

    return [
        'user_name'          => $user_name,
        'user_department'    => $user_department,
        'profile_picture'    => $profile_picture,
        'schedule_data'      => $schedule_data,
        'schedule_by_day'    => $schedule_by_day,
        'time_slots'         => $time_slots,
        'days_order'         => $days_order,
        'total_classes'      => $total_classes,
        'total_rooms'        => $total_rooms,
        'no_schedule'        => empty($schedule_data),
        'academic_year_name' => $academic_year_name,
        'success_message'    => $success_message,
        'error_message'      => $error_message,
        'programs'           => $programs,
    ];
}