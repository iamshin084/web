<?php

$f = dirname(__DIR__).'/resources/views/admin/manage-academic-years.blade.php';
$lines = file($f);
$new = array_slice($lines, 396);
file_put_contents($f, implode('', $new));
echo "Stripped, new first line: ".substr($new[0] ?? '', 0, 40)."\n";
