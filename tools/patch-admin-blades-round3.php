<?php

$dir = dirname(__DIR__).'/resources/views/admin';
$files = glob($dir.'/*.blade.php') ?: [];

$global = [
    'action="search.php"' => 'action="search"',
    'action="upload.php"' => 'action="upload"',
    'action="view-forms.php"' => 'action="view-forms"',
    'action="upload-forms.php"' => 'action="upload-forms"',
    'action="archive.php"' => 'action="archive"',
    '`search.php?q=' => '`search?q=',
    "document.getElementById('confirmArchive').href = `archive.php?id=" => "document.getElementById('confirmArchive').href = `archive?id=",
    'confirmArchiveBtn.href = `archive.php?id=' => 'confirmArchiveBtn.href = `archive?id=',
    'fetch(`get-faculty-performance.php?' => 'fetch(`/legacy/get-faculty-performance.php?',
];

foreach ($files as $f) {
    $c = file_get_contents($f);
    foreach ($global as $from => $to) {
        $c = str_replace($from, $to, $c);
    }
    file_put_contents($f, $c);
    echo basename($f)." R3\n";
}

$ms = $dir.'/manage-students.blade.php';
if (is_file($ms)) {
    $c = file_get_contents($ms);
    $c = str_replace('manage-students.php?', 'manage-students?', $c);
    file_put_contents($ms, $c);
    echo "manage-students AJAX fixed\n";
}

echo "Round3 done.\n";
