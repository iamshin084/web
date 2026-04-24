<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  GetFacultyFilesController
 *
 *  Returns a JSON list of files belonging to the current faculty member,
 *  used by the "My Files" picker inside the Group Reviewer modal.
 *
 *  Route: GET /ajax/get-faculty-files
 *         → Route::get('/ajax/get-faculty-files',
 *                      [GetFacultyFilesController::class, 'handle'])
 *               ->name('faculty.get-faculty-files');
 *
 *  Query params (all optional):
 *    ?q=<search>   — filter by file_name (LIKE %q%)
 * ─────────────────────────────────────────────────────────────────────────────
 */
class GetFacultyFilesController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (!isset($_SESSION['faculty_id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        [$conn] = LegacyDashboardBootstrap::boot();
        $faculty_id = (int) $_SESSION['faculty_id'];

        // Resolve faculty DB user record
        $fq = $conn->prepare("SELECT id, program_id FROM users WHERE user_id = ? AND account_type = 2");
        $fq->bind_param("i", $faculty_id);
        $fq->execute();
        $fac = $fq->get_result()->fetch_assoc();
        $fq->close();

        if (!$fac) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Faculty not found.'], 404);
        }

        $faculty_db_id = (int) $fac['id'];
        $program_id    = (int) ($fac['program_id'] ?? 0);

        // Optional search filter
        $search = trim($request->query('q', ''));

        // Build query — same visibility rules as my_files_runtime.php:
        //   • Files uploaded by this faculty member (user_type='faculty', user_id=faculty_db_id)
        //   • OR files uploaded by admin for the same program (user_type='admin', program_id matches)
        //   • NOT archived, NOT form documents
        $like_clause = '';
        $params      = [$faculty_db_id, $program_id, $program_id];
        $types        = 'iii';

        if ($search !== '') {
            $like_clause = " AND f.file_name LIKE ?";
            $params[]    = '%' . $search . '%';
            $types       .= 's';
        }

        $sql = "
            SELECT
                f.id,
                f.file_name,
                f.file_path,
                f.uploaded_at,
                COALESCE(fld.folder_name, '')   AS folder_name,
                COALESCE(p.program_name, '')    AS program_name
            FROM files f
            LEFT JOIN folders  fld ON f.folder_id  = fld.id
            LEFT JOIN programs p   ON f.program_id = p.id
            WHERE (
                    (f.user_type = 'faculty' AND f.user_id = ?)
                 OR (f.user_type = 'admin'   AND f.program_id = ?)
                 OR (f.program_id = ?)
            )
            AND (f.is_archived = 0 OR f.is_archived IS NULL)
            AND (f.status IS NULL OR LOWER(f.status) != 'archived')
            AND (f.document_type IS NULL OR f.document_type != 'Form')
            {$like_clause}
            ORDER BY f.uploaded_at DESC
            LIMIT 100
        ";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $conn->close();
            return response()->json(['success' => false, 'message' => 'Query prepare error: ' . $conn->error]);
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        $conn->close();

        return response()->json([
            'success' => true,
            'files'   => $files,
            'count'   => count($files),
        ]);
    }
}