<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentContentScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');

        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if ($sectionId <= 0) {
            return response()->json([
                'success' => true,
                'data' => ['assignments' => []],
            ]);
        }

        $assignments = DB::table('assignments as a')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'a.schedule_id')
                    ->where(function ($q): void {
                        $q->where('fs.status', 'active')
                            ->orWhereNull('fs.status');
                    });
            })
            ->leftJoin('faculty_assignments as fa', function ($j) use ($sectionId): void {
                $j->on('fa.assignment_id', '=', 'fs.assignment_id')
                    ->where('fa.section_id', $sectionId)
                    ->where('fa.status', 'active');
            })
            ->leftJoin('subjects as s', function ($j): void {
                $j->whereRaw('s.id = COALESCE(NULLIF(a.subject_id, 0), NULLIF(fa.subject_id, 0))');
            })
            ->leftJoin('assignment_submissions as sub', function ($j) use ($studentPk): void {
                $j->on('sub.assignment_id', '=', 'a.id')
                    ->where('sub.student_id', $studentPk);
            })
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
            })
            ->where(function ($q): void {
                StudentContentScope::constrainAssignmentOpen($q, 'a');
            })
            ->orderBy('a.due_date')
            ->select([
                'a.*',
                's.subject_name',
                'sub.status as submission_status',
                'sub.score',
                'sub.submitted_at',
                'sub.file_path as submitted_file',
                'sub.submission_text as submission_answer',
            ])
            ->get()
            ->all();

        return response()->json([
            'success' => true,
            'data' => ['assignments' => $assignments],
        ]);
    }

    /**
     * Submit assignment (multipart or JSON).
     *
     * Body / form fields:
     * - student_id (required) — must match the authenticated student
     * - assignment_id (required)
     * - file (optional) — uploaded file when allowed by assignment mode
     * - submission_text (optional) — written answer; aliases: text, answer
     */
    public function submit(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');

        $sid = $request->input('student_id');
        $assignmentId = (int) $request->input('assignment_id', 0);

        if ($sid === null || $sid === '' || $assignmentId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Missing student_id or assignment_id',
            ], 422);
        }

        if ((int) $sid !== $studentPk) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;
        if ($sectionId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Student has no section',
            ], 403);
        }

        $assignment = DB::table('assignments as a')
            ->where('a.id', $assignmentId)
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
            })
            ->where(function ($q): void {
                StudentContentScope::constrainAssignmentOpen($q, 'a');
            })
            ->select('a.*')
            ->first();

        if ($assignment === null) {
            return response()->json([
                'success' => false,
                'message' => 'Assignment not found or not available',
            ], 404);
        }

        $mode = trim((string) ($assignment->submission_mode ?? 'either'));
        if ($mode === '') {
            $mode = 'either';
        }

        $allowedRaw = trim((string) ($assignment->allowed_file_extensions ?? ''));
        $allowedList = array_values(array_filter(array_map('trim', explode(',', strtolower($allowedRaw)))));

        $hasFile = $request->hasFile('file') && $request->file('file')->isValid();

        $text = '';
        if ($request->exists('submission_text')) {
            $text = trim((string) $request->input('submission_text'));
        } elseif ($request->exists('text')) {
            $text = trim((string) $request->input('text'));
        } elseif ($request->exists('answer')) {
            $text = trim((string) $request->input('answer'));
        }

        $err = fn (string $m) => response()->json(['success' => false, 'message' => $m], 422);

        switch ($mode) {
            case 'file_only':
                if (! $hasFile) {
                    return $err('This assignment requires a file upload.');
                }
                break;
            case 'text_only':
                if ($text === '') {
                    return $err('This assignment requires a written answer (use submission_text, text, or answer).');
                }
                break;
            case 'both':
                if (! $hasFile || $text === '') {
                    return $err('This assignment requires both a file and a written answer.');
                }
                break;
            case 'either':
            default:
                if (! $hasFile && $text === '') {
                    return $err('Submit a file and/or a written answer (submission_text, text, or answer).');
                }
                break;
        }

        if ($hasFile && $mode !== 'text_only' && $allowedList !== []) {
            $ext = strtolower((string) $request->file('file')->getClientOriginalExtension());
            if (! in_array($ext, $allowedList, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File type not allowed for this assignment. Accepted: '.implode(', ', $allowedList),
                ], 422);
            }
        }

        $storedPath = null;
        if ($hasFile) {
            $uploadDir = public_path('learnova_api/uploads/assignments');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $file = $request->file('file');
            $fileName = time().'_'.basename($file->getClientOriginalName());
            $file->move($uploadDir, $fileName);
            $storedPath = '../../uploads/assignments/'.$fileName;
        }

        $payload = [
            'submitted_at' => now(),
            'status' => 'submitted',
        ];
        if ($hasFile) {
            $payload['file_path'] = $storedPath;
        }
        if ($request->hasAny(['submission_text', 'text', 'answer'])) {
            $payload['submission_text'] = $text;
        }

        if ($mode === 'text_only') {
            $payload['file_path'] = null;
        }

        $exists = DB::table('assignment_submissions')
            ->where('student_id', $studentPk)
            ->where('assignment_id', $assignmentId)
            ->exists();

        if ($exists) {
            DB::table('assignment_submissions')
                ->where('student_id', $studentPk)
                ->where('assignment_id', $assignmentId)
                ->update($payload);
        } else {
            DB::table('assignment_submissions')->insert(array_merge($payload, [
                'assignment_id' => $assignmentId,
                'student_id' => $studentPk,
            ]));
        }

        $responseData = [
            'assignment_id' => $assignmentId,
            'has_file' => $hasFile,
        ];
        if (array_key_exists('submission_text', $payload)) {
            $responseData['submission_text'] = $payload['submission_text'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Assignment submitted successfully',
            'data' => $responseData,
        ]);
    }
}
