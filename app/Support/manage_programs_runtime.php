<?php

declare(strict_types=1);

/**
 * Manage Programs runtime (legacy mysqli logic, Laravel-bootstrapped conn).
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['admin_id'])) {
    return redirect()->route('login');
}

$admin_id = (int) $_SESSION['admin_id'];
$user_query = $conn->prepare("SELECT name, email, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
if (!$user_query) {
    return redirect()->route('dashboard')->with('error', 'Unable to load admin session.');
}
$user_query->bind_param('i', $admin_id);
$user_query->execute();
$user_result = $user_query->get_result();

if ($user_result->num_rows === 1) {
    $user_data = $user_result->fetch_assoc();
    $user_name = $user_data['name'];
    $user_role = ((int) $user_data['account_type'] === 3) ? 'Dean' : 'Administrator';
    $_SESSION['account_type'] = (int) $user_data['account_type'];
    $_SESSION['school_id'] = (int) $user_data['school_id'];
} else {
    session_unset();
    session_destroy();
    return redirect()->route('login');
}
$user_query->close();

$success_message = '';
$error_message = '';

/**
 * SHS grade levels offered by a school (comma-separated 11,12 in schools.shs_grade_levels).
 */
function learnova_ensure_schools_shs_grade_levels(mysqli $conn): void
{
    $t = $conn->query("SHOW TABLES LIKE 'schools'");
    if (! $t || $t->num_rows === 0) {
        return;
    }
    $c = $conn->query("SHOW COLUMNS FROM schools LIKE 'shs_grade_levels'");
    if ($c && $c->num_rows === 0) {
        @$conn->query("ALTER TABLE schools ADD COLUMN shs_grade_levels VARCHAR(64) DEFAULT '11,12' COMMENT 'SHS grades offered, comma-separated: 11,12'");
    }
}

learnova_ensure_schools_shs_grade_levels($conn);

$account_type = (int) ($user_data['account_type'] ?? 1);
$admin_school_id = (int) ($user_data['school_id'] ?? 0);
$effective_school_id = 0;
if ($account_type === 3 && $admin_school_id > 0) {
    $effective_school_id = $admin_school_id;
} elseif ($admin_school_id > 0) {
    $effective_school_id = $admin_school_id;
} else {
    $fsch = $conn->query('SELECT id FROM schools ORDER BY id ASC LIMIT 1');
    if ($fsch && $frow = $fsch->fetch_assoc()) {
        $effective_school_id = (int) ($frow['id'] ?? 0);
    }
}

/** Same idea as Academic Structure: programs attach to grade-bucket `schools.id` rows, not always the admin user's `school_id`. */
$program_bucket_ids = [];
$pbq = $conn->query('SELECT DISTINCT school_id FROM programs WHERE school_id IS NOT NULL AND school_id > 0');
if ($pbq) {
    while ($row = $pbq->fetch_assoc()) {
        $program_bucket_ids[] = (int) ($row['school_id'] ?? 0);
    }
}
$program_bucket_ids = array_values(array_unique(array_filter($program_bucket_ids, static fn (int $id): bool => $id > 0)));
sort($program_bucket_ids);
if ($account_type === 3 && $admin_school_id > 0) {
    $program_bucket_ids = array_values(array_filter($program_bucket_ids, static fn (int $id): bool => $id === $admin_school_id));
}

/**
 * Map `schools.name` (grade bucket) to SHS scope for subject grade_level options.
 *
 * @return '11'|'12'|'both'
 */
function learnova_manage_school_scope_from_name(string $name): string
{
    $n = strtolower(trim($name));
    if ($n === '') {
        return 'both';
    }
    if (strpos($n, 'all grade') !== false) {
        return 'both';
    }
    $has11 = (strpos($n, 'grade 11') !== false) || (bool) preg_match('/\b11\b/', $n);
    $has12 = (strpos($n, 'grade 12') !== false) || (bool) preg_match('/\b12\b/', $n);
    if ($has11 && ! $has12) {
        return '11';
    }
    if ($has12 && ! $has11) {
        return '12';
    }

    return 'both';
}

/** Grade dropdown: one "All grade" (`both`) for whole-SHS buckets — not two fake rows. */
$subject_grade_options = [];
$add_grade_option = static function (array &$opts, string $value, string $label): void {
    foreach ($opts as $o) {
        if (($o['value'] ?? '') === $value) {
            return;
        }
    }
    $opts[] = ['value' => $value, 'label' => $label];
};
if ($program_bucket_ids !== []) {
    $in = implode(',', array_map(static fn (int $id): int => $id, $program_bucket_ids));
    $sgq = $conn->query("SELECT id, name FROM schools WHERE id IN ({$in}) ORDER BY name");
    if ($sgq) {
        while ($sr = $sgq->fetch_assoc()) {
            $scope = learnova_manage_school_scope_from_name((string) ($sr['name'] ?? ''));
            $labelBase = trim((string) ($sr['name'] ?? ''));
            if ($scope === '11') {
                $add_grade_option($subject_grade_options, '11', $labelBase !== '' ? $labelBase : 'Grade 11');
            } elseif ($scope === '12') {
                $add_grade_option($subject_grade_options, '12', $labelBase !== '' ? $labelBase : 'Grade 12');
            } else {
                $add_grade_option($subject_grade_options, 'both', $labelBase !== '' ? $labelBase : 'All grade');
            }
        }
    }
}
if ($subject_grade_options === []) {
    $subject_grade_options = [
        ['value' => 'both', 'label' => 'All grade'],
        ['value' => '11', 'label' => 'Grade 11'],
        ['value' => '12', 'label' => 'Grade 12'],
    ];
} else {
    usort($subject_grade_options, static function ($a, $b) {
        $order = ['both' => 0, '11' => 1, '12' => 2];

        return ($order[$a['value']] ?? 9) <=> ($order[$b['value']] ?? 9);
    });
}

// No page-level grade filter: subjects load for all grade levels for the selected program.

$table_check = $conn->query("SHOW TABLES LIKE 'subjects'");
if ($table_check && $table_check->num_rows === 0) {
    $create_table = "CREATE TABLE IF NOT EXISTS subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        program_id INT NOT NULL,
        track_type ENUM('Academic','TechPro') NOT NULL DEFAULT 'Academic',
        subject_code VARCHAR(50) NOT NULL,
        subject_name VARCHAR(255) NOT NULL,
        description TEXT,
        grade_level ENUM('11', '12', 'both') NOT NULL,
        semester ENUM('1st', '2nd', '3rd') DEFAULT '1st',
        units INT DEFAULT 3,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
        UNIQUE KEY unique_subject (program_id, subject_code)
    )";
    $conn->query($create_table);
} else {
    $col_check = $conn->query("SHOW COLUMNS FROM subjects LIKE 'semester'");
    if ($col_check && $col_check->num_rows === 0) {
        $conn->query("ALTER TABLE subjects ADD COLUMN semester ENUM('1st', '2nd', '3rd') DEFAULT '1st' AFTER grade_level");
    }

    $status_check = $conn->query("SHOW COLUMNS FROM subjects LIKE 'status'");
    if ($status_check && $status_check->num_rows === 0) {
        $conn->query("ALTER TABLE subjects ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active'");
    }

    $pid_check = $conn->query("SHOW COLUMNS FROM subjects LIKE 'program_id'");
    if ($pid_check && $pid_check->num_rows === 0) {
        $conn->query("ALTER TABLE subjects ADD COLUMN program_id INT DEFAULT NULL AFTER id");
    }

    $units_check = $conn->query("SHOW COLUMNS FROM subjects LIKE 'units'");
    if ($units_check && $units_check->num_rows === 0) {
        $conn->query("ALTER TABLE subjects ADD COLUMN units INT DEFAULT 3 AFTER semester");
    }

    $tt_check = $conn->query("SHOW COLUMNS FROM subjects LIKE 'track_type'");
    if ($tt_check && $tt_check->num_rows === 0) {
        $conn->query("ALTER TABLE subjects ADD COLUMN track_type ENUM('Academic','TechPro') NOT NULL DEFAULT 'Academic' AFTER program_id");
        @$conn->query(
            "UPDATE subjects s INNER JOIN programs p ON p.id = s.program_id SET s.track_type = 'TechPro' " .
            "WHERE p.program_name LIKE '%TechPro%' OR p.program_name = 'TechPro'"
        );
    }

    $gl_col = $conn->query("SHOW COLUMNS FROM subjects LIKE 'grade_level'");
    if ($gl_col && $gl_col->num_rows > 0) {
        $gr = $gl_col->fetch_assoc();
        $type = strtolower((string) ($gr['Type'] ?? ''));
        if (strpos($type, 'both') === false) {
            @$conn->query("ALTER TABLE subjects MODIFY COLUMN grade_level ENUM('11','12','both') NOT NULL DEFAULT '11'");
        }
    }
}

/**
 * Match program list track labels (Academic vs TechPro).
 */
function learnova_subject_track_from_program_name(string $programName): string
{
    $n = strtolower($programName);
    if ($n !== '' && (str_contains($n, 'techpro') || $n === 'techpro')) {
        return 'TechPro';
    }

    return 'Academic';
}

/**
 * Prefer "All grade" / whole-SHS program rows over per-grade duplicate programs.
 */
function learnova_manage_program_bucket_priority(string $schoolName): int
{
    $n = strtolower(trim($schoolName));
    if ($n === '') {
        return 5;
    }
    if (strpos($n, 'all grade') !== false) {
        return 0;
    }
    if (strpos($n, 'grade 11') !== false || preg_match('/grade\s*11\b/', $n)) {
        return 1;
    }
    if (strpos($n, 'grade 12') !== false || preg_match('/grade\s*12\b/', $n)) {
        return 2;
    }
    if (strpos($n, 'all') !== false) {
        return 0;
    }

    return 5;
}

$programs_all_raw = [];
if ($program_bucket_ids !== []) {
    $in = implode(',', array_map(static fn (int $id): int => $id, $program_bucket_ids));
    $programs_q = $conn->query("
        SELECT p.id, p.program_name, p.school_id, s.name as school_name,
               CASE
                   WHEN p.program_name LIKE '%Academic%' OR p.program_name = 'Academic Track' THEN 'Academic'
                   WHEN p.program_name LIKE '%TechPro%' OR p.program_name = 'TechPro' THEN 'TechPro'
                   ELSE 'General'
               END as track_type
        FROM programs p
        JOIN schools s ON p.school_id = s.id
        WHERE p.school_id IN ({$in})
          AND (p.program_name LIKE '%Academic%' OR p.program_name LIKE '%TechPro%' OR p.program_name = 'Academic Track' OR p.program_name = 'TechPro')
        ORDER BY
            CASE
                WHEN p.program_name LIKE '%Academic%' OR p.program_name = 'Academic Track' THEN 0
                WHEN p.program_name LIKE '%TechPro%' OR p.program_name = 'TechPro' THEN 1
                ELSE 2
            END,
            p.program_name
    ");
    if ($programs_q) {
        while ($prog = $programs_q->fetch_assoc()) {
            if ((string) ($prog['track_type'] ?? '') === 'General') {
                continue;
            }
            $programs_all_raw[] = $prog;
        }
    }
}

usort($programs_all_raw, static function ($a, $b) {
    $pa = learnova_manage_program_bucket_priority((string) ($a['school_name'] ?? ''));
    $pb = learnova_manage_program_bucket_priority((string) ($b['school_name'] ?? ''));
    if ($pa !== $pb) {
        return $pa <=> $pb;
    }

    return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
});

$programs = [];
$seen_track = [];
foreach ($programs_all_raw as $prog) {
    $tt = (string) ($prog['track_type'] ?? '');
    if ($tt === '' || isset($seen_track[$tt])) {
        continue;
    }
    $seen_track[$tt] = true;
    $programs[] = $prog;
}

usort($programs, static function ($a, $b) {
    $oa = (($a['track_type'] ?? '') === 'Academic') ? 0 : 1;
    $ob = (($b['track_type'] ?? '') === 'Academic') ? 0 : 1;

    return $oa <=> $ob;
});

$program_ids_by_track = ['Academic' => [], 'TechPro' => []];
foreach ($programs_all_raw as $prog) {
    $tt = (string) ($prog['track_type'] ?? '');
    if ($tt !== 'Academic' && $tt !== 'TechPro') {
        continue;
    }
    $program_ids_by_track[$tt][] = (int) ($prog['id'] ?? 0);
}
$program_ids_by_track['Academic'] = array_values(array_unique(array_filter($program_ids_by_track['Academic'], static fn (int $id): bool => $id > 0)));
$program_ids_by_track['TechPro'] = array_values(array_unique(array_filter($program_ids_by_track['TechPro'], static fn (int $id): bool => $id > 0)));

$selected_program_id = (int) $request->input('program_id', $request->query('program_id', 0));
$selected_program = null;
if ($selected_program_id > 0 && $programs !== []) {
    foreach ($programs as $prog) {
        if ((int) $prog['id'] === $selected_program_id) {
            $selected_program = $prog;
            break;
        }
    }
    if (! $selected_program) {
        foreach ($programs_all_raw as $prog) {
            if ((int) ($prog['id'] ?? 0) === $selected_program_id) {
                $tt = (string) ($prog['track_type'] ?? '');
                foreach ($programs as $canon) {
                    if (($canon['track_type'] ?? '') === $tt) {
                        $selected_program = $canon;
                        $selected_program_id = (int) $canon['id'];
                        break 2;
                    }
                }
                break;
            }
        }
    }
    if (! $selected_program) {
        $selected_program_id = 0;
    }
}

if ($request->isMethod('post')) {
    $action = (string) $request->input('action', '');
    switch ($action) {
        case 'add_subject':
            $program_id = (int) $request->input('program_id');
            $subject_code = trim((string) $request->input('subject_code', ''));
            $subject_name = trim((string) $request->input('subject_name', ''));
            $description = trim((string) $request->input('description', ''));
            $grade_level = (string) $request->input('grade_level', '11');
            if (! in_array($grade_level, ['11', '12', 'both'], true)) {
                $grade_level = '11';
            }
            $semester = (string) $request->input('semester', '1st');
            $units = (int) $request->input('units', 3);

            if ($subject_code === '' || $subject_name === '') {
                $error_message = 'Subject code and name are required.';
            } else {
                $pn_dup = $conn->prepare('SELECT program_name FROM programs WHERE id = ? LIMIT 1');
                $pname_for_dup = '';
                if ($pn_dup) {
                    $pn_dup->bind_param('i', $program_id);
                    $pn_dup->execute();
                    $pname_for_dup = (string) ($pn_dup->get_result()->fetch_assoc()['program_name'] ?? '');
                    $pn_dup->close();
                }
                $track_for_dup = learnova_subject_track_from_program_name($pname_for_dup);
                $dup_ids = $program_ids_by_track[$track_for_dup] ?? [$program_id];
                if ($dup_ids === []) {
                    $dup_ids = [$program_id];
                }
                $ph = implode(',', array_fill(0, count($dup_ids), '?'));
                $check_stmt = $conn->prepare("SELECT id FROM subjects WHERE program_id IN ({$ph}) AND subject_code = ? LIMIT 1");
                $dup_found = false;
                if ($check_stmt) {
                    $types = str_repeat('i', count($dup_ids)) . 's';
                    $bind = [...$dup_ids, $subject_code];
                    $check_stmt->bind_param($types, ...$bind);
                    $check_stmt->execute();
                    $dup_found = $check_stmt->get_result()->num_rows > 0;
                    $check_stmt->close();
                }
                if (! $check_stmt) {
                    $error_message = 'Error preparing check statement: ' . $conn->error;
                } elseif ($dup_found) {
                    $error_message = 'Subject code already exists for this track.';
                } else {
                    $pn_stmt = $conn->prepare('SELECT program_name FROM programs WHERE id = ? LIMIT 1');
                    $track_type = 'Academic';
                    if ($pn_stmt) {
                        $pn_stmt->bind_param('i', $program_id);
                        $pn_stmt->execute();
                        $pn_row = $pn_stmt->get_result()->fetch_assoc();
                        $pn_stmt->close();
                        $track_type = learnova_subject_track_from_program_name((string) ($pn_row['program_name'] ?? ''));
                    }
                    $insert_stmt = $conn->prepare("
                        INSERT INTO subjects (program_id, track_type, subject_code, subject_name, description, grade_level, semester, units)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($insert_stmt) {
                        $insert_stmt->bind_param('issssssi', $program_id, $track_type, $subject_code, $subject_name, $description, $grade_level, $semester, $units);
                        if ($insert_stmt->execute()) {
                            $success_message = 'Subject added successfully!';
                        } else {
                            $error_message = 'Error adding subject: ' . $conn->error;
                        }
                        $insert_stmt->close();
                    } else {
                        $error_message = 'Error preparing insert statement: ' . $conn->error;
                    }
                }
            }
            break;

        case 'update_subject':
            $subject_id = (int) $request->input('subject_id');
            $subject_code = trim((string) $request->input('subject_code', ''));
            $subject_name = trim((string) $request->input('subject_name', ''));
            $description = trim((string) $request->input('description', ''));
            $grade_level = (string) $request->input('grade_level', '11');
            if (! in_array($grade_level, ['11', '12', 'both'], true)) {
                $grade_level = '11';
            }
            $semester = (string) $request->input('semester', '1st');
            $units = (int) $request->input('units', 3);
            $status = (string) $request->input('status', 'active');

            if ($subject_code === '' || $subject_name === '') {
                $error_message = 'Subject code and name are required.';
            } else {
                $track_type = 'Academic';
                $pg_stmt = $conn->prepare('SELECT program_id FROM subjects WHERE id = ? LIMIT 1');
                if ($pg_stmt) {
                    $pg_stmt->bind_param('i', $subject_id);
                    $pg_stmt->execute();
                    $pg_row = $pg_stmt->get_result()->fetch_assoc();
                    $pg_stmt->close();
                    $pg_id = (int) ($pg_row['program_id'] ?? 0);
                    if ($pg_id > 0) {
                        $pn_stmt = $conn->prepare('SELECT program_name FROM programs WHERE id = ? LIMIT 1');
                        if ($pn_stmt) {
                            $pn_stmt->bind_param('i', $pg_id);
                            $pn_stmt->execute();
                            $pn_row = $pn_stmt->get_result()->fetch_assoc();
                            $pn_stmt->close();
                            $track_type = learnova_subject_track_from_program_name((string) ($pn_row['program_name'] ?? ''));
                        }
                    }
                }
                $update_stmt = $conn->prepare("
                    UPDATE subjects
                    SET subject_code = ?, subject_name = ?, description = ?, grade_level = ?, semester = ?, units = ?, status = ?, track_type = ?
                    WHERE id = ?
                ");
                if ($update_stmt) {
                    $update_stmt->bind_param('ssssssssi', $subject_code, $subject_name, $description, $grade_level, $semester, $units, $status, $track_type, $subject_id);
                    if ($update_stmt->execute()) {
                        $success_message = 'Subject updated successfully!';
                    } else {
                        $error_message = 'Error updating subject: ' . $conn->error;
                    }
                    $update_stmt->close();
                } else {
                    $error_message = 'Error preparing update statement: ' . $conn->error;
                }
            }
            break;

        case 'delete_subject':
            $subject_id = (int) $request->input('subject_id');
            $delete_stmt = $conn->prepare('DELETE FROM subjects WHERE id = ?');
            if ($delete_stmt) {
                $delete_stmt->bind_param('i', $subject_id);
                if ($delete_stmt->execute()) {
                    $success_message = 'Subject deleted successfully!';
                } else {
                    $error_message = 'Error deleting subject: ' . $conn->error;
                }
                $delete_stmt->close();
            } else {
                $error_message = 'Error preparing delete statement: ' . $conn->error;
            }
            break;
    }
}

// ===================================================================
// Always load ALL subjects for every program (both tracks) so the
// per-program-row layout can render without requiring a click first.
// ===================================================================
$subjects = [];
$subjects_raw = [];

$all_prog_ids = [];
foreach ($programs_all_raw as $_p) {
    $pid = (int) ($_p['id'] ?? 0);
    if ($pid > 0) {
        $all_prog_ids[] = $pid;
    }
}
$all_prog_ids = array_values(array_unique($all_prog_ids));

if (!empty($all_prog_ids)) {
    $ph_all = implode(',', array_fill(0, count($all_prog_ids), '?'));
    $all_subj_q = $conn->prepare(
        "SELECT s.*, p.program_name FROM subjects s
         JOIN programs p ON p.id = s.program_id
         WHERE s.program_id IN ({$ph_all})
         ORDER BY FIELD(s.grade_level,'both','11','12'), s.semester, s.subject_code"
    );
    if ($all_subj_q) {
        $all_subj_q->bind_param(str_repeat('i', count($all_prog_ids)), ...$all_prog_ids);
        $all_subj_q->execute();
        $all_subj_res = $all_subj_q->get_result();
        while ($_s = $all_subj_res->fetch_assoc()) {
            $subjects_raw[] = $_s;
        }
        $all_subj_q->close();
    }
}

// De-duplicate by subject_code (canonical program takes priority)
$seen_code = [];
foreach ($subjects_raw as $_subj) {
    $c = (string) ($_subj['subject_code'] ?? '');
    if ($c !== '' && !isset($seen_code[$c])) {
        $seen_code[$c] = true;
        $subjects[] = $_subj;
    }
}

// Build subjects_by_track['Academic'|'TechPro']['11'|'12'] arrays
$subjects_by_track = [];
foreach ($programs as $_prog) {
    $_t = (string) ($_prog['track_type'] ?? 'Academic');
    $subjects_by_track[$_t] = [
        'program_id' => (int) ($_prog['id'] ?? 0),
        '11' => [],
        '12' => [],
    ];
}
foreach ($subjects_raw as $_s) {
    $_track = learnova_subject_track_from_program_name((string) ($_s['program_name'] ?? ''));
    $_gl    = (string) ($_s['grade_level'] ?? '');
    if (!isset($subjects_by_track[$_track])) {
        $subjects_by_track[$_track] = ['program_id' => (int) ($_s['program_id'] ?? 0), '11' => [], '12' => []];
    }
    if ($_gl === '11' || $_gl === 'both') {
        $subjects_by_track[$_track]['11'][] = $_s;
    }
    if ($_gl === '12' || $_gl === 'both') {
        $subjects_by_track[$_track]['12'][] = $_s;
    }
}

$grouped_subjects = [
    'both' => ['1st' => [], '2nd' => [], '3rd' => []],
    '11'   => ['1st' => [], '2nd' => [], '3rd' => []],
    '12'   => ['1st' => [], '2nd' => [], '3rd' => []],
];
foreach ($subjects as $subject) {
    $grade    = $subject['grade_level'];
    $semester = $subject['semester'];
    if (isset($grouped_subjects[$grade][$semester])) {
        $grouped_subjects[$grade][$semester][] = $subject;
    }
}

// Overall stats (all subjects across both tracks)
$program_stats = ['total_subjects' => 0, 'grade11_count' => 0, 'grade12_count' => 0, 'active_count' => 0];
foreach ($subjects as $s) {
    $program_stats['total_subjects']++;
    $gl = (string) ($s['grade_level'] ?? '');
    if ($gl === '11' || $gl === 'both') {
        $program_stats['grade11_count']++;
    }
    if ($gl === '12' || $gl === 'both') {
        $program_stats['grade12_count']++;
    }
    if (($s['status'] ?? '') === 'active') {
        $program_stats['active_count']++;
    }
}

// ===================================================================
// Calculate stats by track for the program cards
// Always queried from DB so counts show on first load (not just after a program is clicked)
// ===================================================================
$program_stats_by_track = [];
foreach ($programs as $prog) {
    $track = $prog['track_type'] ?? 'Academic';
    $program_stats_by_track[$track] = ['total' => 0, 'grade11' => 0, 'grade12' => 0];
}

foreach (['Academic', 'TechPro'] as $_track) {
    $track_ids = $program_ids_by_track[$_track] ?? [];
    if (empty($track_ids)) {
        continue;
    }
    if (!isset($program_stats_by_track[$_track])) {
        $program_stats_by_track[$_track] = ['total' => 0, 'grade11' => 0, 'grade12' => 0];
    }
    $ph_t = implode(',', array_fill(0, count($track_ids), '?'));
    $cnt_q = $conn->prepare(
        "SELECT grade_level, COUNT(*) AS cnt FROM subjects WHERE program_id IN ({$ph_t}) GROUP BY grade_level"
    );
    if ($cnt_q) {
        $cnt_q->bind_param(str_repeat('i', count($track_ids)), ...$track_ids);
        $cnt_q->execute();
        $cnt_res = $cnt_q->get_result();
        while ($cr = $cnt_res->fetch_assoc()) {
            $gl  = (string) ($cr['grade_level'] ?? '');
            $cnt = (int) ($cr['cnt'] ?? 0);
            $program_stats_by_track[$_track]['total'] += $cnt;
            if ($gl === '11' || $gl === 'both') {
                $program_stats_by_track[$_track]['grade11'] += $cnt;
            }
            if ($gl === '12' || $gl === 'both') {
                $program_stats_by_track[$_track]['grade12'] += $cnt;
            }
        }
        $cnt_q->close();
    }
}

return [
    'success_message'      => $success_message,
    'error_message'        => $error_message,
    'programs'             => $programs,
    'selected_program_id'  => $selected_program_id,
    'selected_program'     => $selected_program,
    'subjects'             => $subjects,
    'subjects_by_track'    => $subjects_by_track,
    'grouped_subjects'     => $grouped_subjects,
    'program_stats'        => $program_stats,
    'program_stats_by_track' => $program_stats_by_track,
    'school_context'       => null,
    'allowed_grade_levels' => ['11', '12', 'both'],
    'selected_grade_level' => '',
    'subject_grade_options' => $subject_grade_options,
    'effective_school_id'  => $effective_school_id,
    'user_data'            => $user_data ?? [],
    'user_name'            => $user_name ?? 'Admin',
    'user_role'            => $user_role ?? 'Administrator',
];