<?php
require(__DIR__ . '/../config_session.php');

function adminCancelCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return boomError('error');
	}
	if (!isStaff($data)){
		return boomError('error');
	}
	$id = escape($_POST['id'], true);
	endAllCall(1);
	return batch(
		batchContent('admin_calls', listAdminCall()),
		batchContent('admin_group_calls', listAdminGroupCall()),
		batchSuccess('action_complete')
	);
}

function reloadCall(){
	global $mysqli, $data;
	if (!isStaff($data)){
		return boomError('error');
	}
	$list = listAdminCall();
	return batch(
		batchContent('admin_calls', $list)
	);
}

function reloadGroupCall(){
	global $mysqli, $data;
	if (!isStaff($data)){
		return boomError('error');
	}
	$list = listAdminGroupCall();
	return batch(
		batchContent('admin_group_calls', $list)
	);
}

if (isset($_POST['acs_drop_call'])){
	echo adminCancelCall();
	die();
}
else if (isset($_POST['acs_reload_call'])){
	echo reloadCall();
	die();
}
else if (isset($_POST['acs_reload_gcall'])){
	echo reloadGroupCall();
	die();
}
die();
?>
