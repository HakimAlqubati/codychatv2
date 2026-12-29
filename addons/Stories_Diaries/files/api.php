<?php
$load_addons = 'Stories_Diaries';
require_once dirname(__DIR__, 3) . '/system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/system/addons_function.php';

function sd_reply($ok, $payload = array(), $message = '') {
    if (!$ok && function_exists('sd_log')) sd_log('api_error', 'api', 0, substr((string)$message, 0, 1000));
    $out = array('ok'=>(bool)$ok, 'message'=>(string)$message, 'data'=>$payload);
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function sd_post($key, $default = '') {
    return isset($_POST[$key]) ? $_POST[$key] : $default;
}
function sd_clean_text($value, $max = 5000) {
    $value = trim((string)$value);
    $value = str_replace("\0", '', $value);
    if (function_exists('mb_substr')) return mb_substr($value, 0, $max, 'UTF-8');
    return substr($value, 0, $max);
}
function sd_len($value) {
    return function_exists('mb_strlen') ? mb_strlen((string)$value, 'UTF-8') : strlen((string)$value);
}
function sd_json_field($value) {
    $decoded = json_decode((string)$value, true);
    return is_array($decoded) ? $decoded : array();
}
function sd_ensure_badge_reads_table() {
    global $mysqli;
    static $ready = null;
    if ($ready !== null) return $ready;
    $probe = $mysqli->query("SHOW TABLES LIKE 'boom_sd_badge_reads'");
    if ($probe && $probe->num_rows > 0) { $ready = true; return true; }
    $ready = (bool)$mysqli->query("CREATE TABLE IF NOT EXISTS boom_sd_badge_reads (user_id INT UNSIGNED NOT NULL PRIMARY KEY, last_seen_at INT UNSIGNED NOT NULL DEFAULT 0, updated_at INT UNSIGNED NOT NULL DEFAULT 0, KEY ix_sd_badge_reads_updated (updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    return $ready;
}
function sd_badge_read_cursor($userId) {
    global $mysqli;
    $userId = (int)$userId;
    if ($userId < 1 || !sd_ensure_badge_reads_table()) return false;
    $now = time();
    $insert = $mysqli->prepare('INSERT IGNORE INTO boom_sd_badge_reads (user_id,last_seen_at,updated_at) VALUES (?,?,?)');
    if (!$insert) return false;
    $insert->bind_param('iii', $userId, $now, $now);
    $ok = $insert->execute();
    $insert->close();
    if (!$ok) return false;
    $stmt = $mysqli->prepare('SELECT last_seen_at FROM boom_sd_badge_reads WHERE user_id=? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->bind_result($lastSeen);
    $found = $stmt->fetch();
    $stmt->close();
    return $found ? (int)$lastSeen : false;
}
function sd_badge_mark_read($userId) {
    global $mysqli;
    $userId = (int)$userId;
    if ($userId < 1 || !sd_ensure_badge_reads_table()) return false;
    $now = time();
    $stmt = $mysqli->prepare('INSERT INTO boom_sd_badge_reads (user_id,last_seen_at,updated_at) VALUES (?,?,?) ON DUPLICATE KEY UPDATE last_seen_at=VALUES(last_seen_at), updated_at=VALUES(updated_at)');
    if (!$stmt) return false;
    $stmt->bind_param('iii', $userId, $now, $now);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}
function sd_badge_count_section($kind, $userId, $lastSeen, $now, $config, $isAdmin, $userRank) {
    global $mysqli;
    $tables = array('story'=>array('table'=>'boom_sd_stories','alias'=>'s','enabled'=>'stories_enabled','permission'=>'story_view'), 'diary'=>array('table'=>'boom_sd_diaries','alias'=>'d','enabled'=>'diaries_enabled','permission'=>'diary_view'));
    if (!isset($tables[$kind])) return 0;
    $spec = $tables[$kind];
    if (empty($config['general'][$spec['enabled']]) || !sd_rank_can($spec['permission'])) return 0;
    $alias = $spec['alias'];
    if ($isAdmin) {
        $privacySql = '1=1';
    } else {
        $privacyParts = array("{$alias}.privacy='public'");
        if (!empty($config['privacy']['friends_enabled'])) {
            $privacyParts[] = "({$alias}.privacy='friends' AND EXISTS (SELECT 1 FROM boom_friends bf WHERE ((bf.hunter=".(int)$userId." AND bf.target={$alias}.user_id) OR (bf.target=".(int)$userId." AND bf.hunter={$alias}.user_id)) AND bf.fstatus=3))";
        }
        if (!empty($config['privacy']['rank_enabled'])) {
            $privacyParts[] = "({$alias}.privacy='rank' AND ".(int)$userRank.">={$alias}.privacy_rank)";
        }
        $privacySql = '(' . implode(' OR ', $privacyParts) . ')';
    }
    $sql = "SELECT COUNT(*) AS total FROM {$spec['table']} {$alias} WHERE {$alias}.status=1 AND {$alias}.expires_at>? AND {$alias}.created_at>? AND {$alias}.user_id<>? AND {$privacySql}";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return 0;
    $stmt->bind_param('iii', $now, $lastSeen, $userId);
    $stmt->execute();
    $stmt->bind_result($total);
    $stmt->fetch();
    $stmt->close();
    return (int)$total;
}
function sd_badge_visible_count($userId, $lastSeen) {
    global $data;
    $userId = (int)$userId;
    $lastSeen = (int)$lastSeen;
    $now = time();
    $config = sd_config();
    $userRank = isset($data['user_rank']) ? (int)$data['user_rank'] : 0;
    $isAdmin = sd_is_admin();
    return sd_badge_count_section('story', $userId, $lastSeen, $now, $config, $isAdmin, $userRank)
         + sd_badge_count_section('diary', $userId, $lastSeen, $now, $config, $isAdmin, $userRank);
}
function sd_public_privacy($value) {
    $map = array('public'=>'عامة', 'friends'=>'الأصدقاء', 'private'=>'خاصة', 'rank'=>'رتب محددة');
    return isset($map[$value]) ? $map[$value] : 'عامة';
}
function sd_is_enabled($feature = '') {
    $c = sd_config();
    if (empty($c['general']['enabled'])) return false;
    if ($feature === 'story' && empty($c['general']['stories_enabled'])) return false;
    if ($feature === 'diary' && empty($c['general']['diaries_enabled'])) return false;
    return true;
}
function sd_check_feature_permission($feature) {
    if ($feature === 'story') return sd_is_enabled('story') && sd_rank_can('story_publish');
    return sd_is_enabled('diary') && sd_rank_can('diary_publish');
}
function sd_media_remove($row) {
    global $mysqli;
    if (!$row) return;
    $path = sd_media_path((string)$row['file_name']);
    if ($path) @unlink($path);
    $id = (int)$row['media_id'];
    $stmt = $mysqli->prepare('DELETE FROM boom_sd_files WHERE media_id = ? LIMIT 1');
    if ($stmt) { $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close(); }
}
function sd_delete_story_row($storyId) {
    global $mysqli;
    $id = (int)$storyId;
    $media = $mysqli->prepare('SELECT * FROM boom_sd_files WHERE story_id = ?');
    $files = array();
    if ($media) { $media->bind_param('i', $id); $media->execute(); $r=$media->get_result(); if($r){while($x=$r->fetch_assoc())$files[]=$x;} $media->close(); }
    $tables = array('boom_sd_story_views'=>'story_id','boom_sd_story_reactions'=>'story_id','boom_sd_story_replies'=>'story_id');
    foreach ($tables as $table=>$field) { $stmt=$mysqli->prepare("DELETE FROM {$table} WHERE {$field} = ?"); if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();} }
    $stmt=$mysqli->prepare('DELETE FROM boom_sd_notifications WHERE object_type = ? AND object_id = ?');
    if($stmt){$t='story';$stmt->bind_param('si',$t,$id);$stmt->execute();$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_sd_stories WHERE story_id = ? LIMIT 1');
    if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();}
    foreach($files as $file) sd_media_remove($file);
}
function sd_delete_diary_row($diaryId) {
    global $mysqli;
    $id=(int)$diaryId;
    $media=$mysqli->prepare('SELECT * FROM boom_sd_files WHERE diary_id = ?');
    $files=array(); if($media){$media->bind_param('i',$id);$media->execute();$r=$media->get_result();if($r){while($x=$r->fetch_assoc())$files[]=$x;}$media->close();}
    $commentIds=array();
    $stmt=$mysqli->prepare('SELECT comment_id FROM boom_sd_diary_comments WHERE diary_id = ?');
    if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result();if($r){while($x=$r->fetch_assoc())$commentIds[]=(int)$x['comment_id'];}$stmt->close();}
    if($commentIds){$in=implode(',',array_map('intval',$commentIds));$mysqli->query("DELETE FROM boom_sd_comment_reactions WHERE comment_id IN ({$in})");}
    foreach(array('boom_sd_diary_comments'=>'diary_id','boom_sd_diary_reactions'=>'diary_id') as $table=>$field){$s=$mysqli->prepare("DELETE FROM {$table} WHERE {$field} = ?");if($s){$s->bind_param('i',$id);$s->execute();$s->close();}}
    $stmt=$mysqli->prepare('DELETE FROM boom_sd_notifications WHERE object_type = ? AND object_id = ?');
    if($stmt){$t='diary';$stmt->bind_param('si',$t,$id);$stmt->execute();$stmt->close();}
    $stmt=$mysqli->prepare('DELETE FROM boom_sd_diaries WHERE diary_id = ? LIMIT 1');
    if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();}
    foreach($files as $file)sd_media_remove($file);
}
function sd_scan_orphan_files($remove = false) {
    global $mysqli;
    $dir = sd_storage_dir(false);
    if (!is_dir($dir) || !is_readable($dir)) return array('count'=>0,'bytes'=>0);
    $known = array();
    $result = $mysqli->query('SELECT file_name FROM boom_sd_files');
    if (!$result) return array('count'=>0,'bytes'=>0);
    while ($row = $result->fetch_assoc()) $known[(string)$row['file_name']] = true;
    $cfg = sd_config();
    $cutoff = time() - max(1, (int)$cfg['storage']['staging_hours']) * 3600;
    $count = 0; $bytes = 0;
    $entries = @scandir($dir);
    if (!$entries) return array('count'=>0,'bytes'=>0);
    foreach ($entries as $name) {
        if ($name === '.' || $name === '..' || isset($known[$name])) continue;
        if (!preg_match('/\A[a-f0-9]{48}\.(?:jpg|jpeg|png|webp|gif|mp4|webm|mp3|ogg|wav)\z/i', $name)) continue;
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (is_link($path) || !is_file($path)) continue;
        $mtime = @filemtime($path); if (!$mtime || $mtime > $cutoff) continue;
        $size = (int)@filesize($path); $count++; $bytes += $size;
        if ($remove) @unlink($path);
    }
    return array('count'=>$count,'bytes'=>$bytes);
}

function sd_cleanup_expired() {
    global $mysqli;
    $now=time();
    $stories=$mysqli->query("SELECT story_id FROM boom_sd_stories WHERE expires_at < {$now} LIMIT 100");
    if($stories){while($row=$stories->fetch_assoc())sd_delete_story_row((int)$row['story_id']);}
    $diaries=$mysqli->query("SELECT diary_id FROM boom_sd_diaries WHERE expires_at < {$now} LIMIT 100");
    if($diaries){while($row=$diaries->fetch_assoc())sd_delete_diary_row((int)$row['diary_id']);}
    $cfg=sd_config();$stale=$now-(max(1,(int)$cfg['storage']['staging_hours'])*3600);
    $files=$mysqli->query("SELECT * FROM boom_sd_files WHERE status = 0 AND created_at < {$stale} LIMIT 100");
    if($files){while($row=$files->fetch_assoc())sd_media_remove($row);}
    $uploads=$mysqli->query("SELECT upload_id,temp_name FROM boom_sd_uploads WHERE updated_at < {$stale} LIMIT 100");
    if($uploads){while($u=$uploads->fetch_assoc()){$part=sd_storage_dir(false).DIRECTORY_SEPARATOR.$u['temp_name'];if(is_file($part)&&!is_link($part))@unlink($part);$del=$mysqli->prepare('DELETE FROM boom_sd_uploads WHERE upload_id=?');if($del){$del->bind_param('s',$u['upload_id']);$del->execute();$del->close();}}}
    $old=$now-7776000;$stmt=$mysqli->prepare('DELETE FROM boom_sd_notifications WHERE created_at < ?');if($stmt){$stmt->bind_param('i',$old);$stmt->execute();$stmt->close();}
    sd_scan_orphan_files(true);
}
function sd_check_delay($table, $userId, $delay) {
    global $mysqli;
    if($delay<1)return true;
    if(!in_array($table,array('boom_sd_stories','boom_sd_diaries'),true))return false;
    $stmt=$mysqli->prepare("SELECT created_at FROM {$table} WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    if(!$stmt)return false;$stmt->bind_param('i',$userId);$stmt->execute();$stmt->bind_result($last);$has=$stmt->fetch();$stmt->close();
    return !$has || (time()-(int)$last)>=$delay;
}
function sd_upload_policy() {
    return array(
        'jpg'=>array('kind'=>'image','mimes'=>array('image/jpeg','image/pjpeg')),
        'jpeg'=>array('kind'=>'image','mimes'=>array('image/jpeg','image/pjpeg')),
        'png'=>array('kind'=>'image','mimes'=>array('image/png')),
        'webp'=>array('kind'=>'image','mimes'=>array('image/webp')),
        'gif'=>array('kind'=>'image','mimes'=>array('image/gif')),
        'mp4'=>array('kind'=>'video','mimes'=>array('video/mp4')),
        'webm'=>array('kind'=>'video','mimes'=>array('video/webm')),
        'mp3'=>array('kind'=>'audio','mimes'=>array('audio/mpeg','audio/mp3','audio/x-mpeg')),
        'ogg'=>array('kind'=>'audio','mimes'=>array('audio/ogg','application/ogg')),
        'wav'=>array('kind'=>'audio','mimes'=>array('audio/wav','audio/x-wav','audio/wave'))
    );
}
function sd_upload_limit($context, $kind) {
    $cfg=sd_config();$section=$context==='story'?'stories':'diaries';
    $key=$kind==='image'?'max_image_mb':($kind==='video'?'max_video_mb':'max_audio_mb');
    return max(1,(int)$cfg[$section][$key])*1048576;
}
function sd_upload_owned($uploadId, $uid, $lock = false) {
    global $mysqli;
    if(!preg_match('/\A[a-f0-9]{32}\z/i',(string)$uploadId))return null;
    $sql='SELECT * FROM boom_sd_uploads WHERE upload_id=? AND user_id=? LIMIT 1'.($lock?' FOR UPDATE':'');
    $stmt=$mysqli->prepare($sql);if(!$stmt)return null;
    $stmt->bind_param('si',$uploadId,$uid);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();return $row?:null;
}
function sd_upload_finished_file($uploadId, $uid) {
    global $mysqli;
    if(!preg_match('/\A[a-f0-9]{32}\z/i',(string)$uploadId))return null;
    $prefix=hash('sha256','Stories_Diaries:'.$uploadId);
    $stmt=$mysqli->prepare("SELECT * FROM boom_sd_files WHERE user_id=? AND status=0 AND story_id IS NULL AND diary_id IS NULL AND file_name LIKE CONCAT(?,'.%') LIMIT 1");
    if(!$stmt)return null;
    $stmt->bind_param('is',$uid,$prefix);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();return $row?:null;
}
function sd_upload_begin() {
    global $data,$mysqli;
    $context=sd_post('context','story');$context=$context==='diary'?'diary':'story';
    if(!sd_check_feature_permission($context))sd_reply(false,array(),'ليست لديك صلاحية رفع مرفقات لهذا القسم.');
    $name=basename(str_replace("\\",'/',sd_clean_text(sd_post('file_name','file'),255)));
    $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));$policy=sd_upload_policy();$size=(int)sd_post('file_size',0);
    if(!isset($policy[$ext])||$size<1)sd_reply(false,array(),'صيغة الملف أو حجمه غير صالح.');
    $kind=$policy[$ext]['kind'];if($size>sd_upload_limit($context,$kind))sd_reply(false,array(),'حجم الملف يتجاوز الحد المحدد لهذا النوع.');
    $cfg=sd_config();$cap=max(1,(int)$cfg['storage']['max_total_mb'])*1048576;
    $used=$mysqli->query('SELECT COALESCE(SUM(file_size),0) n FROM boom_sd_files');$usedBytes=$used?(int)$used->fetch_assoc()['n']:0;
    $reserved=$mysqli->query('SELECT COALESCE(SUM(total_size),0) n FROM boom_sd_uploads');$reservedBytes=$reserved?(int)$reserved->fetch_assoc()['n']:0;
    if($usedBytes+$reservedBytes+$size>$cap)sd_reply(false,array(),'لا توجد مساحة كافية في الحد الإجمالي لتخزين الإضافة.');
    $storage=sd_storage_dir(true);if(!is_dir($storage)||!is_writable($storage))sd_reply(false,array(),'مجلد التخزين الخاص غير قابل للكتابة.');
    $uploadId=bin2hex(random_bytes(16));$tempName=bin2hex(random_bytes(24)).'.part';$path=$storage.DIRECTORY_SEPARATOR.$tempName;$fp=@fopen($path,'xb');if(!$fp)sd_reply(false,array(),'تعذر إنشاء ملف الرفع المؤقت.');fclose($fp);@chmod($path,0600);
    $now=time();$uid=(int)$data['user_id'];
    $stmt=$mysqli->prepare('INSERT INTO boom_sd_uploads (upload_id,user_id,context,original_name,file_ext,media_kind,total_size,uploaded_size,temp_name,created_at,updated_at) VALUES (?,?,?,?,?,?,?,0,?,?,?)');
    if(!$stmt){@unlink($path);sd_reply(false,array(),'تعذر بدء جلسة الرفع.');}
    $stmt->bind_param('sissssissi',$uploadId,$uid,$context,$name,$ext,$kind,$size,$tempName,$now,$now);$ok=$stmt->execute();$stmt->close();
    if(!$ok){@unlink($path);sd_reply(false,array(),'تعذر تسجيل جلسة الرفع.');}
    sd_reply(true,array('upload_id'=>$uploadId,'chunk_size'=>262144,'uploaded_size'=>0,'total_size'=>$size));
}
function sd_upload_status() {
    global $data;
    $uploadId=(string)sd_post('upload_id','');$uid=(int)$data['user_id'];$row=sd_upload_owned($uploadId,$uid);
    if(!$row){$file=sd_upload_finished_file($uploadId,$uid);if($file)sd_reply(true,array('uploaded_size'=>(int)$file['file_size'],'total_size'=>(int)$file['file_size'],'finished'=>true,'media_id'=>(int)$file['media_id']));sd_reply(false,array(),'جلسة الرفع غير موجودة أو انتهت.');}
    sd_reply(true,array('uploaded_size'=>(int)$row['uploaded_size'],'total_size'=>(int)$row['total_size'],'context'=>$row['context'],'finished'=>false));
}
function sd_upload_chunk() {
    global $data,$mysqli;
    $uid=(int)$data['user_id'];$uploadId=(string)sd_post('upload_id','');$offset=(int)sd_post('offset',-1);
    if(!isset($_FILES['chunk'])||!is_array($_FILES['chunk'])||(int)$_FILES['chunk']['error']!==UPLOAD_ERR_OK||!is_uploaded_file($_FILES['chunk']['tmp_name']))sd_reply(false,array(),'لم يصل جزء صالح من الملف.');
    $chunk=$_FILES['chunk'];$chunkSize=(int)$chunk['size'];if($chunkSize<1||$chunkSize>262144)sd_reply(false,array(),'حجم جزء الرفع غير صالح.');
    $mysqli->begin_transaction();$row=sd_upload_owned($uploadId,$uid,true);
    if(!$row){$mysqli->rollback();sd_reply(false,array(),'جلسة الرفع غير موجودة أو انتهت.');}
    $current=(int)$row['uploaded_size'];$total=(int)$row['total_size'];
    if($offset!==$current||$current+$chunkSize>$total){$mysqli->rollback();sd_reply(false,array('uploaded_size'=>$current),'تغير موضع الرفع؛ أعد مزامنة التقدم.');}
    $path=sd_storage_dir(true).DIRECTORY_SEPARATOR.$row['temp_name'];$fp=@fopen($path,'c+b');if(!$fp){$mysqli->rollback();sd_reply(false,array(),'ملف الرفع المؤقت غير متاح.');}
    if(!flock($fp,LOCK_EX)||fseek($fp,$current)!==0){fclose($fp);$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز كتابة جزء الملف.');}
    $in=fopen($chunk['tmp_name'],'rb');$written=0;
    while($in&&!feof($in)){$buf=fread($in,8192);if($buf===false||$buf==='')break;$n=fwrite($fp,$buf);if($n===false)break;$written+=$n;}
    if($written!==$chunkSize){@ftruncate($fp,$current);fflush($fp);}
    if($in)fclose($in);fflush($fp);flock($fp,LOCK_UN);fclose($fp);
    if($written!==$chunkSize){$mysqli->rollback();sd_reply(false,array(),'لم يكتمل حفظ جزء الملف؛ يمكنك استئناف الرفع.');}
    $next=$current+$written;$now=time();$stmt=$mysqli->prepare('UPDATE boom_sd_uploads SET uploaded_size=?,updated_at=? WHERE upload_id=? AND user_id=? AND uploaded_size=?');
    if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تحديث تقدم الرفع.');}
    $stmt->bind_param('iisii',$next,$now,$uploadId,$uid,$current);$ok=$stmt->execute()&&$stmt->affected_rows===1;$stmt->close();
    if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر اعتماد جزء الرفع.');}
    $mysqli->commit();sd_reply(true,array('uploaded_size'=>$next,'total_size'=>$total));
}
function sd_upload_finish() {
    global $data,$mysqli;
    $uid=(int)$data['user_id'];$uploadId=(string)sd_post('upload_id','');$mysqli->begin_transaction();$row=sd_upload_owned($uploadId,$uid,true);
    if(!$row){$mysqli->rollback();$file=sd_upload_finished_file($uploadId,$uid);if($file)sd_reply(true,array('media_id'=>(int)$file['media_id'],'kind'=>$file['media_kind'],'mime'=>$file['mime_type'],'size'=>(int)$file['file_size'],'name'=>'','finished'=>true),'اكتمل رفع الملف.');sd_reply(false,array(),'جلسة الرفع غير موجودة أو انتهت.');}
    if(!sd_check_feature_permission($row['context'])){$mysqli->rollback();sd_reply(false,array(),'لم تعد لديك صلاحية رفع هذا النوع من المحتوى.');}
    $path=sd_storage_dir(false).DIRECTORY_SEPARATOR.$row['temp_name'];$total=(int)$row['total_size'];$uploaded=(int)$row['uploaded_size'];
    if($uploaded!==$total||!is_file($path)||(int)filesize($path)!==$total){$mysqli->rollback();sd_reply(false,array('uploaded_size'=>$uploaded,'total_size'=>$total),'لم يكتمل رفع الملف بعد.');}
    $policy=sd_upload_policy();$finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($path);$ext=(string)$row['file_ext'];
    if(!isset($policy[$ext])||!in_array($mime,$policy[$ext]['mimes'],true)||$policy[$ext]['kind']!==$row['media_kind']){$mysqli->rollback();sd_reply(false,array(),'نوع الملف الحقيقي لا يطابق امتداده.');}
    // Deterministic private name makes upload_finish idempotent if the network drops after commit.
    $newName=hash('sha256','Stories_Diaries:'.$uploadId).'.'.$ext;$destination=sd_storage_dir(true).DIRECTORY_SEPARATOR.$newName;
    if(!@rename($path,$destination)){$mysqli->rollback();sd_reply(false,array(),'تعذر اعتماد الملف في التخزين الخاص.');}
    @chmod($destination,0640);$now=time();$kind=$row['media_kind'];
    $stmt=$mysqli->prepare('INSERT INTO boom_sd_files (user_id,media_kind,file_name,mime_type,file_size,created_at,status) VALUES (?,?,?,?,?,?,0)');
    if(!$stmt){@unlink($destination);$mysqli->rollback();sd_reply(false,array(),'تعذر تسجيل الملف بعد اكتمال الرفع.');}
    $stmt->bind_param('isssii',$uid,$kind,$newName,$mime,$total,$now);$ok=$stmt->execute();$mediaId=(int)$stmt->insert_id;$stmt->close();
    if(!$ok){@unlink($destination);$mysqli->rollback();sd_reply(false,array(),'تعذر تسجيل الملف بعد اكتمال الرفع.');}
    $del=$mysqli->prepare('DELETE FROM boom_sd_uploads WHERE upload_id=? AND user_id=?');if($del){$del->bind_param('si',$uploadId,$uid);$del->execute();$del->close();}
    if(!$mysqli->commit()){@rename($destination,$path);sd_reply(false,array(),'تعذر اعتماد اكتمال الرفع.');}
    sd_reply(true,array('media_id'=>$mediaId,'kind'=>$kind,'mime'=>$mime,'size'=>$total,'name'=>$row['original_name']),'اكتمل رفع الملف.');
}
function sd_upload_cancel() {
    global $data,$mysqli;
    $uid=(int)$data['user_id'];$uploadId=(string)sd_post('upload_id','');$row=sd_upload_owned($uploadId,$uid);
    if($row){$path=sd_storage_dir(false).DIRECTORY_SEPARATOR.$row['temp_name'];if(is_file($path)&&!is_link($path))@unlink($path);$stmt=$mysqli->prepare('DELETE FROM boom_sd_uploads WHERE upload_id=? AND user_id=?');if($stmt){$stmt->bind_param('si',$uploadId,$uid);$stmt->execute();$stmt->close();}}
    else{$file=sd_upload_finished_file($uploadId,$uid);if($file)sd_media_remove($file);}
    sd_reply(true,array());
}

function sd_apply_gold_cost($featureKey, $objectType, $objectId, $requestKey) {
    global $mysqli, $data, $setting;
    $cfg=sd_config();
    if (empty($cfg['wallet']['enabled'])) return true;
    $cost=max(0,(int)($cfg['wallet'][$featureKey]??0));
    if($cost<1)return true;
    if(!function_exists('useWallet') || !useWallet() || empty($setting['use_wallet']))return false;
    $uid=(int)$data['user_id'];
    $update=$mysqli->prepare('UPDATE boom_users SET user_gold = user_gold - ?, user_sgold = user_sgold + ? WHERE user_id = ? AND user_gold >= ? LIMIT 1');
    if(!$update)return false;$update->bind_param('iiii',$cost,$cost,$uid,$cost);$ok=$update->execute() && $update->affected_rows===1;$update->close();
    if(!$ok)return false;
    $now=time();$stmt=$mysqli->prepare('INSERT INTO boom_sd_payments (user_id, object_type, object_id, amount, currency, request_key, created_at) VALUES (?, ?, ?, ?, \'gold\', ?, ?)');
    if(!$stmt)return false;$stmt->bind_param('isiisi',$uid,$objectType,$objectId,$cost,$requestKey,$now);$saved=$stmt->execute();$stmt->close();
    return $saved;
}
function sd_idempotent_existing($table, $idField, $requestKey, $userId) {
    global $mysqli;
    if(!in_array($table,array('boom_sd_stories','boom_sd_diaries'),true))return 0;
    $stmt=$mysqli->prepare("SELECT {$idField} FROM {$table} WHERE request_key = ? AND user_id = ? LIMIT 1");if(!$stmt)return 0;
    $stmt->bind_param('si',$requestKey,$userId);$stmt->execute();$stmt->bind_result($id);$has=$stmt->fetch();$stmt->close();return $has?(int)$id:0;
}
function sd_validate_media_for_publish($mediaId, $uid, $kindExpected = '') {
    global $mysqli;
    if($mediaId<1)return null;
    $stmt=$mysqli->prepare('SELECT * FROM boom_sd_files WHERE media_id = ? AND user_id = ? AND status = 0 AND story_id IS NULL AND diary_id IS NULL LIMIT 1 FOR UPDATE');
    if(!$stmt)return false;$stmt->bind_param('ii',$mediaId,$uid);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$row || ($kindExpected!=='' && $row['media_kind']!==$kindExpected))return false;
    return $row;
}

if(!sd_ensure_uploads_table())sd_reply(false,array(),'تعذر تهيئة جدول جلسات الرفع.');
$action=(string)sd_post('action','');
if(!sd_is_enabled() && strpos($action,'admin_')!==0)sd_reply(false,array(),'إضافة اليوميات والقصص معطلة حالياً.');

switch($action) {
case 'badge_count': {
    $uid=(int)$data['user_id'];
    $appearance=sd_config()['appearance'];
    if (empty($appearance['nav_counter_enabled'])) sd_reply(true,array('count'=>0,'enabled'=>false,'appearance'=>$appearance));
    $cursor=sd_badge_read_cursor($uid);
    if ($cursor===false) sd_reply(false,array(),'تعذر تحميل عداد القصص واليوميات.');
    $count=sd_badge_visible_count($uid,$cursor);
    sd_reply(true,array('count'=>$count,'enabled'=>true,'appearance'=>$appearance));
}
case 'badge_mark_read': {
    $uid=(int)$data['user_id'];
    if (!sd_badge_mark_read($uid)) sd_reply(false,array(),'تعذر تحديث حالة قراءة القصص واليوميات.');
    sd_reply(true,array('count'=>0,'read'=>true));
}
case 'bootstrap': {
    $cfg=sd_config();$uid=(int)$data['user_id'];$user=sd_user_public($data);$now=time();
    $stories=array();
    if(!empty($cfg['general']['stories_enabled']) && sd_rank_can('story_view')){
        $res=$mysqli->query("SELECT s.*,u.user_name,u.user_tumb,u.user_rank,f.media_id,f.media_kind,f.mime_type,f.file_size,f.file_name,(SELECT COUNT(*) FROM boom_sd_story_views v WHERE v.story_id=s.story_id) AS view_count, (SELECT COUNT(*) FROM boom_sd_story_views v2 WHERE v2.story_id=s.story_id AND v2.viewer_id={$uid}) AS viewed_by_me, (SELECT COUNT(*) FROM boom_sd_story_replies sr WHERE sr.story_id=s.story_id) AS reply_count FROM boom_sd_stories s JOIN boom_users u ON u.user_id=s.user_id LEFT JOIN boom_sd_files f ON f.story_id=s.story_id WHERE s.status=1 AND s.expires_at>{$now} ORDER BY s.is_pinned DESC,s.created_at DESC LIMIT 120");
        if($res){while($row=$res->fetch_assoc()){
            if(!sd_can_view($row,'story'))continue;
            $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));
            $stories[]=array('id'=>(int)$row['story_id'],'author_id'=>$author['id'],'author_name'=>$author['name'],'avatar'=>$author['avatar'],'type'=>$row['story_type'],'text'=>$row['text_content'],'caption'=>$row['caption'],'background'=>$row['background'],'privacy'=>$row['privacy'],'privacy_label'=>sd_public_privacy($row['privacy']),'privacy_rank'=>(int)$row['privacy_rank'],'created_at'=>(int)$row['created_at'],'time'=>sd_relative_time($row['created_at']),'expires_at'=>(int)$row['expires_at'],'display_seconds'=>(int)$row['display_seconds'],'views'=>(int)$row['view_count'],'reply_count'=>(int)$row['reply_count'],'seen'=>(int)$row['viewed_by_me']>0,'pinned'=>(int)$row['is_pinned'],'media'=>sd_format_media($row['media_id']?$row:null),'mine'=>$author['id']===$uid,'can_delete'=>sd_operation_allowed($row,'story_delete','delete'),'can_edit'=>sd_operation_allowed($row,'story_edit','edit'),'can_pin'=>!empty($cfg['stories']['pin_enabled'])&&sd_operation_allowed($row,'story_pin','pin'),'can_viewers'=>!empty($cfg['stories']['viewers_enabled'])&&sd_operation_allowed($row,'story_viewers','viewers'),'can_report'=>!empty($cfg['moderation']['allow_reports'])&&!($author['id']===$uid),'reactions'=>array());
        }}
    }
    if($stories){$storyIds=implode(',',array_map(function($x){return (int)$x['id'];},$stories));$storyCounts=$mysqli->query("SELECT story_id,reaction,COUNT(*) AS total FROM boom_sd_story_reactions WHERE story_id IN ({$storyIds}) GROUP BY story_id,reaction");$storyCountMap=array();if($storyCounts){while($r=$storyCounts->fetch_assoc())$storyCountMap[(int)$r['story_id']][$r['reaction']]=(int)$r['total'];}$storyMine=$mysqli->query("SELECT story_id,reaction FROM boom_sd_story_reactions WHERE user_id={$uid} AND story_id IN ({$storyIds})");$storyMineMap=array();if($storyMine){while($r=$storyMine->fetch_assoc())$storyMineMap[(int)$r['story_id']]=$r['reaction'];}foreach($stories as &$storyItem){foreach($cfg['reactions'] as $reactionItem){$emoji=(string)$reactionItem['emoji'];$storyItem['reactions'][$emoji]=array('count'=>$storyCountMap[$storyItem['id']][$emoji]??0,'active'=>isset($storyMineMap[$storyItem['id']])&&$storyMineMap[$storyItem['id']]===$emoji,'key'=>$reactionItem['key']);}}unset($storyItem);}
    $diaries=array();
    if(!empty($cfg['general']['diaries_enabled']) && sd_rank_can('diary_view')){
        $res=$mysqli->query("SELECT d.*,u.user_name,u.user_tumb,u.user_rank,f.media_id,f.media_kind,f.mime_type,f.file_size,f.file_name FROM boom_sd_diaries d JOIN boom_users u ON u.user_id=d.user_id LEFT JOIN boom_sd_files f ON f.diary_id=d.diary_id WHERE d.status=1 AND d.expires_at>{$now} ORDER BY d.is_pinned DESC,d.created_at DESC LIMIT 40");
        if($res){while($row=$res->fetch_assoc()){
            if(!sd_can_view($row,'diary'))continue;
            $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));
            $diaries[]=array('id'=>(int)$row['diary_id'],'author_id'=>$author['id'],'author_name'=>$author['name'],'avatar'=>$author['avatar'],'title'=>$row['title'],'content'=>$row['content'],'category'=>$row['category'],'tags'=>sd_json_field($row['tags']),'privacy'=>$row['privacy'],'privacy_label'=>sd_public_privacy($row['privacy']),'privacy_rank'=>(int)$row['privacy_rank'],'created_at'=>(int)$row['created_at'],'time'=>sd_relative_time($row['created_at']),'expires_at'=>(int)$row['expires_at'],'pinned'=>(int)$row['is_pinned'],'media'=>sd_format_media($row['media_id']?$row:null),'mine'=>$author['id']===$uid,'can_delete'=>sd_operation_allowed($row,'diary_delete','delete'),'can_edit'=>sd_operation_allowed($row,'diary_edit','edit'),'can_pin'=>!empty($cfg['diaries']['pin_enabled'])&&sd_operation_allowed($row,'diary_pin','pin'),'can_report'=>!empty($cfg['moderation']['allow_reports'])&&!($author['id']===$uid));
        }}
    }
    if($diaries){$ids=implode(',',array_map(function($x){return (int)$x['id'];},$diaries));
        $counts=$mysqli->query("SELECT diary_id,reaction,COUNT(*) AS total FROM boom_sd_diary_reactions WHERE diary_id IN ({$ids}) GROUP BY diary_id,reaction");$countMap=array();if($counts){while($r=$counts->fetch_assoc())$countMap[(int)$r['diary_id']][$r['reaction']]=(int)$r['total'];}
        $mine=$mysqli->query("SELECT diary_id,reaction FROM boom_sd_diary_reactions WHERE user_id={$uid} AND diary_id IN ({$ids})");$mineMap=array();if($mine){while($r=$mine->fetch_assoc())$mineMap[(int)$r['diary_id']]=$r['reaction'];}
        $comments=$mysqli->query("SELECT diary_id,COUNT(*) AS total FROM boom_sd_diary_comments WHERE status=1 AND diary_id IN ({$ids}) GROUP BY diary_id");$commentMap=array();if($comments){while($r=$comments->fetch_assoc())$commentMap[(int)$r['diary_id']]=(int)$r['total'];}
        foreach($diaries as &$d){$d['reactions']=array();foreach($cfg['reactions'] as $reaction){$key=$reaction['key'];$d['reactions'][$key]=array('count'=>$countMap[$d['id']][$key]??0,'active'=>isset($mineMap[$d['id']])&&$mineMap[$d['id']]===$key,'emoji'=>$reaction['emoji'],'label'=>$reaction['label']);}$d['comments_count']=$commentMap[$d['id']]??0;}unset($d);
    }
    $permissions=array(
        'can_story_view'=>sd_rank_can('story_view'),'can_story_publish'=>sd_check_feature_permission('story'),'can_diary_view'=>sd_rank_can('diary_view'),'can_diary_publish'=>sd_check_feature_permission('diary'),
        'can_story_react'=>sd_is_enabled('story')&&!empty($cfg['stories']['reactions_enabled'])&&!empty($cfg['reactions'])&&sd_rank_can('story_react'),'can_story_reply'=>sd_is_enabled('story')&&!empty($cfg['stories']['replies_enabled'])&&sd_rank_can('story_reply'),
        'can_diary_react'=>sd_is_enabled('diary')&&!empty($cfg['reactions'])&&sd_rank_can('diary_react'),'can_comment'=>sd_is_enabled('diary')&&!empty($cfg['diaries']['comments_enabled'])&&sd_rank_can('diary_comment'),
        'can_comment_reply'=>sd_is_enabled('diary')&&!empty($cfg['diaries']['replies_enabled'])&&sd_rank_can('diary_reply'),'can_comment_react'=>sd_is_enabled('diary')&&!empty($cfg['reactions'])&&!empty($cfg['diaries']['comment_reactions_enabled'])&&sd_rank_can('comment_react')
    );
    $pub=array('enabled'=>(bool)$cfg['general']['enabled'],'stories'=>(bool)$cfg['general']['stories_enabled'],'diaries'=>$cfg['general']['diaries_enabled'],'privacy'=>array('friends_enabled'=>(bool)$cfg['privacy']['friends_enabled'],'rank_enabled'=>(bool)$cfg['privacy']['rank_enabled'],'private_enabled'=>(bool)$cfg['privacy']['private_enabled']),'story_text_display_seconds'=>(int)$cfg['stories']['text_display_seconds'],'story_image_display_seconds'=>(int)$cfg['stories']['image_display_seconds'],'story_text_max'=>(int)$cfg['stories']['text_max'],'story_caption_max'=>(int)$cfg['stories']['caption_max'],'story_max_batch_items'=>(int)$cfg['stories']['max_batch_items'],'diary_text_max'=>(int)$cfg['diaries']['text_max'],'diary_title_max'=>(int)$cfg['diaries']['title_max'],'comment_max'=>(int)$cfg['diaries']['comment_max'],'reactions'=>$cfg['reactions'],'appearance'=>$cfg['appearance'],'categories'=>array('خواطر','يوميات','تقنية','اقتباسات'));
    if(mt_rand(1,100)===1)sd_cleanup_expired();
    sd_reply(true,array('user'=>$user,'stories'=>$stories,'diaries'=>$diaries,'permissions'=>$permissions,'settings'=>$pub));
}
case 'upload_begin': sd_upload_begin(); break;
case 'upload_status': sd_upload_status(); break;
case 'upload_chunk': sd_upload_chunk(); break;
case 'upload_finish': sd_upload_finish(); break;
case 'upload_cancel': sd_upload_cancel(); break;
case 'discard_upload': {
    $id=(int)sd_post('media_id',0);$uid=(int)$data['user_id'];$stmt=$mysqli->prepare('SELECT * FROM boom_sd_files WHERE media_id=? AND user_id=? AND status=0 LIMIT 1');if(!$stmt)sd_reply(false,array(),'تعذر التحقق من الملف المؤقت.');$stmt->bind_param('ii',$id,$uid);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();if($row)sd_media_remove($row);sd_reply(true,array());
}
case 'create_story_batch': {
    global $mysqli,$data;
    if(!sd_check_feature_permission('story'))sd_reply(false,array(),'ليس لديك صلاحية نشر القصص.');
    $cfg=sd_config();$ids=sd_json_field(sd_post('media_ids','[]'));$max=max(1,min(20,(int)$cfg['stories']['max_batch_items']));
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),function($v){return $v>0;})));
    if(!$ids||count($ids)>$max)sd_reply(false,array(),'عدد الملفات غير صالح أو تجاوز الحد الذي حددته الإدارة.');
    $privacy=sd_validate_privacy(sd_post('privacy','public'),$cfg);if($privacy===false)sd_reply(false,array(),'إعداد الخصوصية المختار غير متاح؛ لم يتم تغيير المحتوى إلى عام.');
    $rank=max(0,min(100,(int)sd_post('privacy_rank',0)));$uid=(int)$data['user_id'];
    if(!sd_check_delay('boom_sd_stories',$uid,(int)$cfg['stories']['publish_delay_seconds']))sd_reply(false,array(),'يرجى الانتظار قبل نشر مجموعة قصص جديدة.');
    $mysqli->begin_transaction();$now=time();$expiry=$now+max(1,(int)$cfg['stories']['expiry_hours'])*3600;$published=array();
    foreach($ids as $index=>$mediaId){
        $media=sd_validate_media_for_publish($mediaId,$uid);if(!$media){$mysqli->rollback();sd_reply(false,array(),'أحد الملفات غير مكتمل أو لا تملك صلاحية نشره. لم يتم نشر أي قصة.');}
        $type=$media['media_kind'];$duration=$type==='image'?max(1,min(60,(int)$cfg['stories']['image_display_seconds'])):0;$requestKey=bin2hex(random_bytes(16));
        $stmt=$mysqli->prepare('INSERT INTO boom_sd_stories (user_id,story_type,request_key,text_content,caption,background,privacy,privacy_rank,created_at,expires_at,display_seconds) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز نشر القصص.');}
        $empty='';$background='';$stmt->bind_param('issssssiiii',$uid,$type,$requestKey,$empty,$empty,$background,$privacy,$rank,$now,$expiry,$duration);$ok=$stmt->execute();$storyId=(int)$stmt->insert_id;$stmt->close();
        if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر حفظ مجموعة القصص.');}
        $link=$mysqli->prepare('UPDATE boom_sd_files SET story_id=?,status=1 WHERE media_id=? AND user_id=? AND status=0 AND story_id IS NULL AND diary_id IS NULL');
        if(!$link){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط أحد مرفقات القصص.');}
        $link->bind_param('iii',$storyId,$mediaId,$uid);$linked=$link->execute()&&$link->affected_rows===1;$link->close();
        if(!$linked){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط أحد مرفقات القصص. لم يتم نشر المجموعة.');}
        if(!sd_apply_gold_cost('story_'.$type,'story',$storyId,$requestKey)){$mysqli->rollback();sd_reply(false,array(),'تعذر خصم تكلفة نشر القصص. تحقق من رصيد الذهب.');}
        $published[]=$storyId;
    }
    if(!$mysqli->commit())sd_reply(false,array(),'تعذر اعتماد نشر مجموعة القصص.');
    if(function_exists('redisUpdateUser'))redisUpdateUser($uid);sd_log('story_batch_create','story',0,'count='.count($published));
    if(!empty($cfg['notifications']['friends_new_story'])){$friends=$mysqli->query("SELECT DISTINCT u.user_id,u.user_rank FROM boom_friends bf JOIN boom_users u ON u.user_id=CASE WHEN bf.hunter={$uid} THEN bf.target ELSE bf.hunter END WHERE (bf.hunter={$uid} OR bf.target={$uid}) AND bf.fstatus=3");if($friends){$friendRows=array();while($f=$friends->fetch_assoc())$friendRows[]=$f;foreach($published as $storyId){$access=array('user_id'=>$uid,'privacy'=>$privacy,'privacy_rank'=>$rank);foreach($friendRows as $f){if(sd_can_view($access,'story',array('user_id'=>(int)$f['user_id'],'user_rank'=>(int)$f['user_rank'])))sd_notify((int)$f['user_id'],$uid,'story',$storyId,'friend_story','نشر صديقك قصة جديدة.','friend_story_'.$storyId.'_'.(int)$f['user_id']);}}}}
    sd_reply(true,array('ids'=>$published,'count'=>count($published)),'تم نشر القصص بعد اكتمال رفع جميع ملفاتها.');
}
case 'create_story': {
    global $mysqli,$data;
    if(!sd_check_feature_permission('story'))sd_reply(false,array(),'ليس لديك صلاحية نشر القصص.');
    $cfg=sd_config();$type=(string)sd_post('type','text');$valid=array('text','image','video','audio');if(!in_array($type,$valid,true))sd_reply(false,array(),'نوع القصة غير صالح.');
    $text=sd_clean_text(sd_post('text',''),(int)$cfg['stories']['text_max']);$caption=sd_clean_text(sd_post('caption',''),(int)$cfg['stories']['caption_max']);$bg=sd_clean_text(sd_post('background',''),180);$privacy=sd_validate_privacy(sd_post('privacy','public'),$cfg);if($privacy===false)sd_reply(false,array(),'إعداد الخصوصية المختار غير متاح؛ لم يتم تغيير المحتوى إلى عام.');
    $privacyRank=max(0,min(100,(int)sd_post('privacy_rank',0)));$mediaId=(int)sd_post('media_id',0);$uid=(int)$data['user_id'];$requestKey=preg_replace('/[^A-Za-z0-9_-]/','',(string)sd_post('request_key',''));if($requestKey==='')$requestKey=bin2hex(random_bytes(16));$requestKey=substr($requestKey,0,64);
    $existing=sd_idempotent_existing('boom_sd_stories','story_id',$requestKey,$uid);if($existing)sd_reply(true,array('id'=>$existing,'duplicate'=>1),'سبق نشر هذه القصة.');
    if(($type==='text'&&$text==='')||($type!=='text'&&$mediaId<1))sd_reply(false,array(),'أكمل محتوى القصة أو اختر ملفاً.');
    if(!sd_check_delay('boom_sd_stories',$uid,(int)$cfg['stories']['publish_delay_seconds']))sd_reply(false,array(),'يرجى الانتظار قبل نشر قصة أخرى.');
    $media=null;if($mediaId){$expected=$type==='image'?'image':$type;$media=sd_validate_media_for_publish($mediaId,$uid,$expected);if($media===false)sd_reply(false,array(),'المرفق غير صالح أو لا تملك صلاحية استخدامه.');}
    $mysqli->begin_transaction();$now=time();$expiry=$now+max(1,(int)$cfg['stories']['expiry_hours'])*3600;$duration=$type==='text'?max(1,min(60,(int)$cfg['stories']['text_display_seconds'])):($type==='image'?max(1,min(60,(int)$cfg['stories']['image_display_seconds'])):0);
    $stmt=$mysqli->prepare('INSERT INTO boom_sd_stories (user_id,story_type,request_key,text_content,caption,background,privacy,privacy_rank,created_at,expires_at,display_seconds) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز نشر القصة.');}
    $stmt->bind_param('issssssiiii',$uid,$type,$requestKey,$text,$caption,$bg,$privacy,$privacyRank,$now,$expiry,$duration);$ok=$stmt->execute();$id=(int)$stmt->insert_id;$stmt->close();
    if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر حفظ القصة.');}
    if($media){$up=$mysqli->prepare('UPDATE boom_sd_files SET story_id=?,status=1 WHERE media_id=? AND user_id=? AND status=0');if(!$up){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق القصة.');}$up->bind_param('iii',$id,$mediaId,$uid);$linked=$up->execute()&&$up->affected_rows===1;$up->close();if(!$linked){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق القصة.');}}
    $costKey=$type==='text'?'story_text':'story_'.$type;if(!sd_apply_gold_cost($costKey,'story',$id,$requestKey)){$mysqli->rollback();sd_reply(false,array(),'تعذر خصم تكلفة النشر. تحقق من المحفظة ورصيد الذهب.');}
    $mysqli->commit();if(function_exists('redisUpdateUser'))redisUpdateUser($uid);sd_log('story_create','story',$id,$type);
    $msg='نشر قصة جديدة.';$cfg=sd_config();if(!empty($cfg['notifications']['friends_new_story'])){$friends=$mysqli->query("SELECT DISTINCT u.user_id,u.user_rank FROM boom_friends bf JOIN boom_users u ON u.user_id=CASE WHEN bf.hunter={$uid} THEN bf.target ELSE bf.hunter END WHERE (bf.hunter={$uid} OR bf.target={$uid}) AND bf.fstatus=3");if($friends){$storyAccess=array('user_id'=>$uid,'privacy'=>$privacy,'privacy_rank'=>$privacyRank);while($f=$friends->fetch_assoc()){$friendData=array('user_id'=>(int)$f['user_id'],'user_rank'=>(int)$f['user_rank']);if(sd_can_view($storyAccess,'story',$friendData))sd_notify((int)$f['user_id'],$uid,'story',$id,'friend_story','نشر صديقك قصة جديدة.','friend_story_'.$id.'_'.(int)$f['user_id']);}}}
    sd_reply(true,array('id'=>$id),'تم نشر القصة بنجاح.');
}
case 'edit_story': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);if(!$story||!sd_operation_allowed($story,'story_edit','edit'))sd_reply(false,array(),'لا تملك صلاحية تعديل هذه القصة.');
    $cfg=sd_config();$type=(string)sd_post('type',$story['story_type']);if(!in_array($type,array('text','image','video','audio'),true))$type=$story['story_type'];
    $text=sd_clean_text(sd_post('text',$story['text_content']),(int)$cfg['stories']['text_max']);$caption=sd_clean_text(sd_post('caption',$story['caption']),(int)$cfg['stories']['caption_max']);$privacy=sd_validate_privacy(sd_post('privacy',$story['privacy']),$cfg,$story['privacy']);if($privacy===false)sd_reply(false,array(),'إعداد الخصوصية المختار غير متاح؛ احتفظ بالإعداد السابق أو اختر إعداداً متاحاً.');
    $rank=max(0,min(100,(int)sd_post('privacy_rank',$story['privacy_rank'])));$mediaId=(int)sd_post('media_id',0);$uid=(int)$data['user_id'];
    if($type==='text'&&$text==='')sd_reply(false,array(),'اكتب محتوى القصة أولاً.');
    $mysqli->begin_transaction();$newMedia=null;$oldFiles=array();
    if($mediaId>0){$expected=$type==='image'?'image':$type;$newMedia=sd_validate_media_for_publish($mediaId,$uid,$expected);if(!$newMedia){$mysqli->rollback();sd_reply(false,array(),'المرفق الجديد غير صالح أو لا تملك صلاحية استخدامه.');}}
    elseif($type!=='text'&&$story['story_type']==='text'){$mysqli->rollback();sd_reply(false,array(),'اختر ملفاً جديداً لهذا النوع من القصص.');}
    $old=$mysqli->prepare('SELECT * FROM boom_sd_files WHERE story_id=? FOR UPDATE');if($old){$old->bind_param('i',$id);$old->execute();$rr=$old->get_result();if($rr){while($f=$rr->fetch_assoc())$oldFiles[]=$f;}$old->close();}
    if($newMedia){$link=$mysqli->prepare('UPDATE boom_sd_files SET story_id=?,diary_id=NULL,status=1 WHERE media_id=? AND user_id=? AND status=0');if(!$link){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق القصة الجديد.');}$link->bind_param('iii',$id,$mediaId,$uid);$linked=$link->execute()&&$link->affected_rows===1;$link->close();if(!$linked){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق القصة الجديد.');}}
    $removeOld=($type==='text'||$newMedia);
    if($removeOld){$del=$mysqli->prepare('DELETE FROM boom_sd_files WHERE story_id=?'.($newMedia?' AND media_id<>?':''));if(!$del){$mysqli->rollback();sd_reply(false,array(),'تعذر تحديث مرفقات القصة.');}if($newMedia)$del->bind_param('ii',$id,$mediaId);else $del->bind_param('i',$id);$del->execute();$del->close();}
    $finalType=$type==='text'?'text':($newMedia?$newMedia['media_kind']:$story['story_type']);$duration=$finalType==='text'?max(1,min(60,(int)$cfg['stories']['text_display_seconds'])):($finalType==='image'?max(1,min(60,(int)$cfg['stories']['image_display_seconds'])):0);$now=time();$stmt=$mysqli->prepare('UPDATE boom_sd_stories SET story_type=?,text_content=?,caption=?,privacy=?,privacy_rank=?,display_seconds=?,updated_at=? WHERE story_id=?');if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز التعديل.');}$stmt->bind_param('ssssiiii',$finalType,$text,$caption,$privacy,$rank,$duration,$now,$id);$ok=$stmt->execute();$stmt->close();if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر حفظ تعديلات القصة.');}
    if(!$mysqli->commit())sd_reply(false,array(),'تعذر اعتماد التعديلات.');if($removeOld){foreach($oldFiles as $f){if(!$newMedia||(int)$f['media_id']!==(int)$mediaId){$path=sd_media_path((string)$f['file_name']);if($path)@unlink($path);}}}
    sd_log('story_edit','story',$id);sd_reply(true,array(),'تم تعديل القصة.');
}
case 'delete_story': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);if(!$story||!sd_operation_allowed($story,'story_delete','delete'))sd_reply(false,array(),'لا تملك صلاحية حذف هذه القصة.');sd_delete_story_row($id);sd_log('story_delete','story',$id);sd_reply(true,array(),'تم حذف القصة.');
}
case 'pin_story': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);$cfg=sd_config();if(!$story||empty($cfg['stories']['pin_enabled'])||!sd_operation_allowed($story,'story_pin','pin'))sd_reply(false,array(),'لا تملك صلاحية تثبيت هذه القصة.');$pin=(int)!((int)$story['is_pinned']);$stmt=$mysqli->prepare('UPDATE boom_sd_stories SET is_pinned=? WHERE story_id=?');if(!$stmt)sd_reply(false,array(),'تعذر تحديث التثبيت.');$stmt->bind_param('ii',$pin,$id);$ok=$stmt->execute();$stmt->close();sd_log($pin?'story_pin':'story_unpin','story',$id);sd_reply($ok,array('pinned'=>$pin),$ok?'تم تحديث حالة التثبيت.':'تعذر التحديث.');
}
case 'story_view': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);if(!sd_is_enabled('story')||!$story||!sd_can_view($story,'story'))sd_reply(false,array(),'هذه القصة غير متاحة لك.');$uid=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('INSERT IGNORE INTO boom_sd_story_views (story_id,viewer_id,viewed_at) VALUES (?,?,?)');if(!$stmt)sd_reply(false,array(),'تعذر تسجيل المشاهدة.');$stmt->bind_param('iii',$id,$uid,$now);$stmt->execute();$new=$stmt->affected_rows>0;$stmt->close();$count=$mysqli->query("SELECT COUNT(*) AS n FROM boom_sd_story_views WHERE story_id={$id}");$total=$count?(int)$count->fetch_assoc()['n']:0;sd_reply(true,array('new'=>$new,'views'=>$total));
}
case 'story_replies': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);
    if(!sd_is_enabled('story') || !$story || ((int)$story['user_id']!==(int)$data['user_id'] && !sd_is_admin())) sd_reply(false,array(),'ردود القصة متاحة لصاحب القصة فقط.');
    $stmt=$mysqli->prepare('SELECT r.reply_id,r.user_id,r.reply_text,r.created_at,u.user_name,u.user_tumb FROM boom_sd_story_replies r JOIN boom_users u ON u.user_id=r.user_id WHERE r.story_id=? ORDER BY r.created_at DESC LIMIT 100');
    if(!$stmt) sd_reply(false,array(),'تعذر تحميل ردود القصة.');
    $stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$items=array();
    while($res && $row=$res->fetch_assoc()) $items[]=array('id'=>(int)$row['reply_id'],'user_id'=>(int)$row['user_id'],'author'=>$row['user_name'],'avatar'=>myAvatar($row['user_tumb']),'text'=>$row['reply_text'],'time'=>sd_relative_time($row['created_at']));
    $stmt->close();sd_reply(true,array('replies'=>$items));
}
case 'story_viewers': {
    $id=(int)sd_post('id',0);$story=sd_find_story($id);if(!sd_is_enabled('story')||empty(sd_config()['stories']['viewers_enabled'])||!$story||!sd_can_view($story,'story')||!sd_operation_allowed($story,'story_viewers','viewers'))sd_reply(false,array(),'قائمة المشاهدين غير متاحة لك.');$stmt=$mysqli->prepare('SELECT u.user_id,u.user_name,u.user_tumb,v.viewed_at FROM boom_sd_story_views v JOIN boom_users u ON u.user_id=v.viewer_id WHERE v.story_id=? ORDER BY v.viewed_at DESC LIMIT 200');if(!$stmt)sd_reply(false,array(),'تعذر جلب المشاهدين.');$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$list=array();while($res&&$r=$res->fetch_assoc())$list[]=array('id'=>(int)$r['user_id'],'name'=>$r['user_name'],'avatar'=>myAvatar($r['user_tumb']),'time'=>sd_relative_time($r['viewed_at']));$stmt->close();sd_reply(true,array('viewers'=>$list));
}
case 'story_react': {
    $id=(int)sd_post('id',0);$emoji=sd_clean_text(sd_post('reaction',''),24);$story=sd_find_story($id);$cfg=sd_config();if(!sd_is_enabled('story')||!$story||!sd_can_view($story,'story')||empty($cfg['stories']['reactions_enabled'])||!sd_can('story_react'))sd_reply(false,array(),'التفاعل على هذه القصة غير متاح.');$valid=array();foreach($cfg['reactions'] as $reactionItem)$valid[]=(string)$reactionItem['emoji'];if(!in_array($emoji,$valid,true))sd_reply(false,array(),'نوع التفاعل غير صالح.');$uid=(int)$data['user_id'];$old='';$check=$mysqli->prepare('SELECT reaction FROM boom_sd_story_reactions WHERE story_id=? AND user_id=? LIMIT 1');if($check){$check->bind_param('ii',$id,$uid);$check->execute();$check->bind_result($oldValue);if($check->fetch())$old=$oldValue;$check->close();}
    if($old===$emoji){$stmt=$mysqli->prepare('DELETE FROM boom_sd_story_reactions WHERE story_id=? AND user_id=?');if($stmt){$stmt->bind_param('ii',$id,$uid);$stmt->execute();$stmt->close();}}else{$stmt=$mysqli->prepare('INSERT INTO boom_sd_story_reactions (story_id,user_id,reaction,created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reaction=VALUES(reaction),created_at=VALUES(created_at)');$now=time();if($stmt){$stmt->bind_param('iisi',$id,$uid,$emoji,$now);$stmt->execute();$stmt->close();}if((int)$story['user_id']!==$uid&&!empty($cfg['notifications']['story_reactions']))sd_notify((int)$story['user_id'],$uid,'story',$id,'story_reaction','تفاعل مع قصتك.','story_reaction_'.$id.'_'.$uid);}
    $countStmt=$mysqli->prepare('SELECT COUNT(*) FROM boom_sd_story_reactions WHERE story_id=? AND reaction=?');$count=0;if($countStmt){$countStmt->bind_param('is',$id,$emoji);$countStmt->execute();$countStmt->bind_result($countValue);if($countStmt->fetch())$count=(int)$countValue;$countStmt->close();}sd_reply(true,array('active'=>$old!==$emoji,'count'=>$count,'reaction'=>$emoji,'previous'=>$old));
}
case 'story_reply': {
    $id=(int)sd_post('id',0);$text=sd_clean_text(sd_post('text',''),1200);$story=sd_find_story($id);$cfg=sd_config();if(!sd_is_enabled('story')||!$story||!sd_can_view($story,'story')||empty($cfg['stories']['replies_enabled'])||!sd_can('story_reply'))sd_reply(false,array(),'الرد على هذه القصة غير متاح.');if($text==='')sd_reply(false,array(),'اكتب الرد أولاً.');$uid=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('INSERT INTO boom_sd_story_replies (story_id,user_id,reply_text,created_at) VALUES (?,?,?,?)');if(!$stmt)sd_reply(false,array(),'تعذر تجهيز الرد.');$stmt->bind_param('iisi',$id,$uid,$text,$now);$ok=$stmt->execute();$replyId=(int)$stmt->insert_id;$stmt->close();if($ok){sd_log('story_reply','story',$id);if(!empty($cfg['notifications']['story_replies']))sd_notify((int)$story['user_id'],$uid,'story',$id,'story_reply','أرسل رداً على قصتك.','story_reply_'.$replyId);}sd_reply($ok,array('id'=>$replyId),$ok?'تم إرسال الرد.':'تعذر إرسال الرد.');
}
case 'create_diary': {
    if(!sd_check_feature_permission('diary'))sd_reply(false,array(),'ليس لديك صلاحية نشر اليوميات.');$cfg=sd_config();$title=sd_clean_text(sd_post('title',''),(int)$cfg['diaries']['title_max']);$content=sd_clean_text(sd_post('content',''),(int)$cfg['diaries']['text_max']);$category=sd_clean_text(sd_post('category','يوميات'),64);$tagsInput=sd_clean_text(sd_post('tags',''),500);$tags=array();foreach(preg_split('/\s+/',trim($tagsInput)) as $tag){$tag=trim($tag);if($tag!==''&&count($tags)<12)$tags[]=$tag;}$tagsJson=json_encode($tags,JSON_UNESCAPED_UNICODE);$privacy=sd_validate_privacy(sd_post('privacy','public'),$cfg);if($privacy===false)sd_reply(false,array(),'إعداد الخصوصية المختار غير متاح؛ لم يتم تغيير المحتوى إلى عام.');$rank=max(0,min(100,(int)sd_post('privacy_rank',0)));$mediaId=(int)sd_post('media_id',0);$uid=(int)$data['user_id'];$requestKey=preg_replace('/[^A-Za-z0-9_-]/','',(string)sd_post('request_key',''));if($requestKey==='')$requestKey=bin2hex(random_bytes(16));$requestKey=substr($requestKey,0,64);$existing=sd_idempotent_existing('boom_sd_diaries','diary_id',$requestKey,$uid);if($existing)sd_reply(true,array('id'=>$existing,'duplicate'=>1),'سبق نشر هذه اليومية.');if($content===''&&$mediaId<1)sd_reply(false,array(),'اكتب محتوى اليومية أو أرفق ملفاً.');if(!sd_check_delay('boom_sd_diaries',$uid,(int)$cfg['diaries']['publish_delay_seconds']))sd_reply(false,array(),'يرجى الانتظار قبل نشر يومية أخرى.');$media=null;if($mediaId){$media=sd_validate_media_for_publish($mediaId,$uid);if($media===false)sd_reply(false,array(),'المرفق غير صالح أو لا تملك صلاحية استخدامه.');}
    $mysqli->begin_transaction();$now=time();$expiry=$now+max(1,(int)$cfg['diaries']['expiry_days'])*86400;$stmt=$mysqli->prepare('INSERT INTO boom_sd_diaries (user_id,title,content,category,tags,request_key,privacy,privacy_rank,created_at,expires_at) VALUES (?,?,?,?,?,?,?,?,?,?)');if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز اليومية.');}$stmt->bind_param('issssssiii',$uid,$title,$content,$category,$tagsJson,$requestKey,$privacy,$rank,$now,$expiry);$ok=$stmt->execute();$id=(int)$stmt->insert_id;$stmt->close();if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر حفظ اليومية.');}if($media){$up=$mysqli->prepare('UPDATE boom_sd_files SET diary_id=?,status=1 WHERE media_id=? AND user_id=? AND status=0');if(!$up){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق اليومية.');}$up->bind_param('iii',$id,$mediaId,$uid);$linked=$up->execute()&&$up->affected_rows===1;$up->close();if(!$linked){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق اليومية.');}}$mediaKind=$media?$media['media_kind']:'';$costKey=$mediaKind===''?'diary_text':'diary_'.$mediaKind;if(!sd_apply_gold_cost($costKey,'diary',$id,$requestKey)){$mysqli->rollback();sd_reply(false,array(),'تعذر خصم تكلفة النشر. تحقق من المحفظة ورصيد الذهب.');}$mysqli->commit();if(function_exists('redisUpdateUser'))redisUpdateUser($uid);sd_log('diary_create','diary',$id);sd_reply(true,array('id'=>$id),'تم نشر اليومية بنجاح.');
}
case 'edit_diary': {
    $id=(int)sd_post('id',0);$diary=sd_find_diary($id);if(!$diary||!sd_operation_allowed($diary,'diary_edit','edit'))sd_reply(false,array(),'لا تملك صلاحية تعديل هذه اليومية.');
    $cfg=sd_config();$title=sd_clean_text(sd_post('title',$diary['title']),(int)$cfg['diaries']['title_max']);$content=sd_clean_text(sd_post('content',$diary['content']),(int)$cfg['diaries']['text_max']);$category=sd_clean_text(sd_post('category',$diary['category']),64);$tagsInput=sd_clean_text(sd_post('tags',''),500);$tags=array();foreach(preg_split('/\s+/',trim($tagsInput)) as $tag){$tag=trim($tag);if($tag!==''&&count($tags)<12)$tags[]=$tag;}$tagsJson=json_encode($tags,JSON_UNESCAPED_UNICODE);$privacy=sd_validate_privacy(sd_post('privacy',$diary['privacy']),$cfg,$diary['privacy']);if($privacy===false)sd_reply(false,array(),'إعداد الخصوصية المختار غير متاح؛ احتفظ بالإعداد السابق أو اختر إعداداً متاحاً.');
    $rank=max(0,min(100,(int)sd_post('privacy_rank',$diary['privacy_rank'])));$mediaId=(int)sd_post('media_id',0);$removeMedia=!empty($_POST['remove_media']);$uid=(int)$data['user_id'];if($content==='' && !$mediaId && ($removeMedia || empty($diary['media_id']))) sd_reply(false,array(),'لا يمكن حفظ يومية فارغة دون مرفق.');$mysqli->begin_transaction();$newMedia=null;$oldFiles=array();
    if($mediaId>0){$newMedia=sd_validate_media_for_publish($mediaId,$uid);if(!$newMedia){$mysqli->rollback();sd_reply(false,array(),'المرفق الجديد غير صالح أو لا تملك صلاحية استخدامه.');}}
    $old=$mysqli->prepare('SELECT * FROM boom_sd_files WHERE diary_id=? FOR UPDATE');if($old){$old->bind_param('i',$id);$old->execute();$rr=$old->get_result();if($rr){while($f=$rr->fetch_assoc())$oldFiles[]=$f;}$old->close();}
    if($newMedia){$link=$mysqli->prepare('UPDATE boom_sd_files SET diary_id=?,story_id=NULL,status=1 WHERE media_id=? AND user_id=? AND status=0');if(!$link){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق اليومية الجديد.');}$link->bind_param('iii',$id,$mediaId,$uid);$linked=$link->execute()&&$link->affected_rows===1;$link->close();if(!$linked){$mysqli->rollback();sd_reply(false,array(),'تعذر ربط مرفق اليومية الجديد.');}}
    if($newMedia||$removeMedia){$del=$mysqli->prepare('DELETE FROM boom_sd_files WHERE diary_id=?'.($newMedia?' AND media_id<>?':''));if(!$del){$mysqli->rollback();sd_reply(false,array(),'تعذر تحديث مرفقات اليومية.');}if($newMedia)$del->bind_param('ii',$id,$mediaId);else $del->bind_param('i',$id);$del->execute();$del->close();}
    $now=time();$stmt=$mysqli->prepare('UPDATE boom_sd_diaries SET title=?,content=?,category=?,tags=?,privacy=?,privacy_rank=?,updated_at=? WHERE diary_id=?');if(!$stmt){$mysqli->rollback();sd_reply(false,array(),'تعذر تجهيز التعديل.');}$stmt->bind_param('sssssiii',$title,$content,$category,$tagsJson,$privacy,$rank,$now,$id);$ok=$stmt->execute();$stmt->close();if(!$ok){$mysqli->rollback();sd_reply(false,array(),'تعذر حفظ تعديلات اليومية.');}
    if(!$mysqli->commit())sd_reply(false,array(),'تعذر اعتماد التعديلات.');if($newMedia||$removeMedia){foreach($oldFiles as $f){if(!$newMedia||(int)$f['media_id']!==(int)$mediaId){$path=sd_media_path((string)$f['file_name']);if($path)@unlink($path);}}}
    sd_log('diary_edit','diary',$id);sd_reply(true,array(),'تم تعديل اليومية.');
}
case 'delete_diary': {
    $id=(int)sd_post('id',0);$diary=sd_find_diary($id);if(!$diary||!sd_operation_allowed($diary,'diary_delete','delete'))sd_reply(false,array(),'لا تملك صلاحية حذف هذه اليومية.');sd_delete_diary_row($id);sd_log('diary_delete','diary',$id);sd_reply(true,array(),'تم حذف اليومية.');
}
case 'pin_diary': {
    $id=(int)sd_post('id',0);$diary=sd_find_diary($id);$cfg=sd_config();if(!$diary||empty($cfg['diaries']['pin_enabled'])||!sd_operation_allowed($diary,'diary_pin','pin'))sd_reply(false,array(),'لا تملك صلاحية تثبيت هذه اليومية.');$pin=(int)!((int)$diary['is_pinned']);$stmt=$mysqli->prepare('UPDATE boom_sd_diaries SET is_pinned=? WHERE diary_id=?');if(!$stmt)sd_reply(false,array(),'تعذر تحديث التثبيت.');$stmt->bind_param('ii',$pin,$id);$ok=$stmt->execute();$stmt->close();sd_log($pin?'diary_pin':'diary_unpin','diary',$id);sd_reply($ok,array('pinned'=>$pin),$ok?'تم تحديث حالة التثبيت.':'تعذر التحديث.');
}
case 'diary_react': {
    $id=(int)sd_post('id',0);$reaction=sd_clean_text(sd_post('reaction',''),24);$diary=sd_find_diary($id);$cfg=sd_config();if(!sd_is_enabled('diary')||!$diary||!sd_can_view($diary,'diary')||!sd_can('diary_react'))sd_reply(false,array(),'التفاعل على هذه اليومية غير متاح.');$valid=array();foreach($cfg['reactions'] as $item)$valid[]=(string)$item['key'];if(!in_array($reaction,$valid,true))sd_reply(false,array(),'نوع التفاعل غير صالح.');$uid=(int)$data['user_id'];$old='';$check=$mysqli->prepare('SELECT reaction FROM boom_sd_diary_reactions WHERE diary_id=? AND user_id=? LIMIT 1');if($check){$check->bind_param('ii',$id,$uid);$check->execute();$check->bind_result($oldValue);if($check->fetch())$old=$oldValue;$check->close();}
    if($old===$reaction){$stmt=$mysqli->prepare('DELETE FROM boom_sd_diary_reactions WHERE diary_id=? AND user_id=?');if($stmt){$stmt->bind_param('ii',$id,$uid);$stmt->execute();$stmt->close();}}else{$stmt=$mysqli->prepare('INSERT INTO boom_sd_diary_reactions (diary_id,user_id,reaction,created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reaction=VALUES(reaction),created_at=VALUES(created_at)');$now=time();if($stmt){$stmt->bind_param('iisi',$id,$uid,$reaction,$now);$stmt->execute();$stmt->close();}if((int)$diary['user_id']!==$uid&&!empty($cfg['notifications']['diary_reactions']))sd_notify((int)$diary['user_id'],$uid,'diary',$id,'diary_reaction','تفاعل مع يوميتك.','diary_reaction_'.$id.'_'.$uid);}
    $countStmt=$mysqli->prepare('SELECT COUNT(*) FROM boom_sd_diary_reactions WHERE diary_id=? AND reaction=?');$count=0;if($countStmt){$countStmt->bind_param('is',$id,$reaction);$countStmt->execute();$countStmt->bind_result($countValue);if($countStmt->fetch())$count=(int)$countValue;$countStmt->close();}sd_reply(true,array('active'=>$old!==$reaction,'count'=>$count,'reaction'=>$reaction,'previous'=>$old));
}
case 'diary_comments': {
    $id=(int)sd_post('id',0);$diary=sd_find_diary($id);if(!sd_is_enabled('diary')||!$diary||!sd_can_view($diary,'diary'))sd_reply(false,array(),'هذه اليومية غير متاحة لك.');$stmt=$mysqli->prepare('SELECT c.*,u.user_name,u.user_tumb,u.user_rank,(SELECT reaction FROM boom_sd_comment_reactions cr WHERE cr.comment_id=c.comment_id AND cr.user_id=? LIMIT 1) AS my_reaction,(SELECT COUNT(*) FROM boom_sd_comment_reactions cr2 WHERE cr2.comment_id=c.comment_id) AS reaction_count FROM boom_sd_diary_comments c JOIN boom_users u ON u.user_id=c.user_id WHERE c.diary_id=? AND c.status=1 ORDER BY c.created_at ASC LIMIT 150');if(!$stmt)sd_reply(false,array(),'تعذر تحميل التعليقات.');$uid=(int)$data['user_id'];$stmt->bind_param('ii',$uid,$id);$stmt->execute();$res=$stmt->get_result();$list=array();while($res&&$r=$res->fetch_assoc())$list[]=array('id'=>(int)$r['comment_id'],'parent_id'=>(int)$r['parent_id'],'user_id'=>(int)$r['user_id'],'author'=>$r['user_name'],'avatar'=>myAvatar($r['user_tumb']),'text'=>$r['content'],'time'=>sd_relative_time($r['created_at']),'mine'=>(int)$r['user_id']===$uid,'can_delete'=>(int)$r['user_id']===$uid||sd_is_admin(),'my_reaction'=>$r['my_reaction'],'reactions'=>(int)$r['reaction_count']);$stmt->close();sd_reply(true,array('comments'=>$list));
}
case 'diary_comment': {
    $id=(int)sd_post('id',0);$parent=(int)sd_post('parent_id',0);$text=sd_clean_text(sd_post('text',''),(int)sd_config()['diaries']['comment_max']);$diary=sd_find_diary($id);$cfg=sd_config();if(!sd_is_enabled('diary')||!$diary||!sd_can_view($diary,'diary')||empty($cfg['diaries']['comments_enabled'])||!sd_can('diary_comment'))sd_reply(false,array(),'التعليق على هذه اليومية غير متاح.');if($text==='')sd_reply(false,array(),'اكتب التعليق أولاً.');$parentAuthor=0;if($parent>0){if(empty($cfg['diaries']['replies_enabled'])||!sd_can('diary_reply'))sd_reply(false,array(),'الردود غير متاحة.');$cursor=$parent;$depth=1;$first=true;$found=false;$walk=0;while($cursor>0&&$walk<6){$p=$mysqli->prepare('SELECT parent_id,user_id FROM boom_sd_diary_comments WHERE comment_id=? AND diary_id=? AND status=1 LIMIT 1');if(!$p)sd_reply(false,array(),'تعذر التحقق من التعليق الأصلي.');$p->bind_param('ii',$cursor,$id);$p->execute();$p->bind_result($ancestor,$ancestorUser);$has=$p->fetch();$p->close();if(!$has){$found=false;break;}if($first){$parentAuthor=(int)$ancestorUser;$found=true;$first=false;}if((int)$ancestor>0){$depth++;$cursor=(int)$ancestor;}else{$cursor=0;}$walk++;}if(!$found)sd_reply(false,array(),'التعليق الأصلي غير موجود.');$newDepth=$depth+1;if($newDepth>(int)$cfg['diaries']['max_comment_depth']||($newDepth>2&&empty($cfg['diaries']['nested_replies'])))sd_reply(false,array(),'تجاوزت الحد المسموح لتداخل الردود.');}
    $uid=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('INSERT INTO boom_sd_diary_comments (diary_id,parent_id,user_id,content,created_at) VALUES (?,?,?,?,?)');if(!$stmt)sd_reply(false,array(),'تعذر تجهيز التعليق.');$stmt->bind_param('iiisi',$id,$parent,$uid,$text,$now);$ok=$stmt->execute();$newId=(int)$stmt->insert_id;$stmt->close();if($ok){sd_log($parent?'diary_comment_reply':'diary_comment','diary',$id);$target=$parent?(int)$parentAuthor:(int)$diary['user_id'];if($target!==$uid){$type=$parent?'comment_reply':'diary_comment';$enabled=$parent?!empty($cfg['notifications']['comment_replies']):!empty($cfg['notifications']['diary_comments']);if($enabled)sd_notify($target,$uid,'diary',$id,$type,$parent?'رد على تعليقك.':'علق على يوميتك.','diary_comment_'.$newId);}}sd_reply($ok,array('id'=>$newId),$ok?'تم إضافة التعليق.':'تعذر إضافة التعليق.');
}
case 'comment_react': {
    $id=(int)sd_post('id',0);$reaction=sd_clean_text(sd_post('reaction','👍'),24);$cfg=sd_config();$validReactions=array();foreach($cfg['reactions'] as $reactionItem){$validReactions[]=(string)$reactionItem['emoji'];}if(!in_array($reaction,$validReactions,true))sd_reply(false,array(),'نوع التفاعل غير صالح.');if(!sd_is_enabled('diary')||empty($cfg['diaries']['comment_reactions_enabled'])||!sd_can('comment_react'))sd_reply(false,array(),'التفاعل على التعليقات غير متاح.');$stmt=$mysqli->prepare('SELECT c.diary_id,d.user_id,d.privacy,d.privacy_rank FROM boom_sd_diary_comments c JOIN boom_sd_diaries d ON d.diary_id=c.diary_id WHERE c.comment_id=? AND c.status=1 AND d.status=1 AND d.expires_at>? LIMIT 1');if(!$stmt)sd_reply(false,array(),'تعذر التحقق من التعليق.');$now=time();$stmt->bind_param('ii',$id,$now);$stmt->execute();$stmt->bind_result($diaryId,$owner,$privacy,$privacyRank);$found=$stmt->fetch();$stmt->close();$obj=array('user_id'=>(int)$owner,'privacy'=>$privacy,'privacy_rank'=>(int)$privacyRank);if(!$found||!sd_can_view($obj,'diary'))sd_reply(false,array(),'التعليق غير متاح.');$uid=(int)$data['user_id'];$old='';$check=$mysqli->prepare('SELECT reaction FROM boom_sd_comment_reactions WHERE comment_id=? AND user_id=? LIMIT 1');if($check){$check->bind_param('ii',$id,$uid);$check->execute();$check->bind_result($ov);if($check->fetch())$old=$ov;$check->close();}if($old===$reaction){$s=$mysqli->prepare('DELETE FROM boom_sd_comment_reactions WHERE comment_id=? AND user_id=?');if($s){$s->bind_param('ii',$id,$uid);$s->execute();$s->close();}}else{$s=$mysqli->prepare('INSERT INTO boom_sd_comment_reactions (comment_id,user_id,reaction,created_at) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reaction=VALUES(reaction),created_at=VALUES(created_at)');$now=time();if($s){$s->bind_param('iisi',$id,$uid,$reaction,$now);$s->execute();$s->close();}}sd_reply(true,array('active'=>$old!==$reaction));
}
case 'delete_comment': {
    $id=(int)sd_post('id',0);
    $stmt=$mysqli->prepare('SELECT user_id,diary_id FROM boom_sd_diary_comments WHERE comment_id=? LIMIT 1');
    if(!$stmt)sd_reply(false,array(),'تعذر التحقق من التعليق.');
    $stmt->bind_param('i',$id);$stmt->execute();$stmt->bind_result($owner,$diaryId);$found=$stmt->fetch();$stmt->close();
    if(!$found||((int)$owner!==(int)$data['user_id']&&!sd_is_admin()))sd_reply(false,array(),'لا تملك صلاحية حذف التعليق.');
    $rows=$mysqli->query('SELECT comment_id,parent_id FROM boom_sd_diary_comments WHERE diary_id='.(int)$diaryId);
    $children=array();
    if($rows){while($row=$rows->fetch_assoc()){$parent=(int)$row['parent_id'];$children[$parent][]=(int)$row['comment_id'];}}
    $remove=array();$queue=array($id);
    while($queue){$current=array_pop($queue);if(isset($remove[$current]))continue;$remove[$current]=true;foreach($children[$current]??array() as $child)$queue[]=$child;}
    $ids=array_map('intval',array_keys($remove));
    $mysqli->begin_transaction();
    $ok=true;
    foreach($ids as $commentId){$update=$mysqli->prepare('UPDATE boom_sd_diary_comments SET status=0 WHERE comment_id=? AND diary_id=?');if(!$update){$ok=false;break;}$update->bind_param('ii',$commentId,$diaryId);$ok=$update->execute()&&$ok;$update->close();if(!$ok)break;}
    if($ok&&$ids){$in=implode(',',$ids);$ok=(bool)$mysqli->query('DELETE FROM boom_sd_comment_reactions WHERE comment_id IN ('.$in.')');}
    if($ok)$mysqli->commit();else $mysqli->rollback();
    sd_log('comment_delete','comment',$id);
    sd_reply($ok,array('deleted'=>count($ids)),$ok?'تم حذف التعليق وردوده التابعة.':'تعذر حذف التعليق.');
}
case 'report': {
    $type=(string)sd_post('type','');$id=(int)sd_post('id',0);$reason=sd_clean_text(sd_post('reason',''),1000);if(empty(sd_config()['moderation']['allow_reports']))sd_reply(false,array(),'الإبلاغ عن المحتوى معطل حالياً.');if(($type==='story'&&!sd_is_enabled('story'))||($type==='diary'&&!sd_is_enabled('diary')))sd_reply(false,array(),'هذا القسم متوقف حالياً.');if(!in_array($type,array('story','diary'),true)||$id<1)sd_reply(false,array(),'بيانات البلاغ غير صالحة.');$item=$type==='story'?sd_find_story($id):sd_find_diary($id);if(!$item||!sd_can_view($item,$type))sd_reply(false,array(),'المحتوى غير متاح.');if((int)$item['user_id']===(int)$data['user_id'])sd_reply(false,array(),'لا يمكنك الإبلاغ عن محتواك.');$uid=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('INSERT IGNORE INTO boom_sd_reports (reporter_id,object_type,object_id,reason,created_at) VALUES (?,?,?,?,?)');if(!$stmt)sd_reply(false,array(),'تعذر تسجيل البلاغ.');$stmt->bind_param('isisi',$uid,$type,$id,$reason,$now);$ok=$stmt->execute();$stmt->close();sd_reply($ok,array(),'تم إرسال البلاغ للمراجعة.');
}
case 'notifications': {
    $uid=(int)$data['user_id'];$stmt=$mysqli->prepare('SELECT notification_id,actor_id,object_type,object_id,event_type,message,created_at,is_read FROM boom_sd_notifications WHERE recipient_id=? ORDER BY created_at DESC LIMIT 40');if(!$stmt)sd_reply(false,array(),'تعذر تحميل الإشعارات.');$stmt->bind_param('i',$uid);$stmt->execute();$res=$stmt->get_result();$items=array();while($res&&$r=$res->fetch_assoc())$items[]=array('id'=>(int)$r['notification_id'],'actor_id'=>(int)$r['actor_id'],'object_type'=>$r['object_type'],'object_id'=>(int)$r['object_id'],'type'=>$r['event_type'],'message'=>$r['message'],'time'=>sd_relative_time($r['created_at']),'read'=>(int)$r['is_read']);$stmt->close();sd_reply(true,array('items'=>$items));
}
case 'notification_read': {
    $id=(int)sd_post('id',0);$uid=(int)$data['user_id'];$stmt=$mysqli->prepare('UPDATE boom_sd_notifications SET is_read=1 WHERE notification_id=? AND recipient_id=?');if(!$stmt)sd_reply(false,array(),'تعذر تحديث الإشعار.');$stmt->bind_param('ii',$id,$uid);$ok=$stmt->execute();$stmt->close();sd_reply($ok);
}
case 'share_preview': {
    $type=(string)sd_post('type','');
    $id=(int)sd_post('id',0);
    if($id<1||!in_array($type,array('story','diary'),true))sd_reply(false,array(),'رابط المحتوى غير صالح.');
    if($type==='story'){
        if(!sd_is_enabled('story'))sd_reply(true,array('available'=>false),'القصص متوقفة حالياً.');
        $row=sd_find_story($id);
        if(!$row||!sd_can_view($row,'story'))sd_reply(true,array('available'=>false),'المحتوى غير متاح أو لا تملك صلاحية مشاهدته.');
        $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));
        $media=sd_format_media($row['media_id']?$row:null);
        $title='قصة من '.$author['name'];
        $description=sd_clean_text($row['caption']?:$row['text_content'],180);
        $kind=$row['story_type'];
    }
    else{
        if(!sd_is_enabled('diary'))sd_reply(true,array('available'=>false),'اليوميات متوقفة حالياً.');
        $row=sd_find_diary($id);
        if(!$row||!sd_can_view($row,'diary'))sd_reply(true,array('available'=>false),'المحتوى غير متاح أو لا تملك صلاحية مشاهدته.');
        $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));
        $media=sd_format_media($row['media_id']?$row:null);
        $title=$row['title']!==''?$row['title']:'يومية '.$author['name'];
        $description=sd_clean_text($row['content'],180);
        $kind=$media?$media['kind']:'text';
    }
    sd_reply(true,array('available'=>true,'type'=>$type,'id'=>$id,'title'=>$title,'description'=>$description,'author'=>$author['name'],'avatar'=>$author['avatar'],'kind'=>$kind,'media'=>$media,'created_at'=>(int)$row['created_at']));
}
case 'shared_content': {
    $type=(string)sd_post('type','');$id=(int)sd_post('id',0);if($id<1||!in_array($type,array('story','diary'),true))sd_reply(false,array(),'رابط المحتوى غير صالح.');$uid=(int)$data['user_id'];$cfg=sd_config();
    if($type==='story'){
        if(!sd_is_enabled('story'))sd_reply(false,array(),'القصص متوقفة حالياً.');
        $row=sd_find_story($id);if(!$row||!sd_can_view($row,'story'))sd_reply(false,array(),'القصة غير متاحة أو لا تملك صلاحية مشاهدتها.');
        $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));$payload=array('id'=>(int)$row['story_id'],'author_id'=>$author['id'],'author_name'=>$author['name'],'avatar'=>$author['avatar'],'type'=>$row['story_type'],'text'=>$row['text_content'],'caption'=>$row['caption'],'background'=>$row['background'],'privacy'=>$row['privacy'],'privacy_label'=>sd_public_privacy($row['privacy']),'privacy_rank'=>(int)$row['privacy_rank'],'created_at'=>(int)$row['created_at'],'time'=>sd_relative_time($row['created_at']),'expires_at'=>(int)$row['expires_at'],'display_seconds'=>(int)$row['display_seconds'],'views'=>(int)$row['view_count'],'reply_count'=>0,'seen'=>false,'pinned'=>(int)$row['is_pinned'],'media'=>sd_format_media($row['media_id']?$row:null),'mine'=>$author['id']===$uid,'can_delete'=>sd_operation_allowed($row,'story_delete','delete'),'can_edit'=>sd_operation_allowed($row,'story_edit','edit'),'can_pin'=>!empty($cfg['stories']['pin_enabled'])&&sd_operation_allowed($row,'story_pin','pin'),'can_viewers'=>!empty($cfg['stories']['viewers_enabled'])&&sd_operation_allowed($row,'story_viewers','viewers'),'can_report'=>!empty($cfg['moderation']['allow_reports'])&&$author['id']!==$uid,'reactions'=>array());
        $r=$mysqli->prepare('SELECT COUNT(*) FROM boom_sd_story_replies WHERE story_id=?');if($r){$r->bind_param('i',$id);$r->execute();$r->bind_result($replyCount);if($r->fetch())$payload['reply_count']=(int)$replyCount;$r->close();}
        $counts=$mysqli->query('SELECT reaction,COUNT(*) total FROM boom_sd_story_reactions WHERE story_id='.(int)$id.' GROUP BY reaction');$countMap=array();if($counts){while($x=$counts->fetch_assoc())$countMap[$x['reaction']]=(int)$x['total'];}$mine='';$r=$mysqli->prepare('SELECT reaction FROM boom_sd_story_reactions WHERE story_id=? AND user_id=? LIMIT 1');if($r){$r->bind_param('ii',$id,$uid);$r->execute();$r->bind_result($mineValue);if($r->fetch())$mine=$mineValue;$r->close();}foreach($cfg['reactions'] as $reactionItem){$emoji=(string)$reactionItem['emoji'];$payload['reactions'][$emoji]=array('count'=>$countMap[$emoji]??0,'active'=>$mine===$emoji,'key'=>$reactionItem['key']);}
        sd_reply(true,array('type'=>'story','story'=>$payload));
    }
    if(!sd_is_enabled('diary'))sd_reply(false,array(),'اليوميات متوقفة حالياً.');
    $row=sd_find_diary($id);if(!$row||!sd_can_view($row,'diary'))sd_reply(false,array(),'اليومية غير متاحة أو لا تملك صلاحية مشاهدتها.');
    $author=sd_user_public(array('user_id'=>$row['user_id'],'user_name'=>$row['user_name'],'user_tumb'=>$row['user_tumb'],'user_rank'=>$row['user_rank']));$payload=array('id'=>(int)$row['diary_id'],'author_id'=>$author['id'],'author_name'=>$author['name'],'avatar'=>$author['avatar'],'title'=>$row['title'],'content'=>$row['content'],'category'=>$row['category'],'tags'=>sd_json_field($row['tags']),'privacy'=>$row['privacy'],'privacy_label'=>sd_public_privacy($row['privacy']),'privacy_rank'=>(int)$row['privacy_rank'],'created_at'=>(int)$row['created_at'],'time'=>sd_relative_time($row['created_at']),'expires_at'=>(int)$row['expires_at'],'pinned'=>(int)$row['is_pinned'],'media'=>sd_format_media($row['media_id']?$row:null),'mine'=>$author['id']===$uid,'can_delete'=>sd_operation_allowed($row,'diary_delete','delete'),'can_edit'=>sd_operation_allowed($row,'diary_edit','edit'),'can_pin'=>!empty($cfg['diaries']['pin_enabled'])&&sd_operation_allowed($row,'diary_pin','pin'),'can_report'=>!empty($cfg['moderation']['allow_reports'])&&$author['id']!==$uid,'reactions'=>array(),'comments_count'=>0);
    $counts=$mysqli->query('SELECT reaction,COUNT(*) total FROM boom_sd_diary_reactions WHERE diary_id='.(int)$id.' GROUP BY reaction');$countMap=array();if($counts){while($x=$counts->fetch_assoc())$countMap[$x['reaction']]=(int)$x['total'];}$mine='';$r=$mysqli->prepare('SELECT reaction FROM boom_sd_diary_reactions WHERE diary_id=? AND user_id=? LIMIT 1');if($r){$r->bind_param('ii',$id,$uid);$r->execute();$r->bind_result($mineValue);if($r->fetch())$mine=$mineValue;$r->close();}foreach($cfg['reactions'] as $reactionItem){$key=$reactionItem['key'];$payload['reactions'][$key]=array('count'=>$countMap[$key]??0,'active'=>$mine===$key,'emoji'=>$reactionItem['emoji'],'label'=>$reactionItem['label']);}
    $r=$mysqli->prepare('SELECT COUNT(*) FROM boom_sd_diary_comments WHERE diary_id=? AND status=1');if($r){$r->bind_param('i',$id);$r->execute();$r->bind_result($commentCount);if($r->fetch())$payload['comments_count']=(int)$commentCount;$r->close();}
    sd_reply(true,array('type'=>'diary','diary'=>$payload));
}
case 'admin_metrics': {
    if(!sd_is_admin())sd_reply(false,array(),'هذه اللوحة للمسؤولين فقط.');$metrics=array();$queries=array('stories'=>'SELECT COUNT(*) n FROM boom_sd_stories','diaries'=>'SELECT COUNT(*) n FROM boom_sd_diaries','publishers'=>'SELECT COUNT(DISTINCT user_id) n FROM (SELECT user_id FROM boom_sd_stories UNION SELECT user_id FROM boom_sd_diaries) x','views'=>'SELECT COUNT(*) n FROM boom_sd_story_views','files'=>'SELECT COUNT(*) n FROM boom_sd_files WHERE status=1','storage'=>'SELECT COALESCE(SUM(file_size),0) n FROM boom_sd_files WHERE status=1','reports'=>'SELECT COUNT(*) n FROM boom_sd_reports WHERE status=0');foreach($queries as $k=>$q){$r=$mysqli->query($q);$metrics[$k]=$r?(int)$r->fetch_assoc()['n']:0;}$metrics['storage_mb']=round($metrics['storage']/1048576,2);$pending=$mysqli->query('SELECT COUNT(*) n FROM boom_sd_uploads');$metrics['active_uploads']=$pending?(int)$pending->fetch_assoc()['n']:0;$errSince=time()-86400;$err=$mysqli->prepare("SELECT COUNT(*) FROM boom_sd_operations WHERE action_name='api_error' AND created_at>?");$metrics['errors']=0;if($err){$err->bind_param('i',$errSince);$err->execute();$err->bind_result($errorCount);if($err->fetch())$metrics['errors']=(int)$errorCount;$err->close();}$orphans=sd_scan_orphan_files(false);$metrics['orphan_files']=$orphans['count'];$metrics['orphan_mb']=round($orphans['bytes']/1048576,2);$metrics['media_distribution']=array();$dist=$mysqli->query('SELECT media_kind,COUNT(*) AS files,SUM(file_size) AS bytes FROM boom_sd_files WHERE status=1 GROUP BY media_kind');if($dist){while($d=$dist->fetch_assoc())$metrics['media_distribution'][]=array('kind'=>$d['media_kind'],'files'=>(int)$d['files'],'mb'=>round(((int)$d['bytes'])/1048576,2));}$metrics['database']=$mysqli->ping()?'متصلة':'غير متصلة';$metrics['storage_writable']=is_writable(sd_storage_dir(true));$metrics['php_upload_max']=ini_get('upload_max_filesize');$metrics['php_post_max']=ini_get('post_max_size');$metrics['memory_limit']=ini_get('memory_limit');$tables=array('boom_sd_settings','boom_sd_stories','boom_sd_files','boom_sd_story_views','boom_sd_story_reactions','boom_sd_story_replies','boom_sd_diaries','boom_sd_diary_reactions','boom_sd_diary_comments','boom_sd_comment_reactions','boom_sd_notifications','boom_sd_reports','boom_sd_payments','boom_sd_operations','boom_sd_uploads','boom_sd_badge_reads');$metrics['tables']=array();foreach($tables as $t){$check=$mysqli->query("SHOW TABLES LIKE '".$mysqli->real_escape_string($t)."'");$metrics['tables'][$t]=$check&&$check->num_rows>0;}$r=$mysqli->query('SELECT * FROM boom_sd_reports WHERE status=0 ORDER BY created_at DESC LIMIT 10');$metrics['recent_reports']=array();if($r){while($x=$r->fetch_assoc())$metrics['recent_reports'][]=$x;}sd_reply(true,array('metrics'=>$metrics,'config'=>sd_config()));
}
case 'admin_save': {
    if(!sd_is_admin())sd_reply(false,array(),'ليست لديك صلاحية حفظ إعدادات الإضافة.');$incoming=json_decode((string)sd_post('config',''),true);if(!is_array($incoming))sd_reply(false,array(),'بيانات الإعدادات غير صالحة.');$defaults=sd_defaults();$clean=$defaults;
    $boolPaths=array('general.enabled','general.stories_enabled','general.diaries_enabled','general.show_menu','stories.reactions_enabled','stories.replies_enabled','stories.viewers_enabled','stories.pin_enabled','diaries.comments_enabled','diaries.replies_enabled','diaries.nested_replies','diaries.comment_reactions_enabled','diaries.pin_enabled','owners.edit','owners.delete','owners.pin','owners.viewers','privacy.friends_enabled','privacy.rank_enabled','privacy.private_enabled','notifications.story_reactions','notifications.story_replies','notifications.diary_reactions','notifications.diary_comments','notifications.comment_replies','notifications.friends_new_story','notifications.native_bridge','wallet.enabled','moderation.allow_reports','appearance.nav_counter_enabled');
    $limits=array(
        'stories.expiry_hours'=>array(1,720),'stories.text_display_seconds'=>array(1,60),'stories.image_display_seconds'=>array(1,60),'stories.text_max'=>array(1,5000),'stories.caption_max'=>array(0,1000),'stories.max_image_mb'=>array(1,200),'stories.max_video_mb'=>array(1,500),'stories.max_audio_mb'=>array(1,200),'stories.max_batch_items'=>array(1,20),'stories.publish_delay_seconds'=>array(0,86400),
        'diaries.expiry_days'=>array(1,3650),'diaries.title_max'=>array(0,500),'diaries.text_max'=>array(1,50000),'diaries.comment_max'=>array(1,5000),'diaries.max_image_mb'=>array(1,200),'diaries.max_video_mb'=>array(1,500),'diaries.max_audio_mb'=>array(1,200),'diaries.publish_delay_seconds'=>array(0,86400),'diaries.max_comment_depth'=>array(1,5),
        'storage.max_total_mb'=>array(10,1000000),'storage.staging_hours'=>array(1,168),'appearance.nav_counter_size'=>array(16,36),'appearance.nav_counter_font_size'=>array(8,18),
        'wallet.story_text'=>array(0,1000000),'wallet.story_image'=>array(0,1000000),'wallet.story_video'=>array(0,1000000),'wallet.story_audio'=>array(0,1000000),'wallet.diary_text'=>array(0,1000000),'wallet.diary_image'=>array(0,1000000),'wallet.diary_video'=>array(0,1000000),'wallet.diary_audio'=>array(0,1000000)
    );
    foreach($defaults as $section=>$values){if(!isset($incoming[$section])||!is_array($incoming[$section]))continue;foreach($values as $key=>$default){if(!array_key_exists($key,$incoming[$section]))continue;$v=$incoming[$section][$key];$path=$section.'.'.$key;if(in_array($path,$boolPaths,true))$clean[$section][$key]=!empty($v)?1:0;elseif(isset($limits[$path]))$clean[$section][$key]=max($limits[$path][0],min($limits[$path][1],(int)$v));elseif(is_int($default))$clean[$section][$key]=max(0,min(100000,(int)$v));elseif(is_float($default))$clean[$section][$key]=(float)$v;elseif(is_string($default))$clean[$section][$key]=sd_clean_text($v,240);}}
    foreach($defaults['permissions'] as $key=>$default){if(isset($incoming['permissions'][$key]))$clean['permissions'][$key]=max(0,min(100,(int)$incoming['permissions'][$key]));}
    foreach(array('ring_size'=>array(40,120),'ring_thickness'=>array(1,8),'card_radius'=>array(0,32),'story_grid_height'=>array(140,420)) as $key=>$range){if(isset($incoming['appearance'][$key]))$clean['appearance'][$key]=max($range[0],min($range[1],(float)$incoming['appearance'][$key]));}
    foreach(array('ring_new','ring_seen','ring_special') as $key){if(isset($incoming['appearance'][$key])){$value=trim((string)$incoming['appearance'][$key]);$clean['appearance'][$key]=preg_match('/\A(?:#[0-9a-f]{3,8}|(?:linear|radial)-gradient\([a-z0-9\s,#.%()+-]{1,220}\))\z/i',$value)?$value:$defaults['appearance'][$key];}}
    foreach(array('nav_counter_background','nav_counter_text') as $key){if(isset($incoming['appearance'][$key])){$value=trim((string)$incoming['appearance'][$key]);$clean['appearance'][$key]=preg_match('/\A#[0-9a-f]{6}\z/i',$value)?$value:$defaults['appearance'][$key];}}
    $reactionRows=array();$reactionSeen=array();$emojiSeen=array();
    if(array_key_exists('reactions',$incoming)&&is_array($incoming['reactions'])){
        foreach(array_slice($incoming['reactions'],0,12) as $reactionRow){
            if(!is_array($reactionRow))continue;
            $key=isset($reactionRow['key'])?strtolower(preg_replace('/[^a-z0-9_-]/i','',(string)$reactionRow['key'])):'';
            if($key===''||strlen($key)>24||isset($reactionSeen[$key]))continue;
            $emoji=isset($reactionRow['emoji'])?trim((string)$reactionRow['emoji']):'';
            $label=isset($reactionRow['label'])?trim((string)$reactionRow['label']):'';
            if($emoji===''||$label==='')continue;
            $emoji=function_exists('mb_substr')?mb_substr($emoji,0,8,'UTF-8'):substr($emoji,0,24);
            $label=function_exists('mb_substr')?mb_substr($label,0,32,'UTF-8'):substr($label,0,32);
            // Story/comment reactions are persisted by emoji, so duplicate emojis are ambiguous.
            if(isset($emojiSeen[$emoji]))continue;
            $reactionSeen[$key]=true;$emojiSeen[$emoji]=true;$reactionRows[]=array('key'=>$key,'emoji'=>$emoji,'label'=>$label);
        }
        // An intentionally empty list disables reactions; do not silently restore defaults.
        $clean['reactions']=$reactionRows;
    } else {
        $clean['reactions']=$defaults['reactions'];
    }
    $uid=(int)$data['user_id'];if(!sd_update_config($clean,$uid))sd_reply(false,array(),'تعذر حفظ الإعدادات في قاعدة البيانات.');sd_log('admin_settings_save');sd_reply(true,array('config'=>$clean),'تم حفظ جميع الإعدادات بنجاح.');
}
case 'admin_content': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');$type=(string)sd_post('type','story');$limit=max(1,min(100,(int)sd_post('limit',30)));if($type==='diary'){$r=$mysqli->query("SELECT d.diary_id id,d.user_id,u.user_name author,d.title label,d.created_at,d.expires_at,d.status,d.is_pinned FROM boom_sd_diaries d JOIN boom_users u ON u.user_id=d.user_id ORDER BY d.created_at DESC LIMIT {$limit}");}elseif($type==='report'){$r=$mysqli->query("SELECT r.report_id id,r.reporter_id,u.user_name author,r.object_type,r.object_id,r.reason label,r.created_at,r.status FROM boom_sd_reports r JOIN boom_users u ON u.user_id=r.reporter_id ORDER BY r.created_at DESC LIMIT {$limit}");}else{$r=$mysqli->query("SELECT s.story_id id,s.user_id,u.user_name author,s.story_type label,s.created_at,s.expires_at,s.status,s.is_pinned FROM boom_sd_stories s JOIN boom_users u ON u.user_id=s.user_id ORDER BY s.created_at DESC LIMIT {$limit}");}$items=array();if($r){while($x=$r->fetch_assoc())$items[]=$x;}sd_reply(true,array('items'=>$items));
}
case 'admin_delete': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');$type=(string)sd_post('type','');$id=(int)sd_post('id',0);if($type==='story')sd_delete_story_row($id);elseif($type==='diary')sd_delete_diary_row($id);else sd_reply(false,array(),'نوع المحتوى غير صالح.');sd_log('admin_delete_'.$type,$type,$id);sd_reply(true,array(),'تم حذف المحتوى.');
}
case 'admin_review_report': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');$id=(int)sd_post('id',0);$status=(int)sd_post('status',1);$status=$status?1:2;$uid=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('UPDATE boom_sd_reports SET status=?,reviewed_by=?,reviewed_at=? WHERE report_id=?');if(!$stmt)sd_reply(false,array(),'تعذر تحديث البلاغ.');$stmt->bind_param('iiii',$status,$uid,$now,$id);$ok=$stmt->execute();$affected=$stmt->affected_rows;$stmt->close();if($ok&&$affected>0)sd_log('admin_report_review','report',$id,'status='.$status);sd_reply($ok&&$affected>0,array(),$ok&&$affected>0?'تم تحديث البلاغ.':'البلاغ غير موجود أو تمت مراجعته مسبقًا.');
}
case 'admin_cleanup': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');sd_cleanup_expired();sd_log('admin_cleanup');sd_reply(true,array(),'اكتملت عملية تنظيف المحتوى المنتهي والملفات المؤقتة.');
}
case 'admin_payments': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');
    $r=$mysqli->query('SELECT p.payment_id,p.user_id,u.user_name,p.object_type,p.object_id,p.amount,p.currency,p.created_at FROM boom_sd_payments p LEFT JOIN boom_users u ON u.user_id=p.user_id ORDER BY p.created_at DESC LIMIT 100');
    $items=array();if($r){while($x=$r->fetch_assoc())$items[]=$x;}
    sd_reply(true,array('items'=>$items));
}
case 'admin_operations': {
    if(!sd_is_admin())sd_reply(false,array(),'غير مصرح.');$r=$mysqli->query('SELECT o.*,u.user_name FROM boom_sd_operations o LEFT JOIN boom_users u ON u.user_id=o.actor_id ORDER BY o.created_at DESC LIMIT 100');$items=array();if($r){while($x=$r->fetch_assoc())$items[]=$x;}sd_reply(true,array('items'=>$items));
}
default: sd_reply(false,array(),'العملية المطلوبة غير معروفة.');
}
?>
