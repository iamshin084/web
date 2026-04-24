<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Online class records (meeting / recording links) per class schedule.
 *
 * Set before include:
 * @var string $ocr_role 'faculty' | 'admin'
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

require_once app_path('Support/online_class_records_table.php');
require_once app_path('Support/shs_schema_fixed.php');
ensure_shs_schema($conn);
learnova_ensure_online_class_records_table($conn);

$ocr_role = isset($ocr_role) && in_array($ocr_role, ['faculty', 'admin'], true) ? $ocr_role : 'faculty';

$success_message = '';
$error_message = '';

function ocr_normalize_url(string $raw): string
{
    $u = trim($raw);
    if ($u === '') {
        return '';
    }
    if (! preg_match('#^https?://#i', $u)) {
        $u = 'https://' . $u;
    }

    return $u;
}

function ocr_faculty_owns_schedule(mysqli $conn, int $scheduleId, int $facultyUserId): bool
{
    if ($scheduleId <= 0 || $facultyUserId <= 0) {
        return false;
    }
    $st = $conn->prepare('SELECT 1 FROM faculty_schedules WHERE schedule_id = ? AND faculty_id = ? AND status = ? LIMIT 1');
    if (! $st) {
        return false;
    }
    $active = 'active';
    $st->bind_param('iis', $scheduleId, $facultyUserId, $active);
    $st->execute();
    $ok = $st->get_result()->num_rows > 0;
    $st->close();

    return $ok;
}

if ($ocr_role === 'faculty') {
    if (! isset($_SESSION['faculty_id'])) {
        return redirect()->route('login');
    }

    $faculty_id = (int) $_SESSION['faculty_id'];

    $user_stmt = $conn->prepare('SELECT id, name, profile_picture, department, school_id FROM users WHERE user_id = ? AND account_type = 2');
    $user_stmt->bind_param('i', $faculty_id);
    $user_stmt->execute();
    $user_data = $user_stmt->get_result()->fetch_assoc();
    $user_stmt->close();

    if (! $user_data) {
        return redirect()->route('login');
    }

    $user_name = (string) ($user_data['name'] ?? 'Faculty');
    $user_department = (string) ($user_data['department'] ?? '');
    $profile_picture = $user_data['profile_picture'] ?? null;

    // Classes (schedules) this faculty can attach links to.
    $classes = [];
    $cq = $conn->prepare(
        "SELECT fs.schedule_id, fs.day_of_week, fs.start_time, fs.end_time, fs.room,
                fa.subject, fa.section
         FROM faculty_schedules fs
         LEFT JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
         WHERE fs.faculty_id = ? AND fs.status = 'active'
         ORDER BY FIELD(fs.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), fs.start_time"
    );
    if ($cq) {
        $cq->bind_param('i', $faculty_id);
        $cq->execute();
        $classes = $cq->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
        $cq->close();
    }

    if ($request->isMethod('post')) {
        $action = (string) $request->input('form_action', '');
        $token = (string) $request->input('_token', '');

        if ($action === 'add_record') {
            $schedule_id = (int) $request->input('schedule_id', 0);
            $title = trim((string) $request->input('title', ''));
            $link_url = ocr_normalize_url((string) $request->input('link_url', ''));

            if ($schedule_id <= 0) {
                $error_message = 'Select a class schedule.';
            } elseif ($link_url === '' || ! filter_var($link_url, FILTER_VALIDATE_URL)) {
                $error_message = 'Enter a valid URL (e.g. https://meet.google.com/...).';
            } elseif (! ocr_faculty_owns_schedule($conn, $schedule_id, $faculty_id)) {
                $error_message = 'You can only add links for your assigned schedules.';
            } else {
                $ins = $conn->prepare('INSERT INTO online_class_records (schedule_id, faculty_user_id, title, link_url) VALUES (?, ?, ?, ?)');
                if ($ins) {
                    $t = $title;
                    $ins->bind_param('iiss', $schedule_id, $faculty_id, $t, $link_url);
                    if ($ins->execute()) {
                        $success_message = 'Online class link saved.';
                    } else {
                        $error_message = 'Could not save: ' . $conn->error;
                    }
                    $ins->close();
                }
            }
        }

        if ($action === 'delete_record') {
            $rid = (int) $request->input('record_id', 0);
            if ($rid > 0) {
                $chk = $conn->prepare(
                    'SELECT ocr.id FROM online_class_records ocr
                     INNER JOIN faculty_schedules fs ON fs.schedule_id = ocr.schedule_id
                     WHERE ocr.id = ? AND fs.faculty_id = ? AND fs.status = ?'
                );
                if ($chk) {
                    $active = 'active';
                    $chk->bind_param('iis', $rid, $faculty_id, $active);
                    $chk->execute();
                    if ($chk->get_result()->num_rows > 0) {
                        $chk->close();
                        $del = $conn->prepare('DELETE FROM online_class_records WHERE id = ?');
                        if ($del) {
                            $del->bind_param('i', $rid);
                            if ($del->execute()) {
                                $success_message = 'Record removed.';
                            }
                            $del->close();
                        }
                    } else {
                        $chk->close();
                        $error_message = 'You cannot delete this record.';
                    }
                }
            }
        }
    }

    $records = [];
    $rq = $conn->prepare(
        "SELECT ocr.id, ocr.schedule_id, ocr.title, ocr.link_url, ocr.created_at,
                fs.day_of_week, fs.start_time, fs.end_time, fs.room,
                fa.subject, fa.section
         FROM online_class_records ocr
         INNER JOIN faculty_schedules fs ON fs.schedule_id = ocr.schedule_id AND fs.faculty_id = ? AND fs.status = 'active'
         LEFT JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
         ORDER BY ocr.created_at DESC"
    );
    if ($rq) {
        $rq->bind_param('i', $faculty_id);
        $rq->execute();
        $records = $rq->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
        $rq->close();
    }

    return [
        'ocr_role' => 'faculty',
        'user_name' => $user_name,
        'user_department' => $user_department,
        'profile_picture' => $profile_picture,
        'classes' => $classes,
        'records' => $records,
        'success_message' => $success_message,
        'error_message' => $error_message,
    ];
}

// ─── Admin (and Dean) ───────────────────────────────────────────────────────
if (! isset($_SESSION['admin_id']) && ! isset($_SESSION['dean_id'])) {
    return redirect()->route('login');
}

$admin_id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (int) $_SESSION['dean_id'];
$admin_query = $conn->prepare('SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
if (! $admin_query) {
    return redirect()->route('dashboard')->with('error', 'Unable to load profile.');
}
$admin_query->bind_param('i', $admin_id);
$admin_query->execute();
$admin_data = $admin_query->get_result()->fetch_assoc();
$admin_query->close();

if (! $admin_data) {
    return redirect()->route('dashboard')->with('error', 'Invalid session.');
}

$user_role = ((int) ($admin_data['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';
$is_dean = (int) ($admin_data['account_type'] ?? 1) === 3;
$dean_school_id = $is_dean ? (int) ($admin_data['school_id'] ?? 0) : 0;

if ($request->isMethod('post')) {
    $action = (string) $request->input('form_action', '');

    if ($action === 'delete_record') {
        $rid = (int) $request->input('record_id', 0);
        if ($rid > 0) {
            $canDelete = true;
            if ($is_dean && $dean_school_id > 0) {
                $chk = $conn->prepare(
                    'SELECT ocr.id FROM online_class_records ocr
                     LEFT JOIN faculty_schedules fs ON fs.schedule_id = ocr.schedule_id
                     LEFT JOIN users fac_sched ON fac_sched.user_id = fs.faculty_id AND fac_sched.account_type = 2
                     LEFT JOIN users fac_creator ON fac_creator.user_id = ocr.faculty_user_id
                     WHERE ocr.id = ?
                       AND (fac_sched.school_id = ? OR (fs.schedule_id IS NULL AND fac_creator.school_id = ?))'
                );
                if ($chk) {
                    $chk->bind_param('iii', $rid, $dean_school_id, $dean_school_id);
                    $chk->execute();
                    $canDelete = $chk->get_result()->num_rows > 0;
                    $chk->close();
                } else {
                    $canDelete = false;
                }
            }
            if ($canDelete) {
                $del = $conn->prepare('DELETE FROM online_class_records WHERE id = ?');
                if ($del) {
                    $del->bind_param('i', $rid);
                    if ($del->execute() && $del->affected_rows > 0) {
                        $success_message = 'Record removed.';
                    }
                    $del->close();
                }
            } elseif ($is_dean && $dean_school_id > 0) {
                $error_message = 'You cannot delete this record.';
            }
        }
    }
}

$page = max(1, (int) $request->query('page', 1));
$perPage = min(50, max(10, (int) $request->query('per_page', 15)));
$allowedPerPage = [10, 15, 25, 50];
if (! in_array($perPage, $allowedPerPage, true)) {
    $perPage = 15;
}
$search = trim((string) $request->query('q', ''));

$fromJoin = '
    FROM online_class_records ocr
    LEFT JOIN faculty_schedules fs ON fs.schedule_id = ocr.schedule_id
    LEFT JOIN faculty_assignments fa ON fa.assignment_id = fs.assignment_id
    LEFT JOIN users fac_sched ON fac_sched.user_id = fs.faculty_id AND fac_sched.account_type = 2
    LEFT JOIN users fac_creator ON fac_creator.user_id = ocr.faculty_user_id
';

$whereDeanSql = ($is_dean && $dean_school_id > 0)
    ? '(fac_sched.school_id = ? OR (fs.schedule_id IS NULL AND fac_creator.school_id = ?))'
    : '1=1';

$whereSearchSql = $search !== ''
    ? " AND (fac_sched.name LIKE ? OR IFNULL(fa.subject,'') LIKE ? OR IFNULL(fa.section,'') LIKE ? OR IFNULL(ocr.title,'') LIKE ? OR ocr.link_url LIKE ?)"
    : '';

$whereFull = "WHERE {$whereDeanSql}{$whereSearchSql}";

$params = [];
$types = '';

if ($is_dean && $dean_school_id > 0) {
    $params[] = $dean_school_id;
    $params[] = $dean_school_id;
    $types .= 'ii';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    for ($i = 0; $i < 5; $i++) {
        $params[] = $like;
        $types .= 's';
    }
}

$countSql = "SELECT COUNT(DISTINCT ocr.id) AS cnt {$fromJoin} {$whereFull}";
$countStmt = $conn->prepare($countSql);
$total = 0;
if ($countStmt) {
    if ($params !== []) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $cntRow = $countStmt->get_result()->fetch_assoc();
    $total = (int) ($cntRow['cnt'] ?? 0);
    $countStmt->close();
}

$lastPage = max(1, (int) ceil($total / $perPage));
if ($page > $lastPage && $total > 0) {
    $page = $lastPage;
}
$offset = ($page - 1) * $perPage;

$selectCols = '
    SELECT ocr.id, ocr.schedule_id, ocr.title, ocr.link_url, ocr.created_at, ocr.faculty_user_id,
           fs.day_of_week, fs.start_time, fs.end_time, fs.room,
           fa.subject, fa.section,
           fac_sched.name AS faculty_name,
           fac_sched.school_id AS faculty_school_id
';

$dataSql = "{$selectCols} {$fromJoin} {$whereFull} ORDER BY ocr.created_at DESC LIMIT ? OFFSET ?";
$dataParams = $params;
$dataTypes = $types;
$dataParams[] = $perPage;
$dataParams[] = $offset;
$dataTypes .= 'ii';

$dataStmt = $conn->prepare($dataSql);
$recordsRows = [];
if ($dataStmt) {
    if ($dataParams !== []) {
        $dataStmt->bind_param($dataTypes, ...$dataParams);
    }
    $dataStmt->execute();
    $recordsRows = $dataStmt->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];
    $dataStmt->close();
}

$recordsPaginator = new LengthAwarePaginator(
    $recordsRows,
    $total,
    $perPage,
    $page,
    ['path' => $request->url(), 'pageName' => 'page']
);
$recordsPaginator->withQueryString();

return [
    'ocr_role' => 'admin',
    'user_name' => (string) ($admin_data['name'] ?? 'Admin'),
    'user_role' => $user_role,
    'user_data' => $admin_data ?: [],
    'is_dean' => $is_dean,
    'records' => $recordsPaginator,
    'ocr_search' => $search,
    'ocr_per_page' => $perPage,
    'success_message' => $success_message,
    'error_message' => $error_message,
];
