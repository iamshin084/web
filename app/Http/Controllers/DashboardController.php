<?php

namespace App\Http\Controllers;

use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $accountType = (int) ($request->user()?->account_type ?? 0);
        if ($accountType === 2) {
            return redirect()->route('dashboard.user');
        }

        [$conn, $laravelUser] = LegacyDashboardBootstrap::boot();

        $runtimeVars = (function () use ($conn, $laravelUser) {
            return require app_path('Support/legacy_dashboard_runtime.php');
        })();

        $runtimeVars['conn'] = $conn;
        $runtimeVars['laravelUser'] = $laravelUser;

        return view('dashboard', $runtimeVars);
    }
}

