<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (!isset($_SESSION['admin_id'])) {
    return redirect()->route('login');
}

$admin_id = (int) $_SESSION['admin_id'];
$u = $conn->prepare('SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
if (!$u) {
    return redirect()->route('dashboard')->with('error', 'Unable to load user profile.');
}
$u->bind_param('i', $admin_id);
$u->execute();
$admin_user = $u->get_result()->fetch_assoc();
if (!$admin_user) {
    return redirect()->route('dashboard')->with('error', 'Invalid admin session.');
}

$user_name = (string) ($admin_user['name'] ?? 'Admin');
$user_role = ((int) ($admin_user['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';
$user_data = $admin_user;

$current_ay_name = 'Not Set';
$current_ay_id = null;
$q = $conn->query("SELECT id, academic_year as year_name FROM academic_years WHERE status='Active' ORDER BY id DESC LIMIT 1");
if ($q && $q->num_rows > 0) {
    $r = $q->fetch_assoc();
    $current_ay_id = (int) $r['id'];
    $current_ay_name = (string) $r['year_name'];
}

$selected_ay = (int) $request->query('academic_year', (int) ($current_ay_id ?? 0));
$selected_semester = (string) $request->query('semester', 'all');
$selected_faculty = (int) $request->query('faculty_id', 0);
$active_tab = (string) $request->query('tab', 'performance');
$search_term = trim((string) $request->query('search', ''));
$selected_feedback_faculty = (int) $request->query('feedback_faculty_id', 0);

$academic_years = [];
$ay = $conn->query('SELECT id, academic_year as year_name FROM academic_years ORDER BY academic_year DESC');
if ($ay) {
    $academic_years = $ay->fetch_all(MYSQLI_ASSOC);
}

$users_has_user_id_col = false;
$uchk = $conn->query("SHOW COLUMNS FROM `users` LIKE 'user_id'");
if ($uchk && $uchk->num_rows > 0) {
    $users_has_user_id_col = true;
}
$legacy_user_select = $users_has_user_id_col ? 'u.user_id as legacy_user_id' : '0 as legacy_user_id';

$faculty_list = [];
$fq = $conn->query("
    SELECT u.id as user_id, {$legacy_user_select}, u.name, u.email, p.program_name, s.subject_name, s.track_type, s.grade_level
    FROM users u
    LEFT JOIN programs p ON u.program_id = p.id
    LEFT JOIN subjects s ON u.subject_id = s.id
    WHERE u.account_type = 2 AND (u.status = 'Active' OR u.status IS NULL)
    ORDER BY u.name
");
if ($fq) {
    $faculty_list = $fq->fetch_all(MYSQLI_ASSOC);
}

$has_evaluations = false;
$tc = $conn->query("SHOW TABLES LIKE 'faculty_evaluations'");
if ($tc && $tc->num_rows > 0) {
    $has_evaluations = true;
}

$performance_data = [];
$top_faculty = [];
$stats = [
    'avg_rating' => 0,
    'total_feedback' => 0,
    'total_faculty_evaluated' => 0,
    'highest_rating' => 0,
];
$faculty_feedback_list = [];
$faculty_activity_details = [];

if ($has_evaluations) {
    $base = "
        SELECT u.id as user_id, {$legacy_user_select}, u.name, u.email, p.program_name, s.subject_name,
               COUNT(fe.evaluation_id) as total_evaluations, AVG(fe.overall_rating) as avg_rating
        FROM users u
        LEFT JOIN faculty_evaluations fe
            ON u.id = fe.faculty_id
            AND fe.status = 'submitted'
    ";

    $params = [];
    $types = '';
    if ($selected_ay > 0) {
        $base .= ' AND fe.academic_year_id = ?';
        $params[] = $selected_ay;
        $types .= 'i';
    }
    if ($selected_semester !== '' && $selected_semester !== 'all') {
        $base .= ' AND fe.semester = ?';
        $params[] = $selected_semester;
        $types .= 's';
    }

    $base .= "
        LEFT JOIN programs p ON u.program_id = p.id
        LEFT JOIN subjects s ON u.subject_id = s.id
        WHERE u.account_type = 2
    ";
    if ($selected_faculty > 0) {
        $base .= ' AND u.id = ?';
        $params[] = $selected_faculty;
        $types .= 'i';
    }

    $base .= ' GROUP BY u.id ORDER BY avg_rating DESC';
    $st = $conn->prepare($base);
    if ($st) {
        if (!empty($params)) {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $res = $st->get_result();
        while ($row = $res->fetch_assoc()) {
            $avg = round((float) ($row['avg_rating'] ?? 0), 2);
            if ($avg >= 4.5) {
                $grade = 'A+';
                $gradeColor = '#28a745';
                $gradeLabel = 'Excellent';
            } elseif ($avg >= 4.0) {
                $grade = 'A';
                $gradeColor = '#5cb85c';
                $gradeLabel = 'Very Good';
            } elseif ($avg >= 3.5) {
                $grade = 'B+';
                $gradeColor = '#ffc107';
                $gradeLabel = 'Good';
            } elseif ($avg >= 3.0) {
                $grade = 'B';
                $gradeColor = '#fd7e14';
                $gradeLabel = 'Satisfactory';
            } elseif ($avg >= 2.5) {
                $grade = 'C';
                $gradeColor = '#dc3545';
                $gradeLabel = 'Needs Improvement';
            } else {
                $grade = 'D';
                $gradeColor = '#6c757d';
                $gradeLabel = 'Poor';
            }
            $performance_data[] = [
                'user_id' => (int) $row['user_id'],
                'legacy_user_id' => (int) ($row['legacy_user_id'] ?? 0),
                'name' => $row['name'],
                'email' => $row['email'],
                'program_name' => $row['program_name'] ?? 'Not Assigned',
                'subject_name' => $row['subject_name'] ?? 'Not Assigned',
                'total_evaluations' => (int) $row['total_evaluations'],
                'avg_rating' => $avg,
                'weighted_score' => $avg,
                'grade' => $grade,
                'grade_color' => $gradeColor,
                'grade_label' => $gradeLabel,
            ];
        }
    }

    $sq = $conn->query("SELECT AVG(overall_rating) as avg_rating, COUNT(*) as total_feedback, COUNT(DISTINCT faculty_id) as total_faculty_evaluated, MAX(overall_rating) as highest_rating FROM faculty_evaluations WHERE status='submitted'");
    if ($sq) {
        $sr = $sq->fetch_assoc();
        $stats['avg_rating'] = round((float) ($sr['avg_rating'] ?? 0), 2);
        $stats['total_feedback'] = (int) ($sr['total_feedback'] ?? 0);
        $stats['total_faculty_evaluated'] = (int) ($sr['total_faculty_evaluated'] ?? 0);
        $stats['highest_rating'] = round((float) ($sr['highest_rating'] ?? 0), 2);
    }

    $fbQuery = "
        SELECT u.id as faculty_id, u.name as faculty_name, COUNT(fe.evaluation_id) as total_evaluations, AVG(fe.overall_rating) as avg_rating
        FROM users u
        JOIN faculty_evaluations fe ON u.id = fe.faculty_id
        WHERE fe.status='submitted'
    ";
    $fbParams = [];
    $fbTypes = '';
    if ($search_term !== '') {
        $fbQuery .= ' AND u.name LIKE ?';
        $fbParams[] = '%' . $search_term . '%';
        $fbTypes .= 's';
    }
    if ($selected_feedback_faculty > 0) {
        $fbQuery .= ' AND u.id = ?';
        $fbParams[] = $selected_feedback_faculty;
        $fbTypes .= 'i';
    }
    $fbQuery .= ' GROUP BY u.id, u.name ORDER BY u.name';
    $fbStmt = $conn->prepare($fbQuery);
    if ($fbStmt) {
        if (!empty($fbParams)) {
            $fbStmt->bind_param($fbTypes, ...$fbParams);
        }
        $fbStmt->execute();
        $fbRes = $fbStmt->get_result();
        if ($fbRes) {
            $faculty_feedback_list = $fbRes->fetch_all(MYSQLI_ASSOC);
        }
    }
}

if (empty($performance_data) && !empty($faculty_list)) {
    foreach ($faculty_list as $row) {
        if ($selected_faculty > 0 && (int) $row['user_id'] !== $selected_faculty) {
            continue;
        }
        $performance_data[] = [
            'user_id' => (int) $row['user_id'],
            'legacy_user_id' => (int) ($row['legacy_user_id'] ?? 0),
            'name' => $row['name'],
            'email' => $row['email'] ?? '',
            'program_name' => $row['program_name'] ?? 'Not Assigned',
            'subject_name' => $row['subject_name'] ?? 'Not Assigned',
            'total_evaluations' => 0,
            'avg_rating' => 0.0,
            'weighted_score' => 0.0,
            'grade' => 'D',
            'grade_color' => '#6c757d',
            'grade_label' => 'Poor',
        ];
    }
}

$top_faculty = array_slice($performance_data, 0, 5);

$perfPerPage = 15;
$perfPage = max(1, (int) $request->query('perf_page', 1));
$totalPerf = count($performance_data);
$maxPerfPage = max(1, (int) ceil($totalPerf / $perfPerPage));
if ($perfPage > $maxPerfPage && $totalPerf > 0) {
    $perfPage = $maxPerfPage;
}
$performancePaginator = new LengthAwarePaginator(
    array_values(array_slice($performance_data, ($perfPage - 1) * $perfPerPage, $perfPerPage)),
    $totalPerf,
    $perfPerPage,
    $perfPage,
    ['path' => $request->url(), 'pageName' => 'perf_page']
);
$performancePaginator->withQueryString();

// View Details modal: ratings + evaluation rows (activity logs moved to Admin → Faculty activity logs).
$fe_semester_col = '';
$fe_date_expr = 'fe.evaluation_id';
if ($has_evaluations) {
    foreach (['semester', 'grading_period'] as $cand) {
        $cc = $conn->query("SHOW COLUMNS FROM faculty_evaluations LIKE '{$cand}'");
        if ($cc && $cc->num_rows > 0) {
            $fe_semester_col = $cand;
            break;
        }
    }
    $fe_date_expr = 'fe.evaluation_date';
    $fdc = $conn->query("SHOW COLUMNS FROM faculty_evaluations LIKE 'evaluation_date'");
    if (! $fdc || $fdc->num_rows === 0) {
        $fdc2 = $conn->query("SHOW COLUMNS FROM faculty_evaluations LIKE 'created_at'");
        $fe_date_expr = ($fdc2 && $fdc2->num_rows > 0) ? 'fe.created_at' : 'fe.evaluation_id';
    }
}

$has_eval_criteria = false;
if ($has_evaluations) {
    $t1 = $conn->query("SHOW TABLES LIKE 'evaluation_criteria'");
    $t2 = $conn->query("SHOW TABLES LIKE 'evaluation_details'");
    $has_eval_criteria = ($t1 && $t1->num_rows > 0 && $t2 && $t2->num_rows > 0);
}

if ($totalPerf > 0) {
    foreach ($performancePaginator->items() as $facultyRow) {
        $fid = (int) ($facultyRow['user_id'] ?? 0);
        if ($fid <= 0) {
            continue;
        }
        $key = (string) $fid;

        $detail = [
            'rating' => [
                'avg_rating' => round((float) ($facultyRow['avg_rating'] ?? 0), 2),
                'weighted_score' => round((float) ($facultyRow['weighted_score'] ?? 0), 2),
                'total_evaluations' => (int) ($facultyRow['total_evaluations'] ?? 0),
                'grade' => (string) ($facultyRow['grade'] ?? ''),
                'grade_label' => (string) ($facultyRow['grade_label'] ?? ''),
                'grade_color' => (string) ($facultyRow['grade_color'] ?? '#6c757d'),
            ],
            'evaluations' => [],
            'criteria' => [],
        ];

        if ($has_evaluations) {
            $evSql = "
                SELECT fe.evaluation_id, fe.overall_rating, fe.comments,
                       {$fe_date_expr} AS eval_date,
                       ay.academic_year AS academic_year
            ";
            if ($fe_semester_col !== '') {
                $evSql .= ", fe.`{$fe_semester_col}` AS semester_label";
            } else {
                $evSql .= ", '' AS semester_label";
            }
            $evSql .= "
                FROM faculty_evaluations fe
                LEFT JOIN academic_years ay ON fe.academic_year_id = ay.id
                WHERE fe.faculty_id = ? AND fe.status = 'submitted'
            ";
            $evParams = [$fid];
            $evTypes = 'i';
            if ($selected_ay > 0) {
                $evSql .= ' AND fe.academic_year_id = ?';
                $evParams[] = $selected_ay;
                $evTypes .= 'i';
            }
            if ($selected_semester !== '' && $selected_semester !== 'all' && $fe_semester_col !== '') {
                $evSql .= " AND fe.`{$fe_semester_col}` = ?";
                $evParams[] = $selected_semester;
                $evTypes .= 's';
            }
            $evSql .= ' ORDER BY eval_date DESC LIMIT 25';

            $evSt = $conn->prepare($evSql);
            if ($evSt) {
                $evSt->bind_param($evTypes, ...$evParams);
                $evSt->execute();
                $evRes = $evSt->get_result();
                if ($evRes) {
                    while ($er = $evRes->fetch_assoc()) {
                        $detail['evaluations'][] = [
                            'evaluation_id' => (int) ($er['evaluation_id'] ?? 0),
                            'overall_rating' => round((float) ($er['overall_rating'] ?? 0), 2),
                            'comments' => (string) ($er['comments'] ?? ''),
                            'eval_date' => $er['eval_date'] ?? null,
                            'academic_year' => (string) ($er['academic_year'] ?? ''),
                            'semester_label' => (string) ($er['semester_label'] ?? ''),
                        ];
                    }
                }
                $evSt->close();
            }

            if ($has_eval_criteria) {
                $crSql = "
                    SELECT ec.criteria_name, ec.description AS category, AVG(ed.rating) AS avg_rating, COUNT(DISTINCT ed.evaluation_id) AS eval_count
                    FROM evaluation_criteria ec
                    INNER JOIN evaluation_details ed ON ec.id = ed.criteria_id
                    INNER JOIN faculty_evaluations fe ON ed.evaluation_id = fe.evaluation_id
                    WHERE fe.faculty_id = ? AND fe.status = 'submitted'
                ";
                $crParams = [$fid];
                $crTypes = 'i';
                if ($selected_ay > 0) {
                    $crSql .= ' AND fe.academic_year_id = ?';
                    $crParams[] = $selected_ay;
                    $crTypes .= 'i';
                }
                if ($selected_semester !== '' && $selected_semester !== 'all' && $fe_semester_col !== '') {
                    $crSql .= " AND fe.`{$fe_semester_col}` = ?";
                    $crParams[] = $selected_semester;
                    $crTypes .= 's';
                }
                $crSql .= ' GROUP BY ec.id ORDER BY ec.criteria_name ASC';

                $crSt = $conn->prepare($crSql);
                if ($crSt) {
                    $crSt->bind_param($crTypes, ...$crParams);
                    $crSt->execute();
                    $crRes = $crSt->get_result();
                    if ($crRes) {
                        while ($cr = $crRes->fetch_assoc()) {
                            $detail['criteria'][] = [
                                'criteria_name' => (string) ($cr['criteria_name'] ?? ''),
                                'category' => (string) ($cr['category'] ?? ''),
                                'avg_rating' => round((float) ($cr['avg_rating'] ?? 0), 2),
                                'eval_count' => (int) ($cr['eval_count'] ?? 0),
                            ];
                        }
                    }
                    $crSt->close();
                }
            }
        }

        $faculty_activity_details[$key] = $detail;
    }
}

$semesters = [
    'all' => 'All Semesters',
    '1st' => '1st Semester',
    '2nd' => '2nd Semester',
    'summer' => 'Summer',
];

return [
    'user_data' => $user_data,
    'user_name' => $user_name,
    'user_role' => $user_role,
    'current_ay_name' => $current_ay_name,
    'selected_ay' => $selected_ay,
    'selected_semester' => $selected_semester,
    'selected_faculty' => $selected_faculty,
    'active_tab' => $active_tab,
    'search_term' => $search_term,
    'selected_feedback_faculty' => $selected_feedback_faculty,
    'academic_years' => $academic_years,
    'faculty_list' => $faculty_list,
    'has_evaluations' => $has_evaluations,
    'performance_paginator' => $performancePaginator,
    'top_faculty' => $top_faculty,
    'stats' => $stats,
    'faculty_feedback_list' => $faculty_feedback_list,
    'semesters' => $semesters,
    'faculty_activity_details' => $faculty_activity_details,
];
