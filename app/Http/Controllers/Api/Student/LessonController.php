<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentContentScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if ($sectionId <= 0) {
            return response()->json([
                'success' => true,
                'data' => ['lessons' => []],
            ]);
        }

        $q = DB::table('lessons as l')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'l.schedule_id')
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
            ->where(function ($w) use ($sectionId): void {
                StudentContentScope::constrainLessonToStudentSection($w, 'l', $sectionId);
            })
            ->where(function ($w): void {
                $w->whereNull('l.approval_status')
                    ->orWhere('l.approval_status', 'approved');
            })
            ->orderByDesc('l.created_at');

        $scheduleFilter = $request->query('schedule_id');
        if ($scheduleFilter !== null && $scheduleFilter !== '') {
            $q->where('l.schedule_id', (int) $scheduleFilter);
        }

        $rows = $q->select([
            'l.id',
            'l.schedule_id',
            'l.title',
            'l.description',
            'l.content',
            'l.file_path',
            'l.file_type',
            'l.approval_status',
            'l.created_at',
            's.subject_name',
            'fa.section_id',
        ])->get()->unique('id')->values();

        $lessons = $rows->map(function ($row) {
            $arr = (array) $row;
            $arr['file_url'] = $this->publicFileUrl($row->file_path ?? null);

            return $arr;
        })->all();

        return response()->json([
            'success' => true,
            'data' => ['lessons' => $lessons],
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $student = DB::table('students')->where('id', $studentPk)->first();
        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        if ($sectionId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Student has no section',
            ], 403);
        }

        $lesson = DB::table('lessons as l')
            ->leftJoin('faculty_schedules as fs', function ($j): void {
                $j->on('fs.schedule_id', '=', 'l.schedule_id')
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
            ->where('l.id', $id)
            ->where(function ($w) use ($sectionId): void {
                StudentContentScope::constrainLessonToStudentSection($w, 'l', $sectionId);
            })
            ->where(function ($w): void {
                $w->whereNull('l.approval_status')
                    ->orWhere('l.approval_status', 'approved');
            })
            ->select([
                'l.id',
                'l.schedule_id',
                'l.title',
                'l.description',
                'l.content',
                'l.file_path',
                'l.file_type',
                'l.approval_status',
                'l.created_at',
                's.subject_name',
                'fa.section_id',
            ])
            ->first();

        if ($lesson === null) {
            return response()->json([
                'success' => false,
                'message' => 'Lesson not found or not available for your section',
            ], 404);
        }

        $data = (array) $lesson;
        $data['file_url'] = $this->publicFileUrl($lesson->file_path ?? null);

        return response()->json([
            'success' => true,
            'data' => ['lesson' => $data],
        ]);
    }

    private function publicFileUrl(?string $stored): ?string
    {
        if ($stored === null || trim($stored) === '') {
            return null;
        }
        $s = str_replace(["\0", '../', '..\\'], '', (string) $stored);
        $s = trim($s);
        if (str_starts_with($s, 'http://') || str_starts_with($s, 'https://')) {
            return $s;
        }
        $s = ltrim($s, '/');

        return url($s);
    }
}
