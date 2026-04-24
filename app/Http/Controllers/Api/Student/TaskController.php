<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentContentScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');

        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if ($sectionId <= 0) {
            return response()->json([
                'success' => true,
                'data' => ['tasks' => []],
            ]);
        }

        $tasks = DB::table('tasks as t')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 't.schedule_id')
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
            ->leftJoin('subjects as s', 's.id', '=', 'fa.subject_id')
            ->leftJoin('task_submissions as ts', function ($j) use ($studentPk): void {
                $j->on('ts.task_id', '=', 't.id')
                    ->where('ts.student_id', $studentPk);
            })
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainTaskToStudentSection($q, 't', $sectionId);
            })
            ->orderBy('t.due_date')
            ->select([
                't.*',
                's.subject_name',
                'ts.submitted_at',
                'ts.file_path as submitted_file',
                'ts.grade as score',
            ])
            ->get()
            ->all();

        return response()->json([
            'success' => true,
            'data' => ['tasks' => $tasks],
        ]);
    }
}
