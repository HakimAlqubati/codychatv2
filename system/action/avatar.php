<?php
require(__DIR__ . '/../config_session.php');

function processAvatar(){
	global $mysqli, $data;
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	if (!canAvatar()){
		return boomCode(0);
	}
	if (fileError(2)){
		return boomError('error');
	}
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	$imginfo = getimagesize($_FILES["file"]["tmp_name"]);
	$type = $imginfo ? $imginfo['mime'] : '';
	$is_gif = ($type == 'image/gif' && canGifAvatar());
	$ext = $is_gif ? 'gif' : 'jpg';
	$file_tumb = "avatar_user" . $data["user_id"] . "_" . time() . "." . $ext;
	$file_avatar = "temporary_avatar_user_" . $data["user_id"] . "." . $extension;
	unlinkAvatar($file_avatar);
	if (isImage($extension)){
		if ($imginfo !== false){
			list($width, $height) = $imginfo;
			boomMoveFile("avatar/" . $file_avatar);
			$filepath = "avatar/" . $file_tumb;
			$filesource = "avatar/" . $file_avatar;
			if ($is_gif){
				@copy(BOOM_PATH . '/' . $filesource, BOOM_PATH . '/' . $filepath);
			}
			else {
				createTumbnail($filesource, $filepath, $type, $width, $height, 200, 200);
			}
			if (sourceExist($filepath) && sourceExist($filesource)){
				if ($is_gif || validImageData($filepath)){
					unlinkAvatar($data["user_tumb"]);
					unlinkAvatar($file_avatar);
					$mysqli->query("UPDATE boom_users SET user_tumb = '" . $file_tumb . "' WHERE user_id = '" . $data["user_id"] . "'");
					redisUpdateUser($data["user_id"]);
					$new_avatar = myAvatar($file_tumb);
					return batch(
						batchHideModal(),
						batchClassAttr('glob_av', 'src', $new_avatar),
						batchClassAttr('avatar_profile', 'src', $new_avatar),
						batchActionArgs('updateUserlistAvatar', [$data['user_id'], $new_avatar]),
						batchSuccess('action_complete')
					);
				}
				unlinkAvatar($file_avatar);
				return boomError('error');
			}
			unlinkAvatar($file_avatar);
			return boomError('error');
		}
		return boomError('error');
	}
	return boomError('error');
}

function processStaffAvatar(){
	global $mysqli, $data;
	if (!isset($_POST['target'])){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	if (!canModifyAvatar($user)){
		return boomCode(0);
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	if (fileError(2)){
		return boomError('error');
	}
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	$imginfo = getimagesize($_FILES["file"]["tmp_name"]);
	$type = $imginfo ? $imginfo['mime'] : '';
	$gif_ext = ($type == 'image/gif' && canGifAvatar()) ? 'gif' : $extension;
	$file_tumb = "avatar_user" . $user["user_id"] . "_" . time() . "." . $gif_ext;
	$file_avatar = "temporary_avatar_user_" . $user["user_id"] . "." . $extension;
	unlinkAvatar($file_avatar);
	if (isImage($extension)){
		if ($imginfo !== false){
			list($width, $height) = $imginfo;
			boomMoveFile("avatar/" . $file_avatar);
			$filepath = "avatar/" . $file_tumb;
			$filesource = "avatar/" . $file_avatar;
			if ($type == 'image/gif' && canGifAvatar()){
				@copy(BOOM_PATH . '/' . $filesource, BOOM_PATH . '/' . $filepath);
			}
			else {
				createTumbnail($filesource, $filepath, $type, $width, $height, 200, 200);
			}
			if (sourceExist($filepath) && sourceExist($filesource)){
				if ($type == 'image/gif' || validImageData($filepath)){
					unlinkAvatar($user["user_tumb"]);
					unlinkAvatar($file_avatar);
					$mysqli->query("UPDATE boom_users SET user_tumb = '" . $file_tumb . "' WHERE user_id = '" . $user["user_id"] . "'");
					redisUpdateUser($user["user_id"]);
					boomConsole("change_avatar", array("target" => $user["user_id"]));
					$new_avatar = myAvatar($file_tumb);
					return batch(
						batchHideModal(),
						batchActionArgs('updateUserlistAvatar', [$user['user_id'], $new_avatar]),
						batchSuccess('action_complete')
					);
				}
				unlinkAvatar($file_avatar);
				return boomError('error');
			}
			unlinkAvatar($file_avatar);
			return boomError('error');
		}
		return boomError('error');
	}
	return boomError('error');
}

function deleteAvatar(){
	global $mysqli, $data;
	if ($data['user_tumb'] != ''){
		unlinkAvatar($data['user_tumb']);
	}
	$mysqli->query("UPDATE boom_users SET user_tumb = '' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	$avatar_link = myAvatar(resetAvatar($data));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchActionArgs('updateUserlistAvatar', [$data['user_id'], $avatar_link])
	);
}

function staffDeleteAvatar(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	if (!canModifyAvatar($user)){
		return boomCode(0);
	}
	if ($user['user_tumb'] != ''){
		unlinkAvatar($user['user_tumb']);
	}
	$mysqli->query("UPDATE boom_users SET user_tumb = '' WHERE user_id = '$target'");
	redisUpdateUser($target);
	$reset = myAvatar(resetAvatar($user));
	return batch(
		batchSuccess('action_complete'),
		batchActionArgs('updateUserlistAvatar', [$target, $reset])
	);
}

if (isset($_FILES['file']) && isset($_POST['svu_avatar'])){
	echo processAvatar();
}
else if (isset($_FILES['file']) && isset($_POST['svs_avatar'])){
	echo processStaffAvatar();
}
else if (isset($_POST['acu_del_avatar'])){
	echo deleteAvatar();
}
else if (isset($_POST['acs_del_avatar'])){
	echo staffDeleteAvatar();
}
die();
?>
