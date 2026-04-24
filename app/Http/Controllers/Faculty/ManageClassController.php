<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageClassController extends Controller
{
    public function handle(Request $request): View|RedirectResponse|JsonResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($request, $conn) {
            return require app_path('Support/faculty_manage_class_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse || $result instanceof JsonResponse) {
            return $result;
        }

        return view('faculty.manage-class', $result);
    }
}

