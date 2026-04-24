<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnlineClassRecordsController extends Controller
{
    public function handle(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($request, $conn) {
            $ocr_role = 'faculty';

            return require app_path('Support/online_class_records_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('faculty.online-class-records', $result);
    }
}
