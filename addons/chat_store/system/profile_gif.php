<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once('addons_function.php');

if($data['user_prim'] == 0){
    die();
}

if (isset($_FILES["file"])){
	ini_set('memory_limit','128M');
	$info = pathinfo($_FILES["file"]["name"]);
	$extension = $info['extension'];
	$origin = escape(filterOrigin($info['filename']) . '.' . $extension);
	if ( fileError() ){
		echo 1;
		die();
	}
	if (isImage($extension)){
		$imginfo = getimagesize($_FILES["file"]["tmp_name"]);
		if ($imginfo !== false) {
			
			$width = $imginfo[0];
			$height = $imginfo[1];
			$type = $imginfo['mime'];
			
			$fname = encodeFileTumb($extension, $data);
			$file_name = $fname['full'];
			$file_tumb = $fname['tumb'];
			
			boomMoveFile('avatar/' . $file_name);
			
			$source = 'avatar/' . $file_name;
			$tumb = 'avatar/' . $file_tumb;
			$img_path = $data['domain'] . "/avatar/" . $file_name;
			$tumb_path = $data['domain'] . "/avatar/" . $file_tumb;
			
			$create = imageTumb($source, $tumb, $type, 180);
			if(sourceExist($source) && sourceExist($tumb)){
				if (validImageData($tumb)) {
					$mysqli->query("UPDATE boom_users SET user_tumb = '$file_name' WHERE user_id = '{$data['user_id']}'");
				}
				else {
					$mysqli->query("UPDATE boom_users SET user_tumb = '$file_name' WHERE user_id = '{$data['user_id']}'");
				}
			}
			else {
				$mysqli->query("UPDATE boom_users SET user_tumb = '$file_name' WHERE user_id = '{$data['user_id']}'");
			}
			echo 5;
			die();
			
			
		}
		else {
			echo 1;
			die();
		}
	}
	else if (isFile($extension)){
		echo 1;
		die();
	}
	else if (isMusic($extension)){
		echo 1;
		die();
	}
	else {
		echo 1;
	}
}
else {
	echo 1;
}
?>