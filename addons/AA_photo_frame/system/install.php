<?php
if(!defined('BOOM') || !isset($mysqli) || !boomAllow(10)){
    die();
}
$ad = array(
    'name' => 'AA_photo_frame',
    'access' => 11,
    'custom1' => 70
);
require_once __DIR__ . '/addons_function.php';
if(!function_exists('aaFrameEnsureSchema') || !aaFrameEnsureSchema()){
    $ad = array();
    die('Photo frame database setup failed.');
}
?>
