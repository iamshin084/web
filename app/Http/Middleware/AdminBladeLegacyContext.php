<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Legacy admin Blade views expect $_SERVER['PHP_SELF'] for header("Location: ...") redirects.
 */
class AdminBladeLegacyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route('page');
        if ($page === null && ($request->is('admin/manage-academic-years') || $request->is('manage-academic-years.php'))) {
            $page = 'manage-academic-years';
        }
        if ($page === null && ($request->is('admin/manage-faculty-assignments') || $request->is('manage-faculty-assignments.php'))) {
            $page = 'manage-faculty-assignments';
        }
        if (is_string($page) && $page !== '') {
            $path = '/admin/'.$page;
            $_SERVER['PHP_SELF'] = $path;
            $_SERVER['SCRIPT_NAME'] = $path;
        }

        return $next($request);
    }
}
