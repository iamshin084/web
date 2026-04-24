<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Page-load runtime for /files/browse (faculty + admin + dean).
 * Returns an array of view variables or a RedirectResponse.
 */
function learnova_file_browser_run(Request $request, mysqli $conn): array|RedirectResponse
{
    // Session is already started by Laravel middleware (EnsureLegacyDashboardSession).
    if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id']) && !isset($_SESSION['dean_id'])) {
        return redirect()->route('login');
    }

    $user_id = isset($_SESSION['admin_id'])
        ? (int) $_SESSION['admin_id']
        : (isset($_SESSION['dean_id']) ? (int) $_SESSION['dean_id'] : (int) $_SESSION['faculty_id']);

    // Resolve program_id and folder_id from query parameters.
    $folder_id_raw  = $request->query('folder_id');
    $program_id_raw = $request->query('program_id');

    if ($folder_id_raw !== null) {
        $folder_id = (int) $folder_id_raw;

        // Auto-detect program_id from folder when not explicitly provided.
        if ($program_id_raw === null) {
            $stmt = $conn->prepare("SELECT program_id FROM folders WHERE id = ?");
            $stmt->bind_param("i", $folder_id);
            $stmt->execute();
            $fd = $stmt->get_result()->fetch_assoc();
            if (!$fd) {
                return redirect()->route('dashboard');
            }
            $program_id = (int) $fd['program_id'];
        } else {
            $program_id = (int) $program_id_raw;
        }
    } elseif ($program_id_raw !== null) {
        $program_id = (int) $program_id_raw;
        $folder_id  = null;
    } else {
        return redirect()->route('dashboard');
    }

    // ── User info ─────────────────────────────────────────────────────────────
    $user_query = $conn->prepare(
        "SELECT user_id, name, account_type, school_id, program_id FROM users WHERE user_id = ?"
    );
    $user_query->bind_param("i", $user_id);
    $user_query->execute();
    $user_data = $user_query->get_result()->fetch_assoc();

    if (!$user_data) {
        return redirect()->route('login');
    }

    $user_name    = $user_data['name'];
    $account_type = isset($user_data['account_type']) ? (int) $user_data['account_type'] : 1;
    $is_admin     = ($account_type === 1);
    $is_dean      = ($account_type === 3);
    $is_faculty   = ($account_type === 2);

    $skip_school_check  = $is_admin;
    $faculty_school_id  = isset($user_data['school_id'])  ? (int) $user_data['school_id']  : null;
    $faculty_program_id = isset($user_data['program_id']) ? (int) $user_data['program_id'] : null;

    $user_role = $is_admin ? 'Administrator' : ($is_dean ? 'Dean' : 'Faculty');

    // ── Profile picture ───────────────────────────────────────────────────────
    $profile_picture = null;
    $pq = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
    $pq->bind_param("i", $user_id);
    $pq->execute();
    $pr = $pq->get_result();
    if ($pr->num_rows === 1) {
        $profile_picture = $pr->fetch_assoc()['profile_picture'];
    }
    $pq->close();

    // ── Validate program ──────────────────────────────────────────────────────
    if ($skip_school_check) {
        $program_query = $conn->prepare(
            "SELECT p.program_name, p.school_id, s.name AS school_name
             FROM programs p JOIN schools s ON p.school_id = s.id
             WHERE p.id = ?"
        );
        $program_query->bind_param("i", $program_id);
    } else {
        $program_query = $conn->prepare(
            "SELECT p.program_name, p.school_id, s.name AS school_name
             FROM programs p JOIN schools s ON p.school_id = s.id
             WHERE p.id = ? AND p.school_id = ?"
        );
        $program_query->bind_param("ii", $program_id, $faculty_school_id);
    }
    $program_query->execute();
    $program = $program_query->get_result()->fetch_assoc();

    if (!$program) {
        return redirect()->route('dashboard');
    }

    // ── Validate folder ───────────────────────────────────────────────────────
    $current_folder = null;
    if ($folder_id !== null) {
        $fq2 = $conn->prepare("SELECT id, folder_name FROM folders WHERE id = ? AND program_id = ?");
        $fq2->bind_param("ii", $folder_id, $program_id);
        $fq2->execute();
        $current_folder = $fq2->get_result()->fetch_assoc();
        if (!$current_folder) {
            return redirect()->route('files.browse', ['program_id' => $program_id]);
        }
    }

    // ── Permissions ───────────────────────────────────────────────────────────
    $can_create_folder_quick = $is_admin
        || ($is_dean && isset($faculty_school_id) && (int) $faculty_school_id === (int) $program['school_id'])
        || (isset($faculty_program_id) && (int) $faculty_program_id === (int) $program_id);
    $can_upload_quick    = $can_create_folder_quick;
    $can_modify_program  = $is_admin || $is_dean
        || (isset($faculty_program_id) && (int) $faculty_program_id === (int) $program_id);

    $selected_ay_id  = $request->query('ay_id') !== null ? (int) $request->query('ay_id') : null;

    // ── Sort / filter ─────────────────────────────────────────────────────────
    $sort            = (string) $request->query('sort', 'newest');
    $view_mode       = (string) $request->query('view', 'grid');
    $search          = trim((string) $request->query('search', ''));
    $uploader_search = trim((string) $request->query('uploader', ''));

    $order = match ($sort) {
        'oldest'    => 'f.uploaded_at ASC',
        'az'        => 'f.file_name ASC',
        'za'        => 'f.file_name DESC',
        'size_desc' => 'f.file_size DESC',
        'size_asc'  => 'f.file_size ASC',
        default     => 'f.uploaded_at DESC',
    };

    // ── Files query ───────────────────────────────────────────────────────────
    $search_condition = '';
    $search_params    = [];

    if (!empty($search)) {
        $search_condition  = ' AND f.file_name LIKE ?';
        $search_params[]   = '%' . $search . '%';
    }

    if ($folder_id !== null) {
        $search_condition .= ' AND f.folder_id = ?';
        $search_params[]   = $folder_id;
    } else {
        $search_condition .= ' AND f.folder_id IS NULL';
    }

    // List all files for this program/folder. Faculty used to be restricted to f.user_id = self,
    // which hid peers' uploads and admin uploads inside the same folder (DB folder_id was correct).

    $files_sql = "
        SELECT f.id, f.program_id, f.file_name, f.file_path, f.uploaded_at,
               f.user_id, f.user_type, f.document_type,
               u.name AS uploader_name, u.account_type AS uploader_account_type,
               CASE
                   WHEN f.file_name LIKE '%.pdf'  THEN 'pdf'
                   WHEN f.file_name LIKE '%.doc%' THEN 'word'
                   WHEN f.file_name LIKE '%.xls%' THEN 'excel'
                   WHEN f.file_name LIKE '%.ppt%' THEN 'powerpoint'
                   WHEN f.file_name LIKE '%.jpg'
                     OR f.file_name LIKE '%.jpeg'
                     OR f.file_name LIKE '%.png'
                     OR f.file_name LIKE '%.gif'  THEN 'image'
                   WHEN f.file_name LIKE '%.txt'  THEN 'text'
                   WHEN f.file_name LIKE '%.zip'
                     OR f.file_name LIKE '%.rar'  THEN 'archive'
                   ELSE 'file'
               END AS file_type
        FROM files f
        LEFT JOIN users u ON f.user_id = u.user_id
        WHERE f.program_id = ?
          AND (f.is_archived = 0 OR f.is_archived IS NULL)
          AND (f.document_type IS NULL OR f.document_type <> 'Form')
          {$search_condition}
        ORDER BY {$order}
    ";

    $args  = [$program_id];
    $types = 'i';

    foreach ($search_params as $param) {
        $args[]  = $param;
        $types  .= is_int($param) ? 'i' : 's';
    }

    $stmt = $conn->prepare($files_sql);
    $stmt->bind_param($types, ...$args);
    $stmt->execute();
    $files_result = $stmt->get_result();

    // File icon map
    $file_icon_map = [
        'pdf'        => 'bi-file-earmark-pdf-fill text-danger',
        'word'       => 'bi-file-earmark-word-fill text-primary',
        'excel'      => 'bi-file-earmark-excel-fill text-success',
        'powerpoint' => 'bi-file-earmark-ppt-fill text-warning',
        'image'      => 'bi-file-earmark-image-fill text-info',
        'text'       => 'bi-file-earmark-text-fill text-secondary',
        'archive'    => 'bi-file-earmark-zip-fill text-dark',
        'file'       => 'bi-file-earmark-fill text-muted',
    ];

    $files = [];
    while ($file = $files_result->fetch_assoc()) {
        $file['file_icon'] = $file_icon_map[$file['file_type']] ?? $file_icon_map['file'];

        if ($is_admin) {
            $file['can_archive'] = true;
        } else {
            $is_viewing_own   = isset($faculty_program_id) && (int) $faculty_program_id === (int) $program_id;
            $belongs_to_prog  = isset($file['program_id']) && (int) $file['program_id'] === (int) $faculty_program_id;
            $is_owner         = ((int) $file['user_id'] === $user_id);
            $file['can_archive'] = $is_viewing_own && ($is_owner || $belongs_to_prog);
        }

        $files[] = $file;
    }

    // ── Stats ─────────────────────────────────────────────────────────────────
    $sq = $conn->prepare("
        SELECT
            COUNT(*) AS total_files,
            COUNT(CASE WHEN f.uploaded_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) AS recent_files,
            COUNT(CASE WHEN f.user_id = ? THEN 1 END) AS my_files
        FROM files f
        WHERE f.program_id = ? AND (f.is_archived = 0 OR f.is_archived IS NULL)
    ");
    $sq->bind_param("ii", $user_id, $program_id);
    $sq->execute();
    $stats = $sq->get_result()->fetch_assoc();

    // ── Folders ───────────────────────────────────────────────────────────────
    $col_res        = $conn->query("SHOW COLUMNS FROM folders LIKE 'parent_id'");
    $has_parent_col = ($col_res && $col_res->num_rows > 0);

    $access_cond = ($is_admin || $is_dean)
        ? ''
        : "AND ((fld.user_type = 'faculty' AND fld.user_id = ?) OR (fld.user_type = 'admin'))";

    if ($has_parent_col) {
        $parent_cond = ($folder_id !== null) ? 'AND fld.parent_id = ?' : 'AND fld.parent_id IS NULL';
        $folders_sql = "
            SELECT fld.id, fld.folder_name, fld.created_at, fld.parent_id,
                   fld.user_id, fld.user_type, u.name AS uploader_name,
                   COUNT(f.id) AS file_count
            FROM folders fld
            LEFT JOIN files f  ON fld.id = f.folder_id AND (f.is_archived = 0 OR f.is_archived IS NULL)
            LEFT JOIN users u  ON fld.user_id = u.user_id
            WHERE fld.program_id = ?
              AND (fld.is_archived = 0 OR fld.is_archived IS NULL)
              {$parent_cond}
              {$access_cond}
        ";
        if (($is_admin || $is_dean) && !empty($uploader_search)) {
            $folders_sql .= " AND u.name LIKE ?";
        }
        $folders_sql .= "
            GROUP BY fld.id, fld.folder_name, fld.created_at, fld.parent_id, fld.user_id, fld.user_type, u.name
            ORDER BY fld.created_at DESC
        ";

        $folder_args  = [$program_id];
        $folder_types = 'i';
        if ($folder_id !== null) {
            $folder_args[]  = $folder_id;
            $folder_types  .= 'i';
        }
        if (!($is_admin || $is_dean)) {
            $folder_args[]  = $user_id;
            $folder_types  .= 'i';
        }
    } else {
        $folders_sql = "
            SELECT fld.id, fld.folder_name, fld.created_at,
                   fld.user_id, u.name AS uploader_name,
                   COUNT(f.id) AS file_count
            FROM folders fld
            LEFT JOIN files f ON fld.id = f.folder_id AND (f.is_archived = 0 OR f.is_archived IS NULL)
            LEFT JOIN users u ON fld.user_id = u.user_id
            WHERE fld.program_id = ?
              AND (fld.is_archived = 0 OR fld.is_archived IS NULL)
              {$access_cond}
        ";
        if (($is_admin || $is_dean) && !empty($uploader_search)) {
            $folders_sql .= " AND u.name LIKE ?";
        }
        $folders_sql .= "
            GROUP BY fld.id, fld.folder_name, fld.created_at, fld.user_id, u.name
            ORDER BY fld.created_at DESC
        ";

        $folder_args  = [$program_id];
        $folder_types = 'i';
        if (!($is_admin || $is_dean)) {
            $folder_args[]  = $user_id;
            $folder_types  .= 'i';
        }
    }

    if (($is_admin || $is_dean) && !empty($uploader_search)) {
        $folder_args[]  = '%' . $uploader_search . '%';
        $folder_types  .= 's';
    }

    // Determine school CSS class for folder cards
    $school_class_map = ['SACE' => 'sace', 'SABM' => 'sabm', 'SAHS' => 'sahs', 'SHS' => 'shs'];
    $school_class = 'default';
    foreach ($school_class_map as $key => $cls) {
        if (stripos($program['school_name'], $key) !== false) {
            $school_class = $cls;
            break;
        }
    }

    $folders       = [];
    $folders_query = $conn->prepare($folders_sql);
    if ($folders_query !== false) {
        if (!empty($folder_args)) {
            $folders_query->bind_param($folder_types, ...$folder_args);
        }
        $folders_query->execute();
        $folders_result = $folders_query->get_result();

        while ($folder = $folders_result->fetch_assoc()) {
            $folder['school_class'] = $school_class;

            if ($is_admin || $is_dean) {
                $folder['can_archive'] = true;
            } else {
                $is_viewing_own        = isset($faculty_program_id) && (int) $faculty_program_id === (int) $program_id;
                $is_owner              = isset($folder['user_id']) && (int) $folder['user_id'] === $user_id;
                $folder['can_archive'] = $is_viewing_own && $is_owner;
            }

            $folders[] = $folder;
        }
    }

    // ── Flash messages from URL params ────────────────────────────────────────
    $error_message   = $request->query('error')   ? urldecode((string) $request->query('error'))   : null;
    $success_message = $request->query('success') ? urldecode((string) $request->query('success')) : null;

    return [
        'user_name'               => $user_name,
        'user_role'               => $user_role,
        'user_id'                 => $user_id,
        'profile_picture'         => $profile_picture,
        'program'                 => $program,
        'program_id'              => $program_id,
        'folder_id'               => $folder_id,
        'current_folder'          => $current_folder,
        'files'                   => $files,
        'folders'                 => $folders,
        'stats'                   => $stats,
        'is_admin'                => $is_admin,
        'is_dean'                 => $is_dean,
        'is_faculty'              => $is_faculty,
        'can_create_folder_quick' => $can_create_folder_quick,
        'can_upload_quick'        => $can_upload_quick,
        'can_modify_program'      => $can_modify_program,
        'faculty_program_id'      => $faculty_program_id,
        'sort'                    => $sort,
        'view_mode'               => $view_mode,
        'search'                  => $search,
        'uploader_search'         => $uploader_search,
        'selected_ay_id'          => $selected_ay_id,
        'error_message'           => $error_message,
        'success_message'         => $success_message,
    ];
}
