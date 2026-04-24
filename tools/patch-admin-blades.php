<?php

/**
 * One-time patches for copied legacy PHP → admin/*.blade.php (paths, auth, base URL).
 */
$dir = dirname(__DIR__).'/resources/views/admin';
$files = glob($dir.'/*.blade.php') ?: [];

$loginHeaderPatterns = [
    'header("Location: auth/login.php");',
    "header('Location: auth/login.php');",
    'header("Location: auth/login.php"); exit();',
    "header('Location: auth/login.php'); exit();",
];

foreach ($files as $f) {
    $c = file_get_contents($f);

    $c = str_replace("require_once 'config/db.php';", "require_once public_path('legacy/config/db.php');", $c);
    $c = str_replace("require_once 'includes/shs_schema.php';", "require_once public_path('legacy/includes/shs_schema.php');", $c);
    $c = str_replace("require_once __DIR__ . '/config/db.php';", "require_once public_path('legacy/config/db.php');", $c);
    $c = str_replace("require_once __DIR__ . '/includes/shs_schema.php';", "require_once public_path('legacy/includes/shs_schema.php');", $c);

    $c = str_replace("require 'PHPMailer/src/Exception.php';", "require public_path('legacy/PHPMailer/src/Exception.php');", $c);
    $c = str_replace("require 'PHPMailer/src/PHPMailer.php';", "require public_path('legacy/PHPMailer/src/PHPMailer.php');", $c);
    $c = str_replace("require 'PHPMailer/src/SMTP.php';", "require public_path('legacy/PHPMailer/src/SMTP.php');", $c);

    $c = str_replace("include __DIR__ . '/includes/faculty-sidebar.php';", "include public_path('legacy/includes/faculty-sidebar.php');", $c);

    foreach ($loginHeaderPatterns as $p) {
        $c = str_replace($p, "header('Location: '.url('/login')); exit();", $c);
    }

    if (str_contains($c, '<base href="{{ url(\'/admin/\') }}">') === false) {
        $c = preg_replace('/<head>/i', "<head>\n    <base href=\"{{ url('/admin/') }}\">", $c, 1);
    }

    $c = str_replace('href="admin.php"', 'href="../dashboard"', $c);
    $c = str_replace("href='admin.php'", "href='../dashboard'", $c);

    $c = str_replace('href="profile.php"', 'href="../profile"', $c);

    $map = [
        'manage-academic-years.php' => 'manage-academic-years',
        'create-faculty-account.php' => 'create-faculty-account',
        'manage-faculty.php' => 'manage-faculty',
        'manage-faculty-assignments.php' => 'manage-faculty-assignments',
        'manage-programs.php' => 'manage-programs',
        'manage-academic-structure.php' => 'manage-academic-structure',
        'manage-students.php' => 'manage-students',
        'teachers-performance.php' => 'teachers-performance',
        'myfiles.php' => 'myfiles',
        'view-forms.php' => 'view-forms',
        'archive.php' => 'archive',
        'upload.php' => 'upload',
        'search.php' => 'search',
    ];

    foreach ($map as $file => $key) {
        $c = str_replace('href="'.$file.'"', 'href="'.$key.'"', $c);
        $c = str_replace("href='".$file."'", "href='".$key."'", $c);
    }

    $c = str_replace('href="upload-forms.php?forms=1"', 'href="upload-forms?forms=1"', $c);

    $c = preg_replace_callback(
        '#<a\s+href="auth/logout\.php"([^>]*)>(.*?)</a>#s',
        static function (array $m): string {
            $attrs = $m[1];
            $inner = $m[2];

            return '<form method="POST" action="{{ route(\'logout\') }}" class="d-inline"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit"'.$attrs.'>'.$inner.'</button></form>';
        },
        $c
    );

    file_put_contents($f, $c);
    echo basename($f)." OK\n";
}

echo "Done.\n";
