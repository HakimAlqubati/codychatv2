<?php
require('session.php');
require('database.php');
require('controller.php');
require('function.php');
require('function_bus.php');
require('function_sranking.php');
require('settings.php');
require('function_redis.php');

if(checkRateLimit()){
	die();
}

if(!checkToken()){
	echo boomJson(array("check" => 99));
	die();
}
$mysqli = @new mysqli(BOOM_DHOST, BOOM_DUSER, BOOM_DPASS, BOOM_DNAME);
if (mysqli_connect_errno()){
	echo boomJson(array("check" => 199));
	die();
}
$pass = escape($_COOKIE[BOOM_PREFIX . 'utk']);
$ident = escape($_COOKIE[BOOM_PREFIX . 'userid'], true);
	
$data = getUserChatSession($ident, $pass);
if(empty($data)){
	echo boomJson(array("check" => 99));
	die();
}

if(!validSession()){
	echo boomJson(array("check" => 99));
	die();
}



define('BOOM_LANG', $data['user_language']);
require("language/" . BOOM_LANG . "/language.php");
require("language/" . BOOM_LANG . "/response.php");

date_default_timezone_set($data['user_timezone']);
if(isKicked($data) || isBanned($data)){
	echo boomJson(array("check" => 99));
	die();
}
session_write_close();

// Evaluate fingerprint sanctions before loading room details: a jailed account may be moved
// by fpRuntimeGuard(), and this poll must use the newly assigned prison-room ID.
$fpRuntimePath = __DIR__ . '/../addons/finger_print/system/runtime.php';
if (is_file($fpRuntimePath)) {
    require_once $fpRuntimePath;
    if (function_exists('fpAddonIsActive') && fpAddonIsActive()) {
        fpRuntimeGuard();
        fpEnforceCoreRequest();
    }
}

$room = roomDetails($data['user_roomid']);
if(empty($room)){
	echo boomJson(array("check" => 99));
	die();
}
?>