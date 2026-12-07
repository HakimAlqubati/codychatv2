<?php
if(!defined('BOOM')){
    die();
}
$ad = array(
    'name' => 'private_status',
    'access' => 0,
    'custom1' => 1, // master enable
    'custom2' => 1, // typing indicator
    'custom3' => 1, // online now
    'custom4' => 1, // last seen
    'custom5' => 1, // delivered double check
    'custom6' => 1, // blue read checks
    'custom7' => 1, // read label
    'custom8' => 'all', // presence visibility: all or friends
    'custom9' => 0, // minimum viewer rank
);
require_once __DIR__ . '/addons_function.php';
if(isset($mysqli) && $mysqli instanceof mysqli){
    psEnsureTables();
}
?>
