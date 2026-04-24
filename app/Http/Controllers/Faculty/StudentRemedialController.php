<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentRemedialController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/student_remedial_runtime.php');
        $result = learnova_student_remedial_run($request, $conn);

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('faculty.student-remedial', $result);
    }
}
