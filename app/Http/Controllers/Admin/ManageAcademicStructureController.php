<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManageAcademicStructureController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/manage_academic_structure_runtime.php');
        })();

        $conn->close();

        if ($result instanceof RedirectResponse) {
            return $result;
        }

        return view('admin.manage-academic-structure', $result);
    }
}

