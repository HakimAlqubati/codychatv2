<?php
require(__DIR__ . '/../config_session.php');

function adminCancelCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	if (!isStaff($data)){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	endAllCall(1);
	return boomSuccess('action_complete');
}

function reloadCall(){
	global $mysqli, $data;
	if (!isStaff($data)){
		return;
	}
	$list = listAdminCall();
	return boomCode(1, $list);
}

function reloadGroupCall(){
	global $mysqli, $data;
	if (!isStaff($data)){
		return;
	}
	$list = listAdminGroupCall();
	return boomCode(1, $list);
}

if (isset($_POST['acs_drop_call'])){
	echo adminCancelCall();
}
else if (isset($_POST['acs_reload_call'])){
	echo reloadCall();
}
else if (isset($_POST['acs_reload_gcall'])){
	echo reloadGroupCall();
}
die();
?>
