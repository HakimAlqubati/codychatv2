<?php
require(__DIR__ . '/../config_session.php');

function uploadNewsFile() {
    global $mysqli, $data;
    if (!boomAllow(70)) {
        echo boomError('error');
        die();
    }
    if (empty($_FILES['file'])) {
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
	$key = randomKey(20);
	$dest = 'upload/news/' . $filename;
    if (isImage($ext)) {
        boomMoveImageFile($dest, $file['type']);
    } else {
        boomMoveFile($dest);
    }
    if (isImage($ext)) {
        $type = 'image';
    } elseif (isMusic($ext)) {
        $type = 'music';
    } elseif (isVideo($ext)) {
        $type = 'video';
    } else {
        $type = 'file';
    }
    $mysqli->query("INSERT INTO `boom_upload` (file_name, date_sent, file_user, file_zone, file_type, file_key, file_complete) VALUES ('$filename', '" . time() . "', '{$data['user_id']}', 'news', '$type', '$key', 0)");
    $file_url = BOOM_DOMAIN . '/upload/news/' . $filename;
    if ($type == 'image') {
        $preview = '<div class="up_file"><div class="up_file_content"><div class="up_data"><img class="up_image" src="' . $file_url . '"/><div class="up_file_control"><div class="up_file_remove theme_btn bshadow boom_request" data-boom="action/action_files" name="acu_del_upload" data-temp="' . $key . '"><i class="fa fa-times"></i></div></div></div></div></div>';
    } elseif ($type == 'audio') {
        $preview = '<div class="up_file"><div class="up_file_content"><div class="up_data"><img class="up_image" src="default_images/icons/audio.svg"/><div class="up_file_control"><div class="up_file_remove theme_btn bshadow boom_request" data-boom="action/action_files" name="acu_del_upload" data-temp="' . $key . '"><i class="fa fa-times"></i></div></div></div></div></div>';
    } elseif ($type == 'video') {
        $preview = '<div class="up_file"><div class="up_file_content"><div class="up_data"><img class="up_image" src="default_images/icons/video.svg"/><div class="up_file_control"><div class="up_file_remove theme_btn bshadow boom_request" data-boom="action/action_files" name="acu_del_upload" data-temp="' . $key . '"><i class="fa fa-times"></i></div></div></div></div></div>';
    } else {
        $preview = '<div class="up_file"><div class="up_file_content"><div class="up_data"><img class="up_image" src="default_images/icons/file.svg"/><div class="up_file_control"><div class="up_file_remove theme_btn bshadow boom_request" data-boom="action/action_files" name="acu_del_upload" data-temp="' . $key . '"><i class="fa fa-times"></i></div></div></div></div></div>';
    }
    echo batch(
        batchAttr('post_file_data', 'data-key', $key),
        batchAttr('news_file_key', 'value', $key),
        ['etype' => 'load_content', 'eitem' => 'post_file_data', 'econtent' => $preview],
        batchRemoveClass('post_file_data', 'hidden')
    );
    die();
}

if (isset($_POST['acs_news_upload'])) {
    uploadNewsFile();
    die();
}
die();
