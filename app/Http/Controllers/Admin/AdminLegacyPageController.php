<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminLegacyPageController extends Controller
{
    /** @var array<string, string> route param page => view name */
    public const PAGE_VIEWS = [
    ];

    public function show(Request $request, string $page): Response
    {
        abort_unless(isset(self::PAGE_VIEWS[$page]), 404);

        return response()->view(self::PAGE_VIEWS[$page]);
    }
}
