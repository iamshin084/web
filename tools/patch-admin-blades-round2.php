<?php

/**
 * Second pass: Location headers, form actions, JS URLs → /admin/* (no .php).
 */
$dir = dirname(__DIR__).'/resources/views/admin';
$files = glob($dir.'/*.blade.php') ?: [];

$replacements = [
    'header("Location: search.php");' => "header('Location: '.url('/admin/search')); exit();",
    'header("Location: upload.php");' => "header('Location: '.url('/admin/upload')); exit();",
    'header("Location: view-forms.php");' => "header('Location: '.url('/admin/view-forms')); exit();",
    "header('Location: view-forms.php'); exit();" => "header('Location: '.url('/admin/view-forms')); exit();",
    'header("Location: myfiles.php");' => "header('Location: '.url('/admin/myfiles')); exit();",
    'header("Location: archive.php");' => "header('Location: '.url('/admin/archive')); exit();",
    "header('Location: manage-faculty.php?msg=deleted');" => "header('Location: '.url('/admin/manage-faculty').'?msg=deleted');",
    "header('Location: manage-faculty.php');" => "header('Location: '.url('/admin/manage-faculty'));",
];

foreach ($files as $f) {
    $c = file_get_contents($f);
    foreach ($replacements as $from => $to) {
        $c = str_replace($from, $to, $c);
    }
    file_put_contents($f, $c);
    echo basename($f)." R2\n";
}

echo "Round2 base done.\n";
