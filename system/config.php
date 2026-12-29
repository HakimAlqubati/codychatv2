<?php
require('session.php');
require('database.php');
require('controller.php');
require('function.php');
require('function_all.php');
require('function_bus.php');
require('function_sranking.php');
require('settings.php');
require('function_redis.php');

if(checkRateLimit()){
	die();
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli(BOOM_DHOST, BOOM_DUSER, BOOM_DPASS, BOOM_DNAME);
if (mysqli_connect_errno() || BOOM_INSTALL != 1) {
	if(BOOM_INSTALL != 1){
		$chat_install = 2;
	}
	else{
		$chat_install = 3;
	}
}
else{
	$chat_install = 1;
	$data = [];
	if(isset($_COOKIE[BOOM_PREFIX . 'userid'], $_COOKIE[BOOM_PREFIX . 'utk'])){
		$ident = escape($_COOKIE[BOOM_PREFIX . 'userid'], true);
		$pass = escape($_COOKIE[BOOM_PREFIX . 'utk']);
		$data = getUserSession($ident, $pass);
		if(empty($data)){
			clearUserSession();
		}
		else if(!validSession()){
			$data = [];
			clearUserSession();
		}
	}
	define('BOOM_LANG', getLanguage());
	require("language/" . BOOM_LANG . "/language.php");
	require("language/" . BOOM_LANG . "/response.php");
}
if($chat_install == 1){
	date_default_timezone_set("{$setting['timezone']}");
}
else {
	date_default_timezone_set("America/Toronto");
}

if($chat_install == 1 && !empty($data['user_id'])) {
    $fpRuntimePath = __DIR__ . '/../addons/finger_print/system/runtime.php';
    if (is_file($fpRuntimePath)) {
        require_once $fpRuntimePath;
        if (function_exists('fpAddonIsActive') && fpAddonIsActive()) {
            fpRuntimeGuard();
        }
    }
}
?>