<?php

/**
 * Normalize stored submission file_path values to a URL under public/.
 */
if (! function_exists('learnova_submissions_public_file_url')) {
    function learnova_submissions_public_file_url(?string $filePath): ?string
    {
        if ($filePath === null) {
            return null;
        }
        $p = str_replace('\\', '/', trim($filePath));
        if ($p === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $p)) {
            return $p;
        }
        $p = preg_replace('#^(\.\./)+#', '', $p);
        // Student API uploads live under public/learnova_api/uploads/assignments/
        if (str_starts_with($p, 'uploads/assignments/')) {
            return asset('learnova_api/'.$p);
        }
        if (str_starts_with($p, 'uploads/')) {
            return asset($p);
        }
        if (str_starts_with($p, 'learnova_api/')) {
            return asset($p);
        }
        if (str_starts_with($p, '/')) {
            return url($p);
        }

        return asset('learnova_api/uploads/assignments/'.basename($p));
    }
}
