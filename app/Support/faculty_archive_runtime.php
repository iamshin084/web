<?php

use Illuminate\Http\Request;

/**
 * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
 */
function learnova_faculty_archive_run(Request $request, \mysqli $conn): array|\Illuminate\Http\RedirectResponse
{
    // ── Auth ──────────────────────────────────────────────────────────────────
    if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id'])) {
        return redirect()->route('login');
    }

    if (isset($_SESSION['faculty_id'])) {
        $user_id      = (int) $_SESSION['faculty_id'];
        $account_type = 2;
        $user_role    = 'Faculty';
        $is_faculty   = true;
        $is_admin     = false;
        $uq = $conn->prepare(
            "SELECT u.name, u.department, u.profile_picture, p.program_name, u.school_id, u.program_id
             FROM users u LEFT JOIN programs p ON u.program_id = p.id
             WHERE u.user_id = ? AND u.account_type = 2"
        );
        $uq->bind_param('i', $user_id);
    } else {
        $user_id  = (int) $_SESSION['admin_id'];
        $uq = $conn->prepare("SELECT name, department, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
        $uq->bind_param('i', $user_id);
        $is_faculty = false;
        $is_admin   = true;
    }

    $uq->execute();
    $ud = $uq->get_result()->fetch_assoc();
    $uq->close();

    if (!$ud) {
        return redirect()->route('login');
    }

    $user_name       = $ud['name'];
    $profile_picture = $ud['profile_picture'] ?? null;
    $user_department = '';
    $school_id       = 0;
    $user_program_id = 0;

    if ($is_faculty) {
        $user_department = !empty($ud['department'])    ? $ud['department']
                         : (!empty($ud['program_name']) ? $ud['program_name'] : '');
        $school_id       = (int) ($ud['school_id']  ?? 0);
        $user_program_id = (int) ($ud['program_id'] ?? 0);
    } else {
        $account_type = (int) ($ud['account_type'] ?? 1);
        $user_role    = $account_type === 3 ? 'Dean' : 'Administrator';
        $school_id    = (int) ($ud['school_id'] ?? 0);
        if (!isset($_SESSION['school_id'])) $_SESSION['school_id'] = $school_id;
    }

    // ── Programs list (for Create Folder modal) ───────────────────────────────
    $programs_list = [];
    if ($is_faculty && $school_id > 0) {
        $ps = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name");
        $ps->bind_param('i', $school_id);
        $ps->execute();
        $programs_list = $ps->get_result()->fetch_all(MYSQLI_ASSOC);
        $ps->close();
    }

    // ── Handle folder creation ────────────────────────────────────────────────
    if ($request->isMethod('post') && $request->has('create_folder') && $is_faculty) {
        $prog_id     = (int) $request->input('program_id', 0);
        $folder_name = trim((string) $request->input('folder_name', ''));
        if ($prog_id && $folder_name !== '') {
            if ($prog_id !== $user_program_id) {
                session()->flash('error_message', 'You cannot create folders outside your assigned program.');
            } else {
                $ins = $conn->prepare("INSERT INTO folders (program_id, user_type, user_id, folder_name) VALUES (?, 'faculty', ?, ?)");
                $ins->bind_param('iis', $prog_id, $user_id, $folder_name);
                if ($ins->execute()) {
                    session()->flash('success_message', "Folder '{$folder_name}' created successfully!");
                } else {
                    session()->flash('error_message', 'Error creating folder: ' . $conn->error);
                }
                $ins->close();
            }
        } else {
            session()->flash('error_message', 'Please provide both program and folder name.');
        }
        return redirect()->route('faculty.archive', $request->query());
    }

    // ── Action handlers (archive / retrieve) ─────────────────────────────────
    $perm = $is_faculty ? " AND user_id = {$user_id}" : '';

    if ($request->has('id') && $request->has('action')) {
        $file_id = (int) $request->query('id');
        $action  = (string) $request->query('action');
        $type    = (string) ($request->query('type', 'files'));
        $status  = (string) ($request->query('status', 'archived'));

        if ($action === 'archive') {
            $s = $conn->prepare("UPDATE files SET status = 'Archived' WHERE id = ?" . ($is_faculty ? " AND user_id = ?" : ''));
            $is_faculty ? $s->bind_param('ii', $file_id, $user_id) : $s->bind_param('i', $file_id);
            $s->execute();
            session()->flash($s->affected_rows > 0 ? 'success_message' : 'error_message',
                $s->affected_rows > 0 ? 'File archived successfully.' : 'File not found or permission denied.');
            $s->close();
        } elseif ($action === 'retrieve') {
            $s = $conn->prepare("UPDATE files SET status = 'Retrieved', is_archived = 0 WHERE id = ?" . ($is_faculty ? " AND user_id = ?" : ''));
            $is_faculty ? $s->bind_param('ii', $file_id, $user_id) : $s->bind_param('i', $file_id);
            $s->execute();
            session()->flash($s->affected_rows > 0 ? 'success_message' : 'error_message',
                $s->affected_rows > 0 ? 'File retrieved successfully.' : 'File not found or permission denied.');
            $s->close();
        }
        return redirect()->route('faculty.archive', ['type' => $type, 'status' => $status]);
    }

    if ($request->has('folder_id') && $request->has('action')) {
        $folder_id = (int) $request->query('folder_id');
        $action    = (string) $request->query('action');

        if ($action === 'archive') {
            $s = $conn->prepare("UPDATE folders SET is_archived = 1, status = 'Archived' WHERE id = ?" . ($is_faculty ? " AND user_id = ?" : ''));
            $is_faculty ? $s->bind_param('ii', $folder_id, $user_id) : $s->bind_param('i', $folder_id);
            if ($s->execute() && $s->affected_rows > 0) {
                $fu = $conn->prepare("UPDATE files SET is_archived = 1, status = 'Archived' WHERE folder_id = ?");
                $fu->bind_param('i', $folder_id); $fu->execute(); $fu->close();
                session()->flash('success_message', 'Folder archived successfully.');
            } else {
                session()->flash('error_message', 'Folder not found or permission denied.');
            }
            $s->close();
        } elseif ($action === 'retrieve') {
            $s = $conn->prepare("UPDATE folders SET is_archived = 0, status = NULL WHERE id = ?" . ($is_faculty ? " AND user_id = ?" : ''));
            $is_faculty ? $s->bind_param('ii', $folder_id, $user_id) : $s->bind_param('i', $folder_id);
            if ($s->execute() && $s->affected_rows > 0) {
                $fu = $conn->prepare("UPDATE files SET is_archived = 0, status = NULL WHERE folder_id = ?");
                $fu->bind_param('i', $folder_id); $fu->execute(); $fu->close();
                session()->flash('success_message', 'Folder restored successfully.');
            } else {
                session()->flash('error_message', 'Folder not found or permission denied.');
            }
            $s->close();
        }
        $pq = $conn->prepare("SELECT program_id FROM folders WHERE id = ? LIMIT 1");
        $pq->bind_param('i', $folder_id); $pq->execute();
        $pr = $pq->get_result()->fetch_assoc(); $pq->close();
        return redirect()->route('faculty.archive', ['type' => 'folders', 'status' => 'archived']);
    }

    // ── Academic year actions (admin only) ───────────────────────────────────
    if ($request->has('ay_id') && $request->has('action') && $is_admin) {
        $ay_id  = (int) $request->query('ay_id');
        $action = (string) $request->query('action');
        if ($action === 'archive_ay') {
            $s = $conn->prepare("UPDATE academic_years SET status = 'Archived' WHERE id = ?");
            $s->bind_param('i', $ay_id); $s->execute();
            session()->flash($s->affected_rows > 0 ? 'success_message' : 'error_message',
                $s->affected_rows > 0 ? 'Academic year archived.' : 'Error archiving academic year.');
            $s->close();
        } elseif ($action === 'retrieve_ay') {
            $s = $conn->prepare("UPDATE academic_years SET status = 'Active' WHERE id = ?");
            $s->bind_param('i', $ay_id); $s->execute();
            session()->flash($s->affected_rows > 0 ? 'success_message' : 'error_message',
                $s->affected_rows > 0 ? 'Academic year retrieved.' : 'Error retrieving academic year.');
            $s->close();
        }
        return redirect()->route('faculty.archive', ['type' => 'academic_years', 'status' => $request->query('status', 'archived')]);
    }

    // ── Display configuration ─────────────────────────────────────────────────
    $display_type  = (string) $request->query('type', 'files');
    $status_filter = (string) $request->query('status', 'archived');
    $sort          = (string) $request->query('sort', 'date_desc');

    $orderBy = match ($sort) {
        'date_asc'  => 'f.uploaded_at ASC',
        'name_asc'  => 'f.file_name ASC',
        'name_desc' => 'f.file_name DESC',
        default     => 'f.uploaded_at DESC',
    };

    $status_condition = match ($status_filter) {
        'archived'  => "AND LOWER(f.status) = 'archived'",
        'retrieved' => "AND LOWER(f.status) = 'retrieved'",
        default     => "AND LOWER(f.status) IN ('archived','retrieved')",
    };
    $folder_status_where = match ($status_filter) {
        'archived'  => "AND (f.is_archived = 1 OR LOWER(f.status) = 'archived')",
        'retrieved' => "AND (f.is_archived = 0 AND LOWER(f.status) = 'retrieved')",
        default     => '',
    };

    // ── Fetch files ───────────────────────────────────────────────────────────
    $files = [];
    if ($display_type === 'files') {
        if ($is_faculty) {
            $stmt = $conn->prepare("SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.status, p.program_name FROM files f JOIN programs p ON f.program_id = p.id WHERE f.user_id = ? {$status_condition} ORDER BY {$orderBy}");
            $stmt->bind_param('i', $user_id);
        } else {
            $stmt = $conn->prepare("SELECT f.id, f.file_name, f.file_path, f.uploaded_at, f.status, p.program_name, COALESCE(u.name,'Unknown User') as faculty_name FROM files f JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE 1=1 {$status_condition} ORDER BY {$orderBy}");
        }
        $stmt->execute();
        $files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // ── Fetch folders ─────────────────────────────────────────────────────────
    $folders = [];
    if ($is_faculty) {
        $fs = $conn->prepare("SELECT f.id, f.folder_name, f.program_id, p.program_name, COALESCE(u.name,'Unknown') as owner_name, f.created_at, f.status, f.is_archived FROM folders f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE f.user_id = ? {$folder_status_where} ORDER BY f.created_at DESC");
        $fs->bind_param('i', $user_id);
    } else {
        $fs = $conn->prepare("SELECT f.id, f.folder_name, f.program_id, p.program_name, COALESCE(u.name,'Unknown') as owner_name, f.created_at, f.status, f.is_archived FROM folders f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN users u ON f.user_id = u.user_id WHERE 1=1 {$folder_status_where} ORDER BY f.created_at DESC");
    }
    $fs->execute();
    $folders = $fs->get_result()->fetch_all(MYSQLI_ASSOC);
    $fs->close();

    // ── Fetch forms (admin only) ──────────────────────────────────────────────
    $forms = [];
    if ($display_type === 'forms' && $is_admin) {
        $fsc = match ($status_filter) {
            'archived'  => "AND f.status = 'Archived'",
            'retrieved' => "AND f.status = 'Retrieved'",
            default     => "AND f.status IN ('Archived','Retrieved')",
        };
        $res = $conn->query("SELECT f.*, p.program_name, s.name as school_name, u.name as uploader_name, ay.academic_year, COALESCE(f.form_name, f.file_name) as display_name FROM files f LEFT JOIN programs p ON f.program_id = p.id LEFT JOIN schools s ON p.school_id = s.id LEFT JOIN users u ON f.user_id = u.user_id AND f.user_type = u.account_type LEFT JOIN academic_years ay ON f.ay_id = ay.id WHERE f.document_type = 'Form' {$fsc} ORDER BY f.uploaded_at DESC");
        $forms = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ── Fetch academic years (admin only) ─────────────────────────────────────
    $academic_years = [];
    if ($display_type === 'academic_years' && $is_admin) {
        $ayc = match ($status_filter) {
            'archived'  => "WHERE ay.status = 'Archived'",
            'retrieved' => "WHERE ay.status = 'Retrieved'",
            default     => 'WHERE 1=1',
        };
        $res = $conn->query("SELECT ay.id, ay.academic_year, ay.semester, ay.status, ay.created_at, s.name as school_name FROM academic_years ay JOIN schools s ON ay.school_id = s.id {$ayc} ORDER BY ay.created_at DESC");
        $academic_years = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    $page_title_map = [
        'files'          => ['archived' => 'Archived Files',          'retrieved' => 'Retrieved Files',          'all' => 'All Archived Files'],
        'folders'        => ['archived' => 'Archived Folders',        'retrieved' => 'Retrieved Folders',        'all' => 'All Archived Folders'],
        'forms'          => ['archived' => 'Archived Forms',          'retrieved' => 'Retrieved Forms',          'all' => 'All Archived Forms'],
        'academic_years' => ['archived' => 'Archived Academic Years', 'retrieved' => 'Retrieved Academic Years', 'all' => 'All Academic Years Archive'],
    ];
    $page_title = $page_title_map[$display_type][$status_filter]
               ?? ($page_title_map[$display_type]['all'] ?? 'Archive');

    return compact(
        'user_name', 'profile_picture', 'account_type', 'user_role', 'user_department',
        'is_faculty', 'is_admin', 'programs_list',
        'display_type', 'status_filter', 'sort', 'page_title',
        'files', 'folders', 'forms', 'academic_years'
    );
}
