<?php

use Illuminate\Http\Request;

/**
 * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
 */
function learnova_faculty_search_run(Request $request, \mysqli $conn): array|\Illuminate\Http\RedirectResponse
{
    // ── Auth ──────────────────────────────────────────────────────────────────
    if (!isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id'])) {
        return redirect()->route('login');
    }

    if (isset($_SESSION['faculty_id'])) {
        $user_id    = (int) $_SESSION['faculty_id'];
        $account_type = 2;
        $user_role  = 'Faculty';
        $is_faculty = true;
        $is_admin   = false;
        $uq = $conn->prepare(
            "SELECT u.name, u.department, u.profile_picture, p.program_name, u.school_id, u.program_id
             FROM users u LEFT JOIN programs p ON u.program_id = p.id
             WHERE u.user_id = ? AND u.account_type = 2"
        );
        $uq->bind_param('i', $user_id);
    } else {
        $user_id    = (int) $_SESSION['admin_id'];
        $is_faculty = false;
        $is_admin   = true;
        $uq = $conn->prepare("SELECT name, department, profile_picture, account_type, school_id FROM users WHERE user_id = ? AND account_type IN (1,3)");
        $uq->bind_param('i', $user_id);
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
    $faculty_program_id = 0;
    $dean_school_id     = 0;

    if ($is_faculty) {
        $user_department    = !empty($ud['department'])    ? $ud['department']
                            : (!empty($ud['program_name']) ? $ud['program_name'] : '');
        $school_id          = (int) ($ud['school_id']  ?? 0);
        $faculty_program_id = (int) ($ud['program_id'] ?? 0);
    } else {
        $account_type = (int) ($ud['account_type'] ?? 1);
        $user_role    = $account_type === 3 ? 'Dean' : 'Administrator';
        $school_id    = (int) ($ud['school_id'] ?? 0);
        $dean_school_id = $school_id;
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
            if ((int) $prog_id !== $faculty_program_id) {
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
        return redirect()->route('faculty.search', $request->query());
    }

    // ── Search ────────────────────────────────────────────────────────────────
    $search_term = trim((string) $request->query('q', ''));
    $results     = [];
    $result_count = 0;

    if ($search_term !== '') {
        $like = '%' . $search_term . '%';
        if ($is_faculty) {
            $stmt = $conn->prepare(
                "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name
                 FROM files f
                 LEFT JOIN programs p ON f.program_id = p.id
                 LEFT JOIN users u ON f.user_id = u.user_id
                 WHERE (f.file_name LIKE ? OR p.program_name LIKE ?)
                   AND (f.is_archived = 0 OR f.is_archived IS NULL)
                   AND (f.status IS NULL OR LOWER(f.status) != 'archived')
                   AND f.program_id = ?
                 ORDER BY f.uploaded_at DESC"
            );
            $stmt->bind_param('ssi', $like, $like, $faculty_program_id);
        } elseif ($account_type === 3) {
            $stmt = $conn->prepare(
                "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name
                 FROM files f
                 LEFT JOIN programs p ON f.program_id = p.id
                 LEFT JOIN users u ON f.user_id = u.user_id
                 WHERE (f.file_name LIKE ? OR p.program_name LIKE ?)
                   AND (f.is_archived = 0 OR f.is_archived IS NULL)
                   AND (f.status IS NULL OR LOWER(f.status) != 'archived')
                   AND p.school_id = ?
                 ORDER BY f.uploaded_at DESC"
            );
            $stmt->bind_param('ssi', $like, $like, $dean_school_id);
        } else {
            $stmt = $conn->prepare(
                "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name, u.name as uploader_name
                 FROM files f
                 LEFT JOIN programs p ON f.program_id = p.id
                 LEFT JOIN users u ON f.user_id = u.user_id
                 WHERE (f.file_name LIKE ? OR p.program_name LIKE ?)
                   AND (f.is_archived = 0 OR f.is_archived IS NULL)
                   AND (f.status IS NULL OR LOWER(f.status) != 'archived')
                 ORDER BY f.uploaded_at DESC"
            );
            $stmt->bind_param('ss', $like, $like);
        }
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $result_count = count($results);
        $stmt->close();
    }

    $suggestions = ['syllabus', 'module', 'exam', 'research', 'project', 'lesson plan'];

    return compact(
        'user_name', 'profile_picture', 'account_type', 'user_role', 'user_department',
        'is_faculty', 'is_admin', 'programs_list',
        'search_term', 'results', 'result_count', 'suggestions'
    );
}
