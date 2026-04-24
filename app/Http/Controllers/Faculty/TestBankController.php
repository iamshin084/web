<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestBankController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        require_once app_path('Support/test_bank_runtime.php');
        $result = learnova_test_bank_run($request, $conn);

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('faculty.test-bank', $result);
    }
}
