<?php
if (!defined('BOOM')) {
    die();
}
require_once __DIR__ . '/addons_function.php';
if (function_exists('aaFrameEnsureSchema')) {
    aaFrameEnsureSchema();
}
if (boomAllow(10)) {
    $ad = array(
        'name' => 'AA_photo_frame',
        'access' => 11,
        'custom1' => 70
    );
}
?>
