<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;

class ManageStudentsController extends Controller
{
    public function index(Request $request): mixed
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/manage_students_runtime.php');
        })();

        $conn->close();

        // JsonResponse is not Illuminate\Http\Response — must not fall through to view().
        if (! is_array($result)) {
            return $result;
        }

        return view('admin.manage-students', $result);
    }
}
