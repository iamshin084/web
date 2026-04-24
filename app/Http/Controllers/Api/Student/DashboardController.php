<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentContentScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    
    public function show(Request $request): JsonResponse
    {
        $studentPk = (int) $request->attributes->get('api_student_pk');
        $q = $request->query('student_id');

        if ($q !== null && $q !== '' && (int) $q !== $studentPk) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $student = DB::table('students')->where('id', $studentPk)->first();
        if ($student === null) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found',
            ], 404);
        }

        $sectionId = isset($student->section_id) ? (int) $student->section_id : 0;

        $personal = $this->buildPersonalSummary($studentPk, $sectionId);

        $global = $this->buildGlobalSummary();

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => $studentPk,
                    'student_code' => $student->student_id ?? null,
                    'section_id' => $sectionId ?: null,
                    'email' => $student->email ?? null,
                ],
                'personal' => $personal,
                
                'active_courses' => $global['active_courses'],
                'pending_tasks' => $global['pending_tasks'],
                'completed_tasks' => $global['completed_tasks'],
                'total_students' => $global['total_students'],
            ],
        ]);
    }

   
    private function buildPersonalSummary(int $studentPk, int $sectionId): array
    {
        $myPending = 0;
        $myPendingTasks = 0;
        $mySubmittedTasks = 0;
        if ($sectionId > 0) {
            $myPending = (int) DB::table('assignments as a')
                ->where(function ($q) use ($sectionId): void {
                    StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
                })
                ->where(function ($q): void {
                    StudentContentScope::constrainAssignmentOpen($q, 'a');
                })
                ->whereRaw(
                    'NOT EXISTS (
                        SELECT 1 FROM assignment_submissions sub
                        WHERE sub.assignment_id = a.id
                          AND sub.student_id = ?
                          AND sub.status = ?
                    )',
                    [$studentPk, 'submitted']
                )
                ->count();

            $myPendingTasks = (int) DB::table('tasks as t')
                ->where(function ($q) use ($sectionId): void {
                    StudentContentScope::constrainTaskToStudentSection($q, 't', $sectionId);
                })
                ->whereRaw(
                    'NOT EXISTS (
                        SELECT 1 FROM task_submissions ts
                        WHERE ts.task_id = t.id
                          AND ts.student_id = ?
                    )',
                    [$studentPk]
                )
                ->count();
        }

        $mySubmitted = (int) DB::table('assignment_submissions')
            ->where('student_id', $studentPk)
            ->where('status', 'submitted')
            ->count();

        $mySubmittedTasks = (int) DB::table('task_submissions')
            ->where('student_id', $studentPk)
            ->count();

        $subjectsInSection = 0;
        if ($sectionId > 0) {
            $open = StudentContentScope::assignmentOpenCondition('a');
            $subjectsInSection = (int) DB::table('assignments as a')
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
                ->where(function ($q) use ($sectionId): void {
                    StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
                })
                ->whereRaw($open)
                ->whereRaw('COALESCE(NULLIF(a.subject_id, 0), NULLIF(fa.subject_id, 0)) IS NOT NULL')
                ->distinct()
                ->count(DB::raw('COALESCE(NULLIF(a.subject_id, 0), NULLIF(fa.subject_id, 0))'));
        }

        $dueSoon = 0;
        if ($sectionId > 0) {
            $dueSoon = (int) DB::table('assignments as a')
                ->where(function ($q) use ($sectionId): void {
                    StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
                })
                ->where(function ($q): void {
                    StudentContentScope::constrainAssignmentOpen($q, 'a');
                })
                ->whereNotNull('a.due_date')
                ->whereBetween('a.due_date', [now(), now()->addDays(7)])
                ->whereRaw(
                    'NOT EXISTS (
                        SELECT 1 FROM assignment_submissions sub
                        WHERE sub.assignment_id = a.id
                          AND sub.student_id = ?
                          AND sub.status = ?
                    )',
                    [$studentPk, 'submitted']
                )
                ->count();

            $dueSoon += (int) DB::table('tasks as t')
                ->where(function ($q) use ($sectionId): void {
                    StudentContentScope::constrainTaskToStudentSection($q, 't', $sectionId);
                })
                ->whereNotNull('t.due_date')
                ->whereBetween('t.due_date', [now(), now()->addDays(7)])
                ->whereRaw(
                    'NOT EXISTS (
                        SELECT 1 FROM task_submissions ts
                        WHERE ts.task_id = t.id
                          AND ts.student_id = ?
                    )',
                    [$studentPk]
                )
                ->count();
        }

        return [
            'my_pending_assignments' => $myPending,
            'my_submitted_assignments' => $mySubmitted,
            'my_pending_tasks' => $myPendingTasks,
            'my_submitted_tasks' => $mySubmittedTasks,
            'subjects_with_assignments_in_my_section' => $subjectsInSection,
            'due_within_7_days_not_submitted' => $dueSoon,
        ];
    }

   
    private function buildGlobalSummary(): array
    {
        $row = DB::selectOne(
            'SELECT 
                (SELECT COUNT(*) FROM subjects) as active_courses,
                (SELECT COUNT(*) FROM assignments
                  WHERE status IS NULL
                     OR LOWER(TRIM(CAST(status AS CHAR))) NOT IN (\'closed\',\'completed\',\'cancelled\',\'graded\')
                ) as pending_tasks,
                (SELECT COUNT(*) FROM assignments
                  WHERE LOWER(TRIM(CAST(COALESCE(status, \'\') AS CHAR))) IN (\'completed\',\'closed\',\'graded\')
                ) as completed_tasks,
                (SELECT COUNT(*) FROM students) as total_students'
        );

        if ($row === null) {
            return [
                'active_courses' => 0,
                'pending_tasks' => 0,
                'completed_tasks' => 0,
                'total_students' => 0,
            ];
        }

        return [
            'active_courses' => (int) $row->active_courses,
            'pending_tasks' => (int) $row->pending_tasks,
            'completed_tasks' => (int) $row->completed_tasks,
            'total_students' => (int) $row->total_students,
        ];
    }
}
