<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if (csStoreGetMeta('store_lifecycle','installed') !== 'installed' || csStoreGetMeta('store_enabled','1') !== '1') { http_response_code(403); exit('0'); }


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
		echo 1;
		die();
	}
	else if (isFile($extension)){
		echo 1;
		die();
	}
	else if (isMusic($extension)){
		$file_name = encodeFile($extension);
		boomMoveFile('addons/chat_store/system/upload/' . $file_name);
		$myfile = $data['domain'] . "addons/chat_store/system/upload/" . $file_name;
		$mysqli->query("UPDATE boom_users SET pro_song = '$file_name' WHERE user_id = '{$data['user_id']}'");
		echo 5;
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