<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SubjectController extends Controller
{
    public function index(): JsonResponse
    {
        $subjects = DB::select(
            'SELECT 
                s.*,
                COALESCE((SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id), 0) as total_assignments,
                COALESCE((SELECT COUNT(*) FROM assignments a WHERE a.subject_id = s.id AND a.status = ?), 0) as completed_assignments
            FROM subjects s',
            ['completed']
        );

        return response()->json([
            'success' => true,
            'data' => ['subjects' => $subjects],
        ]);
    }
}
