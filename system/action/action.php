<?php
require(__DIR__ . '/../config_session.php');
require(__DIR__ . '/gen.php');

 

function muteAccount($id, $delay, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(isMuted($user)){
		return boomError('already_action');
	}
	if(!validMute($delay)){
		return boomError('error');
	}
	systemMute($user, $delay);
	boomNotify('mute', array('target'=> $user['user_id'], 'source'=> 'mute', 'reason'=> $reason, 'delay'=> $delay, 'icon'=> 'action'));
	boomHistory('mute', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	boomConsole('mute', array('target'=> $user['user_id'], 'reason'=>$reason, 'delay'=> $delay));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function ghostAccount($id, $delay, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canGhostUser($user)){
		return boomError('cannot_user');
	}
	if(isGhosted($user)){
		return boomError('already_action');
	}
	if(!validGhost($delay)){
		return boomError('error');
	}
	systemGhost($user, $delay);
	boomHistory('ghost', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	boomConsole('ghost', array('target'=> $user['user_id'], 'reason'=>$reason, 'delay'=> $delay));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function muteAccountMain($id, $delay, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(isMuted($user) || isMainMuted($user)){
		return boomError('already_action');
	}
	systemMainMute($user, $delay);
	boomNotify('main_mute', array('target'=> $user['user_id'], 'source'=> 'mute', 'reason'=> $reason, 'delay'=> $delay, 'icon'=> 'action'));
	boomHistory('main_mute', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	boomConsole('main_mute', array('target'=> $user['user_id'], 'reason'=>$reason, 'delay'=> $delay));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function muteAccountPrivate($id, $delay, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(isMuted($user) || isPrivateMuted($user)){
		return boomError('already_action');
	}
	systemPrivateMute($user, $delay);
	boomNotify('private_mute', array('target'=> $user['user_id'], 'source'=> 'mute', 'reason'=> $reason, 'delay'=> $delay, 'icon'=> 'action'));
	boomHistory('private_mute', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	boomConsole('private_mute', array('target'=> $user['user_id'], 'reason'=>$reason, 'delay'=> $delay));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function kickAccount($id, $delay, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canKickUser($user)){
		return boomError('cannot_user');
	}
	if(isKicked($user)){
		return boomError('already_action');
	}
	if(!validKick($delay)){
		return boomError('error');
	}
	systemKick($user, $delay, $reason);
	boomConsole('kick', array('target'=> $user['user_id'], 'reason'=>$reason, 'delay'=> $delay));
	boomHistory('kick', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function warnAccount($id, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(!canWarnUser($user)){
		return boomError('cannot_user');
	}
	if(isWarned($user)){
		return boomError('already_action');
	}
	systemWarn($user, $reason);
	boomConsole('warn', array('target'=> $user['user_id'], 'reason'=> $reason));
	boomHistory('warn', array('target'=> $user['user_id'], 'reason'=> $reason));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function banAccount($id, $reason = ''){
	global $mysqli;
	$user = userDetails($id);
	if(!canBanUser($user)){
		return boomError('cannot_user');
	}
	if(isBanned($user)){
		return boomError('already_action');
	}
	systemBan($user, $reason);
	boomConsole('ban', array('target'=> $user['user_id'], 'custom'=>$user['user_ip'], 'reason'=> $reason));
	boomHistory('ban', array('target'=> $user['user_id'], 'reason'=> $reason));
	return batch(
		batchDelete('im_banned'),
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

 

function unmuteAccount($id){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(!isMuted($user)){
		return boomError('already_action');
	}
	systemUnmute($user);
	boomNotify('unmute', array('target'=> $user['user_id'], 'source'=> 'mute', 'icon'=> 'raction'));
	boomConsole('unmute', array('target'=> $user['user_id']));
	return batch(
		batchDelete('im_muted'),
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}
function unghostAccount($id){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canGhostUser($user)){
		return boomError('cannot_user');
	}
	if(!isGhosted($user)){
		return boomError('already_action');
	}
	systemUnghost($user);
	boomConsole('unghost', array('target'=> $user['user_id']));
	return batch(
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}
function unmuteAccountMain($id){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(!isMainMuted($user)){
		return boomError('already_action');
	}
	systemMainUnmute($user);
	boomNotify('main_unmute', array('target'=> $user['user_id'], 'source'=> 'mute', 'icon'=> 'raction'));
	boomConsole('main_unmute', array('target'=> $user['user_id']));
	return batch(
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}
function unmuteAccountPrivate($id){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canMuteUser($user)){
		return boomError('cannot_user');
	}
	if(!isPrivateMuted($user)){
		return boomError('already_action');
	}
	systemPrivateUnmute($user);
	boomNotify('private_unmute', array('target'=> $user['user_id'], 'source'=> 'mute', 'icon'=> 'raction'));
	boomConsole('private_unmute', array('target'=> $user['user_id']));
	return batch(
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}
function unkickAccount($id){
	global $mysqli;
	$user = userDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canKickUser($user)){
		return boomError('cannot_user');
	}
	if(!isKicked($user)){
		return boomError('already_action');
	}
	systemUnkick($user);
	boomConsole('unkick', array('target'=> $user['user_id']));
	return batch(
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}
function unbanAccount($id){
	$user = userDetails($id);
	if(!canBanUser($user)){
		return boomError('cannot_user');
	}
	if(!isBanned($user)){
		return boomError('already_action');
	}
	systemUnban($user);
	boomConsole('unban', array('target'=> $user['user_id'], 'custom'=> $user['user_ip']));
	return batch(
		batchHideModal(),
		batchDelete('foundaction' . $id),
		batchSuccess('action_complete')
	);
}

 

function blockRoom($id, $delay, $reason = ''){
	global $mysqli, $data;
	$user = userRoomDetails($id);
	if(empty($user)){
		return 3;
	}
	if(!canRoomAction($user, 5, 2)){
		return 0;
	}
	if(!validBlock($delay)){
		return 0;
	}
	$endblock = calMinutesUp($delay);
	$mysqli->query("UPDATE boom_users SET user_action = user_action + 1, user_roomid = '0' WHERE user_id = '$id' AND user_roomid = '{$data['user_roomid']}'");
	$checkroom = $mysqli->query("SELECT * FROM boom_room_action WHERE action_room = '{$data['user_roomid']}' AND action_user = '$id'");
	if($checkroom->num_rows > 0){
		$mysqli->query("UPDATE boom_room_action SET action_blocked = '$endblock' WHERE action_user = '$id' AND action_room = '{$data['user_roomid']}'");
	}
	else {
		$mysqli->query("INSERT INTO boom_room_action ( action_room , action_user, action_blocked ) VALUES ('{$data['user_roomid']}', '$id', '$endblock')");
	}
	boomConsole('room_block', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	$user['user_roomid'] = $data['user_roomid'];
	blockLog($user);
	redisUpdateUser($user['user_id']);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function muteRoom($id, $delay, $reason = ''){
	global $mysqli, $data;
	$user = userRoomDetails($id);
	if(empty($user)){
		return 3;
	}
	if(!canRoomAction($user, 4, 2)){
		return 0;
	}
	if(!validMute($delay)){
		return 0;
	}
	$endmute = calMinutesUp($delay);
	$mysqli->query("UPDATE boom_users SET room_mute = '$endmute' WHERE user_id = '$id' AND user_roomid = '{$data['user_roomid']}'");
	$checkroom = $mysqli->query("SELECT * FROM boom_room_action WHERE action_room = '{$data['user_roomid']}' AND action_user = '$id'");
	if($checkroom->num_rows > 0){
		$mysqli->query("UPDATE boom_room_action SET action_muted = '$endmute' WHERE action_user = '$id' AND action_room = '{$data['user_roomid']}'");
	}
	else {
		$mysqli->query("INSERT INTO boom_room_action ( action_room , action_user, action_muted ) VALUES ('{$data['user_roomid']}', '$id', '$endmute')");
	}
	boomConsole('room_mute', array('target'=> $user['user_id'], 'delay'=> $delay, 'reason'=> $reason));
	$user['user_roomid'] = $data['user_roomid'];
	muteLog($user);
	redisUpdateUser($user['user_id']);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

 

function unblockRoom($id){
	global $mysqli, $data;
	$user = userRoomDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canRoomAction($user, 5, 2)){
		return boomError('cannot_user');
	}
	$mysqli->query("UPDATE boom_room_action SET action_blocked = '0' WHERE action_room = '{$data['user_roomid']}' AND action_user = '$id'");
	boomConsole('room_unblock', array('target'=> $user['user_id']));
	if(setPost('setting')){
		return batch(
			batchDelete('ruaction' . $id),
			batchSuccess('action_complete')
		);
	}
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function unmuteRoom($id){
	global $mysqli, $data;
	$user = userRoomDetails($id);
	if(empty($user)){
		return boomError('no_user');
	}
	if(!canRoomAction($user, 4, 2)){
		return boomError('cannot_user');
	}
	else{
		$mysqli->query("UPDATE boom_users SET room_mute = 0 WHERE user_id = '$id' AND user_roomid = '{$data['user_roomid']}'");
		$mysqli->query("UPDATE boom_room_action SET action_muted = '0' WHERE action_room = '{$data['user_roomid']}' AND action_user = '$id'");
		boomConsole('room_unmute', array('target'=> $user['user_id']));
		redisUpdateUser($user['user_id']);
		if(setPost('setting')){
			return batch(
				batchDelete('ruaction' . $id),
				batchSuccess('action_complete')
			);
		}
		return batch(
			batchHideModal(),
			batchSuccess('action_complete')
		);
	}
}
function removeRoomStaff($target){
	global $mysqli, $setting, $data;
	$user = userRoomDetails($target);
	if(!canEditRoom()){
		return boomError('error');
	}
	if(!betterRole($user['room_ranking']) && !boomAllow($setting['can_raction'])){
		return boomError('cannot_user');
	}
	$mysqli->query("DELETE FROM boom_room_staff WHERE room_staff = '{$user['user_id']}' AND room_id = '{$data['user_roomid']}'");
	$mysqli->query("UPDATE boom_users SET user_role = 0 WHERE user_id = '{$user['user_id']}' AND user_roomid = '{$data['user_roomid']}'");
	boomConsole('change_room_rank', array('target'=> $user['user_id'], 'rank'=>0));
	redisUpdateUser($user['user_id']);
	return batch(
		batchDelete('roomstaff' . $user['user_id']),
		batchSuccess('action_complete')
	);
}

if(isset($_POST['acs_del_action'])){
	
	if(!setPost('action', 'target')){
		die();
	}
	
	$action = escape($_POST['action']);
	$target = escape($_POST['target'], true);
	$result = boomCode(0);

	if($action == 'unban'){
		$result = unbanAccount($target);
	}
	else if($action == 'unmute'){
		$result = unmuteAccount($target);
	}
	else if($action == 'unghost'){
		$result = unghostAccount($target);
	}
	else if($action == 'main_unmute'){
		$result = unmuteAccountMain($target);
	}
	else if($action == 'private_unmute'){
		$result = unmuteAccountPrivate($target);
	}
	else if($action == 'room_unblock'){
		$result = unblockRoom($target);
	}
	else if($action == 'room_unmute'){
		$result = unmuteRoom($target);
	}
	else if($action == 'unkick'){
		$result = unkickAccount($target);
	}
	else if($action == 'remove_room_rank'){
		$result = removeRoomStaff($target);
	}
	
	echo $result;
	die();
}

if(isset($_POST['acs_add_action'])){
	
	if(!setPost('action','target','reason')){
		die();
	}
	
	$action = escape($_POST['action']);
	$target = escape($_POST['target'], true);
	$reason = escape($_POST['reason']);
	$delay = 0;

	if(isset($_POST['delay'])){
		$delay = escape($_POST['delay'], true);
	}

	$result = boomCode(0);

	if($delay > 0){

		if($action == 'kick'){
			$result = kickAccount($target, $delay, $reason);
		}
		else if($action == 'mute'){
			$result = muteAccount($target, $delay, $reason);
		}
		else if($action == 'ghost'){
			$result = ghostAccount($target, $delay, $reason);
		}
		else if($action == 'main_mute'){
			$result = muteAccountMain($target, $delay, $reason);
		}
		else if($action == 'private_mute'){
			$result = muteAccountPrivate($target, $delay, $reason);
		}
		else if($action == 'room_mute'){
			$result = muteRoom($target, $delay, $reason);
		}
		else if($action == 'room_block'){
			$result = blockRoom($target, $delay, $reason);
		}
	}
	else {
		if($action == 'ban'){
			$result = banAccount($target, $reason);
		}
		else if($action == 'warning'){
			$result = warnAccount($target, $reason);
		}
	}

	echo $result;
	die();
}
?>