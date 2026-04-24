<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageFacultyScheduleController extends Controller
{
    public function index(Request $request): View|RedirectResponse|JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/manage_faculty_schedule_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }
        if ($result instanceof JsonResponse) {
            return $result;
        }
        if (isset($result['redirect'])) {
            return redirect($result['redirect']);
        }

        return view('admin.manage-faculty-schedule', $result);
    }
}
