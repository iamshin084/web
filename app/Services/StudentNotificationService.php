<?php

namespace App\Services;

use App\Support\StudentContentScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auto-generates student notifications for assignments, tasks, quizzes (schedule/section scoped
 * via faculty_schedules + faculty_assignments — same visibility as the mobile assignment list).
 */
class StudentNotificationService
{
    public function syncNotifications(int $studentPk, ?int $userId): void
    {
        if ($studentPk <= 0) {
            return;
        }

        $student = DB::table('students')->where('id', $studentPk)->first();
        if ($student === null) {
            return;
        }

        $sectionId = (int) ($student->section_id ?? 0);
        if ($sectionId <= 0) {
            return;
        }

        $hasStudentCol = Schema::hasColumn('notifications', 'student_id');

        $this->insertNewAssignments($sectionId, $studentPk, $userId, $hasStudentCol);
        $this->insertNewTasks($sectionId, $studentPk, $userId, $hasStudentCol);
        $this->insertNewQuizzes($sectionId, $studentPk, $userId, $hasStudentCol);
        $this->insertDueSoonAssignments($sectionId, $studentPk, $userId, $hasStudentCol);
        $this->insertSubmissionConfirmations($studentPk, $userId, $hasStudentCol);
    }

    /**
     * @return array{notifications: array<int, array<string, mixed>>, unread_count: int}
     */
    public function listForStudent(?int $userId, int $studentPk): array
    {
        $q = DB::table('notifications');

        if (Schema::hasColumn('notifications', 'student_id')) {
            $q->where(function ($w) use ($userId, $studentPk): void {
                if ($userId !== null && $userId > 0 && $studentPk > 0) {
                    $w->where('user_id', $userId)->orWhere('student_id', $studentPk);
                } elseif ($userId !== null && $userId > 0) {
                    $w->where('user_id', $userId);
                } elseif ($studentPk > 0) {
                    $w->where('student_id', $studentPk);
                }
            });
        } elseif ($userId !== null && $userId > 0) {
            $q->where('user_id', $userId);
        } else {
            return ['notifications' => [], 'unread_count' => 0];
        }

        $rows = $q
            ->orderBy('is_read')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->map(function ($r) {
                return [
                    'id' => (int) $r->id,
                    'type' => $r->type,
                    'title' => $r->title,
                    'message' => $r->message,
                    'is_read' => (int) $r->is_read,
                    'created_at' => $r->created_at,
                ];
            })
            ->all();

        $unread = collect($rows)->filter(fn ($r) => $r['is_read'] === 0)->count();

        return [
            'notifications' => $rows,
            'unread_count' => $unread,
        ];
    }

    private function insertRow(
        ?int $userId,
        int $studentPk,
        bool $hasStudentCol,
        string $type,
        string $title,
        string $message,
        $createdAt
    ): void {
        if (! $hasStudentCol && ($userId === null || $userId <= 0)) {
            return;
        }

        $payload = [
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'is_read' => 0,
            'created_at' => $createdAt,
        ];

        if ($userId !== null && $userId > 0) {
            $payload['user_id'] = $userId;
        } elseif ($hasStudentCol) {
            $payload['user_id'] = null;
        }

        if ($hasStudentCol && $studentPk > 0) {
            $payload['student_id'] = $studentPk;
        }

        DB::table('notifications')->insert($payload);
    }

    private function notifExists(?int $userId, int $studentPk, string $type, string $messageLike): bool
    {
        $q = DB::table('notifications')
            ->where('type', $type)
            ->where('message', 'like', $messageLike);

        if (Schema::hasColumn('notifications', 'student_id')) {
            $q->where(function ($w) use ($userId, $studentPk): void {
                if ($userId !== null && $userId > 0 && $studentPk > 0) {
                    $w->where('user_id', $userId)->orWhere('student_id', $studentPk);
                } elseif ($userId !== null && $userId > 0) {
                    $w->where('user_id', $userId);
                } elseif ($studentPk > 0) {
                    $w->where('student_id', $studentPk);
                }
            });
        } else {
            if ($userId === null || $userId <= 0) {
                return false;
            }
            $q->where('user_id', $userId);
        }

        return $q->exists();
    }

    /** Avoid spamming assignment_due — at most one per assignment per 24h. */
    private function assignmentDueNotifRecent(?int $userId, int $studentPk, string $messageLike): bool
    {
        $q = DB::table('notifications')
            ->where('type', 'assignment_due')
            ->where('message', 'like', $messageLike)
            ->where('created_at', '>', now()->subDay());

        if (Schema::hasColumn('notifications', 'student_id')) {
            $q->where(function ($w) use ($userId, $studentPk): void {
                if ($userId !== null && $userId > 0 && $studentPk > 0) {
                    $w->where('user_id', $userId)->orWhere('student_id', $studentPk);
                } elseif ($userId !== null && $userId > 0) {
                    $w->where('user_id', $userId);
                } elseif ($studentPk > 0) {
                    $w->where('student_id', $studentPk);
                }
            });
        } else {
            if ($userId === null || $userId <= 0) {
                return false;
            }
            $q->where('user_id', $userId);
        }

        return $q->exists();
    }

    private function insertNewAssignments(int $sectionId, int $studentPk, ?int $userId, bool $hasStudentCol): void
    {
        $rows = DB::table('assignments as a')
            ->select('a.id', 'a.title', 'a.created_at')
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
            })
            ->where(function ($q): void {
                StudentContentScope::constrainAssignmentOpen($q, 'a');
            })
            ->orderByDesc('a.created_at')
            ->get();

        foreach ($rows as $a) {
            $like = '%assignment_id:'.$a->id.'%';
            if ($this->notifExists($userId, $studentPk, 'new_assignment', $like)) {
                continue;
            }
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'new_assignment',
                '📚 New Assignment Posted',
                'A new assignment has been posted: "'.(string) $a->title.'". Check it out now! assignment_id:'.$a->id,
                $a->created_at
            );
        }
    }

    private function insertNewTasks(int $sectionId, int $studentPk, ?int $userId, bool $hasStudentCol): void
    {
        $rows = DB::table('tasks as t')
            ->select('t.id', 't.title', 't.created_at')
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainTaskToStudentSection($q, 't', $sectionId);
            })
            ->orderByDesc('t.created_at')
            ->get();

        foreach ($rows as $t) {
            $like = '%task_id:'.$t->id.'%';
            if ($this->notifExists($userId, $studentPk, 'new_assignment', $like)) {
                continue;
            }
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'new_assignment',
                '📝 New Task Posted',
                'A new task has been posted: "'.(string) $t->title.'". Check it out now! task_id:'.$t->id,
                $t->created_at
            );
        }
    }

    private function insertNewQuizzes(int $sectionId, int $studentPk, ?int $userId, bool $hasStudentCol): void
    {
        if (! Schema::hasTable('quizzes')) {
            return;
        }

        $qb = DB::table('quizzes as q');
        if (Schema::hasColumn('quizzes', 'created_at')) {
            $qb->select('q.id', 'q.title', 'q.created_at');
        } else {
            $qb->selectRaw('q.id, q.title, NOW() as created_at');
        }

        $rows = $qb
            ->where(function ($w) use ($sectionId): void {
                StudentContentScope::constrainQuizToStudentSection($w, 'q', $sectionId);
            })
            ->orderByDesc('q.id')
            ->get();

        foreach ($rows as $row) {
            $like = '%quiz_id:'.$row->id.'%';
            if ($this->notifExists($userId, $studentPk, 'new_quiz', $like)) {
                continue;
            }

            $created = $row->created_at ?? now();
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'new_quiz',
                '📋 New Quiz Posted',
                'A new quiz has been posted: "'.(string) $row->title.'". Open Quizzes to take it. quiz_id:'.$row->id,
                $created
            );
        }
    }

    private function insertDueSoonAssignments(int $sectionId, int $studentPk, ?int $userId, bool $hasStudentCol): void
    {
        $rows = DB::table('assignments as a')
            ->select('a.id', 'a.title', 'a.due_date')
            ->where(function ($q) use ($sectionId): void {
                StudentContentScope::constrainAssignmentToStudentSection($q, 'a', $sectionId);
            })
            ->where(function ($q): void {
                StudentContentScope::constrainAssignmentOpen($q, 'a');
            })
            ->whereNotNull('a.due_date')
            ->whereBetween('a.due_date', [now(), now()->addDay()])
            ->whereNotExists(function ($sub) use ($studentPk): void {
                $sub->selectRaw('1')
                    ->from('assignment_submissions as s2')
                    ->whereColumn('s2.assignment_id', 'a.id')
                    ->where('s2.student_id', $studentPk)
                    ->where('s2.status', 'submitted');
            })
            ->get();

        foreach ($rows as $a) {
            $like = '%assignment_id:'.$a->id.'%';
            if ($this->assignmentDueNotifRecent($userId, $studentPk, $like)) {
                continue;
            }
            $dueFormatted = date('M d, Y h:i A', strtotime((string) $a->due_date));
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'assignment_due',
                '⏰ Assignment Due Soon',
                'Your assignment "'.(string) $a->title.'" is due on '.$dueFormatted.'. Don\'t forget to submit! assignment_id:'.$a->id,
                now()
            );
        }
    }

    private function insertSubmissionConfirmations(int $studentPk, ?int $userId, bool $hasStudentCol): void
    {
        $subs = DB::table('assignment_submissions as s')
            ->join('assignments as a', 'a.id', '=', 's.assignment_id')
            ->select('s.id AS sub_id', 'a.title', 's.submitted_at')
            ->where('s.student_id', $studentPk)
            ->orderByDesc('s.submitted_at')
            ->limit(50)
            ->get();

        foreach ($subs as $sub) {
            $like = '%asub_id:'.$sub->sub_id.'%';
            if ($this->notifExists($userId, $studentPk, 'submission_confirmed', $like)) {
                continue;
            }
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'submission_confirmed',
                '✅ Submission Received',
                'Your submission for "'.addslashes((string) $sub->title).'" has been received successfully. asub_id:'.$sub->sub_id,
                $sub->submitted_at
            );
        }

        $taskSubs = DB::table('task_submissions as ts')
            ->join('tasks as t', 't.id', '=', 'ts.task_id')
            ->select('ts.id AS sub_id', 't.title', 'ts.submitted_at')
            ->where('ts.student_id', $studentPk)
            ->orderByDesc('ts.submitted_at')
            ->limit(50)
            ->get();

        foreach ($taskSubs as $sub) {
            $like = '%tasksub_id:'.$sub->sub_id.'%';
            if ($this->notifExists($userId, $studentPk, 'submission_confirmed', $like)) {
                continue;
            }
            $this->insertRow(
                $userId,
                $studentPk,
                $hasStudentCol,
                'submission_confirmed',
                '✅ Task Submission Received',
                'Your submission for task "'.(string) $sub->title.'" has been received. tasksub_id:'.$sub->sub_id,
                $sub->submitted_at
            );
        }
    }
}
