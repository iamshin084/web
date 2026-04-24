<?php

declare(strict_types=1);

/**
 * Admin / Dean — manage school rooms catalog (master list).
 *
 * @var mysqli $conn
 * @var \Illuminate\Http\Request $request
 */

require_once app_path('Support/shs_schema.php');
require_once app_path('Support/rooms_table_schema.php');
ensure_shs_schema($conn);
learnova_ensure_rooms_table_shape($conn);

/**
 * Map logical active|inactive to the exact string allowed by MySQL ENUM/VARCHAR for `rooms.status`.
 * Legacy schemas often use 'Active'/'Inactive' while the app uses lowercase.
 */
function learnova_rooms_status_value_for_db(mysqli $conn, string $logical): string
{
    $logical = strtolower(trim($logical));
    if ($logical !== 'active' && $logical !== 'inactive') {
        $logical = 'active';
    }

    $r = $conn->query("SHOW COLUMNS FROM rooms LIKE 'status'");
    if (! $r || $r->num_rows === 0) {
        return $logical;
    }
    $type = (string) (($r->fetch_assoc()['Type'] ?? ''));
    if ($type === '') {
        return $logical;
    }
    // ENUM('a','b') or legacy varchar — try exact case-insensitive match first
    if (preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $type, $m)) {
        foreach ($m[1] as $v) {
            if (strcasecmp((string) $v, $logical) === 0) {
                return (string) $v;
            }
        }
        foreach ($m[1] as $v) {
            $vs = strtolower((string) $v);
            if ($logical === 'inactive' && (str_contains($vs, 'inact') || str_contains($vs, 'disable'))) {
                return (string) $v;
            }
        }
        foreach ($m[1] as $v) {
            $vs = strtolower((string) $v);
            if ($logical === 'active' && str_contains($vs, 'act') && ! str_contains($vs, 'inact')) {
                return (string) $v;
            }
        }

        return (string) ($m[1][0] ?? $logical);
    }

    return $logical;
}

$rooms_has_room_number = false;
$rnCol = $conn->query("SHOW COLUMNS FROM rooms LIKE 'room_number'");
if ($rnCol && $rnCol->num_rows > 0) {
    $rooms_has_room_number = true;
}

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

$effective_school_id = 0;
if ($is_dean && $dean_school_id > 0) {
    $effective_school_id = $dean_school_id;
} else {
    $sid = (int) ($admin_data['school_id'] ?? 0);
    if ($sid > 0) {
        $effective_school_id = $sid;
    } else {
        $firstSchool = $conn->query('SELECT id FROM schools ORDER BY id ASC LIMIT 1');
        if ($firstSchool && $fs = $firstSchool->fetch_assoc()) {
            $effective_school_id = (int) ($fs['id'] ?? 0);
        }
    }
}

$success_message = '';
$error_message = '';

if ($request->isMethod('post')) {
    $action = (string) $request->input('form_action', '');

    if ($action === 'add_room') {
        $school_id = $effective_school_id;
        $room_code = trim((string) $request->input('room_code', ''));
        $building = trim((string) $request->input('building', ''));
        $description = trim((string) $request->input('description', ''));
        $capacity = $request->input('capacity');
        $capacity = $capacity === null || $capacity === '' ? null : (int) $capacity;

        if ($school_id <= 0) {
            $error_message = 'No school is configured for your account. Set school on the user profile or add a school first.';
        } elseif ($room_code === '') {
            $error_message = 'Room code is required.';
        } else {
            $db_status = learnova_rooms_status_value_for_db($conn, 'active');
            // Legacy column `room_number` often mirrors `room_code` (see manage_academic_structure / schedules).
            if ($capacity === null) {
                if ($rooms_has_room_number) {
                    $ins = $conn->prepare(
                        'INSERT INTO rooms (school_id, room_code, room_number, building, description, capacity, status) VALUES (?, ?, ?, ?, ?, NULL, ?)'
                    );
                    if ($ins) {
                        $ins->bind_param('isssss', $school_id, $room_code, $room_code, $building, $description, $db_status);
                    }
                } else {
                    $ins = $conn->prepare(
                        'INSERT INTO rooms (school_id, room_code, building, description, capacity, status) VALUES (?, ?, ?, ?, NULL, ?)'
                    );
                    if ($ins) {
                        $ins->bind_param('issss', $school_id, $room_code, $building, $description, $db_status);
                    }
                }
            } else {
                if ($rooms_has_room_number) {
                    $ins = $conn->prepare(
                        'INSERT INTO rooms (school_id, room_code, room_number, building, description, capacity, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    if ($ins) {
                        $ins->bind_param('issssis', $school_id, $room_code, $room_code, $building, $description, $capacity, $db_status);
                    }
                } else {
                    $ins = $conn->prepare(
                        'INSERT INTO rooms (school_id, room_code, building, description, capacity, status) VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    if ($ins) {
                        $ins->bind_param('isssis', $school_id, $room_code, $building, $description, $capacity, $db_status);
                    }
                }
            }
            if (isset($ins) && $ins) {
                if ($ins->execute()) {
                    $success_message = 'Room added.';
                } elseif ((int) $conn->errno === 1062) {
                    $error_message = 'That room code already exists for this school.';
                } else {
                    $error_message = 'Could not add room: ' . $conn->error;
                }
                $ins->close();
            } elseif (! isset($ins) || ! $ins) {
                $error_message = 'Database error.';
            }
        }
    }

    if ($action === 'update_room') {
        $room_id = (int) $request->input('room_id', 0);
        $room_code = trim((string) $request->input('room_code', ''));
        $building = trim((string) $request->input('building', ''));
        $description = trim((string) $request->input('description', ''));
        $capacity = $request->input('capacity');
        $capacity = $capacity === null || $capacity === '' ? null : (int) $capacity;
        $status = (string) $request->input('status', 'active');
        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = 'active';
        }
        $status = learnova_rooms_status_value_for_db($conn, $status);

        if ($room_id <= 0 || $room_code === '') {
            $error_message = 'Invalid room data.';
        } else {
            $own = $conn->prepare('SELECT school_id FROM rooms WHERE id = ? LIMIT 1');
            $own->bind_param('i', $room_id);
            $own->execute();
            $orow = $own->get_result()->fetch_assoc();
            $own->close();
            if (! $orow) {
                $error_message = 'Room not found.';
            } elseif ($is_dean && (int) ($orow['school_id'] ?? 0) !== $dean_school_id) {
                $error_message = 'You cannot edit this room.';
            } else {
                if ($capacity === null) {
                    if ($rooms_has_room_number) {
                        $upd = $conn->prepare(
                            'UPDATE rooms SET room_code = ?, room_number = ?, building = ?, description = ?, capacity = NULL, status = ? WHERE id = ?'
                        );
                        if ($upd) {
                            $upd->bind_param('sssssi', $room_code, $room_code, $building, $description, $status, $room_id);
                        }
                    } else {
                        $upd = $conn->prepare(
                            'UPDATE rooms SET room_code = ?, building = ?, description = ?, capacity = NULL, status = ? WHERE id = ?'
                        );
                        if ($upd) {
                            $upd->bind_param('ssssi', $room_code, $building, $description, $status, $room_id);
                        }
                    }
                } else {
                    if ($rooms_has_room_number) {
                        $upd = $conn->prepare(
                            'UPDATE rooms SET room_code = ?, room_number = ?, building = ?, description = ?, capacity = ?, status = ? WHERE id = ?'
                        );
                        if ($upd) {
                            $upd->bind_param('ssssisi', $room_code, $room_code, $building, $description, $capacity, $status, $room_id);
                        }
                    } else {
                        $upd = $conn->prepare(
                            'UPDATE rooms SET room_code = ?, building = ?, description = ?, capacity = ?, status = ? WHERE id = ?'
                        );
                        if ($upd) {
                            $upd->bind_param('sssisi', $room_code, $building, $description, $capacity, $status, $room_id);
                        }
                    }
                }
                if (isset($upd) && $upd) {
                    if ($upd->execute()) {
                        $success_message = 'Room updated.';
                    } elseif ((int) $conn->errno === 1062) {
                        $error_message = 'That room code already exists for this school.';
                    } else {
                        $error_message = 'Could not update: ' . $conn->error;
                    }
                    $upd->close();
                }
            }
        }
    }

    if ($action === 'delete_room') {
        $room_id = (int) $request->input('room_id', 0);
        if ($room_id <= 0) {
            $error_message = 'Invalid room.';
        } else {
            $own = $conn->prepare('SELECT school_id FROM rooms WHERE id = ? LIMIT 1');
            $own->bind_param('i', $room_id);
            $own->execute();
            $orow = $own->get_result()->fetch_assoc();
            $own->close();
            if (! $orow) {
                $error_message = 'Room not found.';
            } elseif ($is_dean && (int) ($orow['school_id'] ?? 0) !== $dean_school_id) {
                $error_message = 'You cannot delete this room.';
            } else {
                $del = $conn->prepare('DELETE FROM rooms WHERE id = ?');
                $del->bind_param('i', $room_id);
                if ($del->execute()) {
                    $success_message = 'Room removed.';
                } else {
                    $error_message = 'Could not delete: ' . $conn->error;
                }
                $del->close();
            }
        }
    }
}

$schools_q = $conn->query('SELECT id, name FROM schools ORDER BY name');
$schools_raw = $schools_q ? $schools_q->fetch_all(MYSQLI_ASSOC) : [];
$schools = [];
$seen = [];
foreach ($schools_raw as $school_row) {
    $nm = trim((string) ($school_row['name'] ?? ''));
    if ($nm === '') {
        continue;
    }
    $key = strtolower(preg_replace('/\s+/', ' ', $nm));
    if (isset($seen[$key])) {
        continue;
    }
    $seen[$key] = true;
    $schools[] = $school_row;
}

if ($is_dean && $dean_school_id) {
    $schools = array_values(array_filter($schools, static function ($s) use ($dean_school_id) {
        return (int) $s['id'] === $dean_school_id;
    }));
}

$rooms_list = [];
$rooms_sql = '
    SELECT r.*, s.name AS school_name
    FROM rooms r
    LEFT JOIN schools s ON s.id = r.school_id
    ORDER BY COALESCE(s.name, \'\'), r.room_code
';
$rooms_q = $conn->query($rooms_sql);
if (! $rooms_q && (int) $conn->errno === 1054) {
    learnova_ensure_rooms_table_shape($conn);
    $rooms_q = $conn->query($rooms_sql);
}
if (! $rooms_q) {
    if ($error_message === '') {
        $error_message = 'Could not load rooms list: ' . $conn->error;
    }
} else {
    while ($row = $rooms_q->fetch_assoc()) {
        // Dean: only rooms for their school. Administrator: show all rooms (school_id on rows often
        // comes from legacy defaults / grade buckets and does not match users.school_id — filtering hid everything).
        if ($is_dean && $dean_school_id > 0 && (int) ($row['school_id'] ?? 0) !== $dean_school_id) {
            continue;
        }
        $rooms_list[] = $row;
    }
}

return [
    'admin_data' => $admin_data,
    'user_name' => $admin_data['name'] ?? 'Admin',
    'user_role' => $user_role,
    'is_dean' => $is_dean,
    'success_message' => $success_message,
    'error_message' => $error_message,
    'rooms_list' => $rooms_list,
];
