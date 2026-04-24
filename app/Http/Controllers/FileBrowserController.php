<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileBrowserController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/file_browser_runtime.php');
        $result = learnova_file_browser_run($request, $conn);
        $conn->close();
        if ($result instanceof RedirectResponse) return $result;
        return view('file-browser.browse', $result);
    }

    public function download(Request $request): BinaryFileResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        $file_id = (int) $request->query('id', 0);

        if (!$file_id) {
            $conn->close();
            abort(400, 'No file specified.');
        }

        $stmt = $conn->prepare("SELECT file_name, file_path, program_id FROM files WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $file = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$file) {
            $conn->close();
            abort(404, 'File not found.');
        }

        // Enforce faculty can only download from their program
        if (isset($_SESSION['faculty_id']) && !isset($_SESSION['admin_id'])) {
            $faculty_id = (int) $_SESSION['faculty_id'];
            $fq = $conn->prepare("SELECT program_id FROM users WHERE user_id = ? AND account_type = 2 LIMIT 1");
            $fq->bind_param("i", $faculty_id);
            $fq->execute();
            $fres = $fq->get_result();
            $fprog = ($fres && $fres->num_rows) ? (int) $fres->fetch_assoc()['program_id'] : 0;
            $fq->close();

            if ((int) $file['program_id'] !== $fprog) {
                $conn->close();
                abort(403, 'You do not have permission to download this file.');
            }
        }

        $conn->close();

        $full_path = public_path('legacy/' . $file['file_path']);
        if (!file_exists($full_path)) {
            abort(404, 'File missing on server.');
        }

        return response()->download($full_path, $file['file_name']);
    }

    public function delete(Request $request): RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $file_id   = $request->input('file_id')   ? (int) $request->input('file_id')   : null;
        $folder_id = $request->input('folder_id') ? (int) $request->input('folder_id') : null;
        $program_id = $request->input('program_id') ? (int) $request->input('program_id') : null;
        $redirect_back = $request->input('redirect');

        $is_admin = isset($_SESSION['admin_id']);
        $is_dean  = isset($_SESSION['dean_id']) && !$is_admin;
        $user_id  = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id']
                  : (isset($_SESSION['dean_id']) ? (int) $_SESSION['dean_id'] : (int) $_SESSION['faculty_id']);

        if (!$file_id && !$folder_id) {
            $conn->close();
            return redirect()->back()->with('error', 'No file or folder specified.');
        }

        if ($file_id) {
            $stmt = $conn->prepare("SELECT id, program_id, user_id, file_name, file_path FROM files WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $file = $stmt->get_result()->fetch_assoc();

            if (!$file) {
                $conn->close();
                return redirect()->back()->with('error', 'File not found.');
            }

            if (!$is_admin && !$is_dean) {
                $fq = $conn->prepare("SELECT program_id FROM users WHERE user_id = ? AND account_type = 2");
                $fq->bind_param("i", $user_id);
                $fq->execute();
                $fac_row = $fq->get_result()->fetch_assoc();
                $faculty_program = $fac_row ? (int) $fac_row['program_id'] : 0;

                if ((int) $file['program_id'] !== $faculty_program) {
                    $conn->close();
                    $base_url = route('files.browse', ['program_id' => $file['program_id']]);
                    return redirect()->away($base_url . '&error=' . urlencode('You do not have permission to delete this file.'));
                }
            }

            $del_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
            $del_stmt->bind_param("i", $file_id);
            $del_stmt->execute();

            $file_full_path = public_path('legacy/' . $file['file_path']);
            if (file_exists($file_full_path)) {
                unlink($file_full_path);
            }

            $program_id = $program_id ?? (int) $file['program_id'];
        }

        if ($folder_id) {
            $stmt = $conn->prepare("SELECT id, program_id, folder_name FROM folders WHERE id = ?");
            $stmt->bind_param("i", $folder_id);
            $stmt->execute();
            $folder = $stmt->get_result()->fetch_assoc();

            if (!$folder) {
                $conn->close();
                return redirect()->back()->with('error', 'Folder not found.');
            }

            if (!$is_admin && !$is_dean) {
                $fq = $conn->prepare("SELECT program_id FROM users WHERE user_id = ? AND account_type = 2");
                $fq->bind_param("i", $user_id);
                $fq->execute();
                $fac_row = $fq->get_result()->fetch_assoc();
                $faculty_program = $fac_row ? (int) $fac_row['program_id'] : 0;

                if ((int) $folder['program_id'] !== $faculty_program) {
                    $conn->close();
                    $base_url = route('files.browse', ['program_id' => $folder['program_id']]);
                    return redirect()->away($base_url . '&error=' . urlencode('You do not have permission to delete this folder.'));
                }
            }

            // Delete physical files inside folder
            $files_stmt = $conn->prepare("SELECT id, file_path FROM files WHERE folder_id = ?");
            $files_stmt->bind_param("i", $folder_id);
            $files_stmt->execute();
            $files_result = $files_stmt->get_result();
            while ($f = $files_result->fetch_assoc()) {
                $path = public_path('legacy/' . $f['file_path']);
                if (file_exists($path)) {
                    unlink($path);
                }
            }

            $del_files = $conn->prepare("DELETE FROM files WHERE folder_id = ?");
            $del_files->bind_param("i", $folder_id);
            $del_files->execute();

            $del_folder = $conn->prepare("DELETE FROM folders WHERE id = ?");
            $del_folder->bind_param("i", $folder_id);
            $del_folder->execute();

            $program_id = $program_id ?? (int) $folder['program_id'];
        }

        $conn->close();

        if ($redirect_back) {
            return redirect()->away($redirect_back);
        }

        return redirect()->route('files.browse', ['program_id' => $program_id]);
    }

    public function archive(Request $request): JsonResponse
    {
        try {
        [$conn] = LegacyDashboardBootstrap::boot();

        $file_id   = $request->input('file_id')   ? (int) $request->input('file_id')   : null;
        $folder_id = $request->input('folder_id') ? (int) $request->input('folder_id') : null;

        $is_admin   = isset($_SESSION['admin_id']);
        $is_dean    = isset($_SESSION['dean_id']) && !$is_admin;
        $faculty_id = isset($_SESSION['faculty_id']) ? (int) $_SESSION['faculty_id'] : null;

        if (!$file_id && !$folder_id) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'No file or folder specified.']);
        }

        if ($file_id) {
            $stmt = $conn->prepare("SELECT id, program_id, user_id FROM files WHERE id = ? AND is_archived = 0");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $file = $stmt->get_result()->fetch_assoc();

            if (!$file) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'File not found or already archived.']);
            }

            if (!$is_admin && !$is_dean && $faculty_id) {
                $fq = $conn->prepare("SELECT program_id FROM users WHERE user_id = ? AND account_type = 2");
                $fq->bind_param("i", $faculty_id);
                $fq->execute();
                $fac_row = $fq->get_result()->fetch_assoc();
                $faculty_program = $fac_row ? (int) $fac_row['program_id'] : 0;

                if (!$faculty_program || (int) $file['program_id'] !== $faculty_program) {
                    $conn->close();
                    return response()->json(['success' => false, 'message' => 'You do not have permission to archive this file.']);
                }
            }

            $archive_stmt = $conn->prepare("UPDATE files SET is_archived = 1, status = 'Archived' WHERE id = ?");
            $archive_stmt->bind_param("i", $file_id);
            $archive_stmt->execute();
        }

        if ($folder_id) {
            $stmt = $conn->prepare("SELECT id, program_id FROM folders WHERE id = ? AND is_archived = 0");
            $stmt->bind_param("i", $folder_id);
            $stmt->execute();
            $folder = $stmt->get_result()->fetch_assoc();

            if (!$folder) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'Folder not found or already archived.']);
            }

            if (!$is_admin && !$is_dean && $faculty_id) {
                $fq = $conn->prepare("SELECT program_id FROM users WHERE user_id = ? AND account_type = 2");
                $fq->bind_param("i", $faculty_id);
                $fq->execute();
                $fac_row = $fq->get_result()->fetch_assoc();
                $faculty_program = $fac_row ? (int) $fac_row['program_id'] : 0;

                if (!$faculty_program || (int) $folder['program_id'] !== $faculty_program) {
                    $conn->close();
                    return response()->json(['success' => false, 'message' => 'You do not have permission to archive this folder.']);
                }
            }

            $af = $conn->prepare("UPDATE files SET is_archived = 1, status = 'Archived' WHERE folder_id = ? AND is_archived = 0");
            $af->bind_param("i", $folder_id);
            $af->execute();

            $afl = $conn->prepare("UPDATE folders SET is_archived = 1, status = 'Archived' WHERE id = ?");
            $afl->bind_param("i", $folder_id);
            $afl->execute();
        }

        $conn->close();
        return response()->json(['success' => true, 'message' => 'Archived successfully.']);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Archive error: ' . $e->getMessage()]);
        }
    }

    public function upload(Request $request): JsonResponse
    {
        try {
            [$conn] = LegacyDashboardBootstrap::boot();

            $is_admin  = isset($_SESSION['admin_id']) || isset($_SESSION['dean_id']);
            $user_id   = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id']
                       : (isset($_SESSION['dean_id']) ? (int) $_SESSION['dean_id'] : (int) ($_SESSION['faculty_id'] ?? 0));
            $user_type = $is_admin ? 'admin' : 'faculty';

            if ($request->input('ajax_upload') !== '1') {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'Invalid upload request.']);
            }

            if (!$request->hasFile('file')) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'No file uploaded.']);
            }

            $program_id          = (int) $request->input('program_id', 0);
            $folder_id_raw       = $request->input('folder_id');
            $folder_id           = ($folder_id_raw !== null && $folder_id_raw !== '') ? (int) $folder_id_raw : null;
            $document_type_input = trim((string) $request->input('document_type', ''));

            if ($document_type_input === 'Form' && !$is_admin) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'Only administrators and deans can upload forms.']);
            }

            // Keep document_type as 'Form' or 'File' to match the legacy ENUM
            $document_type = ($document_type_input === 'Form') ? 'Form' : 'File';

            // Verify program access
            if ($is_admin) {
                $access_check = $conn->prepare("SELECT p.id, p.program_name, p.school_id FROM programs p WHERE p.id = ?");
                if (!$access_check) throw new \RuntimeException('DB prepare failed: ' . $conn->error);
                $access_check->bind_param("i", $program_id);
            } else {
                $access_check = $conn->prepare(
                    "SELECT p.id, p.program_name, p.school_id FROM programs p
                     JOIN users u ON u.program_id = p.id
                     WHERE p.id = ? AND u.user_id = ? AND u.account_type = 2"
                );
                if (!$access_check) throw new \RuntimeException('DB prepare failed: ' . $conn->error);
                $access_check->bind_param("ii", $program_id, $user_id);
            }
            $access_check->execute();
            $program_result = $access_check->get_result();

            if ($program_result->num_rows === 0) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'You do not have access to upload files to this program.']);
            }

            $program_data = $program_result->fetch_assoc();
            $school_id    = (int) $program_data['school_id'];

            // Get active academic year
            $ay_id = null;
            $ay_q  = $conn->prepare("SELECT id FROM academic_years WHERE school_id = ? AND status = 'Active' ORDER BY start_date DESC LIMIT 1");
            if ($ay_q) {
                $ay_q->bind_param("i", $school_id);
                $ay_q->execute();
                $ay_row = $ay_q->get_result()->fetch_assoc();
                if ($ay_row) $ay_id = (int) $ay_row['id'];
            }

            // Validate folder
            if ($folder_id !== null) {
                $fc = $conn->prepare("SELECT id FROM folders WHERE id = ? AND program_id = ?");
                if ($fc) {
                    $fc->bind_param("ii", $folder_id, $program_id);
                    $fc->execute();
                    if ($fc->get_result()->num_rows === 0) {
                        $conn->close();
                        return response()->json(['success' => false, 'message' => 'Invalid folder selected.']);
                    }
                }
            }

            $uploaded_file = $request->file('file');
            if ($uploaded_file->getSize() > 50 * 1024 * 1024) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'File is too large. Maximum size is 50MB.']);
            }

            $upload_dir = public_path('legacy/uploads/');
            if (!is_dir($upload_dir) && !mkdir($upload_dir, 0777, true)) {
                $conn->close();
                return response()->json(['success' => false, 'message' => 'Could not create upload directory.']);
            }

            $original_name = $uploaded_file->getClientOriginalName();
            $extension     = $uploaded_file->getClientOriginalExtension();
            $base_name     = pathinfo($original_name, PATHINFO_FILENAME);
            $unique_name   = $base_name . '_' . uniqid() . '.' . $extension;
            $file_path     = 'uploads/' . $unique_name;

            $uploaded_file->move($upload_dir, $unique_name);

            $faculty_id_value = $is_admin ? null : $user_id;

            $stmt = $conn->prepare(
                "INSERT INTO files (program_id, ay_id, folder_id, faculty_id, user_type, user_id, file_name, document_type, file_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                @unlink($upload_dir . $unique_name);
                $err = $conn->error;
                $conn->close();
                return response()->json(['success' => false, 'message' => 'Database error: ' . $err]);
            }

            $stmt->bind_param("iiiisisss",
                $program_id, $ay_id, $folder_id, $faculty_id_value,
                $user_type, $user_id, $original_name, $document_type, $file_path
            );

            if ($stmt->execute()) {
                $conn->close();
                return response()->json([
                    'success'      => true,
                    'message'      => 'File uploaded successfully!',
                    'file_name'    => $original_name,
                    'program_name' => $program_data['program_name'],
                ]);
            }

            @unlink($upload_dir . $unique_name);
            $error = $stmt->error;
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Failed to save file to database: ' . $error]);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Upload error: ' . $e->getMessage()]);
        }
    }

    public function createFolder(Request $request): RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $program_id      = (int) $request->input('program_id', 0);
        $folder_name     = trim((string) $request->input('folder_name', ''));
        $parent_id_raw   = $request->input('parent_folder_id');
        $parent_folder_id = ($parent_id_raw !== null && $parent_id_raw !== '')
                            ? (int) $parent_id_raw : null;

        if (empty($folder_name)) {
            $conn->close();
            return redirect()->route('files.browse', ['program_id' => $program_id])
                ->with('error', 'Please enter a folder name.');
        }

        $is_admin_like   = isset($_SESSION['admin_id']) || isset($_SESSION['dean_id']);
        $folder_user_id  = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id']
                         : (isset($_SESSION['dean_id']) ? (int) $_SESSION['dean_id'] : (int) $_SESSION['faculty_id']);
        $folder_user_type = $is_admin_like ? 'admin' : 'faculty';
        $faculty_id_value = $is_admin_like ? null : $folder_user_id;

        $col_check      = $conn->query("SHOW COLUMNS FROM folders LIKE 'parent_id'");
        $has_parent_col = ($col_check && $col_check->num_rows > 0);

        if ($has_parent_col && $parent_folder_id !== null) {
            $insert_stmt = $conn->prepare(
                "INSERT INTO folders (program_id, parent_id, faculty_id, user_type, user_id, folder_name)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $insert_stmt->bind_param("iiisis", $program_id, $parent_folder_id, $faculty_id_value, $folder_user_type, $folder_user_id, $folder_name);
        } else {
            $insert_stmt = $conn->prepare(
                "INSERT INTO folders (program_id, faculty_id, user_type, user_id, folder_name)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $insert_stmt->bind_param("iisis", $program_id, $faculty_id_value, $folder_user_type, $folder_user_id, $folder_name);
        }

        if ($insert_stmt && $insert_stmt->execute()) {
            $conn->close();
            $params = ['program_id' => $program_id];
            if ($parent_folder_id !== null) {
                $params['folder_id'] = $parent_folder_id;
            }
            return redirect()->route('files.browse', $params);
        }

        $error = $insert_stmt ? $insert_stmt->error : $conn->error;
        $conn->close();
        return redirect()->route('files.browse', ['program_id' => $program_id])
            ->with('error', 'Error creating folder: ' . $error);
    }
}
