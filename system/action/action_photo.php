<?php
require(__DIR__ . '/../config_session.php');

function addPhoto(){
	global $mysqli, $data;
	if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
		return;
	}
	if (!canUploadPhoto()){
		return boomCode(0);
	}
	if (!userHavePhoto($data)){
		if (!canPhoto($data)){
			return boomCode(0);
		}
	}
	if (maxPhoto(photoCount($data))){
		return boomError('file_blocked');
	}
	$info = pathinfo($_FILES['file']['name']);
	$ext = $info['extension'];
	if (!isImage($ext)){
		return boomError('error');
	}
	$imginfo = getimagesize($_FILES['file']['tmp_name']);
	if ($imginfo === false){
		return boomError('error');
	}
	$full = encodeFile($ext);
	$tumb = $full;
	boomMoveFile('photo/' . $full);
	$mysqli->query("INSERT INTO boom_photo (photo_user, photo_date, photo_del) VALUES ('{$data['user_id']}', '" . time() . "', 0)");
	$last_id = $mysqli->insert_id;
	$mysqli->query("UPDATE boom_photo SET photo_full = '$full', photo_tumb = '$tumb' WHERE id = '$last_id'");
	$photo_html = boomTemplate('element/photo_profile', array(
		'id' => $last_id,
		'photo_full' => $full,
		'photo_tumb' => $tumb,
		'type' => 'self'
	));
	$batch = [
		['etype' => 'prepend', 'eitem' => 'my_photo', 'econtent' => $photo_html],
		batchText('curphoto', photoCount($data)),
		batchSuccess('action_complete'),
	];

	if (maxPhoto(photoCount($data))) {
		$batch[] = ['etype' => 'hide', 'eitem' => 'photoup'];
	}

	return batch(...$batch);
}

function deletePhoto(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$photo = $mysqli->query("SELECT * FROM boom_photo WHERE id = '$id' AND photo_user = '{$data['user_id']}'");
	if ($photo->num_rows < 1){
		return boomCode(0);
	}
	$p = $photo->fetch_assoc();
	unlinkPhoto($p['photo_full']);
	unlinkPhoto($p['photo_tumb']);
	$mysqli->query("DELETE FROM boom_photo WHERE id = '$id'");
	return batch(
		batchHideModal(),
		array('etype' => 'delete_id', 'eitem' => 'mphoto' . $id),
		batchText('curphoto', photoCount($data)),
		array('etype' => 'show', 'eitem' => 'photoup'),
		batchSuccess('action_complete')
	);
}

function staffDeletePhoto(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	if (!canManagePhoto()){
		return boomCode(0);
	}
	$id = escape($_POST['id'], true);
	$photo = $mysqli->query("SELECT * FROM boom_photo WHERE id = '$id'");
	if ($photo->num_rows < 1){
		return boomCode(0);
	}
	$p = $photo->fetch_assoc();
	unlinkPhoto($p['photo_full']);
	unlinkPhoto($p['photo_tumb']);
	$mysqli->query("DELETE FROM boom_photo WHERE id = '$id'");
	return batch(
		batchHideModal(),
		batchDelete('mphoto' . $id),
		batchSuccess('action_complete')
	);
}

if (isset($_POST['acu_add_photo'])){
	echo addPhoto();
}
if (isset($_POST['acu_del_photo'])){
	echo deletePhoto();
}
if (isset($_POST['acs_del_photo'])){
	echo staffDeletePhoto();
}
die();
?>
