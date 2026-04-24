<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LegacyDashboardBootstrap;
use Illuminate\Http\Request;

class ManageRoomsController extends Controller
{
    public function index(Request $request): mixed
    {
        [$conn] = LegacyDashboardBootstrap::boot();

        $result = (function () use ($conn, $request) {
            return require app_path('Support/manage_rooms_runtime.php');
        })();

        $conn->close();

        if (! is_array($result)) {
            return $result;
        }

        return view('admin.manage-rooms', $result);
    }
}
