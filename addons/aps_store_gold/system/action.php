<?php
$pversion = PHP_MAJOR_VERSION . PHP_MINOR_VERSION;
$boom_version = ((int)$pversion >= 82) ? 'php82' : 'php81';
require __DIR__ . '/action/' . $boom_version . '/action.php';
?>
