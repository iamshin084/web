<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ApiDocsController extends Controller
{
    /**
     * Swagger UI + OpenAPI spec (public/openapi/learnova-api-v1.yaml).
     */
    public function swagger(): View
    {
        return view('api-docs.swagger', [
            'specUrl' => asset('openapi/learnova-api-v1.yaml'),
        ]);
    }
}
