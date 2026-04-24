<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Admin-only: browse faculty_logins (faculty web session activity).
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

if (! isset($_SESSION['admin_id'])) {
    return redirect()->route('login');
}

$admin_id = (int) $_SESSION['admin_id'];
$ust = $conn->prepare('SELECT name, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)');
if (! $ust) {
    return redirect()->route('dashboard')->with('error', 'Unable to load user profile.');
}
$ust->bind_param('i', $admin_id);
$ust->execute();
$admin_user = $ust->get_result()->fetch_assoc();
if (! $admin_user) {
    return redirect()->route('dashboard')->with('error', 'Invalid admin session.');
}

$user_name = (string) ($admin_user['name'] ?? 'Admin');
$user_role = ((int) ($admin_user['account_type'] ?? 1) === 3) ? 'Dean' : 'Administrator';
$user_data = $admin_user;

$flTable = $conn->query("SHOW TABLES LIKE 'faculty_logins'");
$has_faculty_logins = ($flTable && $flTable->num_rows > 0);

$faculty_list = [];
$fq = $conn->query("
    SELECT u.id AS user_id, u.user_id AS legacy_uid, u.name, u.email, p.program_name
    FROM users u
    LEFT JOIN programs p ON u.program_id = p.id
    WHERE u.account_type = 2 AND (u.status = 'Active' OR u.status IS NULL)
    ORDER BY u.name
");
if ($fq) {
    $faculty_list = $fq->fetch_all(MYSQLI_ASSOC);
}

$selected_faculty = (int) $request->query('faculty_id', 0);
$date_from = trim((string) $request->query('date_from', ''));
$date_to = trim((string) $request->query('date_to', ''));
$perPage = 30;
$page = max(1, (int) $request->query('page', 1));

$logs = [];
$totalLogs = 0;
$paginator = null;

if ($has_faculty_logins) {
    $where = ['1=1'];
    $params = [];
    $types = '';

    if ($selected_faculty > 0) {
        $sf = $conn->prepare('SELECT id, user_id FROM users WHERE id = ? AND account_type = 2 LIMIT 1');
        $facultyKeys = [];
        if ($sf) {
            $sf->bind_param('i', $selected_faculty);
            $sf->execute();
            $fr = $sf->get_result()->fetch_assoc();
            $sf->close();
            if ($fr) {
                $facultyKeys[] = (int) ($fr['id'] ?? 0);
                $leg = trim((string) ($fr['user_id'] ?? ''));
                if ($leg !== '' && ctype_digit($leg)) {
                    $facultyKeys[] = (int) $leg;
                }
                $facultyKeys = array_values(array_unique(array_filter($facultyKeys, static fn (int $x) => $x > 0)));
                if ($facultyKeys !== []) {
                    $ph = implode(',', array_fill(0, count($facultyKeys), '?'));
                    $where[] = "fl.faculty_id IN ({$ph})";
                    foreach ($facultyKeys as $k) {
                        $params[] = $k;
                        $types .= 'i';
                    }
                }
            }
        }
    }

    if ($date_from !== '') {
        $where[] = 'fl.login_time >= ?';
        $params[] = $date_from.' 00:00:00';
        $types .= 's';
    }
    if ($date_to !== '') {
        $where[] = 'fl.login_time <= ?';
        $params[] = $date_to.' 23:59:59';
        $types .= 's';
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "SELECT COUNT(*) AS c FROM faculty_logins fl WHERE {$whereSql}";
    $countStmt = $conn->prepare($countSql);
    if ($countStmt) {
        if ($types !== '') {
            $countStmt->bind_param($types, ...$params);
        }
        $countStmt->execute();
        $crow = $countStmt->get_result()->fetch_assoc();
        $totalLogs = (int) ($crow['c'] ?? 0);
        $countStmt->close();
    }

    $lastPage = max(1, (int) ceil($totalLogs / $perPage));
    if ($page > $lastPage) {
        $page = $lastPage;
    }
    $offset = ($page - 1) * $perPage;

    $listSql = "
        SELECT fl.id, fl.faculty_id, fl.login_time, fl.logout_time, fl.ip_address, fl.user_agent, fl.activity,
               u.name AS faculty_name, u.email AS faculty_email
        FROM faculty_logins fl
        LEFT JOIN users u ON u.account_type = 2 AND (u.id = fl.faculty_id OR u.user_id = fl.faculty_id)
        WHERE {$whereSql}
        ORDER BY fl.login_time DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";

    $listStmt = $conn->prepare($listSql);
    if ($listStmt) {
        if ($types !== '') {
            $listStmt->bind_param($types, ...$params);
        }
        $listStmt->execute();
        $lres = $listStmt->get_result();
        while ($row = $lres->fetch_assoc()) {
            $logs[] = $row;
        }
        $listStmt->close();
    }

    $paginator = new LengthAwarePaginator(
        $logs,
        $totalLogs,
        $perPage,
        $page,
        ['path' => $request->url(), 'pageName' => 'page']
    );
    $paginator->withQueryString();
}

return [
    'user_data' => $user_data,
    'user_name' => $user_name,
    'user_role' => $user_role,
    'has_faculty_logins' => $has_faculty_logins,
    'faculty_list' => $faculty_list,
    'selected_faculty' => $selected_faculty,
    'date_from' => $date_from,
    'date_to' => $date_to,
    'logs_paginator' => $paginator,
];
