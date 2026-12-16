<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
function rwsUploadReply($ok, $data = array(), $message = ''){
    echo json_encode(array('ok'=>$ok ? 1 : 0, 'data'=>$data, 'message'=>$message), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if(!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) rwsUploadReply(false, array(), 'لم يتم اختيار ملف صحيح.');
$section = isset($_POST['section']) && $_POST['section'] === 'diary' ? 'diary' : 'story';
$editId = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
if($editId > 0){
    if($section === 'story'){
        $check = $mysqli->prepare('SELECT user_id FROM stories WHERE story_id=? LIMIT 1');
    } else {
        $check = $mysqli->prepare('SELECT news_poster AS user_id FROM boom_gen WHERE id=? LIMIT 1');
    }
    if(!$check) rwsUploadReply(false, array(), 'تعذر التحقق من المنشور.');
    $check->bind_param('i',$editId);$check->execute();$checkResult=$check->get_result();$existing=$checkResult?$checkResult->fetch_assoc():null;$check->close();
    if(!$existing || !rwsCanAct($section,'edit',(int)$existing['user_id'])) rwsUploadReply(false, array(), 'ليست لديك صلاحية تعديل هذا المحتوى.');
} else {
    if(!rwsCanPublish($section)) rwsUploadReply(false, array(), 'ليست لديك صلاحية النشر.');
    if(rwsCooldownRemaining($section)>0) rwsUploadReply(false, array(), 'انتهت فترة الانتظار بين المنشورات؟ يرجى الانتظار قبل رفع مرفق جديد.');
}
/* Remove only abandoned staging files owned by this add-on; never touch shared chat folders. */
$staleBefore = time() - 86400;
$stale = $mysqli->query("SELECT id,file_name FROM boom_upload WHERE file_zone IN ('rws_story','rws_diary') AND file_complete=0 AND date_sent<'{$staleBefore}' LIMIT 50");
if($stale){
    $deleteIds=array();
    while($row=$stale->fetch_assoc()){
        $name=basename((string)$row['file_name']);
        if($name!=='' && $name===(string)$row['file_name']){$path=BOOM_PATH.'/addons/Room_wall/uploads/'.$name;if(is_file($path))@unlink($path);$deleteIds[]=(int)$row['id'];}
    }
    if(!empty($deleteIds)){$idList=implode(',',array_map('intval',$deleteIds));$mysqli->query("DELETE FROM boom_upload WHERE id IN ({$idList}) AND file_zone IN ('rws_story','rws_diary') AND file_complete=0");}
}
$cfg = rwsSettings();
$f = $_FILES['file'];
if($f['error'] !== UPLOAD_ERR_OK) rwsUploadReply(false, array(), 'تعذر استقبال الملف.');
$maxMb = array('image'=>(int)$cfg[$section === 'story' ? 'stories' : 'diaries']['max_image_mb'], 'video'=>(int)$cfg[$section === 'story' ? 'stories' : 'diaries']['max_video_mb'], 'audio'=>(int)$cfg[$section === 'story' ? 'stories' : 'diaries']['max_audio_mb']);
$allowed = array(
    'image'=>array('jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'),
    'video'=>array('mp4'=>'video/mp4','webm'=>'video/webm','mov'=>'video/quicktime'),
    'audio'=>array('mp3'=>'audio/mpeg','ogg'=>'audio/ogg','oga'=>'audio/ogg','wav'=>'audio/wav','m4a'=>'audio/mp4','aac'=>'audio/aac')
);
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
$fi = finfo_open(FILEINFO_MIME_TYPE);
$mime = $fi ? finfo_file($fi, $f['tmp_name']) : '';
if($fi) finfo_close($fi);
$type = '';
foreach($allowed as $kind=>$map){
    if(isset($map[$ext]) && $map[$ext] === $mime){ $type = $kind; break; }
}
if($type === '') rwsUploadReply(false, array(), 'نوع الملف غير مدعوم أو لا يطابق امتداده.');
$maxBytes = max(1, min(50, $maxMb[$type])) * 1024 * 1024;
if((int)$f['size'] < 1 || (int)$f['size'] > $maxBytes) rwsUploadReply(false, array(), 'حجم الملف يتجاوز الحد المسموح.');
$dir = BOOM_PATH . '/addons/Room_wall/uploads';
if(!is_dir($dir) && !mkdir($dir, 0755, true)) rwsUploadReply(false, array(), 'تعذر تجهيز مجلد الرفع.');
$name = bin2hex(random_bytes(18)) . '.' . $ext;
$relative = 'addons/Room_wall/uploads/' . $name;
if(!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) rwsUploadReply(false, array(), 'فشل حفظ الملف.');
$key = bin2hex(random_bytes(20));
$zone = $section === 'story' ? 'rws_story' : 'rws_diary';
$stmt = $mysqli->prepare("INSERT INTO boom_upload (file_name,file_key,date_sent,file_user,file_zone,file_type,file_complete,relative_post) VALUES (?,?,?,?,?,?,0,0)");
if(!$stmt){ @unlink($dir.'/'.$name); rwsUploadReply(false, array(), 'تعذر تسجيل الملف.'); }
$uid = (int)$data['user_id']; $now = time();
$stmt->bind_param('ssiiss', $name, $key, $now, $uid, $zone, $type);
$ok = $stmt->execute(); $stmt->close();
if(!$ok){ @unlink($dir.'/'.$name); rwsUploadReply(false, array(), 'تعذر تسجيل الملف.'); }
rwsUploadReply(true, array('key'=>$key,'type'=>$type,'url'=>$relative,'name'=>$name));
?>
