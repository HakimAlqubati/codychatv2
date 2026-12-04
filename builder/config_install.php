<?php
require(__DIR__ . '/../system/database.php');
require(__DIR__ . '/../system/load_settings.php');
require(__DIR__ . '/../system/controller.php');
require(__DIR__ . '/../system/function.php');
require(__DIR__ . '/../system/function_all.php');
require(__DIR__ . '/../system/function_bus.php');
require(__DIR__ . '/../system/function_redis.php');

function codyInstallRequestAllowed($requiredState, $checkValue = null){
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		return false;
	}
	if (!defined('BOOM_INSTALL') || BOOM_INSTALL !== $requiredState) {
		return false;
	}
	if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
		return false;
	}
	if ($checkValue !== null && ($_POST['check'] ?? null) !== $checkValue) {
		return false;
	}
	return true;
}
?>