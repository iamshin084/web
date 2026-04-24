<?php

/**
 * Thin Laravel-side wrappers around the legacy faculty schedule bootstrap helpers.
 * Delegates to the legacy include file inside public/legacy/includes/.
 */

function learnova_active_ay_id(mysqli $conn): ?int
{
    $legacy = base_path('public/legacy/includes/faculty_schedule_bootstrap.php');
    if (file_exists($legacy)) {
        require_once $legacy;
        if (function_exists('learnova_active_academic_year_id')) {
            return learnova_active_academic_year_id($conn);
        }
    }
    // Fallback inline query
    $r = $conn->query("SELECT id FROM academic_years WHERE status = 'Active' ORDER BY start_date DESC LIMIT 1");
    if ($r && $r->num_rows > 0) {
        return (int) $r->fetch_assoc()['id'];
    }
    return null;
}

function learnova_sync_schedule_assignments(mysqli $conn, int $facultyUserId, int $facultyDbId, ?int $ayId): void
{
    $legacy = base_path('public/legacy/includes/faculty_schedule_bootstrap.php');
    if (file_exists($legacy)) {
        require_once $legacy;
        if (function_exists('learnova_sync_faculty_assignments_into_schedules')) {
            learnova_sync_faculty_assignments_into_schedules($conn, $facultyUserId, $facultyDbId, $ayId);
        }
    }
}
