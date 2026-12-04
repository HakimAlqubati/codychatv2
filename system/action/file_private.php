<?php
require(__DIR__ . '/../config_session.php');

function uploadPrivateFile() {
	global $mysqli, $data, $setting;
	if (!canUploadPrivate()){
		echo boomError('error');
		die();
	}
	if (empty($_FILES['file'])){
		echo boomError('error');
		die();
	}
	$file = $_FILES['file'];
	$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	$allowed = array('gif','GIF','jpeg','JPEG','jpg','JPG','png','PNG','webp','WEBP','mp3','MP3','mp4','MP4','webm','WEBM','zip','ZIP','pdf','PDF');	if (!in_array($ext, $allowed)){
		echo boomError('error');
		die();
	}
	$filename = encodeFile($ext);
	$dest = 'upload/private/' . $filename;
	if (isImage($ext)){
		boomMoveImageFile($dest, $file['type']);
	} else {
		boomMoveFile($dest);
	}
	if (isImage($ext)){
		$type = 'image';
		$url = $setting['domain'] . '/upload/private/' . $filename;
		$content = '<a href="' . $url . '" data-fancybox=""><img class="chat_image" src="' . $url . '"></a>';
	} elseif (isMusic($ext)){
		$type = 'audio';
		$url = $setting['domain'] . '/upload/private/' . $filename;
		$content = '<div data="' . $url . '" class="boomaudio chat_audio"><img class="chat_file" src="default_images/icons/audio.svg"/></div>';
	} elseif (isVideo($ext)){
		$type = 'video';
		$url = $setting['domain'] . '/upload/private/' . $filename;
		$content = '<div data="' . $url . '" value="uvideo" class="boomvideo chat_uvideo"><img class="chat_file" src="default_images/icons/video.svg"/></div>';
	} else {
		$type = 'file';
		$url = $setting['domain'] . '/upload/private/' . $filename;
		$content = '<a href="' . $url . '" download><img class="chat_file" src="default_images/icons/file.svg"/></a>';
	}
	$target = 0;
	if (isset($_POST['target'])){
		$target = escape($_POST['target'], true);
	}
	if ($target < 1){
		echo boomError('error');
		die();
	}
	$user = userDetails($target);
	if (empty($user)){
		echo boomError('error');
		die();
	}
	$log = userPostPrivate($user, $content, array('file' => $filename, 'filetype' => $type));
	if (empty($log)){
		echo boomError('error');
		die();
	}
	echo batch(
		array('etype' => 'action', 'efunc' => 'appendPrivateMessage', 'edata' => array($log))
	);
	die();
}

if (isset($_POST['acu_private_upload'])){
	uploadPrivateFile();
	die();
}
die();
?>
