<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;

class FacultyContentController extends Controller
{
    public function index(Request $request)
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/faculty_content_runtime.php');

        $result = learnova_faculty_content_run($request, $conn);
        $conn->close();

        // Runtime may return a redirect response on POST actions.
        if ($result instanceof \Illuminate\Http\RedirectResponse) {
            return $result;
        }

        return view('faculty.faculty-content', $result);
    }
}
