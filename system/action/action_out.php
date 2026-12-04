<?php
require(__DIR__ . '/../config_out.php');

function kickStatus(){
	global $mysqli, $data;
	if(!isKicked($data)){
		if($data['user_kick'] > 0){
			$mysqli->query("UPDATE boom_users SET user_kick = 0 WHERE user_id = '{$data['user_id']}'");
			redisUpdateUser($data['user_id']);
		}
		return boomReload();
	}
}
function maintenanceStatus(){
	global $setting;
	if($setting['maint_mode'] == 0){
		return boomReload();
	}
}


if(isset($_POST['acu_kick'])){
	echo kickStatus();
	die();
}
if(isset($_POST['acu_maint'])){
	echo maintenanceStatus();
	die();
}
?>