<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidateAiController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/validate_ai_runtime.php');
        $result = learnova_validate_ai_run($request, $conn);

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        if (isset($result['redirect'])) {
            return redirect($result['redirect']);
        }

        return view('faculty.validate-ai-content', $result);
    }
}
