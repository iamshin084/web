<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * Resolves class content (assignments/tasks keyed by schedule_id) to a student's section.
 * Faculty content inserts rows with schedule_id only; section_id on assignments is often NULL.
 */
final class StudentContentScope
{
    public static function constrainAssignmentToStudentSection(Builder $query, string $alias, int $sectionId): void
    {
        $query->where(function (Builder $w) use ($alias, $sectionId): void {
            $w->where("{$alias}.section_id", $sectionId)
                ->orWhereExists(function (Builder $sub) use ($alias, $sectionId): void {
                    $sub->selectRaw('1')
                        ->from('faculty_schedules as fs')
                        ->join('faculty_assignments as fa', 'fa.assignment_id', '=', 'fs.assignment_id')
                        ->whereColumn('fs.schedule_id', "{$alias}.schedule_id")
                        ->where('fa.section_id', $sectionId)
                        ->where('fa.status', 'active')
                        ->where(function (Builder $f): void {
                            $f->where('fs.status', 'active')
                                ->orWhereNull('fs.status');
                        });
                });
        });
    }

    /** Tasks are stored with schedule_id only (no section_id on row in typical installs). */
    public static function constrainTaskToStudentSection(Builder $query, string $alias, int $sectionId): void
    {
        $query->whereExists(function (Builder $sub) use ($alias, $sectionId): void {
            $sub->selectRaw('1')
                ->from('faculty_schedules as fs')
                ->join('faculty_assignments as fa', 'fa.assignment_id', '=', 'fs.assignment_id')
                ->whereColumn('fs.schedule_id', "{$alias}.schedule_id")
                ->where('fa.section_id', $sectionId)
                ->where('fa.status', 'active')
                ->where(function (Builder $f): void {
                    $f->where('fs.status', 'active')
                        ->orWhereNull('fs.status');
                });
        });
    }

    /** Lessons use schedule_id only; section comes from faculty_assignments for that schedule. */
    public static function constrainLessonToStudentSection(Builder $query, string $alias, int $sectionId): void
    {
        self::constrainTaskToStudentSection($query, $alias, $sectionId);
    }

    /** Quizzes use schedule_id (same section resolution as tasks). */
    public static function constrainQuizToStudentSection(Builder $query, string $alias, int $sectionId): void
    {
        self::constrainTaskToStudentSection($query, $alias, $sectionId);
    }

    /**
     * Treat NULL/empty as "open"; exclude only explicit closed/completed states.
     */
    public static function constrainAssignmentOpen(Builder $query, string $alias): void
    {
        $query->where(function (Builder $w) use ($alias): void {
            $w->whereNull("{$alias}.status")
                ->orWhereRaw("LOWER(TRIM(CAST({$alias}.status AS CHAR))) NOT IN ('closed','completed','cancelled','graded')");
        });
    }

    public static function assignmentOpenCondition(string $alias = 'a'): string
    {
        return "({$alias}.status IS NULL OR LOWER(TRIM(CAST({$alias}.status AS CHAR))) NOT IN ('closed','completed','cancelled','graded'))";
    }
}
