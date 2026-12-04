<?php
require(__DIR__ . '/../config_session.php');

function processCover(){
	global $mysqli, $data;
	if (!canCover()){
		return boomError('error');
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	session_write_close();
	ini_set('memory_limit', '128M');
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	if (fileError(3)){
		return boomError('wrong_file');
	}
	if (!isCoverImage($extension)){
		return boomError('wrong_file');
	}
	$imginfo = getimagesize($_FILES['file']['tmp_name']);
	if ($imginfo === false){
		return boomError('wrong_file');
	}
	$width = $imginfo[0];
	$height = $imginfo[1];
	$type = $imginfo['mime'];
	$fname = encodeFileTumb($extension, $data);
	$file_name = $fname['full'];
	$file_tumb = $fname['tumb'];
	boomMoveFile('cover/' . $file_name);
	if (blockedImage('cover/' . $file_name)){
		return boomError('file_blocked');
	}
	$source = 'cover/' . $file_name;
	$tumb = 'cover/' . $file_tumb;
	if (!canGifCover()){
		$create = imageTumb($source, $tumb, $type, 500);
	}
	else {
		$create = imageTumbGif($source, $tumb, $type, 500);
	}
	if (sourceExist($source) && sourceExist($tumb)){
		unlinkCover($file_name);
		unlinkCover($data['user_cover']);
		$mysqli->query("UPDATE boom_users SET user_cover = '$file_tumb' WHERE user_id = '{$data['user_id']}'");
		redisUpdateUser($data['user_id']);
		$new_cover = myCover($file_tumb);
		return batch(
			batchSuccess('action_complete'),
			batchClassCss('profile_background', 'background-image', 'url(' . $new_cover . ')'),
			batchAddClassClass('profile_background', 'cover_size')
		);
	}
	else if (sourceExist($source)){
		if (!canGifCover()){
			unlinkCover($file_name);
			return boomError('wrong_file');
		}
		else {
			unlinkCover($data['user_cover']);
			$mysqli->query("UPDATE boom_users SET user_cover = '$file_name' WHERE user_id = '{$data['user_id']}'");
			redisUpdateUser($data['user_id']);
			$new_cover = myCover($file_name);
			return batch(
				batchSuccess('action_complete'),
				batchClassCss('profile_background', 'background-image', 'url(' . $new_cover . ')'),
				batchAddClassClass('profile_background', 'cover_size')
			);
		}
	}
	return boomError('error');
}

function staffAddCover(){
	global $mysqli, $data;
	if (!isset($_POST['target'])){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomError('error');
	}
	if (!canModifyCover($user)){
		return boomError('error');
	}
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	ini_set('memory_limit', '128M');
	$info = pathinfo($_FILES['file']['name']);
	$extension = $info['extension'];
	if (fileError(3)){
		return boomError('wrong_file');
	}
	if (!isCoverImage($extension)){
		return boomError('wrong_file');
	}
	$imginfo = getimagesize($_FILES['file']['tmp_name']);
	if ($imginfo === false){
		return boomError('wrong_file');
	}
	$width = $imginfo[0];
	$height = $imginfo[1];
	$type = $imginfo['mime'];
	$fname = encodeFileTumb($extension, $user);
	$file_name = $fname['full'];
	$file_tumb = $fname['tumb'];
	boomMoveFile('cover/' . $file_name);
	if (blockedImage('cover/' . $file_name)){
		return boomError('file_blocked');
	}
	$source = 'cover/' . $file_name;
	$tumb = 'cover/' . $file_tumb;
	if (!canGifCover()){
		$create = imageTumb($source, $tumb, $type, 500);
	}
	else {
		$create = imageTumbGif($source, $tumb, $type, 500);
	}
	if (sourceExist($source) && sourceExist($tumb)){
		unlinkCover($file_name);
		unlinkCover($user['user_cover']);
		$mysqli->query("UPDATE boom_users SET user_cover = '$file_tumb' WHERE user_id = '{$user['user_id']}'");
		redisUpdateUser($user['user_id']);
		$new_cover = myCover($file_tumb);
		return batch(
			batchSuccess('action_complete'),
			batchClassCss('profile_background', 'background-image', 'url(' . $new_cover . ')'),
			batchAddClassClass('profile_background', 'cover_size')
		);
	}
	else if (sourceExist($source)){
		if (!canGifCover()){
			unlinkCover($file_name);
			return boomError('wrong_file');
		}
		else {
			unlinkCover($user['user_cover']);
			$mysqli->query("UPDATE boom_users SET user_cover = '$file_name' WHERE user_id = '{$user['user_id']}'");
			redisUpdateUser($user['user_id']);
			$new_cover = myCover($file_name);
			return batch(
				batchSuccess('action_complete'),
				batchClassCss('profile_background', 'background-image', 'url(' . $new_cover . ')'),
				batchAddClassClass('profile_background', 'cover_size')
			);
		}
	}
	return boomError('error');
}

function deleteCover(){
	global $mysqli, $data;
	if ($data['user_cover'] != ''){
		unlinkCover($data['user_cover']);
	}
	$mysqli->query("UPDATE boom_users SET user_cover = '' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchClassCss('profile_background', 'background-image', 'none'),
		batchRemoveClassClass('profile_background', 'cover_size')
	);
}

function staffRemoveCover(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomError('error');
	}
	if (!canModifyCover($user)){
		return boomError('error');
	}
	resetCover($user);
	redisUpdateUser($user['user_id']);
	boomConsole('remove_cover', array('target' => $user['user_id']));
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchClassCss('profile_background', 'background-image', 'none'),
		batchRemoveClassClass('profile_background', 'cover_size')
	);
}

if (isset($_FILES['file']) && isset($_POST['acu_cover'])){
	echo processCover();
}
else if (isset($_FILES['file']) && isset($_POST['acs_cover'])){
	echo staffAddCover();
}
else if (isset($_POST['acu_del_cover'])){
	echo deleteCover();
}
else if (isset($_POST['acs_del_cover'])){
	echo staffRemoveCover();
}
die();
?>
