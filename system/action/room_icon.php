<?php
require(__DIR__ . '/../config_session.php');

function addRoomIcon(){
	global $mysqli, $data;
	if (!canEditRoom()){
		return boomError('error');
	}
	$room = roomDetails($data['user_roomid']);
	if (empty($room)){
		return boomError('error');
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	ini_set('memory_limit', '128M');
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	if (fileError(4)){
		return boomError('wrong_file');
	}
	$file_tumb = "room_icon" . $room["room_id"] . "_" . time() . ".jpg";
	$file_icon = "temporary_room_icon_" . $room["room_id"] . "." . $extension;
	unlinkRoomIcon($file_icon);
	if (isImage($extension)){
		$imginfo = getimagesize($_FILES['file']['tmp_name']);
		if ($imginfo !== false){
			$width = $imginfo[0];
			$height = $imginfo[1];
			$type = $imginfo['mime'];
			boomMoveFile('room_icon/' . $file_icon);
			$filepath = 'room_icon/' . $file_tumb;
			$filesource = 'room_icon/' . $file_icon;
			createTumbnail($filesource, $filepath, $type, $width, $height, 200, 200);
			if (sourceExist($filepath) && sourceExist($filesource)){
				if (validImageData($filepath)){
					unlinkRoomIcon($file_icon);
					unlinkRoomIcon($room['room_icon']);
					$mysqli->query("UPDATE boom_rooms SET room_icon = '$file_tumb' WHERE room_id = '{$room['room_id']}'");
					redisUpdateRoom($room['room_id']);
					$icon_url = myRoomIcon($file_tumb);
					return batch(
						batchClassAttr('room_cicon', 'src', $icon_url),
						batchClassAttr('room_icon', 'src', $icon_url),
						batchClassAttr('glob_ricon', 'src', $icon_url),
						batchAttr('room_icon_current', 'src', $icon_url),
						batchClassAttr('ricon_current', 'src', $icon_url),
						batchSuccess('action_complete')
					);
				}
				unlinkRoomIcon($file_icon);
				return boomError('error');
			}
			unlinkRoomIcon($file_icon);
			return boomError('error');
		}
		return boomError('error');
	}
	return boomError('error');
}

function staffAddRoomIcon(){
	global $mysqli, $data;
	if (!canManageRoom()){
		return boomError('error');
	}
	if (!isset($_POST['id'])){
		return;
	}
	$room_id = escape($_POST['id'], true);
	$room = roomDetails($room_id);
	if (empty($room)){
		return boomError('error');
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	ini_set('memory_limit', '128M');
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	if (fileError(4)){
		return boomError('wrong_file');
	}
	$file_tumb = "room_icon" . $room["room_id"] . "_" . time() . ".jpg";
	$file_icon = "temporary_room_icon_" . $room["room_id"] . "." . $extension;
	unlinkRoomIcon($file_icon);
	if (isImage($extension)){
		$imginfo = getimagesize($_FILES['file']['tmp_name']);
		if ($imginfo !== false){
			$width = $imginfo[0];
			$height = $imginfo[1];
			$type = $imginfo['mime'];
			boomMoveFile('room_icon/' . $file_icon);
			$filepath = 'room_icon/' . $file_tumb;
			$filesource = 'room_icon/' . $file_icon;
			createTumbnail($filesource, $filepath, $type, $width, $height, 200, 200);
			if (sourceExist($filepath) && sourceExist($filesource)){
				if (validImageData($filepath)){
					unlinkRoomIcon($file_icon);
					unlinkRoomIcon($room['room_icon']);
					$mysqli->query("UPDATE boom_rooms SET room_icon = '$file_tumb' WHERE room_id = '{$room['room_id']}'");
					redisUpdateRoom($room['room_id']);
					$icon_url = myRoomIcon($file_tumb);
					return batch(
						batchAttr('ricon' . $room_id, 'src', $icon_url),
						batchClassAttr('ricon_current', 'src', $icon_url),
						batchClassAttr('glob_ricon', 'src', $icon_url),
						batchSuccess('action_complete')
					);
				}
				unlinkRoomIcon($file_icon);
				return boomError('error');
			}
			unlinkRoomIcon($file_icon);
			return boomError('error');
		}
		return boomError('error');
	}
	return boomError('error');
}

function removeRoomIcon(){
	global $mysqli, $data;
	if (!canEditRoom()){
		return boomError('error');
	}
	$room = roomDetails($data['user_roomid']);
	if (empty($room)){
		return boomError('error');
	}
	unlinkRoomIcon($room['room_icon']);
	$mysqli->query("UPDATE boom_rooms SET room_icon = 'default_room.png' WHERE room_id = '{$data['user_roomid']}'");
	redisUpdateRoom($data['user_roomid']);
	$default_icon = myRoomIcon('default_room.png');
	return batch(
		batchClassAttr('room_cicon', 'src', $default_icon),
		batchClassAttr('room_icon', 'src', $default_icon),
		batchClassAttr('glob_ricon', 'src', $default_icon),
		batchAttr('room_icon_current', 'src', $default_icon),
		batchClassAttr('ricon_current', 'src', $default_icon),
		batchSuccess('action_complete')
	);
}

function staffRemoveRoomIcon(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	if (!canManageRoom()){
		return boomError('error');
	}
	$room_id = escape($_POST['id'], true);
	$room = roomDetails($room_id);
	if (empty($room)){
		return boomError('error');
	}
	unlinkRoomIcon($room['room_icon']);
	$mysqli->query("UPDATE boom_rooms SET room_icon = 'default_room.png' WHERE room_id = '$room_id'");
	redisUpdateRoom($room_id);
	$default_icon = myRoomIcon('default_room.png');
	return batch(
		batchAttr('ricon' . $room_id, 'src', $default_icon),
		batchClassAttr('ricon_current', 'src', $default_icon),
		batchClassAttr('glob_ricon', 'src', $default_icon),
		batchSuccess('action_complete')
	);
}

if (isset($_FILES['file']) && isset($_POST['svu_room_image'])){
	echo addRoomIcon();
}
else if (isset($_FILES['file']) && isset($_POST['svs_room_image'])){
	echo staffAddRoomIcon();
}
else if (isset($_POST['acu_del_rimage'])){
	echo removeRoomIcon();
}
else if (isset($_POST['acs_del_rimage'])){
	echo staffRemoveRoomIcon();
}
die();
?>
