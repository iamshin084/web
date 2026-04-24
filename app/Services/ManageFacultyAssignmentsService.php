<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ManageFacultyAssignmentsService
{
    public function adminContext(User $user): array
    {
        $adminId = (int) ($user->user_id ?: $user->id);
        $adminUser = DB::table('users')
            ->where('user_id', $adminId)
            ->whereIn('account_type', [1, 3])
            ->first();

        if (! $adminUser) {
            return ['valid' => false, 'admin_id' => $adminId, 'admin_user' => null, 'is_dean' => false, 'dean_school_id' => 0];
        }

        $isDean = (int) ($adminUser->account_type ?? 1) === 3;
        $deanSchoolId = $isDean ? (int) ($adminUser->school_id ?? 0) : 0;

        return [
            'valid' => true,
            'admin_id' => $adminId,
            'admin_user' => $adminUser,
            'is_dean' => $isDean,
            'dean_school_id' => $deanSchoolId,
        ];
    }

    public function tableState(): array
    {
        $faExists = Schema::hasTable('faculty_assignments');
        $hasShs = $faExists && Schema::hasColumn('faculty_assignments', 'grading_period');

        return ['fa_exists' => $faExists, 'has_shs' => $hasShs];
    }

    /**
     * @return array{success: string, error: string}
     */
    public function processPost(Request $request, User $user, bool $isDean, int $deanSchoolId, bool $faExists, bool $hasShs): array
    {
        $success = '';
        $error = '';

        if (! $faExists) {
            return ['success' => '', 'error' => ''];
        }

        $act = (string) $request->input('form_action', '');

        if ($act === 'delete_assignment') {
            return $this->deleteAssignment($request, $isDean, $deanSchoolId);
        }

        if ($act === 'update_assignment') {
            return $this->updateAssignment($request, $isDean, $deanSchoolId, $hasShs);
        }

        return ['success' => $success, 'error' => $error];
    }

    /**
     * @return array{success: string, error: string}
     */
    private function deleteAssignment(Request $request, bool $isDean, int $deanSchoolId): array
    {
        $aid = (int) $request->input('assignment_id', 0);
        if ($aid <= 0) {
            return ['success' => '', 'error' => ''];
        }

        $cur = DB::table('faculty_assignments')
            ->where('assignment_id', $aid)
            ->first(['assignment_id', 'faculty_id', 'school_id']);

        if (! $cur) {
            return ['success' => '', 'error' => ''];
        }

        if ($isDean && (int) ($cur->school_id ?? 0) !== $deanSchoolId) {
            return ['success' => '', 'error' => 'You cannot remove this assignment.'];
        }

        DB::table('faculty_schedules')->where('assignment_id', $aid)->delete();
        $deleted = DB::table('faculty_assignments')->where('assignment_id', $aid)->delete();
        if ($deleted) {
            $this->resyncFacultyUserProfile((int) $cur->faculty_id);

            return ['success' => 'Assignment removed.', 'error' => ''];
        }

        return ['success' => '', 'error' => 'Delete failed.'];
    }

    /**
     * @return array{success: string, error: string}
     */
    private function updateAssignment(Request $request, bool $isDean, int $deanSchoolId, bool $hasShs): array
    {
        $aid = (int) $request->input('assignment_id', 0);
        $cur = DB::table('faculty_assignments')->where('assignment_id', $aid)->first();
        if (! $cur || $aid <= 0) {
            return ['success' => '', 'error' => 'Assignment not found.'];
        }

        if ($isDean && (int) ($cur->school_id ?? 0) !== $deanSchoolId) {
            return ['success' => '', 'error' => 'You cannot edit this assignment.'];
        }

        $type = (string) $cur->assignment_type;
        $fid = (int) $cur->faculty_id;

        if ($type === 'program') {
            $schoolId = (int) $request->input('school_id', 0);
            $programId = (int) $request->input('program_id', 0);
            if ($isDean && $schoolId !== $deanSchoolId) {
                return ['success' => '', 'error' => 'Invalid school.'];
            }
            if ($schoolId <= 0 || $programId <= 0) {
                return ['success' => '', 'error' => 'Select school and program.'];
            }
            DB::table('faculty_assignments')->where('assignment_id', $aid)->update([
                'school_id' => $schoolId,
                'program_id' => $programId,
            ]);
            $this->resyncFacultyUserProfile($fid);

            return ['success' => 'Program coordinator assignment updated.', 'error' => ''];
        }

        if ($type === 'dean') {
            $schoolId = (int) $request->input('school_id', 0);
            if ($isDean && $schoolId !== $deanSchoolId) {
                return ['success' => '', 'error' => 'Invalid school.'];
            }
            if ($schoolId <= 0) {
                return ['success' => '', 'error' => 'Select school.'];
            }
            DB::table('faculty_assignments')->where('assignment_id', $aid)->update([
                'school_id' => $schoolId,
                'program_id' => null,
            ]);
            $this->resyncFacultyUserProfile($fid);

            return ['success' => 'Dean assignment updated.', 'error' => ''];
        }

        if ($type === 'class' && $hasShs) {
            return $this->updateClassAssignmentShs($request, $aid, $fid, $isDean, $deanSchoolId);
        }

        if ($type === 'class' && ! $hasShs) {
            return $this->updateClassAssignmentLegacy($request, $aid, $fid, $isDean, $deanSchoolId);
        }

        return ['success' => '', 'error' => ''];
    }

    /**
     * @return array{success: string, error: string}
     */
    private function updateClassAssignmentShs(Request $request, int $aid, int $fid, bool $isDean, int $deanSchoolId): array
    {
        $schoolId = (int) $request->input('school_id', 0);
        $programId = (int) $request->input('program_id', 0);
        $yearLevel = (string) $request->input('year_level', '11');
        if (! in_array($yearLevel, ['11', '12'], true)) {
            $yearLevel = '11';
        }
        $gradingPeriod = trim((string) $request->input('grading_period', ''));
        $gradingMap = [
            '1st Grading' => '1st Semester',
            '2nd Grading' => '2nd Semester',
            '3rd Grading' => '3rd Semester + Summer Class',
            '4th Grading' => '3rd Semester + Summer Class',
            'Summer' => '3rd Semester + Summer Class',
            '3rd Semester' => '3rd Semester + Summer Class',
            'Summer Class' => '3rd Semester + Summer Class',
        ];
        if (isset($gradingMap[$gradingPeriod])) {
            $gradingPeriod = $gradingMap[$gradingPeriod];
        }
        $section = trim((string) $request->input('section', ''));
        $subject = trim((string) $request->input('subject', ''));
        $clusterId = (int) $request->input('cluster_id', 0);
        $sectionId = (int) $request->input('section_id', 0);
        $subjectId = (int) $request->input('subject_id', 0);

        if ($isDean && $schoolId !== $deanSchoolId) {
            return ['success' => '', 'error' => 'Invalid school.'];
        }
        if ($schoolId <= 0 || $programId <= 0 || $gradingPeriod === '' || $section === '' || $subject === '') {
            return ['success' => '', 'error' => 'Fill school, program, grading period, section label, and subject label.'];
        }
        if ($clusterId <= 0 || $sectionId <= 0 || $subjectId <= 0) {
            return ['success' => '', 'error' => 'Please select cluster, section, and subject from the dropdowns.'];
        }

        DB::table('faculty_assignments')->where('assignment_id', $aid)->update([
            'school_id' => $schoolId,
            'program_id' => $programId,
            'year_level' => $yearLevel,
            'grading_period' => $gradingPeriod,
            'cluster_id' => $clusterId,
            'section_id' => $sectionId,
            'subject_id' => $subjectId,
            'section' => $section,
            'subject' => $subject,
        ]);
        $this->clearOldSemesterAssignments($aid, $fid, $schoolId, $programId, $gradingPeriod);
        $this->resyncFacultyUserProfile($fid);

        return ['success' => 'Class assignment updated.', 'error' => ''];
    }

    private function clearOldSemesterAssignments(int $currentAssignmentId, int $facultyId, int $schoolId, int $programId, string $gradingPeriod): void
    {
        if ($facultyId <= 0 || $schoolId <= 0 || $programId <= 0 || trim($gradingPeriod) === '') {
            return;
        }

        DB::table('faculty_assignments')
            ->where('faculty_id', $facultyId)
            ->where('assignment_type', 'class')
            ->where('status', 'active')
            ->where('school_id', $schoolId)
            ->where('program_id', $programId)
            ->where('assignment_id', '!=', $currentAssignmentId)
            ->where('grading_period', '!=', $gradingPeriod)
            ->update(['status' => 'inactive']);
    }

    /**
     * @return array{success: string, error: string}
     */
    private function updateClassAssignmentLegacy(Request $request, int $aid, int $fid, bool $isDean, int $deanSchoolId): array
    {
        $schoolId = (int) $request->input('school_id', 0);
        $programId = (int) $request->input('program_id', 0);
        $yearLevel = trim((string) $request->input('year_level_legacy', ''));
        $section = trim((string) $request->input('section', ''));
        $subject = trim((string) $request->input('subject', ''));

        if ($isDean && $schoolId !== $deanSchoolId) {
            return ['success' => '', 'error' => 'Invalid school.'];
        }
        if ($schoolId <= 0 || $programId <= 0) {
            return ['success' => '', 'error' => 'Select school and program.'];
        }

        DB::table('faculty_assignments')->where('assignment_id', $aid)->update([
            'school_id' => $schoolId,
            'program_id' => $programId,
            'year_level' => $yearLevel,
            'section' => $section,
            'subject' => $subject,
        ]);
        $this->resyncFacultyUserProfile($fid);

        return ['success' => 'Assignment updated.', 'error' => ''];
    }

    public function resyncFacultyUserProfile(int $facultyUserId): void
    {
        $row = DB::table('faculty_assignments')
            ->where('faculty_id', $facultyUserId)
            ->where('status', 'active')
            ->orderByDesc('assignment_id')
            ->first(['assignment_type', 'school_id', 'program_id']);

        if (! $row) {
            return;
        }

        $t = (string) ($row->assignment_type ?? '');
        $sid = isset($row->school_id) ? (int) $row->school_id : 0;
        $pid = $row->program_id ?? null;

        if ($t === 'dean' && $sid > 0) {
            DB::table('users')
                ->where('user_id', $facultyUserId)
                ->where('account_type', 2)
                ->update(['school_id' => $sid, 'program_id' => null]);
        } elseif (($t === 'program' || $t === 'class') && $sid > 0 && $pid !== null && (int) $pid > 0) {
            $p = (int) $pid;
            DB::table('users')
                ->where('user_id', $facultyUserId)
                ->where('account_type', 2)
                ->update(['school_id' => $sid, 'program_id' => $p]);
        }
    }

    /**
     * @return array{rows: array<int, object>, schools: array<int, object>, all_programs: array<int, object>, filter_type: string}
     */
    public function indexData(Request $request, bool $isDean, int $deanSchoolId, bool $faExists, bool $hasShs): array
    {
        // Do NOT auto-expire "class" assignments on page load — that only hit assignment_type=class
        // (dean/program were untouched), which looked like "dean works, history/class does not".

        $filterType = (string) $request->query('type', 'all');
        if (! in_array($filterType, ['all', 'class', 'program', 'dean'], true)) {
            $filterType = 'all';
        }

        $rows = [];
        if ($faExists) {
            $q = DB::table('faculty_assignments as fa')
                ->join('users as u', function ($join) {
                    $join->on('u.user_id', '=', 'fa.faculty_id')->where('u.account_type', '=', 2);
                })
                ->leftJoin('schools as sch', 'sch.id', '=', 'fa.school_id')
                ->leftJoin('programs as pr', 'pr.id', '=', 'fa.program_id')
                ->where('fa.status', 'active')
                ->select([
                    'fa.*',
                    'u.name as faculty_name',
                    'u.email as faculty_email',
                    'sch.name as school_name',
                    'pr.program_name',
                ])
                ->orderByRaw('fa.assignment_type, sch.name, pr.program_name, u.name, fa.assignment_id DESC');

            if ($isDean && $deanSchoolId > 0) {
                $q->where('fa.school_id', $deanSchoolId);
            }
            if ($filterType !== 'all') {
                $q->where('fa.assignment_type', $filterType);
            }

            $rows = $q->get()->all();
        }

        $schoolsQuery = DB::table('schools')->orderBy('name')->get(['id', 'name']);
        $schools = $schoolsQuery->all();
        if ($isDean && $deanSchoolId > 0) {
            $schools = array_values(array_filter($schools, fn ($s) => (int) $s->id === $deanSchoolId));
        }

        $programsQuery = DB::table('programs as p')
            ->join('schools as s', 's.id', '=', 'p.school_id')
            ->orderBy('s.name')
            ->orderBy('p.program_name')
            ->get(['p.id', 'p.program_name', 'p.school_id', 's.name as school_name']);
        $allPrograms = $programsQuery->all();
        if ($isDean && $deanSchoolId > 0) {
            $allPrograms = array_values(array_filter($allPrograms, fn ($p) => (int) $p->school_id === $deanSchoolId));
        }

        return [
            'rows' => $rows,
            'schools' => $schools,
            'all_programs' => $allPrograms,
            'filter_type' => $filterType,
            'has_shs' => $hasShs,
        ];
    }
}
