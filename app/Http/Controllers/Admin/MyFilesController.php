<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyFilesController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/myfiles_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('admin.myfiles', $result);
    }
}
