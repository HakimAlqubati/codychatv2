<?php
require(__DIR__ . '/../config_session.php');

function joinRoom(){
	global $mysqli, $data;
	if (!setPost('room', 'cp')){
		return;
	}
	$target = escape($_POST['room'], true);
	if (function_exists('fpShouldBlockRoomChange') && fpShouldBlockRoomChange($target)) {
		return boomError('room_block');
	}
	$page = escape($_POST['cp']);
	if (myRoom($target)){
		return;
	}
	$room = myRoomDetails($target);
	if (empty($room)){
		return boomError('error');
	}
	if ($room['room_blocked'] > time()){
		return boomError('room_block');
	}
	if (mustVerify()){
		return boomError('room_block');
	}
	$data['user_role'] = $room['room_ranking'];
	$data['room_mute'] = $room['room_muted'];
	if (!boomAllow($room['access'])){
		return boomError('access_requirement');
	}
	if ($room['password'] != ''){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_roomid = '$target', user_move = '" . time() . "', last_action = '" . time() . "', user_role = '{$room['room_ranking']}', room_mute = '{$room['room_muted']}' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("UPDATE boom_rooms SET room_action = '" . time() . "' WHERE room_id = '$target'");
	joinRoomMessage($target);
	redisUpdateUser($data['user_id']);
	redisUpdateRoom($target);
	if (insideChat($page)){
		return boomAction('resetRoom', createRoomData($room));
	}
	else {
		return boomReload();
	}
}

function joinRoomPassword(){
	global $mysqli, $data;
	if (!setPost('pass', 'room', 'cp')){
		return;
	}
	$pass = escape($_POST['pass']);
	$target = escape($_POST['room'], true);
	if (function_exists('fpShouldBlockRoomChange') && fpShouldBlockRoomChange($target)) {
		return boomError('room_block');
	}
	$page = escape($_POST['cp']);
	if (myRoom($target)){
		return boomCode(0);
	}
	$room = myRoomDetails($target);
	if (empty($room)){
		return boomError('error');
	}
	if ($room['room_blocked'] > time()){
		return boomError('room_block');
	}
	if (mustVerify()){
		return boomError('room_block');
	}
	$data['user_role'] = $room['room_ranking'];
	$data['room_mute'] = $room['room_muted'];
	if (!boomAllow($room['access'])){
		return boomError('access_requirement');
	}
	if ($pass != $room['password'] && !canRoomPassword()){
		return boomError('wrong_pass');
	}
	$mysqli->query("UPDATE boom_users SET user_roomid = '$target', user_move = '" . time() . "', last_action = '" . time() . "', user_role = '{$room['room_ranking']}', room_mute = '{$room['room_muted']}' WHERE user_id = '{$data['user_id']}'");
	$mysqli->query("UPDATE boom_rooms SET room_action = '" . time() . "' WHERE room_id = '$target'");
	joinRoomMessage($target);
	redisUpdateUser($data['user_id']);
	redisUpdateRoom($target);
	if (insideChat($page)){
		return boomAction('resetRoom', createRoomData($room));
	}
	else {
		return boomReload();
	}
}

function leaveRoom(){
	global $mysqli, $data;
	if (function_exists('fpBlockLeaveRoom') && fpBlockLeaveRoom()) {
		return boomError('room_block');
	}
	$mysqli->query("UPDATE boom_users SET user_roomid = '0', user_move = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	return boomReload();
}

function saveRoom(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	if (!canEditRoom()){
		return boomError('error');
	}
	$id = escape($_POST['id'], true);
	$room = roomDetails($id);
	if (empty($room)){
		return boomCode(0);
	}
	$name = isset($_POST['name']) ? escape($_POST['name']) : $room['room_name'];
	$description = isset($_POST['description']) ? escape($_POST['description']) : $room['description'];
	$password = isset($_POST['password']) ? escape($_POST['password']) : $room['password'];
	$access = isset($_POST['access']) ? escape($_POST['access'], true) : $room['access'];
	$player = isset($_POST['player']) ? escape($_POST['player'], true) : $room['room_player_id'];
	if (!validRoomName($name)){
		return boomError('room_name');
	}
	if (!validRoomDesc($description)){
		return boomError('error');
	}
	if (!validRoomPass($password)){
		return boomError('error');
	}
	if (!validRoomAccess($access)){
		return boomError('error');
	}
	if ($id == 1){
		$password = '';
	}
	if (roomExist($name, $id)){
		return boomError('room_exist');
	}
	$mysqli->query("UPDATE boom_rooms SET room_name = '$name', access = '$access', description = '$description', password = '$password', room_player_id = '$player' WHERE room_id = '$id'");
	redisUpdateRoom($id);
	$room = roomDetails($id);
	$room_html = boomTemplate('element/admin_room', $room);
	return batch(
		batchReplace('aaroom' . $id, $room_html),
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function createRoom(){
	global $mysqli, $data, $setting;
	if (!setPost('name', 'type', 'password', 'description')){
		return;
	}
	if (!canRoom()){
		return boomCode(0);
	}
	$name = escape($_POST['name']);
	$access = escape($_POST['type'], true);
	$pass = escape($_POST['password']);
	$description = escape($_POST['description']);
	$room_system = 0;
	if (boomAllow(100)){
		$room_system = 1;
	}
	if (!validRoomName($name)){
		return boomError('room_name');
	}
	if (!validRoomAccess($access)){
		return boomError('error');
	}
	if (!validRoomDesc($description)){
		return boomError('error');
	}
	if (!validRoomPass($pass)){
		return boomError('error');
	}
	if (roomExist($name, 0)){
		return boomError('room_exist');
	}
	$mysqli->query("INSERT INTO boom_rooms (room_name, access, description, password, room_system, room_creator, room_action) VALUES ('$name', '$access', '$description', '$pass', '$room_system', '{$data['user_id']}', '" . time() . "')");
	$last_id = $mysqli->insert_id;
	$mysqli->query("DELETE FROM boom_room_staff WHERE room_id = '$last_id'");
	$room = roomDetails($last_id);
	$room_html = boomTemplate('element/admin_room', $room);
	return batch(
		batchHideModal(),
		batchPrepend('room_listing', $room_html),
		batchRemoveEmptyZone('room_listing'),
		batchSuccess('action_complete')
	);
}

function pinRoom(){
	global $mysqli, $data;
	if (!setPost('pin')){
		return;
	}
	if (!canEditRoom()){
		return boomCode(0);
	}
	$pin = escape($_POST['pin'], true);
	$room = roomDetails($pin);
	if (empty($room)){
		return boomCode(0);
	}
	$new_pin = $room['pinned'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_rooms SET pinned = '$new_pin' WHERE room_id = '$pin'");
	redisUpdateRoom($pin);
	if ($new_pin == 1) {
		return batch(
			batchAddClass('pinned' . $pin, 'success'),
			batchSuccess('action_complete')
		);
	} else {
		return batch(
			batchRemoveClass('pinned' . $pin, 'success'),
			batchSuccess('action_complete')
		);
	}
}

function deleteRoomAction(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	if (!canManageRoom()){
		return boomCode(0);
	}
	deleteRoom($id);
	return batch(
		batchDelete('aaroom' . $id),
		batchSuccess('action_complete')
	);
}

if (isset($_POST['acu_join_room'])){
	echo joinRoom();
}
else if (isset($_POST['acu_join_proom'])){
	echo joinRoomPassword();
}
else if (isset($_POST['acu_leave_room'])){
	echo leaveRoom();
}
else if (isset($_POST['sva_room'])){
	echo saveRoom();
}
else if (isset($_POST['sva_add_room'])){
	echo createRoom();
}
else if (isset($_POST['aca_pin_room'])){
	echo pinRoom();
}
else if (isset($_POST['aca_del_room'])){
	echo deleteRoomAction();
}
die();
?>
