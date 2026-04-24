<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;

class FacultyArchiveController extends Controller
{
    public function index(Request $request)
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/faculty_archive_runtime.php');

        $result = learnova_faculty_archive_run($request, $conn);
        $conn->close();

        if ($result instanceof \Illuminate\Http\RedirectResponse) {
            return $result;
        }

        return view('faculty.archive', $result);
    }
}
