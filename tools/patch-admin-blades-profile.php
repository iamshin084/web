<?php

$dir = dirname(__DIR__).'/resources/views/admin';
foreach (glob($dir.'/*.blade.php') ?: [] as $f) {
    $c = file_get_contents($f);
    $c = str_replace("window.location.href='profile.php'", "window.location.href='../profile'", $c);
    $c = str_replace("window.location.href = 'profile.php'", "window.location.href = '../profile'", $c);
    file_put_contents($f, $c);
    echo basename($f)." profile-js OK\n";
}
