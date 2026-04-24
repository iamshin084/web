<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ManageFacultyAssignmentsService;
use App\Support\LegacySchemaBridge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageFacultyAssignmentsController extends Controller
{
    public function __construct(
        private readonly ManageFacultyAssignmentsService $service
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && in_array((int) ($user->account_type ?? 0), [1, 3], true), 403);

        try {
            LegacySchemaBridge::ensureShsSchema();
        } catch (\Throwable $e) {
            report($e);
        }

        $ctx = $this->service->adminContext($user);
        if (! $ctx['valid']) {
            return redirect()->guest(url('/login'));
        }

        $state = $this->service->tableState();
        $isDean = $ctx['is_dean'];
        $deanSchoolId = $ctx['dean_school_id'];

        if ($request->isMethod('post')) {
            if (! $state['fa_exists']) {
                return redirect()->route('admin.faculty-assignments', ['type' => $request->query('type')]);
            }
            $result = $this->service->processPost(
                $request,
                $user,
                $isDean,
                $deanSchoolId,
                $state['fa_exists'],
                $state['has_shs']
            );

            $redirect = redirect()->route('admin.faculty-assignments', ['type' => $request->query('type')]);
            if ($result['success'] !== '') {
                return $redirect->with('success', $result['success']);
            }
            if ($result['error'] !== '') {
                return $redirect->with('error', $result['error']);
            }

            return $redirect;
        }

        $index = $this->service->indexData($request, $isDean, $deanSchoolId, $state['fa_exists'], $state['has_shs']);

        $programsPayload = collect($index['all_programs'])->map(fn ($p) => [
            'id' => $p->id,
            'program_name' => $p->program_name,
            'school_id' => $p->school_id,
            'school_name' => $p->school_name,
        ])->values()->all();

        return view('admin.manage-faculty-assignments.index', [
            'fa_exists' => $state['fa_exists'],
            'has_shs' => $index['has_shs'],
            'rows' => $index['rows'],
            'schools' => $index['schools'],
            'filter_type' => $index['filter_type'],
            'programs_payload' => $programsPayload,
            'user_data' => (array) ($ctx['admin_user'] ?? []),
            'user_name' => (string) (($ctx['admin_user']->name ?? '') ?: ($user->name ?? 'Admin')),
            'user_role' => $ctx['is_dean'] ? 'Dean' : 'Administrator',
            'grading_period_options' => ['1st Semester', '2nd Semester', '3rd Semester + Summer Class'],
        ]);
    }
}
