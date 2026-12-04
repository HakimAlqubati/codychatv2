<?php
require('session.php');
require('database.php');
require('controller.php');
require('function.php');
require('function_bus.php');
require('function_sranking.php');
require('load_settings.php');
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

$fpRuntime = BOOM_PATH . '/addons/finger_print/system/runtime.php';
if (is_file($fpRuntime)) { require_once $fpRuntime; if (function_exists('fpRuntimeGuard')) fpRuntimeGuard(); }

$room = roomDetails($data['user_roomid']);
if(empty($room)){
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
?>