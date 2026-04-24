<?php

declare(strict_types=1);

require_once app_path('Support/section_current_students_sync.php');

/**
 * Legacy: ensure class_enrollments exists (same DDL as faculty manage-class).
 */
function learnova_ensure_class_enrollments_table(mysqli $conn): void
{
    $enrollmentTableCheck = $conn->query("SHOW TABLES LIKE 'class_enrollments'");
    if ($enrollmentTableCheck && $enrollmentTableCheck->num_rows == 0) {
        $createEnrollmentTable = "CREATE TABLE IF NOT EXISTS class_enrollments (
        enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
        schedule_id INT NOT NULL,
        student_id INT NOT NULL,
        faculty_id INT NOT NULL,
        section_id INT NOT NULL,
        course_code VARCHAR(20) NOT NULL,
        academic_year_id INT,
        semester VARCHAR(20),
        enrollment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        status ENUM('active', 'dropped', 'completed') DEFAULT 'active',
        UNIQUE KEY unique_enrollment (schedule_id, student_id),
        INDEX idx_schedule (schedule_id),
        INDEX idx_student (student_id),
        INDEX idx_faculty (faculty_id),
        FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE
    )";
        $conn->query($createEnrollmentTable);
    }
}

/**
 * faculty_schedules.faculty_id is usually users.user_id; schedules.faculty_id is users.id.
 * class_enrollments.faculty_id FK targets users.id — resolve to primary key.
 */
function learnova_faculty_users_primary_key(mysqli $conn, int $facultyIdOrUserId): int
{
    if ($facultyIdOrUserId <= 0) {
        return 0;
    }

    $st = $conn->prepare('SELECT id FROM users WHERE id = ? AND account_type = 2 LIMIT 1');
    if ($st) {
        $st->bind_param('i', $facultyIdOrUserId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if (!empty($row['id'])) {
            return (int) $row['id'];
        }
    }

    $st2 = $conn->prepare('SELECT id FROM users WHERE user_id = ? AND account_type = 2 LIMIT 1');
    if ($st2) {
        $st2->bind_param('i', $facultyIdOrUserId);
        $st2->execute();
        $row2 = $st2->get_result()->fetch_assoc();
        $st2->close();

        return (int) ($row2['id'] ?? 0);
    }

    return 0;
}

/**
 * Section ID from the class assignment (faculty_assignments.section_id).
 *
 * @param array<string, mixed> $class_info
 */
function learnova_resolve_class_section_id(mysqli $conn, array $class_info): int
{
    $sid = (int) ($class_info['assignment_section_id'] ?? 0);
    if ($sid > 0) {
        return $sid;
    }

    $aid = (int) ($class_info['assignment_id'] ?? 0);
    if ($aid > 0) {
        $st = $conn->prepare('SELECT section_id FROM faculty_assignments WHERE assignment_id = ? LIMIT 1');
        if ($st) {
            $st->bind_param('i', $aid);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            $sid = (int) ($row['section_id'] ?? 0);
            if ($sid > 0) {
                return $sid;
            }
        }
    }

    $schedId = (int) ($class_info['schedule_id'] ?? 0);
    if ($schedId > 0) {
        $st = $conn->prepare(
            'SELECT fa.section_id
             FROM faculty_schedules fs
             INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
             WHERE fs.schedule_id = ?
             LIMIT 1'
        );
        if ($st) {
            $st->bind_param('i', $schedId);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();

            return (int) ($row['section_id'] ?? 0);
        }
    }

    return 0;
}

/**
 * Ensure a row exists in schedules for this faculty_schedules id (legacy mirror).
 *
 * @param array<string, mixed> $class
 */
function learnova_ensure_schedule_row_for_class(mysqli $c, array $class, int $facultyDbId, ?int $ayId): bool
{
    if (!isset($class['schedule_id']) || empty($class['schedule_id'])) {
        return false;
    }

    $scheduleId = (int) $class['schedule_id'];
    $check = $c->prepare('SELECT id FROM schedules WHERE id = ?');
    $check->bind_param('i', $scheduleId);
    $check->execute();
    $result = $check->get_result();

    if ($result && $result->num_rows === 0) {
        $insert = $c->prepare(
            "INSERT INTO schedules (
                id, faculty_id, academic_year_id, course_code, course_name,
                day_of_week, start_time, end_time, room, type, units, section,
                created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
        );

        $scheduleColumnLengths = [];
        $columnRes = $c->query('SHOW COLUMNS FROM schedules');
        if ($columnRes) {
            while ($column = $columnRes->fetch_assoc()) {
                $field = (string) ($column['Field'] ?? '');
                $typeDef = (string) ($column['Type'] ?? '');
                if (preg_match('/varchar\((\d+)\)/i', $typeDef, $matches)) {
                    $scheduleColumnLengths[$field] = (int) $matches[1];
                }
            }
        }

        $type = isset($class['type']) ? (string) $class['type'] : 'Lecture';
        $units = isset($class['units']) ? (float) $class['units'] : 3.0;
        $courseCodeLimit = $scheduleColumnLengths['course_code'] ?? 20;
        $courseNameLimit = $scheduleColumnLengths['course_name'] ?? 100;
        $roomLimit = $scheduleColumnLengths['room'] ?? 255;
        $typeLimit = $scheduleColumnLengths['type'] ?? 50;
        $sectionLimit = $scheduleColumnLengths['section'] ?? 50;

        $course_code = isset($class['course_code']) ? mb_substr((string) $class['course_code'], 0, $courseCodeLimit) : '';
        $course_name = isset($class['course_name']) ? mb_substr((string) $class['course_name'], 0, $courseNameLimit) : '';
        if ($course_code === '') {
            $course_code = 'Class';
        }
        if ($course_name === '') {
            $course_name = $course_code;
        }
        $day_of_week = isset($class['day_of_week']) ? (string) $class['day_of_week'] : 'Monday';
        $start_time = isset($class['start_time']) ? (string) $class['start_time'] : '08:00:00';
        $end_time = isset($class['end_time']) ? (string) $class['end_time'] : '09:00:00';
        $room = isset($class['room']) ? mb_substr((string) $class['room'], 0, $roomLimit) : '';
        $type = mb_substr($type, 0, $typeLimit);
        $section = isset($class['section']) ? mb_substr((string) $class['section'], 0, $sectionLimit) : '';

        $ay = $ayId !== null ? (int) $ayId : null;
        $insert->bind_param(
            'iiisssssssss',
            $scheduleId,
            $facultyDbId,
            $ay,
            $course_code,
            $course_name,
            $day_of_week,
            $start_time,
            $end_time,
            $room,
            $type,
            $units,
            $section
        );

        $ok = $insert->execute();
        $insert->close();
        $check->close();

        return $ok;
    }

    $check->close();

    return true;
}

/**
 * Load one class row in the same shape as faculty manage-class uses.
 *
 * @return array<string, mixed>|null
 */
function learnova_fetch_class_info_for_schedule(mysqli $conn, int $scheduleId): ?array
{
    if ($scheduleId <= 0) {
        return null;
    }

    $classes_query = $conn->prepare(
        "SELECT
            fs.schedule_id,
            fa.subject as course_code,
            fa.subject as course_name,
            fa.section,
            fa.section_id AS assignment_section_id,
            fs.day_of_week,
            fs.start_time,
            fs.end_time,
            fs.room,
            'Lecture' as type,
            3 as units,
            fs.academic_year_id,
            fa.assignment_id,
            fs.faculty_id
        FROM faculty_schedules fs
        INNER JOIN faculty_assignments fa ON fs.assignment_id = fa.assignment_id
        WHERE fs.schedule_id = ? AND fs.status = 'active' AND fa.status = 'active'
        LIMIT 1"
    );
    $classes_query->bind_param('i', $scheduleId);
    $classes_query->execute();
    $res = $classes_query->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $classes_query->close();
    if ($row) {
        return $row;
    }

    $classes_query2 = $conn->prepare(
        "SELECT
            s.id as schedule_id, s.course_code, s.course_name, s.section, s.day_of_week,
            s.start_time, s.end_time, s.room, s.type, s.units,
            s.academic_year_id, s.faculty_id,
            fa2.section_id AS assignment_section_id,
            fa2.assignment_id
        FROM schedules s
        LEFT JOIN faculty_schedules fs2 ON fs2.schedule_id = s.id
        LEFT JOIN faculty_assignments fa2 ON fa2.assignment_id = fs2.assignment_id
        WHERE s.id = ?
        LIMIT 1"
    );
    $classes_query2->bind_param('i', $scheduleId);
    $classes_query2->execute();
    $res2 = $classes_query2->get_result();
    $row2 = $res2 ? $res2->fetch_assoc() : null;
    $classes_query2->close();

    return $row2 ?: null;
}

/**
 * Denormalized scope for faculty content rows (quizzes, assignments, …): teacher (users.id faculty PK),
 * subject, section, academic year. Resolved from faculty_schedules + faculty_assignments when possible, else schedules only.
 *
 * FIXED 2026-04-21:
 *   1) No longer requires fa.status='active' / fs.status='active' — newly
 *      created classes may not yet be activated when a teacher saves their
 *      first assignment, which used to leave every scope field NULL.
 *      We prefer active rows but fall back to the most recent row.
 *   2) Translates faculty_schedules.faculty_id (external user_id string,
 *      e.g. '200001') into the users.id PK that the assignments.teacher_id
 *      FK expects. Previously returned the external id which either violated
 *      the FK or stored garbage.
 *   3) Added a class_schedules fallback for installs that still use it.
 *
 * @return array{teacher_id: int, subject_id: ?int, section_id: ?int, academic_year_id: ?int}
 */
function learnova_quiz_denormalized_for_schedule(mysqli $conn, int $scheduleId, ?int $fallbackFacultyUsersPk = null): array
{
    $out = [
        'teacher_id'       => (int) ($fallbackFacultyUsersPk ?? 0),
        'subject_id'       => null,
        'section_id'       => null,
        'academic_year_id' => null,
    ];
    if ($scheduleId <= 0) {
        return $out;
    }

    // Helper: translate a "faculty_id" (external user_id string) to users.id PK.
    $resolveTeacherPk = static function (mysqli $conn, $extId) use ($fallbackFacultyUsersPk): int {
        $extId = (string) ($extId ?? '');
        if ($extId === '' || $extId === '0') {
            return (int) ($fallbackFacultyUsersPk ?? 0);
        }
        $q = $conn->prepare('SELECT id FROM users WHERE user_id = ? AND account_type = 2 LIMIT 1');
        if (! $q) {
            return (int) ($fallbackFacultyUsersPk ?? 0);
        }
        $q->bind_param('s', $extId);
        $q->execute();
        $res = $q->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $q->close();
        $pk = (int) ($row['id'] ?? 0);
        return $pk > 0 ? $pk : (int) ($fallbackFacultyUsersPk ?? 0);
    };

    // ── 1) faculty_schedules + faculty_assignments (prefer active, then any) ──
    $sql = "SELECT fs.faculty_id AS tid_ext,
                   fa.subject_id AS sid,
                   fa.section_id AS secid,
                   fa.academic_year_id AS ayid,
                   (CASE WHEN fa.status = 'active' AND (fs.status = 'active' OR fs.status IS NULL)
                         THEN 1 ELSE 0 END) AS active_score
            FROM faculty_schedules fs
            INNER JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
            WHERE fs.schedule_id = ?
            ORDER BY active_score DESC, fa.assigned_date DESC, fa.assignment_id DESC
            LIMIT 1";
    $q = $conn->prepare($sql);
    if ($q) {
        $q->bind_param('i', $scheduleId);
        $q->execute();
        $res = $q->get_result();
        $r = $res ? $res->fetch_assoc() : null;
        $q->close();
        if ($r) {
            $out['teacher_id']       = $resolveTeacherPk($conn, $r['tid_ext'] ?? null);
            $sid = $r['sid']  ?? null; $out['subject_id']       = (is_numeric($sid)  && (int) $sid  > 0) ? (int) $sid  : null;
            $sec = $r['secid']?? null; $out['section_id']       = (is_numeric($sec)  && (int) $sec  > 0) ? (int) $sec  : null;
            $ay  = $r['ayid'] ?? null; $out['academic_year_id'] = (is_numeric($ay)   && (int) $ay   > 0) ? (int) $ay   : null;

            // If we resolved section/subject from fa, we're done.
            if ($out['section_id'] !== null || $out['subject_id'] !== null) {
                return $out;
            }
        }
    }

    // ── 2) Fallback: legacy `schedules` table (has faculty_id + academic_year_id) ──
    $q2 = $conn->prepare('SELECT faculty_id, academic_year_id FROM schedules WHERE id = ? LIMIT 1');
    if ($q2) {
        $q2->bind_param('i', $scheduleId);
        $q2->execute();
        $res2 = $q2->get_result();
        $r2 = $res2 ? $res2->fetch_assoc() : null;
        $q2->close();
        if ($r2) {
            $out['teacher_id'] = $resolveTeacherPk($conn, $r2['faculty_id'] ?? null);
            $ay = $r2['academic_year_id'] ?? null;
            if ($out['academic_year_id'] === null) {
                $out['academic_year_id'] = (is_numeric($ay) && (int) $ay > 0) ? (int) $ay : null;
            }
        }
    }

    // ── 3) Fallback: class_schedules (an earlier normalized schema) ──
    // Only useful in installs that still have this table populated.
    if ($out['section_id'] === null || $out['subject_id'] === null) {
        $check = $conn->query("SHOW TABLES LIKE 'class_schedules'");
        if ($check && $check->num_rows > 0) {
            $q3 = $conn->prepare('SELECT section_id, subject_id, teacher_id, academic_year_id FROM class_schedules WHERE id = ? LIMIT 1');
            if ($q3) {
                $q3->bind_param('i', $scheduleId);
                $q3->execute();
                $res3 = $q3->get_result();
                $r3 = $res3 ? $res3->fetch_assoc() : null;
                $q3->close();
                if ($r3) {
                    if ($out['section_id'] === null && is_numeric($r3['section_id'] ?? null) && (int) $r3['section_id'] > 0) {
                        $out['section_id'] = (int) $r3['section_id'];
                    }
                    if ($out['subject_id'] === null && is_numeric($r3['subject_id'] ?? null) && (int) $r3['subject_id'] > 0) {
                        $out['subject_id'] = (int) $r3['subject_id'];
                    }
                    // class_schedules.teacher_id is already a users.id PK (per schema),
                    // so only trust it if we still don't have one.
                    if ($out['teacher_id'] <= 0 && is_numeric($r3['teacher_id'] ?? null) && (int) $r3['teacher_id'] > 0) {
                        $out['teacher_id'] = (int) $r3['teacher_id'];
                    }
                    if ($out['academic_year_id'] === null && is_numeric($r3['academic_year_id'] ?? null) && (int) $r3['academic_year_id'] > 0) {
                        $out['academic_year_id'] = (int) $r3['academic_year_id'];
                    }
                }
            }
        }
    }

    return $out;
}

/**
 * Enroll a student into a class schedule (class_enrollments). Used by admin and can enforce school scope.
 *
 * @return array{success: bool, message: string}
 */
function learnova_enroll_student_in_schedule(
    mysqli $conn,
    int $scheduleId,
    int $studentPk,
    ?int $academicYearId,
    string $semester,
    ?int $adminSchoolId
): array {
    learnova_ensure_class_enrollments_table($conn);

    $class_info = learnova_fetch_class_info_for_schedule($conn, $scheduleId);
    if ($class_info === null) {
        return ['success' => false, 'message' => 'Class / schedule not found.'];
    }

    $facultyUsersPk = learnova_faculty_users_primary_key($conn, (int) ($class_info['faculty_id'] ?? 0));
    if ($facultyUsersPk <= 0) {
        return ['success' => false, 'message' => 'Invalid faculty for this class.'];
    }

    if ($adminSchoolId !== null && $adminSchoolId > 0) {
        $fschool = $conn->prepare('SELECT school_id FROM users WHERE id = ? AND account_type = 2 LIMIT 1');
        if ($fschool) {
            $fschool->bind_param('i', $facultyUsersPk);
            $fschool->execute();
            $frow = $fschool->get_result()->fetch_assoc();
            $fschool->close();
            if (!$frow || (int) ($frow['school_id'] ?? 0) !== $adminSchoolId) {
                return ['success' => false, 'message' => 'This class does not belong to your school.'];
            }
        }
    }

    $student_query = $conn->prepare('SELECT id, section_id FROM students WHERE id = ?');
    if (!$student_query) {
        return ['success' => false, 'message' => 'Database error loading student.'];
    }
    $student_query->bind_param('i', $studentPk);
    $student_query->execute();
    $student_info = $student_query->get_result()->fetch_assoc();
    $student_query->close();
    if (!$student_info) {
        return ['success' => false, 'message' => 'Student not found.'];
    }

    if ($adminSchoolId !== null && $adminSchoolId > 0) {
        $stSec = (int) ($student_info['section_id'] ?? 0);
        if ($stSec > 0) {
            $secChk = $conn->prepare('SELECT school_id FROM sections WHERE id = ? LIMIT 1');
            if ($secChk) {
                $secChk->bind_param('i', $stSec);
                $secChk->execute();
                $secRow = $secChk->get_result()->fetch_assoc();
                $secChk->close();
                if ($secRow && (int) ($secRow['school_id'] ?? 0) !== $adminSchoolId) {
                    return ['success' => false, 'message' => 'Student is not in a section for your school.'];
                }
            }
        }
    }

    $ayUse = $academicYearId ?? (int) ($class_info['academic_year_id'] ?? 0);
    if ($ayUse <= 0) {
        $ayQ = $conn->query("SELECT id FROM academic_years WHERE status = 'Active' ORDER BY start_date DESC LIMIT 1");
        if ($ayQ && $ayQ->num_rows > 0) {
            $ayUse = (int) ($ayQ->fetch_assoc()['id'] ?? 0);
        }
    }

    learnova_ensure_schedule_row_for_class($conn, $class_info, $facultyUsersPk, $ayUse > 0 ? $ayUse : null);

    $check_query = $conn->prepare("SELECT enrollment_id FROM class_enrollments WHERE schedule_id = ? AND student_id = ? AND status = 'active'");
    if (!$check_query) {
        return ['success' => false, 'message' => 'Database error.'];
    }
    $check_query->bind_param('ii', $scheduleId, $studentPk);
    $check_query->execute();
    $existing = $check_query->get_result();
    $check_query->close();
    if ($existing && $existing->num_rows > 0) {
        return ['success' => false, 'message' => 'Student is already enrolled in this class.'];
    }

    $verify_faculty = $conn->prepare('SELECT id FROM users WHERE id = ? AND account_type = 2');
    $verify_faculty->bind_param('i', $facultyUsersPk);
    $verify_faculty->execute();
    $faculty_exists = $verify_faculty->get_result()->fetch_assoc();
    $verify_faculty->close();
    if (!$faculty_exists) {
        return ['success' => false, 'message' => 'Faculty record not found for this class.'];
    }

    $class_section_id = learnova_resolve_class_section_id($conn, $class_info);
    $student_section = (int) ($student_info['section_id'] ?? 0);
    $enrollment_section_id = $class_section_id > 0 ? $class_section_id : $student_section;
    if ($enrollment_section_id <= 0) {
        return [
            'success' => false,
            'message' => 'This class has no section on the assignment, and the student has no section yet. Set the class assignment section or the student section first.',
        ];
    }

    $course_code = mb_substr((string) ($class_info['course_code'] ?? ''), 0, 20);
    if ($course_code === '') {
        $course_code = 'Class';
    }
    $academic_year = (int) ($class_info['academic_year_id'] ?? 0);
    if ($academic_year <= 0) {
        $academic_year = $ayUse > 0 ? $ayUse : 0;
    }

    $insert_query = $conn->prepare(
        'INSERT INTO class_enrollments (schedule_id, student_id, faculty_id, section_id, course_code, academic_year_id, semester)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$insert_query) {
        return ['success' => false, 'message' => 'Could not prepare enrollment.'];
    }
    $insert_query->bind_param(
        'iiisiss',
        $scheduleId,
        $studentPk,
        $facultyUsersPk,
        $enrollment_section_id,
        $course_code,
        $academic_year,
        $semester
    );
    $ok = $insert_query->execute();
    $err = $insert_query->error;
    $insert_query->close();
    if (!$ok) {
        return ['success' => false, 'message' => 'Failed to enroll: ' . $err];
    }

    if ($class_section_id > 0) {
        $sync_section = $conn->prepare('UPDATE students SET section_id = ? WHERE id = ?');
        $sync_section->bind_param('ii', $class_section_id, $studentPk);
        $sync_section->execute();
        $sync_section->close();
        learnova_sync_section_current_students_many($conn, [$student_section, $class_section_id]);
    }

    return ['success' => true, 'message' => 'Student enrolled in class successfully.'];
}