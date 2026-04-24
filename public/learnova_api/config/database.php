<?php

/**
 * Legacy shim: native scripts under learnova_api use the same MySQL connection as Laravel (.env / config/database.php).
 * Prefer the Laravel API: /api/v1/... (see routes/api.php) instead of these standalone PHP files.
 */
if (! defined('LEARNOVA_LARAVEL_BOOTSTRAPPED_FOR_API')) {
    define('LEARNOVA_LARAVEL_BOOTSTRAPPED_FOR_API', true);

    $laravelBase = dirname(__DIR__, 3);

    require_once $laravelBase.'/vendor/autoload.php';

    /** @var \Illuminate\Foundation\Application $app */
    $app = require_once $laravelBase.'/bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
}

class Database
{
    public $conn;

    public function getConnection(): ?\PDO
    {
        try {
            return \Illuminate\Support\Facades\DB::connection()->getPdo();
        } catch (\Throwable) {
            return null;
        }
    }
}

/** @var \PDO|null Legacy scripts that expect global $pdo (e.g. subjects.php) */
$pdo = (new Database)->getConnection();
