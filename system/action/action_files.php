<?php
require(__DIR__ . '/../config_session.php');

if (isset($_POST['acu_del_upload'])){
	
	if(!boomAllow(1)){
		die();
	}
	
	if(!setPost('temp')){
		die();
	}
	$toremove = escape($_POST["temp"]);
	$get_file = $mysqli->query("SELECT * FROM boom_upload WHERE file_key = '$toremove' AND file_user = '{$data['user_id']}' AND file_complete = '0'");
	if($get_file->num_rows > 0){
		$file = $get_file->fetch_assoc();
		unlinkUpload($file['file_zone'], $file['file_name']);
		$mysqli->query("DELETE FROM boom_upload WHERE file_key = '$toremove' AND file_user = '{$data['user_id']}' AND file_complete = '0'");
	}
	echo batch(
		batchAddClass('post_file_data', 'hidden'),
		batchClear('post_file_data'),
		batchAttr('post_file_data', 'data-key', '')
	);
	die();
}
?>