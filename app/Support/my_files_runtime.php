<?php

use Illuminate\Http\Request;

/**
 * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
 */
function learnova_my_files_run(Request $request, \mysqli $conn): array|\Illuminate\Http\RedirectResponse
{
    // Auth
    if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id'])) {
        return redirect()->route('login');
    }

    // Identify current user
    if (isset($_SESSION['faculty_id'])) {
        $user_id      = (int) $_SESSION['faculty_id'];
        $account_type = 2;
        $user_role    = 'Faculty';
    } else {
        $user_id  = (int) $_SESSION['admin_id'];
        $uq = $conn->prepare("SELECT account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
        $uq->bind_param('i', $user_id);
        $uq->execute();
        $ud = $uq->get_result()->fetch_assoc();
        $uq->close();
        if ($ud) {
            $account_type = (int) $ud['account_type'];
            if (!isset($_SESSION['school_id']) && isset($ud['school_id'])) {
                $_SESSION['school_id'] = (int) $ud['school_id'];
            }
            $user_role = $account_type === 3 ? 'Dean' : 'Administrator';
        } else {
            $account_type = 1;
            $user_role    = 'Administrator';
        }
    }

    // Profile picture
    $profile_picture = null;
    $pq = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $pq->bind_param("i", $user_id);
    $pq->execute();
    $pr = $pq->get_result()->fetch_assoc();
    $pq->close();
    if ($pr) $profile_picture = $pr['profile_picture'];

    // User details
    $cols_res = $conn->query("SHOW COLUMNS FROM users");
    $existing_columns = [];
    if ($cols_res) while ($c = $cols_res->fetch_assoc()) $existing_columns[] = $c['Field'];

    $select_cols = ['name', 'email'];
    if (in_array('school_id', $existing_columns))   $select_cols[] = 'school_id';
    if (in_array('program_id', $existing_columns))  $select_cols[] = 'program_id';
    if (in_array('department', $existing_columns))  $select_cols[] = 'department';

    $sql_select = "SELECT " . implode(', ', $select_cols) . " FROM users WHERE user_id = ? AND account_type = ?";
    $us = $conn->prepare($sql_select);
    $us->bind_param("ii", $user_id, $account_type);
    $us->execute();
    $user_data = $us->get_result()->fetch_assoc();
    $us->close();

    if (!$user_data) {
        return redirect()->route('login');
    }

    $user_name       = $user_data['name'];
    $user_department = 'Unknown Program';
    $school_id       = isset($user_data['school_id']) ? (int) $user_data['school_id'] : 0;
    $user_program_id = isset($user_data['program_id']) ? (int) $user_data['program_id'] : 0;

    if (!empty($user_data['program_id'])) {
        $pq2 = $conn->prepare("SELECT program_name FROM programs WHERE id = ?");
        $pq2->bind_param("i", $user_data['program_id']);
        $pq2->execute();
        $prow = $pq2->get_result()->fetch_assoc();
        $pq2->close();
        if ($prow) $user_department = $prow['program_name'];
    } elseif (!empty($user_data['department'])) {
        $user_department = $user_data['department'];
    }

    // Academic year filter
    $selected_ay_id = $request->query('ay_id') ? (int) $request->query('ay_id') : null;

    // Sort
    $sort    = $request->query('sort', 'date_desc');
    $orderBy = match ($sort) {
        'date_asc'  => "f.uploaded_at ASC",
        'name_asc'  => "f.file_name ASC",
        'name_desc' => "f.file_name DESC",
        default     => "f.uploaded_at DESC",
    };

    // Handle folder creation POST
    if ($request->isMethod('post') && $request->has('create_folder')) {
        $program_id  = (int) $request->input('program_id', 0);
        $folder_name = trim((string) $request->input('folder_name', ''));

        if (empty($folder_name) || empty($program_id)) {
            session()->flash('error', 'Please provide both program and folder name.');
        } elseif ($account_type === 2 && $program_id !== $user_program_id) {
            session()->flash('error', 'You cannot create folders outside your assigned program.');
        } else {
            $user_type = $account_type === 2 ? 'faculty' : 'admin';
            $ins = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, ?, ?, ?)");
            $ins->bind_param("isis", $program_id, $user_type, $user_id, $folder_name);
            if ($ins->execute()) {
                session()->flash('success', "Folder '{$folder_name}' created successfully!");
            } else {
                session()->flash('error', 'Error creating folder: ' . $conn->error);
            }
            $ins->close();
        }
        return redirect()->route('faculty.my-files', array_filter(['ay_id' => $selected_ay_id, 'sort' => $sort !== 'date_desc' ? $sort : null]));
    }

    // Fetch files
    $files = [];
    if ($account_type === 2) {
        $ay_filter = $selected_ay_id ? " AND f.ay_id = ?" : "";
        $sql = "SELECT f.id, f.file_name, f.file_path, f.uploaded_at,
                   COALESCE(p.program_name, 'Unknown Program') AS program_name,
                   COALESCE(ay.academic_year, 'No Academic Year') AS academic_year,
                   COALESCE(fld.folder_name, '') AS folder_name
                FROM files f
                LEFT JOIN programs p   ON f.program_id  = p.id
                LEFT JOIN academic_years ay ON f.ay_id  = ay.id
                LEFT JOIN folders fld  ON f.folder_id   = fld.id
                WHERE ((f.user_type = 'faculty' AND f.user_id = ? AND f.program_id = ?)
                    OR  (f.user_type = 'admin'   AND f.program_id = ?))
                  AND ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
                  AND (f.document_type IS NULL OR f.document_type <> 'Form')
                  {$ay_filter}
                ORDER BY {$orderBy}";
        $stmt = $conn->prepare($sql);
        if ($selected_ay_id) {
            $stmt->bind_param("iiii", $user_id, $user_program_id, $user_program_id, $selected_ay_id);
        } else {
            $stmt->bind_param("iii", $user_id, $user_program_id, $user_program_id);
        }
    } else {
        $sql = "SELECT f.id, f.file_name, f.file_path, f.uploaded_at,
                   COALESCE(p.program_name, 'Unknown Program') AS program_name,
                   COALESCE(u.name, 'Unknown User') AS faculty_name,
                   COALESCE(ay.academic_year, 'No Academic Year') AS academic_year,
                   COALESCE(fld.folder_name, '') AS folder_name
                FROM files f
                LEFT JOIN programs p   ON f.program_id  = p.id
                LEFT JOIN users u      ON f.user_id     = u.user_id
                LEFT JOIN academic_years ay ON f.ay_id  = ay.id
                LEFT JOIN folders fld  ON f.folder_id   = fld.id
                WHERE ((f.is_archived = 0 OR f.is_archived IS NULL) AND (f.status IS NULL OR LOWER(f.status) != 'archived'))
                ORDER BY {$orderBy}";
        $stmt = $conn->prepare($sql);
    }
    $stmt->execute();
    $files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Fetch folders
    if ($account_type === 2) {
        $fsql = "SELECT f.id, f.folder_name, f.created_at, f.program_id,
                    COALESCE(p.program_name, 'Unknown Program') AS program_name
                 FROM folders f
                 LEFT JOIN programs p ON f.program_id = p.id
                 WHERE ((f.user_type = 'faculty' AND f.user_id = ? AND f.program_id = ?)
                     OR  (f.user_type = 'admin'   AND f.program_id = ?))
                 ORDER BY f.created_at DESC LIMIT 10";
        $fstmt = $conn->prepare($fsql);
        $fstmt->bind_param("iii", $user_id, $user_program_id, $user_program_id);
    } else {
        $fsql = "SELECT f.id, f.folder_name, f.created_at, f.program_id,
                    p.program_name,
                    u.name AS creator_name
                 FROM folders f
                 JOIN programs p   ON f.program_id = p.id
                 LEFT JOIN users u ON f.user_id    = u.user_id
                 ORDER BY f.created_at DESC LIMIT 10";
        $fstmt = $conn->prepare($fsql);
    }
    $fstmt->execute();
    $folders = $fstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $fstmt->close();

    // Fetch programs list
    if ($account_type === 2) {
        $psql  = "SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name";
        $pstmt = $conn->prepare($psql);
        $pstmt->bind_param("i", $school_id);
    } else {
        $psql  = "SELECT id, program_name FROM programs ORDER BY program_name";
        $pstmt = $conn->prepare($psql);
    }
    $pstmt->execute();
    $programs_list = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pstmt->close();

    return [
        'user_name'       => $user_name,
        'user_role'       => $user_role,
        'user_department' => $user_department,
        'profile_picture' => $profile_picture,
        'account_type'    => $account_type,
        'is_admin'        => in_array($account_type, [1, 3], true),
        'files'           => $files,
        'folders'         => $folders,
        'programs_list'   => $programs_list,
        'sort'            => $sort,
        'selected_ay_id'  => $selected_ay_id,
    ];
}
