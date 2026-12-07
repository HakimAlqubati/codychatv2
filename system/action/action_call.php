<?php
require(__DIR__ . '/../config_session.php');

function initCall(){
	global $mysqli, $data, $setting;
	if (!setPost('target', 'call_type')){
		return;
	}
	$target = escape($_POST['target'], true);
	$call_type = escape($_POST['call_type'], true);
	$user = userDetails($target);
	if (function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$target, (int)$data['user_id'])){
		return boomError('cannot_contact');
	}
	if (!canInitCall($call_type)){
		return boomError('error');
	}
	if (!canCallUser($user)){
		return boomError('cannot_contact');
	}
	if (!callBalance($call_type)){
		return boomError('low_balance');
	}
	$check = $mysqli->query("SELECT * FROM boom_call WHERE call_hunter = '{$data['user_id']}' AND call_status < 2");
	if ($check->num_rows > 0){
		return boomError('already_action');
	}
	$call_room = random_int(100000, 999999);
	$mysqli->query("INSERT INTO boom_call (call_hunter, call_target, call_type, call_status, call_time, call_last, call_room) VALUES ('{$data['user_id']}', '$target', '$call_type', '0', '" . time() . "', '" . time() . "', '$call_room')");
	$last_id = $mysqli->insert_id;
	setUserCall(['call_id' => $last_id]);
	$mysqli->query("UPDATE boom_users SET ucall = '$last_id' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("UPDATE boom_users SET ucall = '$last_id', naction = naction + 1 WHERE user_id = '$target'");
	redisUpdateUser($data['user_id']);
	redisUpdateUser($target);
	$call = callDetails($last_id);
	$call['user_name'] = $user['user_name'];
	$call['user_tumb'] = $user['user_tumb'];
	$call['user_color'] = $user['user_color'];
	$html = boomTemplate('box/call_init', $call);
	return json_encode([
		'etype' => 'action',
		'efunc' => 'initCall',
		'edata' => [
			'data' => $html,
			'w' => $setting['call_width'] ?? 480,
			'h' => $setting['call_height'] ?? 500
		]
	]);
}

function cancelCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_hunter'] != $data['user_id']){
		return boomCode(0);
	}
	endCall($call, 0);
	return json_encode([
		'etype' => 'action',
		'efunc' => 'hideCall'
	]);
}

function acceptCallAction(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_target'] != $data['user_id']){
		return boomCode(0);
	}
	if (function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$call['call_target'], (int)$call['call_hunter'])){
		return boomCode(0);
	}
	if (!callActive($call)){
		return boomError('error');
	}
	acceptCall($call);
	setUserCall($call);
	$mysqli->query("UPDATE boom_users SET ucall = '{$call['call_id']}' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	$callData = callData($call['call_type']);
	return json_encode([
		'etype' => 'action',
		'efunc' => 'initCall',
		'edata' => [
			'data' => $callData['data'],
			'w' => $callData['w'],
			'h' => $callData['h']
		]
	]);
}

function declineCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_target'] != $data['user_id']){
		return boomCode(0);
	}
	endCall($call, 2);
	return boomCode(0);
}

function updateCall(){
	global $mysqli, $data;
	if (!isset($_SESSION[BOOM_PREFIX . 'call_id'])){
		return boomCode(0);
	}
	$id = $_SESSION[BOOM_PREFIX . 'call_id'];
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_hunter'] != $data['user_id']){
		return boomCode(0);
	}
	if (!callActive($call)){
		return boomCode(2, ['reason' => $call['call_reason']]);
	}
	$mysqli->query("UPDATE boom_call SET call_last = '" . time() . "' WHERE call_id = '{$call['call_id']}'");
	if ($call['call_status'] == 1){
		$callData = callData($call['call_type']);
		return boomCode(1, $callData);
	}
	return boomCode(0);
}

function updateIncomingCall(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(99);
	}
	if ($call['call_target'] != $data['user_id']){
		return boomCode(99);
	}
	if (!callActive($call)){
		return boomCode(99);
	}
	return boomCode(1);
}

function checkCall(){
	global $mysqli, $data;
	$call = incomingCallDetails();
	if (empty($call) || !callActive($call)){
		return boomCode(0);
	}
	if (function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$call['call_target'], (int)$call['call_hunter'])){
		return boomCode(0);
	}
	$hunter = userDetails($call['call_hunter']);
	if (empty($hunter)){
		return boomCode(0);
	}
	return boomCode(1, ['data' => [
		'id' => $call['call_id'],
		'avatar' => myAvatar($hunter['user_tumb']),
		'user_name' => $hunter['user_name'],
		'type' => callType($call['call_type'])
	]]);
}

function openCall(){
	global $mysqli, $data, $setting;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_hunter'] != $data['user_id'] && $call['call_target'] != $data['user_id']){
		return boomCode(0);
	}
	if (function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$call['call_target'], (int)$call['call_hunter'])){
		return boomCode(0);
	}
	if ($call['call_status'] != 1){
		return boomCode(0);
	}
	$response = [];
	if (agoraCall()){
		require BOOM_PATH . '/system/agora/src/RtcTokenBuilder.php';
		$token = RtcTokenBuilder::buildTokenWithUid($setting['call_appid'], $setting['call_secret'], $call['call_room'], $data['user_id'], RtcTokenBuilder::RolePublisher, time() + calMinutes($setting['call_max']));
		$response = [
			'appid' => $setting['call_appid'],
			'approom' => $call['call_room'],
			'apptoken' => $token,
			'appurl' => ''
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
			'appurl' => $setting['live_url']
		];
	}
	if (empty($response)){
		return boomCode(0);
	}
	return boomCode(1, ['data' => $response]);
}

function upgradeCall(){
	global $mysqli, $data, $setting;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_hunter'] != $data['user_id'] && $call['call_target'] != $data['user_id']){
		return boomCode(0);
	}
	if (!callActive($call)){
		endCall($call, 2);
		return boomCode(2);
	}
	$mysqli->query("UPDATE boom_call SET call_active = '" . time() . "' WHERE call_id = '{$call['call_id']}'");
	if (!updateUserCall()){
		return boomCode(0);
	}
	if (callExpired($call)){
		endCall($call, 4);
		return boomCode(4);
	}
	return boomCode(1);
}

function callUser(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$target = escape($_POST['id'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	return boomCode(1, [
		'user_name' => $user['user_name'],
		'user_tumb' => $user['user_tumb'],
		'user_color' => $user['user_color'],
	]);
}

function closeCallAction(){
	global $mysqli, $data;
	if (!setPost('id')){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	$reason = setPost('reason') ? escape($_POST['reason'], true) : 99;
	$call = callDetails($id);
	if (empty($call)){
		return boomCode(0);
	}
	if ($call['call_hunter'] != $data['user_id'] && $call['call_target'] != $data['user_id']){
		return boomCode(0);
	}
	endCall($call, $reason);
	return boomCode(1, ['ended' => true]);
}

if (isset($_POST['acu_init_call'])){
	echo initCall();
}
else if (isset($_POST['acu_cancel_call'])){
	echo cancelCall();
}
else if (isset($_POST['acu_accept_call']) || isset($_POST['accept_call'])){
	echo acceptCallAction();
}
else if (isset($_POST['acu_decline_call'])){
	echo declineCall();
}
else if (isset($_POST['acu_up_call'])){
	echo updateCall();
}
else if (isset($_POST['acu_update_incall'])){
	echo updateIncomingCall();
}
else if (isset($_POST['acu_check_call'])){
	echo checkCall();
}
else if (isset($_POST['acu_open_call'])){
	echo openCall();
}
else if (isset($_POST['acu_upg_call'])){
	echo upgradeCall();
}
else if (isset($_POST['acu_call_user'])){
	echo callUser();
}
else if (isset($_POST['acu_close_call'])){
	echo closeCallAction();
}
die();
?>
