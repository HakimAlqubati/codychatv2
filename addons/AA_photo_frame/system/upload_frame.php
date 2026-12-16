<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!aaFrameAdminAllowed()) die('0');
if(!isset($_FILES['frame_file']) || !is_uploaded_file($_FILES['frame_file']['tmp_name'])) die('0');
$file = $_FILES['frame_file'];
if($file['error'] !== UPLOAD_ERR_OK || $file['size'] < 1 || $file['size'] > 5 * 1024 * 1024) die('0');
$info = @getimagesize($file['tmp_name']);
if(!$info || empty($info['mime'])) die('0');
if(function_exists('finfo_open')){
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if($finfo) finfo_close($finfo);
    if($detectedMime && $detectedMime !== $info['mime']) die('0');
}
if(((int)$info[0] * (int)$info[1]) > 9000000) die('0');
$mimeExt = array(
    'image/png' => 'png',
    'image/jpeg' => 'jpg',
    'image/gif' => 'gif',
    'image/webp' => 'webp'
);
if(!isset($mimeExt[$info['mime']])) die('0');
if($info[0] < 24 || $info[1] < 24 || $info[0] > 3000 || $info[1] > 3000) die('0');
$ext = $mimeExt[$info['mime']];
try{ $random = bin2hex(random_bytes(8)); }
catch(Exception $e){ $random = md5(uniqid('', true)); }
$name = 'custom_' . $random . '.' . $ext;
$destination = aaFrameDirectory() . $name;
if(!move_uploaded_file($file['tmp_name'], $destination)) die('0');
@chmod($destination, 0644);
echo '1';
?>
