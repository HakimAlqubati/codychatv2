<?php
require(__DIR__ . '/../config_session.php');

function addGroupCall(){
	global $mysqli, $data, $setting;
	if (!setPost('name', 'type')){
		return;
	}
	$name = escape($_POST['name']);
	$call_type = escape($_POST['type'], true);
	$password = isset($_POST['password']) ? escape($_POST['password']) : '';
	$access = isset($_POST['access']) ? escape($_POST['access'], true) : 0;
	if (!canCreateGroupCall()){
		return boomCode(0);
	}
	if (!canGroupCallType($call_type)){
		return boomCode(0);
	}
	if ($name == ''){
		return boomError('error');
	}
	$call_room = random_int(100000, 999999);
	$mysqli->query("INSERT INTO boom_group_call (call_name, call_creator, call_type, call_room, call_password, call_access, call_date) VALUES ('$name', '{$data['user_id']}', '$call_type', '$call_room', '$password', '$access', '" . time() . "')");
	$last_id = $mysqli->insert_id;
	$mysqli->query("INSERT INTO boom_call_user (croom, cuser, cdate) VALUES ('$last_id', '{$data['user_id']}', '" . time() . "')");
	setUserGroupCall(['call_id' => $last_id, 'call_password' => $password]);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchClick('gcall_option')
	);
}

function saveGroupCall(){
	global $mysqli, $data;
	if (!setPost('id', 'name')){
		return;
	}
	$id = escape($_POST['id'], true);
	$name = escape($_POST['name']);
	$password = isset($_POST['password']) ? escape($_POST['password']) : '';
	$access = isset($_POST['access']) ? escape($_POST['access'], true) : 0;
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if (!canEditCall($call)){
		return boomCode(0);
	}
	if ($name == ''){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_group_call SET call_name = '$name', call_password = '$password', call_access = '$access' WHERE call_id = '$id'");
	return batch(
		batchHideModal(),
		batchSuccess('saved'),
		batchClick('gcall_option')
	);
}

function joinGroupCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$key = isset($_POST['password']) ? escape($_POST['password']) : '';
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomError('error');
	}
	if (!callAccess($call)){
		return boomError('error');
	}
	if (!canGroupCall()){
		return boomCode(0);
	}
	if ($call['call_password'] != '' && $call['call_password'] != $key){
		return boomError('wrong_pass');
	}
	if (callBanned($call['call_id'])){
		return boomError('error');
	}
	$check = $mysqli->query("SELECT * FROM boom_call_user WHERE croom = '$id' AND cuser = '{$data['user_id']}'");
	if ($check->num_rows < 1){
		$mysqli->query("INSERT INTO boom_call_user (croom, cuser, cdate) VALUES ('$id', '{$data['user_id']}', '" . time() . "')");
	}
	setUserGroupCall($call);
	$callData = groupCallData($call['call_type']);
	return batch(
		batchHideModal(),
		batchAction('initCall', $callData)
	);
}

function openGroupCall(){
	global $mysqli, $data, $setting;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if (!validGroupCall($call)){
		if (callAccess($call)){
			setUserGroupCall($call);
		}
		else {
			return boomCode(0);
		}
	}
	if (!canGroupCall()){
		return boomCode(0);
	}
	$mysqli->query("UPDATE boom_group_call SET call_active = '" . time() . "' WHERE call_id = '$id'");
	$mysqli->query("UPDATE boom_call_user SET cdate = '" . time() . "' WHERE croom = '$id' AND cuser = '{$data['user_id']}'");
	$response = [];
	if (agoraCall()){
		require BOOM_PATH . '/system/agora/src/RtcTokenBuilder.php';
		$token = RtcTokenBuilder::buildTokenWithUid($setting['call_appid'], $setting['call_secret'], $call['call_room'], $data['user_id'], RtcTokenBuilder::RolePublisher, time() + calMinutes($setting['call_max']));
		$response = [
			'appid' => $setting['call_appid'],
			'approom' => $call['call_room'],
			'apptoken' => $token,
			'appurl' => '',
			'appowner' => $call['call_creator']
		];
	}
	else if (livekitCall()){
		require BOOM_PATH . '/system/livekit/autoload.php';
		$tokenOptions = (new \Agence104\LiveKit\AccessTokenOptions())
			->setIdentity($data['user_id'])
			->setTtl(calMinutes($setting['call_max']));
		$videoGrant = new \Agence104\LiveKit\VideoGrant();
		$videoGrant->setRoomJoin(true);
		$videoGrant->setRoomName($call['call_room']);
		$videoGrant->setCanPublish(true);
		$videoGrant->setCanSubscribe(true);
		$token = (new \Agence104\LiveKit\AccessToken($setting['live_appid'], $setting['live_secret']))
			->init($tokenOptions)
			->setGrant($videoGrant)
			->toJwt();
		$response = [
			'appid' => $setting['live_appid'],
			'approom' => $call['call_room'],
			'apptoken' => $token,
			'appurl' => $setting['live_url'],
			'appowner' => $call['call_creator']
		];
	}
	if (empty($response)){
		return boomCode(0);
	}
	return boomCode(1, ['data' => $response]);
}

function upgradeGroupCall(){
	global $mysqli, $data, $setting;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if (!validGroupCall($call)){
		return boomCode(0);
	}
	if (!updateUserCall()){
		return boomCode(0);
	}
	$mysqli->query("UPDATE boom_group_call SET call_active = '" . time() . "' WHERE call_id = '$id'");
	$mysqli->query("UPDATE boom_call_user SET cdate = '" . time() . "' WHERE croom = '$id' AND cuser = '{$data['user_id']}'");
	if (expiredCall($call)){
		return boomCode(2);
	}
	return boomCode(1);
}

function banCallUser(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if (!canEditCall($call)){
		return boomCode(0);
	}
	$target = isset($_POST['target']) ? escape($_POST['target'], true) : 0;
	if ($target > 0){
		$mysqli->query("INSERT INTO boom_call_action (call_room, hunter, target, action_time) VALUES ('$id', '{$data['user_id']}', '$target', '" . time() . "')");
		$mysqli->query("UPDATE boom_users SET ugcall = '$id' WHERE user_id = '$target'");
		$mysqli->query("DELETE FROM boom_call_user WHERE croom = '$id' AND cuser = '$target'");
		redisUpdateUser($target);
		return boomSuccess('action_complete');
	}
	return boomCode(0);
}

function callGroupUser(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id_list = $_POST['id'];
	if (!is_array($id_list)){
		return boomCode(0);
	}
	$users = [];
	foreach ($id_list as $uid){
		$uid = escape($uid, true);
		if ($uid > 0){
			$user = userDetails($uid);
			if (!empty($user)){
				$users[] = [
					'user_id' => $user['user_id'],
					'user_name' => $user['user_name'],
					'avatar' => myAvatar($user['user_tumb']),
					'user_color' => $user['user_color'],
				];
			}
		}
	}
	return boomCode(1, ['data' => $users]);
}

function closeGroupCallAction(){
	global $mysqli, $data;
	if (!setPost('id')){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	$reason = setPost('reason') ? escape($_POST['reason'], true) : 99;
	$call = groupCallDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if (!validGroupCall($call)){
		return boomCode(0);
	}
	if (!canEditCall($call)){
		return boomCode(0);
	}
	$mysqli->query("UPDATE boom_group_call SET call_status = '2', call_reason = '$reason' WHERE call_id = '$id'");
	return boomCode(1, ['ended' => true]);
}

if (isset($_POST['svu_add_gcall'])){
	echo addGroupCall();
}
else if (isset($_POST['svu_gcall'])){
	echo saveGroupCall();
}
else if (isset($_POST['acu_join_gcall'])){
	echo joinGroupCall();
}
else if (isset($_POST['acu_open_gcall'])){
	echo openGroupCall();
}
else if (isset($_POST['acu_up_gcall'])){
	echo upgradeGroupCall();
}
else if (isset($_POST['acu_ban_call']) || isset($_POST['acs_del_gcall'])){
	echo banCallUser();
}
else if (isset($_POST['acu_gcall_user'])){
	echo callGroupUser();
}
else if (isset($_POST['acu_close_call'])){
	echo closeGroupCallAction();
}
die();
?>
