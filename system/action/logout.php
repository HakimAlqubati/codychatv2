<?php
require(__DIR__ . '/../config_session.php');

if(isset($_POST['acu_logout'])){
	clearUserSession();
	$mysqli->query("UPDATE `boom_users` SET `user_roomid` = '0', user_move = '" . time() . "', user_role = '0' WHERE `user_id` = '{$data["user_id"]}'");
	if(isGuest($data)){
		softGuestDelete($data);
	}
	redisUpdateUser($data['user_id']);
	echo boomReload();
	die();	
}
if(isset($_POST['acu_overwrite'])){
	clearUserSession();
	redisUpdateUser($data['user_id']);
	echo boomReload();
	die();
}
if(isset($_POST['acu_logouts'])){
	updateUserSession($data, true);
	redisUpdateUser($data['user_id']);
	echo batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
	die();
}
?>