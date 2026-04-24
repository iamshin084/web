<?php

use Illuminate\Http\Request;

/**
 * @return array<string, mixed>|\Illuminate\Http\RedirectResponse
 */
function learnova_faculty_upload_run(Request $request, \mysqli $conn): array|\Illuminate\Http\RedirectResponse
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
            "SELECT u.name, u.department, u.profile_picture, p.program_name, s.name as school_name, u.school_id, u.program_id
             FROM users u
             LEFT JOIN programs p ON u.program_id = p.id
             LEFT JOIN schools s ON u.school_id = s.id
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

    $user_name        = $ud['name'];
    $profile_picture  = $ud['profile_picture'] ?? null;
    $user_department  = '';
    $school_name      = $ud['school_name'] ?? '';
    $faculty_school_id  = 0;
    $faculty_program_id = 0;
    $dean_school_id     = 0;

    if ($is_faculty) {
        $user_department    = !empty($ud['department'])    ? $ud['department']
                            : (!empty($ud['program_name']) ? $ud['program_name'] : '');
        $faculty_school_id  = (int) ($ud['school_id']  ?? 0);
        $faculty_program_id = (int) ($ud['program_id'] ?? 0);
    } else {
        $account_type = (int) ($ud['account_type'] ?? 1);
        $user_role    = $account_type === 3 ? 'Dean' : 'Administrator';
        $dean_school_id = (int) ($ud['school_id'] ?? 0);
        if (!isset($_SESSION['school_id'])) $_SESSION['school_id'] = $dean_school_id;
    }

    // ── Programs list (for Create Folder modal) ───────────────────────────────
    $programs_list = [];
    if ($is_faculty && $faculty_school_id > 0) {
        $ps = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name");
        $ps->bind_param('i', $faculty_school_id);
        $ps->execute();
        $programs_list = $ps->get_result()->fetch_all(MYSQLI_ASSOC);
        $ps->close();
    }

    // ── Handle folder creation ────────────────────────────────────────────────
    if ($request->isMethod('post') && $request->has('create_folder') && $is_faculty) {
        $prog_id     = (int) $request->input('program_id', 0);
        $folder_name = trim((string) $request->input('folder_name', ''));
        if ($prog_id && $folder_name !== '') {
            if ($prog_id !== $faculty_program_id) {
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
        return redirect()->route('faculty.upload', $request->query());
    }

    // ── Handle file upload ────────────────────────────────────────────────────
    $upload_message = null;
    if ($request->isMethod('post') && !$request->has('create_folder') && $request->hasFile('file')) {
        $program_id    = $request->filled('program_id') ? (int) $request->input('program_id') : null;
        $document_type = $request->input('document_type');
        $folder_id     = $request->filled('folder_id') ? (int) $request->input('folder_id') : null;
        $uploadedFile  = $request->file('file');

        $upload_dir = public_path('uploads/');
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $file_name = $uploadedFile->getClientOriginalName();
        $file_path = 'uploads/' . $file_name;

        if ($uploadedFile->move($upload_dir, $file_name)) {
            $uploader_id = $is_faculty ? $user_id : $user_id;
            $user_type   = $is_faculty ? 'faculty' : 'admin';

            // Determine academic year
            $ay_id = null;
            if ($is_faculty && $faculty_school_id) {
                $caq = $conn->prepare("SELECT id FROM academic_years WHERE school_id = ? AND status = 'Active' ORDER BY id DESC LIMIT 1");
                $caq->bind_param('i', $faculty_school_id);
                $caq->execute();
                $car = $caq->get_result()->fetch_assoc();
                $caq->close();
                if ($car) $ay_id = (int) $car['id'];
            }

            // Ensure document_type column exists
            $col_check = $conn->query("SHOW COLUMNS FROM files LIKE 'document_type'");
            if ($col_check->num_rows === 0) {
                $conn->query("ALTER TABLE files ADD COLUMN document_type VARCHAR(100) DEFAULT NULL AFTER file_name");
            }

            $ins = $conn->prepare("INSERT INTO files (program_id, ay_id, user_id, user_type, file_name, document_type, file_path, folder_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->bind_param('iiissssi', $program_id, $ay_id, $uploader_id, $user_type, $file_name, $document_type, $file_path, $folder_id);
            if ($ins->execute()) {
                session()->flash('success_message', 'File uploaded successfully!');
            } else {
                session()->flash('error_message', 'Database Error: ' . $ins->error);
            }
            $ins->close();
        } else {
            session()->flash('error_message', 'Failed to upload file.');
        }
        return redirect()->route('faculty.upload');
    }

    // ── Faculty: get assigned program info ───────────────────────────────────
    $faculty_program    = null;
    $faculty_program_folders = [];
    $recent_files       = [];
    $all_programs_admin = [];
    $all_schools_admin  = [];

    if ($is_faculty) {
        if ($faculty_program_id) {
            $fp = $conn->prepare("SELECT id, program_name FROM programs WHERE id = ? LIMIT 1");
            $fp->bind_param('i', $faculty_program_id);
            $fp->execute();
            $faculty_program = $fp->get_result()->fetch_assoc();
            $fp->close();
        }

        // Faculty's program folder cards
        if ($faculty_program_id || $faculty_school_id) {
            if ($faculty_program_id) {
                $pr = $conn->prepare("SELECT id, program_name FROM programs WHERE id = ? ORDER BY program_name");
                $pr->bind_param('i', $faculty_program_id);
            } else {
                $pr = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name");
                $pr->bind_param('i', $faculty_school_id);
            }
            $pr->execute();
            $pres = $pr->get_result()->fetch_all(MYSQLI_ASSOC);
            $pr->close();

            foreach ($pres as $prog) {
                $fcq = $conn->prepare("SELECT COUNT(*) as cnt FROM files WHERE program_id = ? AND (is_archived = 0 OR is_archived IS NULL) AND (status IS NULL OR LOWER(status) != 'archived')");
                $fcq->bind_param('i', $prog['id']);
                $fcq->execute();
                $fc = (int) $fcq->get_result()->fetch_assoc()['cnt'];
                $fcq->close();
                $faculty_program_folders[] = array_merge($prog, ['file_count' => $fc]);
            }
        }

        // Recent files
        if ($faculty_school_id) {
            $rfq = $conn->prepare(
                "SELECT f.id, f.file_name, f.file_path, f.uploaded_at, p.program_name,
                        CASE
                          WHEN f.file_name LIKE '%.pdf'  THEN 'pdf'
                          WHEN f.file_name LIKE '%.doc%' THEN 'word'
                          WHEN f.file_name LIKE '%.xls%' THEN 'excel'
                          WHEN f.file_name LIKE '%.ppt%' THEN 'powerpoint'
                          WHEN f.file_name LIKE '%.jpg' OR f.file_name LIKE '%.jpeg' OR f.file_name LIKE '%.png' THEN 'image'
                          ELSE 'file'
                        END as file_type
                 FROM files f
                 LEFT JOIN programs p ON f.program_id = p.id
                 WHERE f.user_type = 'faculty' AND f.user_id = ? AND p.school_id = ?
                   AND (f.status IS NULL OR f.status != 'Archived')
                 ORDER BY f.uploaded_at DESC LIMIT 12"
            );
            $rfq->bind_param('ii', $user_id, $faculty_school_id);
            $rfq->execute();
            $recent_files = $rfq->get_result()->fetch_all(MYSQLI_ASSOC);
            $rfq->close();
        }
    } else {
        // Admin: get all schools and programs
        $sr = $conn->query("SELECT id, name FROM schools ORDER BY name");
        $all_schools_admin = $sr ? $sr->fetch_all(MYSQLI_ASSOC) : [];

        $pr = $conn->query("SELECT id, school_id, program_name FROM programs ORDER BY program_name");
        $all_programs_admin = $pr ? $pr->fetch_all(MYSQLI_ASSOC) : [];

        // Dean's school name
        if ($account_type === 3 && $dean_school_id) {
            $sn = $conn->prepare("SELECT name FROM schools WHERE id = ? LIMIT 1");
            $sn->bind_param('i', $dean_school_id);
            $sn->execute();
            $snr = $sn->get_result()->fetch_assoc();
            $sn->close();
            $school_name = $snr['name'] ?? '';
            if ($account_type === 3) {
                $dp = $conn->prepare("SELECT id, program_name FROM programs WHERE school_id = ? ORDER BY program_name");
                $dp->bind_param('i', $dean_school_id);
                $dp->execute();
                $all_programs_admin = $dp->get_result()->fetch_all(MYSQLI_ASSOC);
                $dp->close();
            }
        }
    }

    $selected_program_id = $request->filled('program_id') ? (int) $request->query('program_id') : null;
    $valid_program       = null;
    if ($selected_program_id && $is_faculty) {
        $vp = $conn->prepare("SELECT id, program_name FROM programs WHERE id = ? AND school_id = ?");
        $vp->bind_param('ii', $selected_program_id, $faculty_school_id);
        $vp->execute();
        $valid_program = $vp->get_result()->fetch_assoc();
        $vp->close();
        if (!$valid_program) $selected_program_id = null;
    }

    return compact(
        'user_name', 'profile_picture', 'account_type', 'user_role', 'user_department',
        'is_faculty', 'is_admin',
        'faculty_program', 'faculty_program_id', 'faculty_school_id', 'faculty_program_folders',
        'recent_files', 'programs_list', 'all_programs_admin', 'all_schools_admin',
        'school_name', 'dean_school_id', 'upload_message',
        'selected_program_id', 'valid_program'
    );
}
