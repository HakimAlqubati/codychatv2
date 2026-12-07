<?php
require(__DIR__ . '/../config_session.php');
require(__DIR__ . '/gen.php');

function leaveRoom(){
	global $mysqli, $data;
	if (function_exists('fpBlockLeaveRoom') && fpBlockLeaveRoom()) {
		return boomError('room_block');
	}
	$mysqli->query("UPDATE boom_users SET user_roomid = '0', user_move = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	return boomReload();
}
function joinRoom(){
	global $mysqli, $data;
	
	if(!setPost('room','cp')){
		return;
	}
	
	$target = escape($_POST['room'], true);
	if (function_exists('fpShouldBlockRoomChange') && fpShouldBlockRoomChange($target)) {
		return boomError('room_block');
	}
	$page = escape($_POST['cp']);
	if(myRoom($target)){
		return;
	}
	$room = myRoomDetails($target);
	if(empty($room)){
		return boomError('error');
	}
	if($room['room_blocked'] > time()){
		return boomError('room_block');
	}
	if(mustVerify()){
		return boomError('room_block');
	}
	
	$data['user_role'] = $room['room_ranking'];
	$data['room_mute'] = $room['room_muted'];
	
	if(!boomAllow($room['access'])){
		return boomError('access_requirement');
	}
	if($room['password'] != ''){
		return boomError('error');
	}
	
	$mysqli->query("UPDATE boom_users SET user_roomid = '$target', user_move = '" . time() . "', last_action = '" . time() . "', user_role = '{$room['room_ranking']}', room_mute = '{$room['room_muted']}' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("UPDATE boom_rooms SET room_action = '" . time() . "' WHERE room_id = '$target'");
	joinRoomMessage($target);
	redisUpdateUser($data['user_id']);
	redisUpdateRoom($target);
	if(insideChat($page)){
		return boomAction('resetRoom' , createRoomData($room));
	}
	else {
		return boomReload();
	}
}
function joinRoomPassword(){
	global $mysqli, $data;

	if(!setPost('pass','room','cp')){
		return;
	}
	
	$pass = escape($_POST['pass']);
	$target = escape($_POST['room'], true);
	if (function_exists('fpShouldBlockRoomChange') && fpShouldBlockRoomChange($target)) {
		return boomError('room_block');
	}
	$page = escape($_POST['cp']);
	
	if(myRoom($target)){
		return boomCode(0);
	}
	$room = myRoomDetails($target);
	if(empty($room)){
		return boomError('error');
	}
	if($room['room_blocked'] > time()){
		return boomError('room_block');
	}
	if(mustVerify()){
		return boomError('room_block');
	}
	
	$data['user_role'] = $room['room_ranking'];
	$data['room_mute'] = $room['room_muted'];
	
	if(!boomAllow($room['access'])){
		return boomError('access_requirement');
	}
	if($pass != $room['password'] && !canRoomPassword()){
		return boomError('wrong_pass');
	}
	
	$mysqli->query("UPDATE boom_users SET user_roomid = '$target',  user_move = '" . time() . "', last_action = '" . time() . "', user_role = '{$room['room_ranking']}', room_mute = '{$room['room_muted']}' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("UPDATE boom_rooms SET room_action = '" . time() . "' WHERE room_id = '$target'");
	joinRoomMessage($target);
	redisUpdateUser($data['user_id']);
	redisUpdateRoom($target);
	if(insideChat($page)){
		return boomAction('resetRoom' , createRoomData($room));
	}
	else {
		return boomReload();
	}
}
function editRoomStaff(){
	global $mysqli, $data;
	
	if(!setPost('rank', 'target')){
		return;
	}
	
	if(!canEditRoom()){
		return boomCode(0);
	}
	
	$target = escape($_POST['target'], true);
	$rank = escape($_POST['rank'], true);
	$user = userRoomDetails($target);
	
	if($user['room_ranking'] == $rank){
		return batch(
			batchHideModal(),
			batchSuccess('action_complete')
		);
	}
	
	if(!validRoomRank($rank)){
		return boomCode(0);
	}
	if(empty($target)){
		return boomError('no_user');
	}
	if(!canRoomAction($user, 6)){
		return boomError('cannot_user');
	}
	if($rank > 0){
		if(checkMod($user['user_id'])){
			$mysqli->query("INSERT INTO boom_room_staff ( room_id, room_staff, room_rank) VALUES ('{$data['user_roomid']}', '{$user['user_id']}', '$rank')");
		}
		else {
			$mysqli->query("UPDATE boom_room_staff SET room_rank = '$rank' WHERE room_id = '{$data['user_roomid']}' AND room_staff = '{$user['user_id']}'");
		}
		$mysqli->query("DELETE FROM boom_room_action WHERE action_user = '{$user['user_id']}' AND action_room = '{$data['user_roomid']}'");
		$mysqli->query("UPDATE boom_users SET user_role = '$rank', room_mute = '0', user_action = user_action + 1 WHERE user_id = '{$user['user_id']}' AND user_roomid = '{$data['user_roomid']}'");
	}
	else {
		$mysqli->query("DELETE FROM boom_room_staff WHERE room_staff = '{$user['user_id']}' AND room_id = '{$data['user_roomid']}'");
		$mysqli->query("UPDATE boom_users SET user_role = 0, user_action = user_action + 1 WHERE user_id = '{$user['user_id']}' AND user_roomid = '{$data['user_roomid']}'");
	}
	redisUpdateUser($user['user_id']);
	boomConsole('change_room_rank', array('target'=> $user['user_id'], 'rank'=>$rank));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}
function saveRoom(){
	global $mysqli, $data;
	
	if(!setPost('name', 'description', 'password', 'access')){
		return;
	}
	
	if(!canEditRoom()){
		return boomError('error');
	}
	$player_check = 0;
	$name = escape($_POST['name']);
	$description = escape($_POST['description']);
	$password = escape($_POST['password']);
	$access = escape($_POST["access"], true);
	if(isset($_POST['player'])){
		$player = escape($_POST['player'], true);
		$player_check = 1;
	}
	if(!validRoomDesc($description)){
		return boomError('error');
	}
	if(!validRoomPass($password)){
		return boomError('error');
	}
	if(!validRoomAccess($access)){
		return boomError('error');
	}
	if(!validRoomName($name)){
		return boomError('room_name');
	}
	if($data['user_roomid'] == 1){
		$password = '';
	}
	$room = roomDetails($data['user_roomid']);
	if(roomExist($name, $data['user_roomid'])){
		return boomError('room_exist');
	}
	if($player_check == 1){
		if($player != 0){
			if($player != $room['room_player_id']){
				$check_player = $mysqli->query("SELECT * FROM boom_radio_stream WHERE id = '$player'");
				if($check_player->num_rows > 0){
					$setplay = $check_player->fetch_assoc();
					$player_id = $setplay['id'];
				}
				else {
					$player_id = $room['room_player_id'];
				}
			}
			else {
				$player_id = $room['room_player_id'];
			}
		}
		else {
			$player_id = 0;
		}
	}
	else {
		$player_id = 0;
	}
	$mysqli->query("UPDATE boom_rooms SET room_name = '$name', access = '$access', description = '$description', password = '$password', room_player_id = '$player_id' WHERE room_id = '{$data['user_roomid']}'");
	redisUpdateRoom($data['user_roomid']);
	return boomSuccess('saved');
}
function createRoom(){
	global $mysqli, $data, $setting;
	
	if(!setPost('name', 'type', 'pass', 'description')){
		return;
	}
	
	$set_pass = escape($_POST["pass"]);
	$set_access = escape($_POST["type"], true);
	$set_name = escape($_POST['name']);
	$set_description = escape($_POST['description']);
	$page = escape($_POST['cp']);
	if(!canRoom()){
		return boomCode(0);
	}
	$room_system = 0;
	if(boomAllow(100)){
		$room_system = 1;
	}
	if(!boomAllow($set_access)){
		return boomError('error');
	}
	if(!validRoomAccess($set_access)){
		return boomError('error');
	}
	if(!validRoomDesc($set_description)){
		return boomError('error');
	}
	if(!validRoomPass($set_pass)){
		return boomError('error');
	}
	if(!validRoomName($set_name)){
		return boomError('room_name');
	}
	$max_room = $mysqli->query("SELECT room_id FROM boom_rooms WHERE room_creator = '{$data['user_id']}'");
	if($max_room->num_rows >= $setting['max_room'] && !isStaff($data)){
		return boomError('max_room');
	}
	$check_duplicate = $mysqli->query("SELECT room_name FROM boom_rooms WHERE room_name = '$set_name'");
	if($check_duplicate->num_rows > 0){
		return boomError('room_exist');
	}
	$mysqli->query("INSERT INTO boom_rooms (room_name, access, description, password, room_system, room_creator, room_action) VALUES ('$set_name', '$set_access', '$set_description', '$set_pass', '$room_system', '{$data['user_id']}', '" . time() . "')");
	$last_id = $mysqli->insert_id;
	$mysqli->query("DELETE FROM boom_room_staff WHERE room_id = '$last_id'");
	if(!boomAllow(90) && autoRoomStaff()){
		$mysqli->query("UPDATE boom_users SET user_roomid = '$last_id', last_action = '" . time() . "', user_role = '6' WHERE user_id = '{$data['user_id']}'");
		$mysqli->query("INSERT INTO boom_room_staff ( room_id, room_staff, room_rank) VAlUES ('$last_id', '{$data['user_id']}', '6')");
	}
	else {
		$mysqli->query("UPDATE boom_users SET user_roomid = '$last_id', last_action = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	}
	$groom = roomDetails($last_id);
	boomConsole('create_room', array('room'=>$groom['room_id']));
	redisUpdateUser($data['user_id']);
	if(insideChat($page)){
		return batch(
			batchHideModal(),
			batchAction('resetRoom' , createRoomData($groom))
		);
	}
	else {
		return boomReload();
	}
}

 

if(isset($_POST['acu_join_room'])){
	echo joinRoom();
}
if(isset($_POST['acu_join_proom'])){
	echo joinRoomPassword();
}
if(isset($_POST['acu_leave_room'])){
	echo leaveRoom();
	die();
}
if(isset($_POST['acu_room_rank'])){
	echo editRoomStaff();
	die();
}
if(isset($_POST['user_add_room'])){
	echo createRoom();	
	die();
}
if(isset($_POST['svu_room'])){
	echo saveRoom();
	die();
}
die();
?>