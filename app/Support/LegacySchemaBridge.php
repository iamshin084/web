<?php

namespace App\Support;

use mysqli;
use RuntimeException;

/**
 * Runs legacy mysqli-only schema helpers (e.g. ensure_shs_schema) against the same DB as Laravel.
 */
final class LegacySchemaBridge
{
    public static function mysqli(): mysqli
    {
        $config = config('database.connections.mysql');
        $port = (int) ($config['port'] ?? 3306);
        $mysqli = new mysqli(
            $config['host'],
            $config['username'],
            $config['password'],
            $config['database'],
            $port
        );
        if ($mysqli->connect_error) {
            throw new RuntimeException('Database connection failed: '.$mysqli->connect_error);
        }
        $mysqli->set_charset('utf8mb4');

        return $mysqli;
    }

    public static function ensureShsSchema(): void
    {
        $conn = self::mysqli();
        try {
            require_once public_path('legacy/includes/shs_schema.php');
            ensure_shs_schema($conn);
        } finally {
            $conn->close();
        }
    }
}
