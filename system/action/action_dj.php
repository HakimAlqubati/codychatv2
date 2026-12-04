<?php
require(__DIR__ . '/../config_session.php');

function addUserDj(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	if (!canManageDj()){
		return boomCode(0);
	}
	$target = escape($_POST['target']);
	$check = $mysqli->query("SELECT * FROM boom_users WHERE user_name = '$target'");
	if ($check->num_rows < 1){
		return boomError('no_user');
	}
	$user = $check->fetch_assoc();
	$mysqli->query("UPDATE boom_users SET user_dj = '1' WHERE user_id = '{$user['user_id']}'");
	redisUpdateUser($user['user_id']);
	$user['user_dj'] = 1;
	$dj_html = boomTemplate('element/admin_dj', $user);
	return batch(
		batchHideModal(),
		batchPrepend('dj_listing', $dj_html),
		batchRemoveEmptyZone('dj_listing'),
		batchSuccess('action_complete')
	);
}

function removeUserDj(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	if (!canManageDj()){
		return boomCode(0);
	}
	$target = escape($_POST['target'], true);
	$mysqli->query("UPDATE boom_users SET user_dj = '0', user_onair = '0' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchDelete('djuser' . $target),
		batchSuccess('action_complete')
	);
}

function setUserOnAir(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	if (!canManageDj()){
		return boomCode(0);
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	$new_onair = $user['user_onair'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_users SET user_onair = '$new_onair' WHERE user_id = '$target'");
	redisUpdateUser($target);
	if ($new_onair == 1) {
		return batch(
			batchAddClass('dj' . $target, 'success'),
			batchSuccess('action_complete')
		);
	} else {
		return batch(
			batchRemoveClass('dj' . $target, 'success'),
			batchSuccess('action_complete')
		);
	}
}

function setOnAir(){
	global $mysqli, $data;
	if ($data['user_dj'] != 1){
		return boomCode(0);
	}
	$new_onair = $data['user_onair'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_users SET user_onair = '$new_onair' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	return boomSuccess('action_complete');
}

if (isset($_POST['acs_add_dj'])){
	echo addUserDj();
}
if (isset($_POST['acs_del_dj'])){
	echo removeUserDj();
}
if (isset($_POST['acs_set_onair'])){
	echo setUserOnAir();
}
if (isset($_POST['acu_set_onair'])){
	echo setOnAir();
}
die();
?>
