<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProficiencyAnalyzerController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/proficiency_runtime.php');
        $result = learnova_proficiency_run($request, $conn);

        $conn->close();

        if (isset($result['redirect'])) {
            return redirect($result['redirect']);
        }

        return view('faculty.proficiency-analyzer', $result);
    }
}
