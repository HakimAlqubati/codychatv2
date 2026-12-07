<?php
require(__DIR__ . '/../config_session.php');

function uploadMusic(){
	global $mysqli, $data, $lang;
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	if (!canProfileMusic()){
		return boomCode(0);
	}
	if (fileError(5)){
		return boomError('file_big');
	}
	$allowed = array('audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/webm');
	if (!in_array($_FILES['file']['type'], $allowed)){
		return boomError('wrong_file');
	}
	$ext = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
	if (!in_array($ext, array('mp3', 'wav', 'ogg', 'webm'))){
		return boomError('error');
	}
	$filename = 'music_' . $data['user_id'] . '_' . time() . '.' . $ext;
	if ($data['user_pmusic'] != ''){
		unlinkProfileMusic($data['user_pmusic']);
	}
	$dest = BOOM_PATH . '/music/' . $filename;
	if (!move_uploaded_file($_FILES['file']['tmp_name'], $dest)){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_pmusic = '$filename' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
    echo batch(
		batchAddClass('add_pmusic', 'fhide'),
		batchRemoveClass('del_pmusic', 'fhide'),
		boomSuccess('action_complete')
    );
}

function removeMusic(){
	global $mysqli, $data, $lang;
	$target = $data['user_id'];
	if (isset($_POST['target'])){
		if (!canModifyAvatar($data)){
			return boomCode(0);
		}
		$target = escape($_POST['target'], true);
	}
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	if ($user['user_pmusic'] != ''){
		unlinkProfileMusic($user['user_pmusic']);
	}
	$mysqli->query("UPDATE boom_users SET user_pmusic = '' WHERE user_id = '$target'");
	redisUpdateUser($target);
	$html = '<div id="add_pmusic" class="lite_olay proplayer_btn "><p id="music_trigger"><i class="fa fa-circle-play"></i>' . $lang['add_music'] . '</p><input id="pmusic_file" class="up_input boom_file_request" data-boom="action/file_music" name="acu_pmusic" data-trigger="music_trigger" data-max="musicMax" accept=".mp3" type="file"></div>';
    echo batch(
		batchAddClass('del_pmusic', 'fhide'),
		batchRemoveClass('add_pmusic', 'fhide'),
		boomSuccess('action_complete')
    );
}

if (isset($_POST['acu_pmusic'])){
	echo uploadMusic();
}
if (isset($_POST['acu_del_pmusic']) || isset($_POST['acs_del_pmusic'])){
	echo removeMusic();
}
die();
?>
