<?php
/**
 * faculty_assignments alone is not enough for Manage Class — rows must exist in faculty_schedules.
 * Create one default slot per class assignment when none exist (admin can replace via Generate Schedules).
 */

function learnova_active_academic_year_id(mysqli $conn)
{
    $r = $conn->query("SELECT id FROM academic_years WHERE status = 'Active' ORDER BY start_date DESC LIMIT 1");
    if ($r && $r->num_rows > 0) {
        return (int)$r->fetch_assoc()['id'];
    }
    return null;
}

function learnova_ensure_default_faculty_schedules(mysqli $conn, int $facultyUserId, $academicYearId)
{
    $t1 = $conn->query("SHOW TABLES LIKE 'faculty_assignments'");
    $t2 = $conn->query("SHOW TABLES LIKE 'faculty_schedules'");
    if (!$t1 || $t1->num_rows === 0 || !$t2 || $t2->num_rows === 0) {
        return 0;
    }

    $fsCols = [];
    $cr = $conn->query('SHOW COLUMNS FROM faculty_schedules');
    if ($cr) {
        while ($c = $cr->fetch_assoc()) {
            $fsCols[$c['Field']] = true;
        }
    }

    $gpChkFa = $conn->query("SHOW COLUMNS FROM faculty_assignments LIKE 'grading_period'");
    $hasFaGp = $gpChkFa && $gpChkFa->num_rows > 0;

    $sel = 'SELECT fa.assignment_id, fa.faculty_id';
    if ($hasFaGp) {
        $sel .= ', fa.grading_period';
    }

    $sel .= ' FROM faculty_assignments fa
        WHERE fa.faculty_id = ' . (int)$facultyUserId . "
        AND fa.status = 'active' AND fa.assignment_type = 'class'
        AND NOT EXISTS (
            SELECT 1 FROM faculty_schedules fs
            WHERE fs.assignment_id = fa.assignment_id AND fs.faculty_id = fa.faculty_id
        )";

    $res = $conn->query($sel);
    if (!$res || $res->num_rows === 0) {
        return 0;
    }

    $inserted = 0;
    while ($row = $res->fetch_assoc()) {
        $aid = (int)$row['assignment_id'];
        $fid = (int)$row['faculty_id'];

        $gp = isset($row['grading_period']) && $row['grading_period'] !== '' && $row['grading_period'] !== null
            ? $conn->real_escape_string((string)$row['grading_period'])
            : '1st Grading';

        $parts = [
            'assignment_id=' . $aid,
            'faculty_id=' . $fid,
            "day_of_week='Monday'",
            "start_time='08:00:00'",
            "end_time='09:00:00'",
            "room='TBD'",
            "status='active'",
        ];

        if (isset($fsCols['grading_period'])) {
            $parts[] = "grading_period='" . $gp . "'";
        }
        if (isset($fsCols['semester'])) {
            $parts[] = "semester='" . $gp . "'";
        }
        if ($academicYearId !== null && (int)$academicYearId > 0 && isset($fsCols['academic_year_id'])) {
            $parts[] = 'academic_year_id=' . (int)$academicYearId;
        }

        $sql = 'INSERT INTO faculty_schedules SET ' . implode(', ', $parts);
        if ($conn->query($sql)) {
            $inserted++;
        }
    }
    return $inserted;
}

/**
 * Mirror manage-class: ensure schedules.id exists for each faculty_schedules row (AI / quiz / test bank read schedules only).
 */
function learnova_ensure_schedules_table_row(mysqli $conn, array $class, int $facultyDbId, $academicYearId)
{
    if (empty($class['schedule_id'])) {
        return false;
    }

    $st = $conn->query("SHOW TABLES LIKE 'schedules'");
    if (!$st || $st->num_rows === 0) {
        return false;
    }

    $sid = (int)$class['schedule_id'];
    $check = $conn->prepare('SELECT id FROM schedules WHERE id = ? LIMIT 1');
    if (!$check) {
        return false;
    }

    $check->bind_param('i', $sid);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $check->close();
        return true;
    }

    $check->close();

    $type = isset($class['type']) ? (string)$class['type'] : 'Lecture';
    $unitsStr = isset($class['units']) ? (string)$class['units'] : '3';
    $course_code = isset($class['course_code']) ? mb_substr((string)$class['course_code'], 0, 20) : '';
    $course_name = isset($class['course_name']) ? mb_substr((string)$class['course_name'], 0, 100) : '';
    if ($course_code === '') {
        $course_code = 'Class';
    }
    if ($course_name === '') {
        $course_name = $course_code;
    }

    $day_of_week = isset($class['day_of_week']) ? (string)$class['day_of_week'] : 'Monday';
    $start_time = isset($class['start_time']) ? (string)$class['start_time'] : '08:00:00';
    $end_time = isset($class['end_time']) ? (string)$class['end_time'] : '09:00:00';
    $room = isset($class['room']) ? (string)$class['room'] : '';
    $section = isset($class['section']) ? mb_substr((string)$class['section'], 0, 50) : '';

    $ay = ($academicYearId !== null && (int)$academicYearId > 0) ? (int)$academicYearId : null;
    if ($ay !== null) {
        $insert = $conn->prepare('
            INSERT INTO schedules (
                id, faculty_id, academic_year_id, course_code, course_name,
                day_of_week, start_time, end_time, room, type, units, section,
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ');
        if (!$insert) {
            return false;
        }

        $insert->bind_param(
            'iiisssssssss',
            $sid,
            $facultyDbId,
            $ay,
            $course_code,
            $course_name,
            $day_of_week,
            $start_time,
            $end_time,
            $room,
            $type,
            $unitsStr,
            $section
        );
    } else {
        $insert = $conn->prepare('
            INSERT INTO schedules (
                id, faculty_id, course_code, course_name,
                day_of_week, start_time, end_time, room, type, units, section,
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ');
        if (!$insert) {
            return false;
        }

        $insert->bind_param(
            'iisssssssss',
            $sid,
            $facultyDbId,
            $course_code,
            $course_name,
            $day_of_week,
            $start_time,
            $end_time,
            $room,
            $type,
            $unitsStr,
            $section
        );
    }

    $ok = $insert->execute();
    $insert->close();
    return $ok;
}

/**
 * Call before any faculty page that lists classes from schedules only.
 */
function learnova_sync_faculty_assignments_into_schedules(mysqli $conn, int $facultyUserId, int $facultyDbId, $academicYearId)
{
    learnova_ensure_default_faculty_schedules($conn, $facultyUserId, $academicYearId);

    $joinSql = '
        SELECT fs.schedule_id, fa.subject AS course_code, fa.subject AS course_name, fa.section,
               fs.day_of_week, fs.start_time, fs.end_time, fs.room, \'Lecture\' AS type, 3 AS units
        FROM faculty_schedules fs
        INNER JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
        WHERE fs.faculty_id = ? AND fs.status = \'active\' AND fa.status = \'active\'
        ORDER BY fs.schedule_id
    ';

    $stmt = $conn->prepare($joinSql);
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('i', $facultyUserId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($rows)) {
        learnova_ensure_default_faculty_schedules($conn, $facultyUserId, $academicYearId);

        $stmt = $conn->prepare($joinSql);
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('i', $facultyUserId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    foreach ($rows as $class) {
        learnova_ensure_schedules_table_row($conn, $class, $facultyDbId, $academicYearId);
    }
}

