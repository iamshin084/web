<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;

class AiTutorController extends Controller
{
    public function show(Request $request)
    {
        [$conn] = LegacyDashboardBootstrap::boot();
        require_once app_path('Support/ai_tutor_runtime.php');
        $data = learnova_ai_tutor_run($request, $conn);
        $conn->close();
        return view('faculty.ai-tutor', $data);
    }
}
