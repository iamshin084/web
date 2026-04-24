<?php

$f = dirname(__DIR__).'/resources/views/admin/manage-academic-years.blade.php';
$lines = file($f);
$chunk = array_slice($lines, 0, 395);
file_put_contents(dirname(__DIR__).'/app/Support/_may_extract.php', implode('', $chunk));
echo 'OK '.count($chunk)." lines\n";
