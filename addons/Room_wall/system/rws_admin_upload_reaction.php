<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
function rwsReactionUploadReply($ok, $data = array(), $message = ''){
    echo json_encode(array('ok'=>$ok ? 1 : 0,'data'=>$data,'message'=>$message), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if(!function_exists('canManageAddons') || !canManageAddons()) rwsReactionUploadReply(false,array(),'صلاحية المالك مطلوبة.');
if(!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) rwsReactionUploadReply(false,array(),'لم يتم اختيار صورة صحيحة.');
$index = isset($_POST['reaction']) ? (int)$_POST['reaction'] : 0;
if($index < 1 || $index > 4) rwsReactionUploadReply(false,array(),'رقم التفاعل غير صحيح.');
$file = $_FILES['file'];
if($file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] < 1 || (int)$file['size'] > (int)(1.5 * 1024 * 1024)) rwsReactionUploadReply(false,array(),'حجم الصورة يجب ألا يتجاوز 1.5 ميجابايت.');
$fi = finfo_open(FILEINFO_MIME_TYPE);
$mime = $fi ? finfo_file($fi,$file['tmp_name']) : '';
if($fi) finfo_close($fi);
$extMap = array('image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp');
if(!isset($extMap[$mime])) rwsReactionUploadReply(false,array(),'الصيغة المدعومة PNG أو JPG أو GIF أو WebP فقط.');
$dimensions = @getimagesize($file['tmp_name']);
if(!$dimensions || $dimensions[0] > 512 || $dimensions[1] > 512 || $dimensions[0] < 8 || $dimensions[1] < 8) rwsReactionUploadReply(false,array(),'أبعاد الأيقونة يجب أن تكون بين 8 و512 بكسل.');
$dir = BOOM_PATH . '/addons/Room_wall/reactions';
if(!is_dir($dir) && !mkdir($dir,0755,true)) rwsReactionUploadReply(false,array(),'تعذر إنشاء مجلد الأيقونات.');
$name = 'reaction_' . $index . '_' . bin2hex(random_bytes(12)) . '.' . $extMap[$mime];
if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) rwsReactionUploadReply(false,array(),'فشل حفظ الأيقونة.');
$settings = rwsSettings();
$old = isset($settings['stories']['reaction_icons'][$index-1]) ? (string)$settings['stories']['reaction_icons'][$index-1] : '';
$relative = 'addons/Room_wall/reactions/'.$name;
$settings['stories']['reaction_icons'][$index-1] = $relative;
if(!rwsSaveSettings($settings)){
    @unlink($dir.'/'.$name);
    rwsReactionUploadReply(false,array(),'تعذر حفظ إعداد الأيقونة في قاعدة البيانات.');
}
if(strpos($old,'addons/Room_wall/reactions/') === 0){
    $oldName = basename($old);
    if($oldName !== '' && $oldName !== $name){$oldPath=$dir.'/'.$oldName;if(is_file($oldPath))@unlink($oldPath);}
}
rwsReactionUploadReply(true,array('url'=>$relative,'index'=>$index),'تم رفع أيقونة التفاعل وحفظها.');
?>
