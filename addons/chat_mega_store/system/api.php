<?php
$load_addons = 'chat_mega_store';
require_once __DIR__ . '/../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/addons_function.php';
require_once __DIR__ . '/runtime.php';
megaStoreProcessExpiry(15);

function megaApiReply($ok, $message = '', $extra = array()) {
    echo json_encode(array_merge(array('code'=>$ok?1:0,'message'=>(string)$message),is_array($extra)?$extra:array()),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function megaApiLength($value) {
    if(function_exists('mb_strlen'))return mb_strlen($value,'UTF-8');
    if(function_exists('iconv_strlen')){$n=@iconv_strlen($value,'UTF-8');if($n!==false)return $n;}
    return strlen($value);
}
function megaApiAdmin() { if(!megaStoreIsAdmin())megaApiReply(false,'هذه العملية متاحة لمالك الشات فقط.'); }
function megaApiJson($raw) { $v=json_decode((string)$raw,true);return is_array($v)?$v:array(); }
function megaApiSectionEnabled($section) {
    $settings=megaStoreSettings();
    if (empty($settings['enabled'])) return false;
    if ($section==='memberships') return !empty($settings['section_memberships']);
    if ($section==='addons') return !empty($settings['section_addons']);
    if ($section==='features') return !empty($settings['section_features']);
    return false;
}
function megaApiSafeCurrency($product,$currency) {
    $settings=megaStoreSettings();
    $currency=(int)$currency;
    if ($currency===1) return !empty($settings['allow_gold']) && in_array((int)$product['currency_mode'],array(1,3),true) && (int)$product['price_gold']>0;
    if ($currency===2) return !empty($settings['allow_ruby']) && in_array((int)$product['currency_mode'],array(2,3),true) && (int)$product['price_ruby']>0;
    return false;
}
function megaApiValidStoreRank($rank) {
    $rank=(int)$rank;
    if($rank<1 || !function_exists('validRank') || !validRank($rank))return false;
    if(in_array($rank,array(69,70,80,90,100,999),true) || (function_exists('botRank') && $rank===(int)botRank()))return false;
    if(function_exists('rankList')){$allowed=array_map('intval',rankList());if(!in_array($rank,$allowed,true))return false;}
    return true;
}
function megaApiMemberUploadAllowed($assetType) {
    $settings=megaStoreSettings();
    $flags=array('image'=>'member_upload_image','audio'=>'member_upload_audio','video'=>'member_upload_video','font'=>'member_upload_font','archive'=>'member_upload_archive');
    return isset($flags[$assetType]) && !empty($settings[$flags[$assetType]]);
}
function megaApiProductEnabled($product) {
    if(!$product || (int)$product['is_enabled']!==1 || (int)$product['category_enabled']!==1)return false;
    $s=megaStoreSettings();$section=$product['section_key'];
    if($section==='memberships' && empty($s['section_memberships']))return false;
    if($section==='addons' && empty($s['section_addons']))return false;
    if($section==='features' && empty($s['section_features']))return false;
    return !empty($s['enabled']);
}
function megaApiUser() { global $data; return (int)($data['user_id']??0); }
function megaApiAssetTypeAllowed($assetType,$mime) {
    $map=array(
        'image'=>array('image/png','image/jpeg','image/gif','image/webp','image/avif','image/svg+xml'),
        'audio'=>array('audio/mpeg','audio/mp3','audio/mp4','audio/x-m4a','audio/aac','audio/ogg','audio/opus','audio/wav','audio/x-wav','audio/flac','audio/x-flac'),
        'video'=>array('video/mp4','video/webm','video/quicktime','video/x-m4v'),
        'font'=>array('font/woff','font/woff2','application/font-woff','application/font-woff2','application/x-font-ttf','font/ttf','font/otf','application/vnd.ms-opentype'),
        'archive'=>array('application/zip','application/x-zip-compressed')
    );
    return isset($map[$assetType]) && in_array($mime,$map[$assetType],true);
}
function megaApiReadMp4Duration($path) {
    $size=@filesize($path);if(!$size || $size>500*1024*1024)return null;$chunks=array();$h=@fopen($path,'rb');if(!$h)return null;$head=fread($h,min($size,8*1024*1024));$chunks[]=$head;if($size>8*1024*1024){fseek($h,max(0,$size-8*1024*1024));$chunks[]=fread($h,8*1024*1024);}fclose($h);
    foreach($chunks as $buf){$pos=strpos($buf,'mvhd');if($pos===false)continue;$version=ord($buf[$pos+4]??"\0");if($version===0 && strlen($buf)>$pos+24){$timescale=unpack('N',substr($buf,$pos+16,4))[1]??0;$duration=unpack('N',substr($buf,$pos+20,4))[1]??0;if($timescale>0)return $duration/$timescale;}if($version===1 && strlen($buf)>$pos+36){$timescale=unpack('N',substr($buf,$pos+24,4))[1]??0;$parts=unpack('N2',substr($buf,$pos+28,8));$duration=($parts[1]*4294967296)+$parts[2];if($timescale>0)return $duration/$timescale;}}
    return null;
}
function megaApiReadVint($buffer,$offset,$forSize=true) {
    $first=ord($buffer[$offset]??"\0");if($first===0)return null;$mask=0x80;$length=1;while($length<=8 && !($first&$mask)){$mask>>=1;$length++;}if($length>8 || strlen($buffer)<$offset+$length)return null;$value=$forSize?($first&($mask-1)):$first;for($i=1;$i<$length;$i++){$value=($value*256)+ord($buffer[$offset+$i]);}return array($value,$length);
}
function megaApiReadWebmDuration($path) {
    $h=@fopen($path,'rb');if(!$h)return null;$buf=fread($h,8*1024*1024);fclose($h);if($buf===false || strlen($buf)<16)return null;
    $scale=1000000;$scaleId="\x2A\xD7\xB1";$durId="\x44\x89";$sp=strpos($buf,$scaleId);if($sp!==false){$v=megaApiReadVint($buf,$sp+3,true);if($v && $v[1]>0){$len=$v[1];$value=0;for($i=0;$i<$v[0] && $i<8;$i++)$value=($value*256)+ord($buf[$sp+3+$len+$i]??"\0");if($value>0)$scale=$value;}}
    $dp=strpos($buf,$durId);if($dp===false)return null;$v=megaApiReadVint($buf,$dp+2,true);if(!$v)return null;$len=$v[0];$offset=$dp+2+$v[1];$duration=null;if($len===4 && strlen($buf)>=$offset+4){$x=unpack('G',substr($buf,$offset,4));$duration=$x[1]??null;}elseif($len===8 && strlen($buf)>=$offset+8){$x=unpack('E',substr($buf,$offset,8));$duration=$x[1]??null;}if($duration===null || !is_numeric($duration) || $duration<=0)return null;return ((float)$duration*(float)$scale)/1000000000;
}
function megaApiVideoDuration($path) {
    if(class_exists('getID3')){try{$id3=new getID3();$info=$id3->analyze($path);if(isset($info['playtime_seconds']))return (float)$info['playtime_seconds'];}catch(Throwable $e){}}
    $disabled=array_map('trim',explode(',',(string)ini_get('disable_functions')));
    if(!in_array('shell_exec',$disabled,true) && function_exists('shell_exec')){foreach(array('/usr/bin/ffprobe','/usr/local/bin/ffprobe','/bin/ffprobe') as $probe){if(is_file($probe) && is_executable($probe)){$cmd=escapeshellarg($probe).' -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 '.escapeshellarg($path).' 2>/dev/null';$out=shell_exec($cmd);if($out!==null && is_numeric(trim($out)))return (float)trim($out);}}}
    $mp4=megaApiReadMp4Duration($path);if($mp4!==null)return $mp4;return megaApiReadWebmDuration($path);
}
function megaApiSanitizeSvg($path) {
    if(!class_exists('DOMDocument'))return false;$doc=new DOMDocument();$previous=libxml_use_internal_errors(true);$loaded=$doc->load($path,LIBXML_NONET|LIBXML_NOBLANKS|LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($previous);if(!$loaded || !$doc->documentElement || strtolower($doc->documentElement->localName)!=='svg')return false;
    $xpath=new DOMXPath($doc);foreach(array('//script','//foreignObject','//iframe','//object','//embed','//audio','//video','//animate','//animateTransform','//set') as $query){$nodes=$xpath->query($query);if($nodes){foreach($nodes as $node){if($node->parentNode)$node->parentNode->removeChild($node);}}}
    $styles=$xpath->query('//*[local-name()="style"]');if($styles){foreach($styles as $styleNode){if(preg_match('/url\s*\(|@import|expression\s*\(|javascript:/i',(string)$styleNode->textContent) && $styleNode->parentNode)$styleNode->parentNode->removeChild($styleNode);}}$all=$xpath->query('//*');if($all){foreach($all as $node){if(!$node->hasAttributes())continue;$remove=array();foreach($node->attributes as $attr){$name=strtolower($attr->nodeName);$value=trim((string)$attr->nodeValue);if(strpos($name,'on')===0){$remove[]=$attr->nodeName;continue;}if(in_array($name,array('href','xlink:href'),true) && $value!=='' && strpos($value,'#')!==0){$remove[]=$attr->nodeName;continue;}if($name==='style' && preg_match('/url\s*\(|expression\s*\(|@import|javascript:/i',$value)){$remove[]=$attr->nodeName;continue;}}foreach($remove as $name)$node->removeAttribute($name);}}
    $out=$doc->saveXML($doc->documentElement);if(!$out || strlen($out)>8*1024*1024)return false;return $out;
}
function megaApiUpload($input,$scope,$ownerId,$productId,$entitlementId,$assetType,$maxMb,$maxSeconds=0) {
    global $mysqli;
    if(!isset($_FILES[$input]) || !is_array($_FILES[$input]))return array(false,'اختر ملفاً أولاً.');
    $f=$_FILES[$input];
    if(!isset($f['error'],$f['tmp_name'],$f['size'],$f['name']) || (int)$f['error']!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))return array(false,'تعذر استقبال الملف.');
    $maxBytes=max(1,min(200,(int)$maxMb))*1024*1024;
    if((int)$f['size']<1 || (int)$f['size']>$maxBytes)return array(false,'حجم الملف يتجاوز الحد المسموح.');
    if(!function_exists('finfo_open'))return array(false,'فحص نوع الملفات غير متاح على الخادم.');
    $fi=finfo_open(FILEINFO_MIME_TYPE);if(!$fi)return array(false,'تعذر فحص الملف.');$mime=finfo_file($fi,$f['tmp_name']);finfo_close($fi);
    if(!megaApiAssetTypeAllowed($assetType,$mime))return array(false,'صيغة الملف غير مسموحة لهذا المنتج.');
    $extMap=array('image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp','image/avif'=>'avif','image/svg+xml'=>'svg','audio/mpeg'=>'mp3','audio/mp3'=>'mp3','audio/mp4'=>'m4a','audio/x-m4a'=>'m4a','audio/aac'=>'aac','audio/ogg'=>'ogg','audio/opus'=>'opus','audio/wav'=>'wav','audio/x-wav'=>'wav','audio/flac'=>'flac','audio/x-flac'=>'flac','video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov','video/x-m4v'=>'m4v','font/woff'=>'woff','font/woff2'=>'woff2','application/font-woff'=>'woff','application/font-woff2'=>'woff2','application/x-font-ttf'=>'ttf','font/ttf'=>'ttf','font/otf'=>'otf','application/vnd.ms-opentype'=>'otf','application/zip'=>'zip','application/x-zip-compressed'=>'zip');
    if(!isset($extMap[$mime]))return array(false,'امتداد الملف غير مدعوم.');
    if($assetType==='image' && $mime!=='image/svg+xml'){$im=@getimagesize($f['tmp_name']);if(!$im || (int)$im[0]>6000 || (int)$im[1]>6000 || ((int)$im[0]*(int)$im[1])>30000000)return array(false,'أبعاد الصورة غير صالحة أو كبيرة جداً.');}if($assetType==='image' && $mime==='image/svg+xml'){$svg=megaApiSanitizeSvg($f['tmp_name']);if($svg===false)return array(false,'ملف SVG غير صالح أو يحتوي على محتوى نشط.');}
    if($assetType==='video'){$settings=megaStoreSettings();$limit=(int)$settings['max_video_seconds'];if((int)$maxSeconds>0)$limit=min($limit,(int)$maxSeconds);$duration=megaApiVideoDuration($f['tmp_name']);if($duration===null)return array(false,'تعذر التحقق من مدة الفيديو؛ يدعم الخادم فحص MP4 أو ffprobe للفيديوهات الأخرى.');if($duration>$limit)return array(false,'مدة الفيديو تتجاوز الحد المسموح وهو '.$limit.' ثانية.');}
    $folder=BOOM_PATH.'/addons/chat_mega_store/files/uploads';
    if(!is_dir($folder) && !@mkdir($folder,0755,true))return array(false,'تعذر تجهيز مجلد الرفع.');
    if(!is_writable($folder))return array(false,'مجلد الرفع غير قابل للكتابة.');
    $fileName=bin2hex(random_bytes(16)).'.'.$extMap[$mime];$dest=$folder.'/'.$fileName;
    if(!move_uploaded_file($f['tmp_name'],$dest))return array(false,'تعذر حفظ الملف.');@chmod($dest,0644);
    $path='addons/chat_mega_store/files/uploads/'.$fileName;$original=substr(basename((string)$f['name']),0,255);$size=(int)$f['size'];$now=time();
    $stmt=$mysqli->prepare("INSERT INTO `boom_mega_store_assets` (`owner_id`,`product_id`,`entitlement_id`,`asset_scope`,`asset_type`,`file_path`,`original_name`,`mime_type`,`file_size`,`asset_status`,`created_at`) VALUES (?,?,?,?,?,?,?,?,?,'active',?)");
    if(!$stmt){@unlink($dest);return array(false,'تعذر تسجيل الملف.');}
    $stmt->bind_param('iiisssssii',$ownerId,$productId,$entitlementId,$scope,$assetType,$path,$original,$mime,$size,$now);
    $ok=$stmt->execute();$id=(int)$stmt->insert_id;$stmt->close();
    if(!$ok || $id<1){@unlink($dest);return array(false,'تعذر حفظ سجل الملف.');}
    return array(true,'تم رفع الملف.',$id,$path,$mime,$size,$original);
}
function megaApiApplyEntitlement($entitlementId,$userId,$choice) {
    global $mysqli;
    if(!$mysqli->begin_transaction())return array(false,'تعذر بدء تفعيل الخدمة.');
    $stmt=$mysqli->prepare("SELECT e.*,p.`product_name`,p.`duration_seconds` FROM `boom_mega_store_entitlements` e INNER JOIN `boom_mega_store_products` p ON p.product_id=e.product_id WHERE e.entitlement_id=? AND e.user_id=? LIMIT 1 FOR UPDATE");
    if(!$stmt){$mysqli->rollback();return array(false,'تعذر قراءة الملكية.');}
    $entitlementId=(int)$entitlementId;$userId=(int)$userId;$stmt->bind_param('ii',$entitlementId,$userId);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():array();$stmt->close();
    if(!$row || !in_array($row['status'],array('pending','active'),true)){$mysqli->rollback();return array(false,'المنتج غير متاح للتخصيص.');}
    $data=megaApiJson($row['service_data']);$config=isset($data['product_config'])&&is_array($data['product_config'])?$data['product_config']:megaApiJson($row['service_config']);$type=$row['service_type'];$now=time();$startAt=max($now,(int)($data['scheduled_start']??0));$duration=max(0,(int)($data['product_duration']??$row['duration_seconds']));$expiresAt=$duration>0?$startAt+$duration:0;$finalStatus='active';$chatPost=null;
    if($type==='featured_message'){
        $message=trim((string)($choice['text']??''));if($message===''||megaApiLength($message)>300||!function_exists('userPostChat')||!function_exists('inRoom')||!inRoom()){$mysqli->rollback();return array(false,'الرسالة غير صالحة أو لا يمكن إرسالها في الغرفة الحالية.');}
        // Let CodyChat's own userPostChat pipeline perform text filtering, word filtering, escaping and room notifications.
        $posted=userPostChat($message,array('type'=>'public__message'));if(empty($posted)){$mysqli->rollback();return array(false,'تعذر إرسال الرسالة المميزة.');}$chatPost=$posted;$data['sent_message']=true;$data['message_text']=$message;$remaining=max(0,(int)$row['quantity']-1);$data['remaining_uses']=$remaining;$finalStatus=$remaining>0?'pending':'used';
    } elseif($type==='theme'){
        $theme=trim((string)($choice['theme']??''));$dir=BOOM_PATH.'/css/themes/'.$theme;if(!preg_match('/\A[a-zA-Z0-9_-]{1,60}\z/',$theme)||!is_file($dir.'/'.$theme.'.css')){$mysqli->rollback();return array(false,'الثيم المختار غير موجود.');}
        $read=$mysqli->prepare("SELECT user_theme FROM boom_users WHERE user_id=? FOR UPDATE");if(!$read){$mysqli->rollback();return array(false,'تعذر قراءة الثيم الحالي.');}$read->bind_param('i',$userId);$read->execute();$rr=$read->get_result();$old=$rr?$rr->fetch_assoc():array();$read->close();if(!isset($data['previous_theme']))$data['previous_theme']=$old['user_theme']??'system';$data['applied_theme']=$theme;$up=$mysqli->prepare("UPDATE boom_users SET user_theme=? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر تطبيق الثيم.');}$up->bind_param('si',$theme,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تطبيق الثيم.');}
    } elseif(in_array($type,array('name_color','name_gradient','name_neon','name_font','message_style'),true)){
        $preset=(string)($choice['preset']??($config['preset']??''));$fontCode=(string)($choice['font_code']??($config['font_code']??''));$bold=(string)($choice['bold']??'');
        if(in_array($type,array('name_color','name_gradient','name_neon'),true)){
            $pattern=$type==='name_color'?'/\Abcolor(?:[1-9]|[12][0-9]|3[0-2])\z/':($type==='name_gradient'?'/\Abgrad(?:[1-9]|[1-3][0-9]|40)\z/':'/\Abneon(?:[1-9]|[12][0-9]|3[0-2])\z/');
            if(!preg_match($pattern,$preset)){$mysqli->rollback();return array(false,'اختر نمطاً صالحاً من أنماط CodyChat.');}
            $read=$mysqli->prepare("SELECT user_color FROM boom_users WHERE user_id=? FOR UPDATE");if(!$read){$mysqli->rollback();return array(false,'تعذر قراءة تنسيق الاسم.');}$read->bind_param('i',$userId);$read->execute();$rr=$read->get_result();$old=$rr?$rr->fetch_assoc():array();$read->close();
            if(!isset($data['previous_value']))$data['previous_value']=$old['user_color']??'user';$data['applied_value']=$preset;
            $up=$mysqli->prepare("UPDATE boom_users SET user_color=? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر تطبيق تنسيق الاسم.');}$up->bind_param('si',$preset,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تطبيق تنسيق الاسم.');}
        } elseif($type==='name_font'){
            if(!preg_match('/\Abnfont(?:[1-9]|1[0-6])\z/',$fontCode)){$mysqli->rollback();return array(false,'اختر خطاً صالحاً من خطوط CodyChat.');}
            $read=$mysqli->prepare("SELECT user_font FROM boom_users WHERE user_id=? FOR UPDATE");if(!$read){$mysqli->rollback();return array(false,'تعذر قراءة الخط.');}$read->bind_param('i',$userId);$read->execute();$rr=$read->get_result();$old=$rr?$rr->fetch_assoc():array();$read->close();
            if(!isset($data['previous_value']))$data['previous_value']=$old['user_font']??'';$data['applied_value']=$fontCode;
            $up=$mysqli->prepare("UPDATE boom_users SET user_font=? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر تطبيق الخط.');}$up->bind_param('si',$fontCode,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تطبيق الخط.');}
        } else {
            $colorCode=$preset;$fontCode=(string)($choice['font_code']??'');$bold=(string)($choice['bold']??'');
            if(!preg_match('/\A(?:bcolor(?:[1-9]|[12][0-9]|3[0-2])|bgrad(?:[1-9]|[1-3][0-9]|40)|bneon(?:[1-9]|[12][0-9]|3[0-2])|bubcolor(?:[1-9]|[12][0-9]|3[0-2])|bubgrad(?:[1-9]|[1-3][0-9]|40)|bubneon(?:[1-9]|[1-3][0-9]|40))\z/',$colorCode)){$mysqli->rollback();return array(false,'لون النص غير صالح.');}
            if($fontCode!=='' && !preg_match('/\Abfont(?:[1-9]|1[0-4])\z/',$fontCode)){$mysqli->rollback();return array(false,'خط الرسالة غير صالح.');}
            if(!in_array($bold,array('','ital','bold','boldital','heavybold','heavyital'),true)){$mysqli->rollback();return array(false,'وزن الخط غير صالح.');}
            $read=$mysqli->prepare("SELECT bccolor,bcbold,bcfont FROM boom_users WHERE user_id=? FOR UPDATE");if(!$read){$mysqli->rollback();return array(false,'تعذر قراءة تنسيق الرسائل.');}$read->bind_param('i',$userId);$read->execute();$rr=$read->get_result();$old=$rr?$rr->fetch_assoc():array();$read->close();
            if(!isset($data['previous_color'])){$data['previous_color']=$old['bccolor']??'';$data['previous_bold']=$old['bcbold']??'';$data['previous_font']=$old['bcfont']??'';}$data['applied_color']=$colorCode;$data['applied_bold']=$bold;$data['applied_font']=$fontCode;
            $up=$mysqli->prepare("UPDATE boom_users SET bccolor=?,bcbold=?,bcfont=? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر تطبيق تنسيق الرسائل.');}$up->bind_param('sssi',$colorCode,$bold,$fontCode,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تطبيق تنسيق الرسائل.');}
        }
    } elseif($type==='name_change'){
        $new=trim((string)($choice['name']??''));
        if(megaApiLength($new)<2 || megaApiLength($new)>60 || !preg_match('/\A[\p{L}\p{N}_ .-]+\z/u',$new)){$mysqli->rollback();return array(false,'الاسم يجب أن يكون من 2 إلى 60 حرفاً وبصيغة مقبولة.');}
        $stmt=$mysqli->prepare("SELECT user_id FROM boom_users WHERE user_name=? AND user_id<>? AND user_delete=0 LIMIT 1");if(!$stmt){$mysqli->rollback();return array(false,'تعذر التحقق من الاسم.');}$stmt->bind_param('si',$new,$userId);$stmt->execute();$stmt->store_result();$taken=$stmt->num_rows>0;$stmt->close();if($taken){$mysqli->rollback();return array(false,'اسم المستخدم مستخدم بالفعل.');}
        if(!isset($data['previous_name'])){$oldStmt=$mysqli->prepare("SELECT user_name FROM boom_users WHERE user_id=? LIMIT 1 FOR UPDATE");$oldStmt->bind_param('i',$userId);$oldStmt->execute();$oldRes=$oldStmt->get_result();$oldRow=$oldRes?$oldRes->fetch_assoc():array();$oldStmt->close();$data['previous_name']=$oldRow['user_name']??'';}
        $data['applied_name']=$new;$stmt=$mysqli->prepare("UPDATE boom_users SET user_name=? WHERE user_id=? LIMIT 1");if(!$stmt){$mysqli->rollback();return array(false,'تعذر تغيير الاسم.');}$stmt->bind_param('si',$new,$userId);$ok=$stmt->execute();$stmt->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تغيير الاسم.');}
    } elseif($type==='rank'){
        $rank=(int)($choice['rank']??($config['rank']??0));
        if(!function_exists('validRank') || !validRank($rank) || in_array($rank,array(69,70,80,90,100,999),true) || (function_exists('botRank') && $rank===botRank())){$mysqli->rollback();return array(false,'الرتبة المختارة غير صالحة.');}
        // Keep one baseline rank for the user's current store-managed rank subscription.
        $previousRank=null;
        $existing=$mysqli->prepare("SELECT `entitlement_id`,`service_data` FROM `boom_mega_store_entitlements` WHERE `user_id`=? AND `service_type`='rank' AND `status`='active' AND `entitlement_id`<>? ORDER BY `created_at` ASC FOR UPDATE");
        if($existing){$existing->bind_param('ii',$userId,$entitlementId);$existing->execute();$er=$existing->get_result();$superseded=array();if($er){while($old=$er->fetch_assoc()){$oldData=megaApiJson($old['service_data']);if($previousRank===null && isset($oldData['previous_rank']))$previousRank=(int)$oldData['previous_rank'];$superseded[]=(int)$old['entitlement_id'];}}$existing->close();foreach($superseded as $oldId){$mark=$mysqli->prepare("UPDATE `boom_mega_store_entitlements` SET `status`='superseded' WHERE `entitlement_id`=? AND `status`='active'");if($mark){$mark->bind_param('i',$oldId);$mark->execute();$mark->close();}}}
        $read=$mysqli->prepare("SELECT user_rank FROM boom_users WHERE user_id=? FOR UPDATE");if(!$read){$mysqli->rollback();return array(false,'تعذر قراءة رتبة العضو.');}$read->bind_param('i',$userId);$read->execute();$r=$read->get_result();$current=$r?$r->fetch_assoc():array();$read->close();if(!$current){$mysqli->rollback();return array(false,'العضو غير موجود.');}
        if($previousRank===null){$previousRank=isset($data['previous_rank'])?(int)$data['previous_rank']:(int)$current['user_rank'];}
        $data['previous_rank']=$previousRank;$data['applied_rank']=$rank;
        $up=$mysqli->prepare("UPDATE boom_users SET user_rank=? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر تفعيل الرتبة.');}$up->bind_param('ii',$rank,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر تفعيل الرتبة.');}
    } elseif($type==='level'){
        $delta=max(1,min(1000,(int)($choice['levels']??($config['levels']??1))));
        if(!empty($data['level_delta'])){$mysqli->rollback();return array(false,'تم تطبيق زيادة المستوى مسبقاً على هذه الملكية.');}
        $up=$mysqli->prepare("UPDATE boom_users SET user_level=user_level+? WHERE user_id=? LIMIT 1");if(!$up){$mysqli->rollback();return array(false,'تعذر زيادة المستوى.');}$up->bind_param('ii',$delta,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر زيادة المستوى.');}$data['level_delta']=$delta;
    } else {
        $safe=array();
        foreach(array('color','color1','color2','background','font','text','effect','asset_id','levels','rank','shadow','opacity','muted','status_text','theme') as $key){
            if(!array_key_exists($key,$choice))continue;$v=$choice[$key];
            if(in_array($key,array('color','color1','color2','background'),true)){if(!preg_match('/\A#[0-9a-fA-F]{6}\z/',(string)$v)){$mysqli->rollback();return array(false,'قيمة اللون غير صالحة.');}$safe[$key]=strtoupper((string)$v);}
            elseif(in_array($key,array('levels','rank','asset_id','opacity'),true)){$safe[$key]=max(0,(int)$v);}
            elseif($key==='muted'){$safe[$key]=(int)!!$v;}
            elseif(in_array($key,array('font','effect','shadow','theme'),true)){$v=substr((string)$v,0,60);if(!preg_match('/\A[a-zA-Z0-9_-]*\z/',$v)){$mysqli->rollback();return array(false,'خيار غير صالح.');}$safe[$key]=$v;}
            elseif(in_array($key,array('text','status_text'),true)){$v=trim((string)$v);if(megaApiLength($v)>300){$mysqli->rollback();return array(false,'النص أطول من الحد المسموح.');}$safe[$key]=$v;}
        }
        if(isset($choice['asset_id'])){
            $asset=megaStoreAsset((int)$choice['asset_id'],$userId);if(!$asset){$mysqli->rollback();return array(false,'الملف المختار غير متاح.');}$expected=(string)($config['asset_type']??'');if($expected!=='' && $asset['asset_type']!==$expected){$mysqli->rollback();return array(false,'نوع الملف لا يناسب هذه الخدمة.');}$safe['asset_id']=(int)$asset['asset_id'];$safe['asset_url']=$asset['file_path'];$safe['mime_type']=$asset['mime_type'];
        }
        $data=array_merge($data,$safe);
    }
    $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$id=(int)$row['entitlement_id'];
    $up=$mysqli->prepare("UPDATE `boom_mega_store_entitlements` SET `service_data`=?,`status`=?,`starts_at`=IF(`starts_at`=0,?,`starts_at`) WHERE `entitlement_id`=? AND `user_id=?");
    if(!$up){$mysqli->rollback();return array(false,'تعذر حفظ التخصيص.');}$up->bind_param('ssiii',$json,$finalStatus,$now,$id,$userId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();return array(false,'تعذر حفظ التخصيص.');}
    $mysqli->commit();megaStoreLog('service_activated','entitlement',$id,$userId,$type);if(function_exists('redisUpdateUser'))redisUpdateUser($userId);return $chatPost?array(true,($finalStatus==='used'?'تم إرسال الرسالة المميزة.':'تم تفعيل الخدمة.'),$chatPost):array(true,'تم تفعيل الخدمة.');
}
function megaApiCancelEntitlement($entitlementId,$targetUser=0) {
    global $mysqli;
    if(!$mysqli->begin_transaction())return false;
    $stmt=$mysqli->prepare("SELECT e.*,p.`product_name` FROM `boom_mega_store_entitlements` e LEFT JOIN `boom_mega_store_products` p ON p.product_id=e.product_id WHERE e.entitlement_id=? LIMIT 1 FOR UPDATE");
    if(!$stmt){$mysqli->rollback();return false;}$entitlementId=(int)$entitlementId;$stmt->bind_param('i',$entitlementId);$stmt->execute();$res=$stmt->get_result();$e=$res?$res->fetch_assoc():array();$stmt->close();
    if(!$e || $e['status']==='cancelled' || ((int)$targetUser>0 && (int)$e['user_id']!==(int)$targetUser) || ((int)$targetUser>0 && $e['service_type']==='level')){$mysqli->rollback();return false;}
    $data=megaApiJson($e['service_data']);$uid=(int)$e['user_id'];
    if($e['status']==='active'){
        if($e['service_type']==='rank' && isset($data['applied_rank'],$data['previous_rank'])){$applied=(int)$data['applied_rank'];$previous=(int)$data['previous_rank'];$s=$mysqli->prepare("UPDATE boom_users SET user_rank=? WHERE user_id=? AND user_rank=? LIMIT 1");if($s){$s->bind_param('iii',$previous,$uid,$applied);$s->execute();$s->close();}}
        elseif($e['service_type']==='level' && !empty($data['level_delta'])){$delta=max(0,(int)$data['level_delta']);$s=$mysqli->prepare("UPDATE boom_users SET user_level=GREATEST(1,user_level-?) WHERE user_id=? LIMIT 1");if($s){$s->bind_param('ii',$delta,$uid);$s->execute();$s->close();}}
        elseif($e['service_type']==='name_change' && !empty($data['applied_name']) && isset($data['previous_name'])){$s=$mysqli->prepare("UPDATE boom_users SET user_name=? WHERE user_id=? AND user_name=? LIMIT 1");if($s){$s->bind_param('sis',$data['previous_name'],$uid,$data['applied_name']);$s->execute();$s->close();}}
        elseif(in_array($e['service_type'],array('name_color','name_gradient','name_neon'),true) && isset($data['previous_value'],$data['applied_value'])){$s=$mysqli->prepare("UPDATE boom_users SET user_color=? WHERE user_id=? AND user_color=? LIMIT 1");if($s){$s->bind_param('sis',$data['previous_value'],$uid,$data['applied_value']);$s->execute();$s->close();}}
        elseif($e['service_type']==='name_font' && isset($data['previous_value'],$data['applied_value'])){$s=$mysqli->prepare("UPDATE boom_users SET user_font=? WHERE user_id=? AND user_font=? LIMIT 1");if($s){$s->bind_param('sis',$data['previous_value'],$uid,$data['applied_value']);$s->execute();$s->close();}}
        elseif($e['service_type']==='message_style' && isset($data['previous_color'],$data['applied_color'])){$s=$mysqli->prepare("UPDATE boom_users SET bccolor=?,bcbold=?,bcfont=? WHERE user_id=? AND bccolor=? AND bcbold=? AND bcfont=? LIMIT 1");if($s){$s->bind_param('sssisss',$data['previous_color'],$data['previous_bold'],$data['previous_font'],$uid,$data['applied_color'],$data['applied_bold'],$data['applied_font']);$s->execute();$s->close();}}
        elseif($e['service_type']==='theme' && isset($data['previous_theme'],$data['applied_theme'])){$s=$mysqli->prepare("UPDATE boom_users SET user_theme=? WHERE user_id=? AND user_theme=? LIMIT 1");if($s){$s->bind_param('sis',$data['previous_theme'],$uid,$data['applied_theme']);$s->execute();$s->close();}}
    }
    $now=time();$stmt=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET status='cancelled',cancelled_at=? WHERE entitlement_id=? AND status<>'cancelled'");if(!$stmt){$mysqli->rollback();return false;}$stmt->bind_param('ii',$now,$entitlementId);$ok=$stmt->execute();$changed=$stmt->affected_rows;$stmt->close();
    if(!$ok || $changed<1){$mysqli->rollback();return false;}
    $orderId=(int)$e['order_id'];$s=$mysqli->prepare("UPDATE boom_mega_store_orders SET status='cancelled',cancelled_at=? WHERE order_id=? LIMIT 1");if($s){$s->bind_param('ii',$now,$orderId);$s->execute();$s->close();}
    $mysqli->commit();megaStoreLog('entitlement_cancelled','entitlement',$entitlementId,$uid,'إلغاء خدمة: '.$e['product_name']);if(function_exists('redisUpdateUser'))redisUpdateUser($uid);return true;
}

$action=(string)($_POST['action']??'');$uid=megaApiUser();$settings=megaStoreSettings();$admin=megaStoreIsAdmin();
if (!$admin && !megaStoreCanView()) megaApiReply(false,'ليس لديك صلاحية استخدام المتجر.');

if($action==='catalog'){
    if(empty($settings['enabled']))megaApiReply(false,'المتجر متوقف حالياً.');
    $out=array('settings'=>array('store_name'=>$settings['store_name'],'store_description'=>$settings['store_description'],'logo_path'=>$settings['logo_path'],'banner_path'=>$settings['banner_path'],'gold_icon_path'=>$settings['gold_icon_path'],'ruby_icon_path'=>$settings['ruby_icon_path'],'primary_color'=>$settings['primary_color'],'secondary_color'=>$settings['secondary_color'],'surface_color'=>$settings['surface_color'],'text_color'=>$settings['text_color'],'section_memberships'=>(int)$settings['section_memberships'],'section_addons'=>(int)$settings['section_addons'],'section_features'=>(int)$settings['section_features'],'section_purchases'=>(int)$settings['section_purchases'],'section_cash'=>(int)$settings['section_cash'],'menu_ranks'=>(string)($settings['menu_ranks']??'[]'),'member_upload_image'=>(int)$settings['member_upload_image'],'member_upload_audio'=>(int)$settings['member_upload_audio'],'member_upload_video'=>(int)$settings['member_upload_video'],'member_upload_font'=>(int)$settings['member_upload_font'],'member_upload_archive'=>(int)$settings['member_upload_archive']),'wallet'=>array('gold'=>(int)$data['user_gold'],'ruby'=>(int)$data['user_ruby']),'sections'=>array());
    foreach(array('memberships','addons','features') as $section){if(!megaApiSectionEnabled($section))continue;$cats=array();$q=$mysqli->prepare("SELECT * FROM boom_mega_store_categories WHERE section_key=? AND is_enabled=1 ORDER BY sort_order,category_id");if(!$q)continue;$q->bind_param('s',$section);$q->execute();$r=$q->get_result();if($r){while($c=$r->fetch_assoc()){$products=array();$p=$mysqli->prepare("SELECT * FROM boom_mega_store_products WHERE category_id=? AND is_enabled=1 ORDER BY sort_order,product_id");if($p){$cid=(int)$c['category_id'];$p->bind_param('i',$cid);$p->execute();$pr=$p->get_result();if($pr){while($item=$pr->fetch_assoc()){$item['service_config']=megaApiJson($item['service_config']);$item['active_owned']=megaStoreHasActiveEntitlement($uid,(int)$item['product_id']);$item['image_url']=megaStoreSafePath($item['image_path']);$products[]=$item;}}$p->close();}$c['products']=$products;if($products)$cats[]=$c;}}$q->close();$out['sections'][$section]=$cats;}
    $cashSettings=megaStoreCashSettings();
    $out['cash_methods']=array();$out['cash_currency']=(string)$cashSettings['currency_label'];
    if(!empty($settings['section_cash']) && !empty($cashSettings['enabled'])) {
        foreach(array('whatsapp','paypal','usdt','bank','custom') as $method) {
            if(!empty($cashSettings[$method.'_enabled'])) $out['cash_methods'][]=$method;
        }
        $cashProducts=array();
        $cq=$mysqli->query("SELECT p.*,c.category_name,c.icon AS category_icon FROM boom_mega_store_products p INNER JOIN boom_mega_store_categories c ON c.category_id=p.category_id WHERE p.is_enabled=1 AND c.is_enabled=1 AND p.cash_enabled=1 AND p.price_cash>0 ORDER BY c.sort_order,p.sort_order,p.product_id");
        if($cq) while($item=$cq->fetch_assoc()) { $item['service_config']=megaApiJson($item['service_config']);$item['image_url']=megaStoreSafePath($item['image_path']);$item['active_owned']=megaStoreHasActiveEntitlement($uid,(int)$item['product_id']);$cashProducts[]=$item; }
        $out['sections']['cash']=$cashProducts;
    } else { $out['sections']['cash']=array(); }
    $out['cash_enabled']=(!empty($settings['section_cash']) && !empty($cashSettings['enabled']))?1:0;
    $out['themes']=array();foreach(glob(BOOM_PATH.'/css/themes/*',GLOB_ONLYDIR)?:array() as $dir){$theme=basename($dir);if(is_file($dir.'/'.$theme.'.css'))$out['themes'][]=$theme;}
    $out['ranks']=array();if(function_exists('rankList')){foreach(rankList() as $rank){$rank=(int)$rank;if($rank<2 || in_array($rank,array(69,70,80,90,100,999),true)||(function_exists('botRank')&&$rank===botRank()))continue;$out['ranks'][]=array('rank'=>$rank,'title'=>function_exists('rankTitle')?rankTitle($rank):(string)$rank);}}usort($out['ranks'],function($a,$b){return (int)$b['rank']<=>(int)$a['rank'];});megaApiReply(true,'ok',array('catalog'=>$out));
}
if($action==='owned'){
    $rows=array();$stmt=$mysqli->prepare("SELECT e.*,p.product_name,p.description,p.icon,p.image_path,p.service_type,p.delivery_mode,p.allow_upload,p.allow_library,p.service_config,o.currency_type,o.total_price,o.order_code FROM boom_mega_store_entitlements e LEFT JOIN boom_mega_store_products p ON p.product_id=e.product_id LEFT JOIN boom_mega_store_orders o ON o.order_id=e.order_id WHERE e.user_id=? ORDER BY e.created_at DESC LIMIT 250");
    if($stmt){$stmt->bind_param('i',$uid);$stmt->execute();$res=$stmt->get_result();if($res){while($r=$res->fetch_assoc()){$r['image_url']=megaStoreSafePath($r['image_path']);$r['service_config']=megaApiJson($r['service_config']);$r['service_data']=megaApiJson($r['service_data']);$rows[]=$r;}}$stmt->close();}
    megaApiReply(true,'ok',array('items'=>$rows));
}
if($action==='cancel_owned'){
    $entId=(int)($_POST['entitlement_id']??0);
    $stmt=$mysqli->prepare("SELECT `service_type`,`status` FROM `boom_mega_store_entitlements` WHERE `entitlement_id`=? AND `user_id`=? LIMIT 1");
    if(!$stmt)megaApiReply(false,'تعذر التحقق من ملكية الخدمة.');
    $stmt->bind_param('ii',$entId,$uid);$stmt->execute();$res=$stmt->get_result();$owned=$res?$res->fetch_assoc():array();$stmt->close();
    if(!$owned || !in_array($owned['status'],array('active','pending','used'),true))megaApiReply(false,'هذه الخدمة غير متاحة للإلغاء.');
    if($owned['service_type']==='level')megaApiReply(false,'لا يمكن إلغاء المستوى بعد شرائه.');
    if(!megaApiCancelEntitlement($entId,$uid))megaApiReply(false,'تعذر إلغاء الخدمة. حدّث الصفحة وحاول مجدداً.');
    megaApiReply(true,'تم إلغاء الخدمة من حسابك.');
}
if($action==='cash_create_order'){
    $cashSettings=megaStoreCashSettings();
    if(!$uid || empty($settings['enabled']) || empty($settings['section_cash']) || empty($cashSettings['enabled']))megaApiReply(false,'خدمة الشراء النقدي غير متاحة حالياً.');
    $productId=(int)($_POST['product_id']??0);$qty=max(1,min(99,(int)($_POST['quantity']??1)));$method=(string)($_POST['payment_method']??'');
    $methodMap=array('whatsapp'=>'whatsapp_enabled','paypal'=>'paypal_enabled','usdt'=>'usdt_enabled','bank'=>'bank_enabled','custom'=>'custom_enabled');
    if(!isset($methodMap[$method]) || empty($cashSettings[$methodMap[$method]]))megaApiReply(false,'وسيلة الدفع المحددة غير مفعّلة.');
    if(!$mysqli->begin_transaction())megaApiReply(false,'تعذر إنشاء طلب الشراء.');
    $ps=$mysqli->prepare("SELECT p.*,c.is_enabled AS category_enabled FROM boom_mega_store_products p INNER JOIN boom_mega_store_categories c ON c.category_id=p.category_id WHERE p.product_id=? LIMIT 1 FOR UPDATE");
    if(!$ps){$mysqli->rollback();megaApiReply(false,'تعذر قراءة الخدمة.');}$ps->bind_param('i',$productId);$ps->execute();$pr=$ps->get_result();$product=$pr?$pr->fetch_assoc():array();$ps->close();
    if(!$product || (int)$product['is_enabled']!==1 || (int)$product['category_enabled']!==1 || (int)$product['cash_enabled']!==1 || (float)$product['price_cash']<=0){$mysqli->rollback();megaApiReply(false,'هذه الخدمة غير متاحة للشراء النقدي.');}
    if((int)$product['stock_limit']>0 && (int)$product['stock_remaining']<$qty){$mysqli->rollback();megaApiReply(false,'الكمية المتاحة لا تكفي.');}
    if((string)$product['service_type']==='rank'){$rank=(int)($_POST['rank']??0);$rankConfig=megaApiJson($product['service_config']);if(!$rank)$rank=(int)($rankConfig['rank']??0);if(!megaApiValidStoreRank($rank)){$mysqli->rollback();megaApiReply(false,'الرتبة المختارة غير متاحة للشراء.');}$rankConfig['rank']=$rank;$product['service_config']=json_encode($rankConfig,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
    $unit=(float)$product['price_cash'];$total=number_format(round($unit*$qty,2),2,'.','');if((float)$total<=0){$mysqli->rollback();megaApiReply(false,'سعر الخدمة غير صالح.');}
    if((int)$product['stock_limit']>0){$stock=$mysqli->prepare("UPDATE boom_mega_store_products SET stock_remaining=stock_remaining-? WHERE product_id=? AND stock_remaining>=?");$stock->bind_param('iii',$qty,$productId,$qty);$stock->execute();$ok=$stock->affected_rows===1;$stock->close();if(!$ok){$mysqli->rollback();megaApiReply(false,'تعذر حجز الكمية.');}}
    $now=time();$orderCode='CASH-'.strtoupper(bin2hex(random_bytes(6)));$requestKey=hash('sha256',$uid.'|'.$productId.'|'.bin2hex(random_bytes(16)));$currencyLabel=substr((string)$cashSettings['currency_label'],0,30);$snapshot=json_encode(array('product_name'=>$product['product_name'],'service_type'=>$product['service_type'],'service_config'=>megaApiJson($product['service_config']),'duration_seconds'=>(int)$product['duration_seconds'],'delivery_mode'=>$product['delivery_mode'],'allow_upload'=>(int)$product['allow_upload'],'allow_library'=>(int)$product['allow_library'],'allow_renew'=>(int)$product['allow_renew'],'price_cash'=>$unit,'currency_label'=>$currencyLabel,'quantity'=>$qty),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $ins=$mysqli->prepare("INSERT INTO boom_mega_store_cash_orders (order_code,request_key,user_id,product_id,product_name,quantity,cash_total,currency_label,payment_method,status,snapshot_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,'pending',?,?,?)");if(!$ins){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل طلب الدفع.');}$ins->bind_param('ssiisissssii',$orderCode,$requestKey,$uid,$productId,$product['product_name'],$qty,$total,$currencyLabel,$method,$snapshot,$now,$now);
    $ok=$ins->execute();$cashId=(int)$ins->insert_id;$ins->close();if(!$ok||$cashId<1){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل طلب الدفع.');}
    $mysqli->commit();megaStoreLog('cash_order_created','cash_order',$cashId,$uid,$orderCode);
    $payment=array('method'=>$method,'currency'=>$currencyLabel,'instructions'=>(string)$cashSettings['instructions']);
    if($method==='whatsapp'){$num=preg_replace('/[^0-9]/','',(string)$cashSettings['whatsapp_number']);$payment['value']=$num;$payment['url']=$num!==''?'https://wa.me/'.$num.'?text='.rawurlencode('طلب شراء '.$orderCode.' بقيمة '.$total.' '.$currencyLabel):'';}
    elseif($method==='paypal')$payment['url']=(string)$cashSettings['paypal_url'];
    elseif($method==='usdt'){$payment['value']=(string)$cashSettings['usdt_address'];$payment['network']=(string)$cashSettings['usdt_network'];}
    elseif($method==='bank')$payment['value']=(string)$cashSettings['bank_details'];
    else{$payment['name']=(string)$cashSettings['custom_name'];$payment['value']=(string)$cashSettings['custom_details'];}
    megaApiReply(true,'تم إنشاء طلبك. أرسل المبلغ بالطريقة الموضحة ثم أرفق إثبات الدفع.',array('cash_order_id'=>$cashId,'order_code'=>$orderCode,'total'=>$total,'currency'=>$currencyLabel,'payment'=>$payment));
}
if($action==='cash_upload_proof'){
    $cashId=(int)($_POST['cash_order_id']??0);$stmt=$mysqli->prepare("SELECT status FROM boom_mega_store_cash_orders WHERE cash_order_id=? AND user_id=? LIMIT 1");if(!$stmt)megaApiReply(false,'تعذر قراءة الطلب.');$stmt->bind_param('ii',$cashId,$uid);$stmt->execute();$rs=$stmt->get_result();$row=$rs?$rs->fetch_assoc():array();$stmt->close();if(!$row||$row['status']!=='pending')megaApiReply(false,'لا يمكن إرفاق إثبات لهذا الطلب.');
    $settings=megaStoreSettings();$upload=megaApiUpload('file','cashproof',$uid,0,0,'image',(int)$settings['max_upload_mb']);if(!$upload[0])megaApiReply(false,$upload[1]);$reference=substr(trim((string)($_POST['payment_reference']??'')),0,160);$path=$upload[3];$now=time();$up=$mysqli->prepare("UPDATE boom_mega_store_cash_orders SET proof_path=?,payment_reference=?,updated_at=? WHERE cash_order_id=? AND user_id=? AND status='pending'");if(!$up){megaApiReply(false,'تعذر حفظ إثبات الدفع.');}$up->bind_param('ssiii',$path,$reference,$now,$cashId,$uid);$ok=$up->execute();$changed=$up->affected_rows;$up->close();if(!$ok||$changed<1){megaApiReply(false,'تعذر حفظ إثبات الدفع.');}megaStoreLog('cash_proof_uploaded','cash_order',$cashId,$uid,'إرفاق إثبات دفع.');megaApiReply(true,'تم إرفاق إثبات الدفع بنجاح.');
}
if($action==='cash_my_orders'){
    $stmt=$mysqli->prepare("SELECT cash_order_id,order_code,product_name,quantity,cash_total,currency_label,payment_method,payment_reference,proof_path,status,admin_note,created_at,updated_at FROM boom_mega_store_cash_orders WHERE user_id=? ORDER BY created_at DESC LIMIT 100");if(!$stmt)megaApiReply(false,'تعذر تحميل طلباتك.');$stmt->bind_param('i',$uid);$stmt->execute();$rs=$stmt->get_result();$items=array();if($rs)while($r=$rs->fetch_assoc()){$r['proof_url']=megaStoreSafePath($r['proof_path']);$items[]=$r;}$stmt->close();megaApiReply(true,'ok',array('items'=>$items));
}
if($action==='save_cash_settings'){
    megaApiAdmin();$enabled=!empty($_POST['enabled'])?1:0;$flags=array();foreach(array('whatsapp','paypal','usdt','bank','custom') as $m)$flags[$m]=!empty($_POST[$m.'_enabled'])?1:0;
    $label=trim((string)($_POST['currency_label']??'USD'));$whatsapp=trim((string)($_POST['whatsapp_number']??''));$paypal=trim((string)($_POST['paypal_url']??''));$usdt=trim((string)($_POST['usdt_address']??''));$network=trim((string)($_POST['usdt_network']??''));$bank=trim((string)($_POST['bank_details']??''));$customName=trim((string)($_POST['custom_name']??''));$customDetails=trim((string)($_POST['custom_details']??''));$instructions=trim((string)($_POST['instructions']??''));
    if($label===''||megaApiLength($label)>30||megaApiLength($whatsapp)>40||megaApiLength($paypal)>255||megaApiLength($usdt)>255||megaApiLength($network)>60||megaApiLength($bank)>4000||megaApiLength($customName)>80||megaApiLength($customDetails)>4000||megaApiLength($instructions)>4000)megaApiReply(false,'بعض بيانات الدفع تتجاوز الحدود المسموحة.');
    if($flags['paypal'] && $paypal!=='' && !filter_var($paypal,FILTER_VALIDATE_URL))megaApiReply(false,'رابط PayPal غير صالح.');if($flags['whatsapp'] && !preg_match('/\\A[0-9+ ()-]{6,40}\\z/',$whatsapp))megaApiReply(false,'رقم واتساب غير صالح.');
    $stmt=$mysqli->prepare("UPDATE boom_mega_store_cash_settings SET enabled=?,whatsapp_enabled=?,paypal_enabled=?,usdt_enabled=?,bank_enabled=?,custom_enabled=?,currency_label=?,whatsapp_number=?,paypal_url=?,usdt_address=?,usdt_network=?,bank_details=?,custom_name=?,custom_details=?,instructions=?,updated_at=? WHERE id=1");if(!$stmt)megaApiReply(false,'تعذر حفظ وسائل الدفع.');$now=time();$stmt->bind_param('iiiiiisssssssssi',$enabled,$flags['whatsapp'],$flags['paypal'],$flags['usdt'],$flags['bank'],$flags['custom'],$label,$whatsapp,$paypal,$usdt,$network,$bank,$customName,$customDetails,$instructions,$now);$ok=$stmt->execute();$stmt->close();if(!$ok)megaApiReply(false,'تعذر حفظ وسائل الدفع.');megaStoreLog('cash_settings_save','cash_settings',1,0,'تحديث الدفع النقدي.');megaApiReply(true,'تم حفظ إعدادات الدفع النقدي.');
}
if($action==='cash_admin_list'){
    megaApiAdmin();$status=(string)($_POST['status']??'pending');$valid=array('pending','approved','rejected','all');if(!in_array($status,$valid,true))$status='pending';$sql="SELECT o.*,u.user_name,u.user_email FROM boom_mega_store_cash_orders o LEFT JOIN boom_users u ON u.user_id=o.user_id";if($status!=='all')$sql.=" WHERE o.status='".$mysqli->real_escape_string($status)."'";$sql.=" ORDER BY o.created_at DESC LIMIT 300";$q=$mysqli->query($sql);$items=array();if($q)while($r=$q->fetch_assoc()){$r['proof_url']=megaStoreSafePath($r['proof_path']);$r['snapshot']=megaApiJson($r['snapshot_json']);$items[]=$r;}megaApiReply(true,'ok',array('items'=>$items));
}
if($action==='cash_review'){
    megaApiAdmin();$cashId=(int)($_POST['cash_order_id']??0);$decision=(string)($_POST['decision']??'');$note=substr(trim((string)($_POST['admin_note']??'')),0,700);if(!in_array($decision,array('approve','reject'),true))megaApiReply(false,'قرار غير صالح.');
    if(!$mysqli->begin_transaction())megaApiReply(false,'تعذر بدء المراجعة.');$lock=$mysqli->prepare("SELECT * FROM boom_mega_store_cash_orders WHERE cash_order_id=? LIMIT 1 FOR UPDATE");if(!$lock){$mysqli->rollback();megaApiReply(false,'تعذر قراءة الطلب.');}$lock->bind_param('i',$cashId);$lock->execute();$rs=$lock->get_result();$cash=$rs?$rs->fetch_assoc():array();$lock->close();if(!$cash||$cash['status']!=='pending'){$mysqli->rollback();megaApiReply(false,'الطلب ليس بانتظار المراجعة.');}
    $now=time();$actor=(int)($data['user_id']??0);
    if($decision==='reject'){$up=$mysqli->prepare("UPDATE boom_mega_store_cash_orders SET status='rejected',admin_note=?,updated_at=?,reviewed_at=?,reviewed_by=? WHERE cash_order_id=? AND status='pending'");$up->bind_param('siiii',$note,$now,$now,$actor,$cashId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();megaApiReply(false,'تعذر رفض الطلب.');}$stock=$mysqli->prepare("UPDATE boom_mega_store_products SET stock_remaining=LEAST(stock_limit,stock_remaining+?) WHERE product_id=? AND stock_limit>0");if($stock){$qty=(int)$cash['quantity'];$pid=(int)$cash['product_id'];$stock->bind_param('ii',$qty,$pid);$stock->execute();$stock->close();}$mysqli->commit();megaStoreLog('cash_order_rejected','cash_order',$cashId,(int)$cash['user_id'],$note);megaApiReply(true,'تم رفض الطلب وإرجاع الكمية المحجوزة للمخزون.');}
    $snap=megaApiJson($cash['snapshot_json']);$productId=(int)$cash['product_id'];$target=(int)$cash['user_id'];$qty=(int)$cash['quantity'];$productName=(string)$cash['product_name'];$service=(string)($snap['service_type']??'manual');$config=is_array($snap['service_config']??null)?$snap['service_config']:array();$duration=max(0,(int)($snap['duration_seconds']??0));$delivery=(string)($snap['delivery_mode']??'manual');
    $productLock=$mysqli->prepare("SELECT product_id FROM boom_mega_store_products WHERE product_id=? LIMIT 1 FOR UPDATE");if(!$productLock){$mysqli->rollback();megaApiReply(false,'تعذر قفل الخدمة أثناء اعتماد الدفع.');}$productLock->bind_param('i',$productId);$productLock->execute();$productLock->store_result();$productExists=$productLock->num_rows>0;$productLock->close();if(!$productExists){$mysqli->rollback();megaApiReply(false,'الخدمة الأصلية لم تعد موجودة.');}
    $userLock=$mysqli->prepare("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 LIMIT 1 FOR UPDATE");if(!$userLock){$mysqli->rollback();megaApiReply(false,'تعذر قفل حساب العضو.');}$userLock->bind_param('i',$target);$userLock->execute();$userLock->store_result();$userExists=$userLock->num_rows>0;$userLock->close();if(!$userExists){$mysqli->rollback();megaApiReply(false,'حساب العضو غير متاح.');}

    $start=$now;if($service==='rank' && $duration>0){$duration=min(315360000,$duration*max(1,$qty));$mx=$mysqli->prepare("SELECT MAX(expires_at) AS max_exp FROM boom_mega_store_entitlements WHERE user_id=? AND service_type='rank' AND status='active'");if($mx){$mx->bind_param('i',$target);$mx->execute();$mr=$mx->get_result();$mv=$mr?$mr->fetch_assoc():array();$mx->close();if(!empty($mv['max_exp'])&&(int)$mv['max_exp']>$start)$start=(int)$mv['max_exp'];}}$expires=$duration>0?$start+$duration:0;
    $orderCode='C'.substr(preg_replace('/[^A-Z0-9]/','',strtoupper((string)$cash['order_code'])),0,38);$mainSnap=json_encode(array('source'=>'cash','cash_order_code'=>$cash['order_code'],'cash_total'=>$cash['cash_total'],'currency_label'=>$cash['currency_label'],'payment_method'=>$cash['payment_method'],'snapshot'=>$snap),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $os=$mysqli->prepare("INSERT INTO boom_mega_store_orders (order_code,user_id,product_id,product_name,quantity,currency_type,unit_price,total_price,status,snapshot_json,created_at) VALUES (?,?,?,?,?,3,0,0,'completed',?,?)");if(!$os){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء سجل عملية الشراء.');}$os->bind_param('siisisi',$orderCode,$target,$productId,$productName,$qty,$mainSnap,$now);$ok=$os->execute();$mainOrder=(int)$os->insert_id;$os->close();if(!$ok||$mainOrder<1){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء سجل عملية الشراء.');}
    $pending=in_array($delivery,array('upload','library','customize','manual','select'),true) && !in_array($service,array('rank','level','private_message_request','profile_lock'),true);$entStatus=$pending?'pending':'active';$serviceData=array('order_id'=>$mainOrder,'quantity'=>$qty,'product_config'=>$config,'product_duration'=>$duration,'cash_order_code'=>$cash['order_code'],'cash_purchase'=>true);
    $sd=json_encode($serviceData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$ent=$mysqli->prepare("INSERT INTO boom_mega_store_entitlements (order_id,user_id,product_id,service_type,quantity,status,starts_at,expires_at,service_data,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");if(!$ent){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية الخدمة.');}$ent->bind_param('iiisisiisi',$mainOrder,$target,$productId,$service,$qty,$entStatus,$start,$expires,$sd,$now);$saved=$ent->execute();$entId=(int)$ent->insert_id;$ent->close();if(!$saved||$entId<1){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية الخدمة.');}
    if($entStatus==='active' && $service==='rank'){
        $rank=(int)($config['rank']??0);if(!megaApiValidStoreRank($rank)){$mysqli->rollback();megaApiReply(false,'رتبة العضوية غير صالحة؛ راجع إعداد الرتبة في الإدارة.');}
        $rd=$mysqli->prepare("SELECT user_rank FROM boom_users WHERE user_id=? FOR UPDATE");if(!$rd){$mysqli->rollback();megaApiReply(false,'تعذر قراءة الرتبة السابقة.');}$rd->bind_param('i',$target);$rd->execute();$rr=$rd->get_result();$cur=$rr?$rr->fetch_assoc():array();$rd->close();if(!$cur){$mysqli->rollback();megaApiReply(false,'تعذر قراءة الرتبة السابقة.');}
        $baseline=(int)$cur['user_rank'];$old=$mysqli->prepare("SELECT entitlement_id,service_data FROM boom_mega_store_entitlements WHERE user_id=? AND service_type='rank' AND status='active' AND entitlement_id<>? ORDER BY created_at ASC FOR UPDATE");$oldIds=array();if($old){$old->bind_param('ii',$target,$entId);$old->execute();$or=$old->get_result();if($or){while($item=$or->fetch_assoc()){$od=megaApiJson($item['service_data']);if(isset($od['previous_rank']))$baseline=(int)$od['previous_rank'];$oldIds[]=(int)$item['entitlement_id'];}}$old->close();}foreach($oldIds as $oldId){$mk=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET status='superseded' WHERE entitlement_id=? AND status='active'");if($mk){$mk->bind_param('i',$oldId);$mk->execute();$mk->close();}}
        $serviceData['previous_rank']=$baseline;$serviceData['applied_rank']=$rank;$rd=$mysqli->prepare("UPDATE boom_users SET user_rank=? WHERE user_id=?");$rd->bind_param('ii',$rank,$target);$rankOk=$rd->execute();$rd->close();if(!$rankOk){$mysqli->rollback();megaApiReply(false,'تعذر تفعيل الرتبة الجديدة.');}$sd=json_encode($serviceData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$rd=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=? WHERE entitlement_id=?");$rd->bind_param('si',$sd,$entId);$rankOk=$rd->execute();$rd->close();if(!$rankOk){$mysqli->rollback();megaApiReply(false,'تعذر حفظ بيانات العضوية.');}
    }
    if($entStatus==='active' && $service==='level'){
        $unitLevels=max(1,min(1000,(int)($config['levels']??1)));$levels=max(1,min(1000,$unitLevels*$qty));
        $levelUp=$mysqli->prepare("UPDATE boom_users SET user_level=user_level+? WHERE user_id=? AND user_delete=0 AND user_bot=0");
        if(!$levelUp){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}
        $levelUp->bind_param('ii',$levels,$target);$levelOk=$levelUp->execute() && $levelUp->affected_rows===1;$levelUp->close();
        if(!$levelOk){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}
        $serviceData['level_delta']=$levels;$sd=json_encode($serviceData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $levelSave=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=? WHERE entitlement_id=?");
        if(!$levelSave){$mysqli->rollback();megaApiReply(false,'تعذر حفظ بيانات المستوى.');}
        $levelSave->bind_param('si',$sd,$entId);$saved=$levelSave->execute();$levelSave->close();
        if(!$saved){$mysqli->rollback();megaApiReply(false,'تعذر حفظ بيانات المستوى.');}
    }
    $up=$mysqli->prepare("UPDATE boom_mega_store_cash_orders SET status='approved',admin_note=?,main_order_id=?,updated_at=?,reviewed_at=?,reviewed_by=? WHERE cash_order_id=? AND status='pending'");if(!$up){$mysqli->rollback();megaApiReply(false,'تعذر اعتماد الطلب.');}$up->bind_param('siiiii',$note,$mainOrder,$now,$now,$actor,$cashId);$ok=$up->execute();$up->close();if(!$ok){$mysqli->rollback();megaApiReply(false,'تعذر اعتماد الطلب.');}$mysqli->commit();megaStoreLog('cash_order_approved','cash_order',$cashId,$target,$cash['order_code']);if(function_exists('redisUpdateUser'))redisUpdateUser($target);megaApiReply(true,'تم اعتماد الدفع وإنشاء ملكية الخدمة للعضو.',array('entitlement_id'=>$entId,'status'=>$entStatus));
}
if($action==='buy'){
    if(empty($settings['enabled']) || empty($data['user_id']) || !megaStoreCanUseWallet((int)($_POST['currency']??0)))megaApiReply(false,'المتجر أو المحفظة غير متاحين.');
    $productId=(int)($_POST['product_id']??0);$qty=max(1,min(99,(int)($_POST['quantity']??1)));$currency=(int)($_POST['currency']??0);
    if(!$mysqli->begin_transaction())megaApiReply(false,'تعذر بدء عملية الشراء.');
    $ps=$mysqli->prepare("SELECT p.*,c.section_key,c.is_enabled AS category_enabled FROM boom_mega_store_products p INNER JOIN boom_mega_store_categories c ON c.category_id=p.category_id WHERE p.product_id=? LIMIT 1 FOR UPDATE");
    if(!$ps){$mysqli->rollback();megaApiReply(false,'تعذر قراءة المنتج.');}$ps->bind_param('i',$productId);$ps->execute();$pr=$ps->get_result();$product=$pr?$pr->fetch_assoc():array();$ps->close();
    if(!megaApiProductEnabled($product)){$mysqli->rollback();megaApiReply(false,'هذا المنتج غير متاح للشراء.');}
    if(!megaApiSafeCurrency($product,$currency)){$mysqli->rollback();megaApiReply(false,'عملة الشراء غير متاحة لهذا المنتج.');}
    if((string)$product['service_type']==='rank'){$rank=(int)($_POST['rank']??0);$rankConfig=megaApiJson($product['service_config']);if(!$rank)$rank=(int)($rankConfig['rank']??0);if(!megaApiValidStoreRank($rank)){$mysqli->rollback();megaApiReply(false,'الرتبة المختارة غير متاحة للشراء.');}$rankConfig['rank']=$rank;$product['service_config']=json_encode($rankConfig,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}

    $unit=$currency===1?(int)$product['price_gold']:(int)$product['price_ruby'];$total=$unit*$qty;
    if($unit<0 || $total<1 || $total>9000000000000000){$mysqli->rollback();megaApiReply(false,'سعر المنتج غير صالح.');}
    if((int)$product['stock_limit']>0 && (int)$product['stock_remaining']<$qty){$mysqli->rollback();megaApiReply(false,'الكمية المتاحة لا تكفي.');}
    $walletCol=$currency===1?'user_gold':'user_ruby';$spentCol=$currency===1?'user_sgold':'user_sruby';
    $wallet=$mysqli->prepare("SELECT `{$walletCol}` FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 FOR UPDATE");if(!$wallet){$mysqli->rollback();megaApiReply(false,'تعذر فحص المحفظة.');}$wallet->bind_param('i',$uid);$wallet->execute();$wr=$wallet->get_result();$w=$wr?$wr->fetch_assoc():array();$wallet->close();if(!$w || (int)$w[$walletCol]<$total){$mysqli->rollback();megaApiReply(false,'رصيدك غير كافٍ.');}
    $charge=$mysqli->prepare("UPDATE boom_users SET `{$walletCol}`=`{$walletCol}`-?,`{$spentCol}`=`{$spentCol}`+? WHERE user_id=? AND `{$walletCol}`>=? LIMIT 1");if(!$charge){$mysqli->rollback();megaApiReply(false,'تعذر خصم الرصيد.');}$charge->bind_param('iiii',$total,$total,$uid,$total);$charged=$charge->execute() && $charge->affected_rows===1;$charge->close();if(!$charged){$mysqli->rollback();megaApiReply(false,'تعذر خصم الرصيد. حاول مجدداً.');}
    if((int)$product['stock_limit']>0){$stock=$mysqli->prepare("UPDATE boom_mega_store_products SET stock_remaining=stock_remaining-? WHERE product_id=? AND stock_remaining>=?");$stock->bind_param('iii',$qty,$productId,$qty);$stock->execute();$stockOk=$stock->affected_rows===1;$stock->close();if(!$stockOk){$mysqli->rollback();megaApiReply(false,'نفدت الكمية أثناء الشراء.');}}
    $now=time();$orderCode=bin2hex(random_bytes(12));$productSnapshot=array('name'=>$product['product_name'],'description'=>$product['description'],'service_type'=>$product['service_type'],'service_config'=>megaApiJson($product['service_config']),'unit_price'=>$unit,'currency'=>$currency,'quantity'=>$qty);$snapshot=json_encode($productSnapshot,JSON_UNESCAPED_UNICODE);
    $os=$mysqli->prepare("INSERT INTO boom_mega_store_orders (order_code,user_id,product_id,product_name,quantity,currency_type,unit_price,total_price,status,snapshot_json,created_at) VALUES (?,?,?,?,?,?,?,?,'completed',?,?)");if(!$os){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل الشراء.');}
    $os->bind_param('siisiiiisi',$orderCode,$uid,$productId,$product['product_name'],$qty,$currency,$unit,$total,$snapshot,$now);
    $ok=$os->execute();$orderId=(int)$os->insert_id;$os->close();if(!$ok || $orderId<1){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل الشراء.');}
    $duration=(int)$product['duration_seconds'];if($product['service_type']==='rank')$duration=min(315360000,max(0,$duration)*$qty);$start=$now;
    if($duration>0 && $product['service_type']==='rank'){$prev=$mysqli->prepare("SELECT MAX(expires_at) AS max_exp FROM boom_mega_store_entitlements WHERE user_id=? AND service_type='rank' AND status='active'");if($prev){$prev->bind_param('i',$uid);$prev->execute();$rr=$prev->get_result();$row=$rr?$rr->fetch_assoc():array();$prev->close();if(!empty($row['max_exp']) && (int)$row['max_exp']>$start)$start=(int)$row['max_exp'];}}
    $expires=$duration>0?$start+$duration:0;$pending=in_array($product['delivery_mode'],array('upload','library','customize','manual','select'),true) && !in_array($product['service_type'],array('rank','level','private_message_request','profile_lock'),true);$status=$pending?'pending':'active';$serviceData=array('order_id'=>$orderId,'quantity'=>$qty,'product_config'=>megaApiJson($product['service_config']),'product_duration'=>(int)$product['duration_seconds']);
    $ent=$mysqli->prepare("INSERT INTO boom_mega_store_entitlements (order_id,user_id,product_id,service_type,quantity,status,starts_at,expires_at,service_data,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");if(!$ent){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية المنتج.');}$svc=$product['service_type'];$entJson=json_encode($serviceData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$ent->bind_param('iiisisiisi',$orderId,$uid,$productId,$svc,$qty,$status,$start,$expires,$entJson,$now);$saved=$ent->execute();$entId=(int)$ent->insert_id;$ent->close();if(!$saved || $entId<1){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية المنتج.');}
    if($status==='active' && $svc==='rank'){
        $conf=megaApiJson($product['service_config']);$rank=(int)($conf['rank']??0);if(!megaApiValidStoreRank($rank)){$mysqli->rollback();megaApiReply(false,'حدد رتبة صالحة لهذا المنتج من الإدارة قبل تفعيله.');}
        $read=$mysqli->prepare("SELECT user_rank FROM boom_users WHERE user_id=? FOR UPDATE");$read->bind_param('i',$uid);$read->execute();$rr=$read->get_result();$current=$rr?$rr->fetch_assoc():array();$read->close();if(!$current){$mysqli->rollback();megaApiReply(false,'تعذر قراءة رتبة الحساب.');}
        $baseline=(int)$current['user_rank'];$oldRanks=$mysqli->prepare("SELECT entitlement_id,service_data FROM boom_mega_store_entitlements WHERE user_id=? AND service_type='rank' AND status='active' AND entitlement_id<>? ORDER BY created_at ASC FOR UPDATE");
        if($oldRanks){$oldRanks->bind_param('ii',$uid,$entId);$oldRanks->execute();$oldRes=$oldRanks->get_result();$oldIds=array();if($oldRes){while($old=$oldRes->fetch_assoc()){$oldData=megaApiJson($old['service_data']);if(isset($oldData['previous_rank']))$baseline=(int)$oldData['previous_rank'];$oldIds[]=(int)$old['entitlement_id'];}}$oldRanks->close();foreach($oldIds as $oldId){$mark=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET status='superseded' WHERE entitlement_id=? AND status='active'");if($mark){$mark->bind_param('i',$oldId);$mark->execute();$mark->close();}}}
        $sd=array_merge($serviceData,array('previous_rank'=>$baseline,'applied_rank'=>$rank));$json=json_encode($sd);$u=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=? WHERE entitlement_id=?");$u->bind_param('si',$json,$entId);$u->execute();$u->close();$u=$mysqli->prepare("UPDATE boom_users SET user_rank=? WHERE user_id=?");$u->bind_param('ii',$rank,$uid);$rankOk=$u->execute();$u->close();if(!$rankOk){$mysqli->rollback();megaApiReply(false,'تعذر تفعيل الرتبة الجديدة.');}
    } elseif($status==='active' && $svc==='level'){
        $conf=megaApiJson($product['service_config']);$unitLevels=max(1,min(1000,(int)($conf['levels']??1)));$levels=max(1,min(1000,$unitLevels*$qty));$u=$mysqli->prepare("UPDATE boom_users SET user_level=user_level+? WHERE user_id=? AND user_delete=0 AND user_bot=0");if(!$u){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}$u->bind_param('ii',$levels,$uid);$levelOk=$u->execute() && $u->affected_rows===1;$u->close();if(!$levelOk){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}$sd=array_merge($serviceData,array('level_delta'=>$levels));$json=json_encode($sd);$u=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=? WHERE entitlement_id=?");$u->bind_param('si',$json,$entId);$u->execute();$u->close();
    }
    $mysqli->commit();if(function_exists('redisUpdateUser'))redisUpdateUser($uid);megaStoreLog('purchase','order',$orderId,$uid,'شراء '.$product['product_name'].' · الكمية '.$qty);
    megaApiReply(true,'تم الشراء بنجاح.',array('order_id'=>$orderId,'entitlement_id'=>$entId,'status'=>$status,'needs_upload'=>($product['delivery_mode']==='upload'),'needs_choice'=>($product['delivery_mode']==='customize' && $product['service_type']!=='rank'),'product_name'=>$product['product_name']));
}
if($action==='complete_choice'){
    $entId=(int)($_POST['entitlement_id']??0);$choice=megaApiJson($_POST['choice']??'{}');$result=megaApiApplyEntitlement($entId,$uid,$choice);$extra=array();if(isset($result[2]))$extra['post']=$result[2];megaApiReply($result[0],$result[1],$extra);
}
if($action==='upload_owned'){
    $entId=(int)($_POST['entitlement_id']??0);
    $stmt=$mysqli->prepare("SELECT e.*,p.service_config,p.service_type,p.allow_upload FROM boom_mega_store_entitlements e INNER JOIN boom_mega_store_products p ON p.product_id=e.product_id WHERE e.entitlement_id=? AND e.user_id=? AND e.status IN ('pending','active') LIMIT 1");
    if(!$stmt)megaApiReply(false,'تعذر قراءة ملكية المنتج.');$stmt->bind_param('ii',$entId,$uid);$stmt->execute();$res=$stmt->get_result();$e=$res?$res->fetch_assoc():array();$stmt->close();
    if(!$e)megaApiReply(false,'المنتج غير مملوك لك أو لم يعد متاحاً.');
    if((int)$e['allow_upload']!==1)megaApiReply(false,'رفع الملفات متوقف لهذه الخدمة من الإدارة.');
    $config=megaApiJson($e['service_config']);$type=(string)($config['asset_type']??'image');
    if(!megaApiMemberUploadAllowed($type))megaApiReply(false,'المالك لا يسمح برفع هذا النوع من الملفات حالياً.');
    $max=min((int)$settings['max_upload_mb'],(int)($config['max_mb']??$settings['max_upload_mb']));$maxSeconds=(int)($config['max_seconds']??0);$upload=megaApiUpload('file','user',$uid,(int)$e['product_id'],$entId,$type,$max,$maxSeconds);if(!$upload[0])megaApiReply(false,$upload[1]);
    $oldData=megaApiJson($e['service_data']);$oldAssetId=(int)($oldData['asset_id']??0);$result=megaApiApplyEntitlement($entId,$uid,array('asset_id'=>(int)$upload[2]));
    if(!$result[0]){$mysqli->query("UPDATE boom_mega_store_assets SET asset_status='deleted' WHERE asset_id=".(int)$upload[2]." AND owner_id=".(int)$uid);if(($safe=megaStoreSafePath($upload[3]))!=='')@unlink(BOOM_PATH.'/'.$safe);megaApiReply(false,$result[1]);}
    if($oldAssetId>0 && $oldAssetId!==(int)$upload[2])megaStoreDeleteUnusedUserAsset($oldAssetId,$uid);
    megaApiReply(true,'تم رفع الملف واعتماده بنجاح.');
}
if($action==='library_assets'){
    $productId=(int)($_POST['product_id']??0);$entId=(int)($_POST['entitlement_id']??0);$owns=$mysqli->prepare("SELECT entitlement_id FROM boom_mega_store_entitlements WHERE entitlement_id=? AND product_id=? AND user_id=? AND status IN ('pending','active') LIMIT 1");if(!$owns)megaApiReply(false,'تعذر التحقق من الملكية.');$owns->bind_param('iii',$entId,$productId,$uid);$owns->execute();$owns->store_result();$has=$owns->num_rows>0;$owns->close();if(!$has)megaApiReply(false,'هذه المكتبة ليست متاحة لهذه الملكية.');$product=megaStoreProduct($productId,false);if(!$product || (int)$product['allow_library']!==1)megaApiReply(false,'لا توجد مكتبة لهذا المنتج.');$conf=megaApiJson($product['service_config']);$type=(string)($conf['asset_type']??'image');$stmt=$mysqli->prepare("SELECT asset_id,asset_type,file_path,original_name,mime_type,file_size FROM boom_mega_store_assets WHERE asset_scope='library' AND asset_status='active' AND asset_type=? AND (product_id=0 OR product_id=?) ORDER BY created_at DESC LIMIT 200");$stmt->bind_param('si',$type,$productId);$stmt->execute();$res=$stmt->get_result();$items=array();if($res){while($r=$res->fetch_assoc()){$r['url']=megaStoreSafePath($r['file_path']);$items[]=$r;}}$stmt->close();megaApiReply(true,'ok',array('items'=>$items));
}
if($action==='choose_library_asset'){
    $entId=(int)($_POST['entitlement_id']??0);$assetId=(int)($_POST['asset_id']??0);$stmt=$mysqli->prepare("SELECT e.*,p.allow_library,p.service_config FROM boom_mega_store_entitlements e INNER JOIN boom_mega_store_products p ON p.product_id=e.product_id WHERE e.entitlement_id=? AND e.user_id=? LIMIT 1");$stmt->bind_param('ii',$entId,$uid);$stmt->execute();$res=$stmt->get_result();$e=$res?$res->fetch_assoc():array();$stmt->close();if(!$e || (int)$e['allow_library']!==1)megaApiReply(false,'اختيار المكتبة غير متاح.');$asset=megaStoreAsset($assetId,$uid);if(!$asset || $asset['asset_scope']!=='library' || ((int)$asset['product_id']!==0 && (int)$asset['product_id']!==(int)$e['product_id']))megaApiReply(false,'الملف غير موجود في مكتبة هذه الخدمة.');$conf=megaApiJson($e['service_config']);if($asset['asset_type']!==($conf['asset_type']??'image'))megaApiReply(false,'نوع الملف لا يناسب المنتج.');$data=megaApiJson($e['service_data']);$data['asset_id']=$assetId;$data['asset_url']=$asset['file_path'];$data['mime_type']=$asset['mime_type'];$data['file_name']=$asset['original_name'];$json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);$now=time();$u=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=?,status='active',starts_at=IF(starts_at=0,?,starts_at) WHERE entitlement_id=? AND user_id=?");$u->bind_param('siii',$json,$now,$entId,$uid);$ok=$u->execute();$u->close();megaApiReply($ok,'تم اعتماد المنتج من المكتبة.');
}
if($action==='users_visual'){
    $raw=json_decode((string)($_POST['names']??'[]'),true);if(!is_array($raw))$raw=array();$names=array();foreach($raw as $n){$n=trim((string)$n);if($n!=='' && megaApiLength($n)<=60 && !in_array($n,$names,true))$names[]=$n;if(count($names)>=100)break;}if(!$names)megaApiReply(true,'ok',array('items'=>array()));
    $marks=implode(',',array_fill(0,count($names),'?'));$types=str_repeat('s',count($names));$sql="SELECT user_id,user_name,user_level,user_color,user_font FROM boom_users WHERE user_name IN ({$marks}) AND user_delete=0 AND user_bot=0";$stmt=$mysqli->prepare($sql);if(!$stmt)megaApiReply(false,'تعذر قراءة مظهر الأعضاء.');$params=array($types);foreach($names as $k=>$v)$params[]=&$names[$k];call_user_func_array(array($stmt,'bind_param'),$params);$stmt->execute();$res=$stmt->get_result();$users=array();$ids=array();if($res){while($u=$res->fetch_assoc()){$id=(int)$u['user_id'];$ids[$id]=true;$users[$u['user_name']]=array('user_id'=>$id,'name'=>$u['user_name'],'user_level'=>(int)($u['user_level']??0),'user_color'=>$u['user_color'],'user_font'=>$u['user_font'],'services'=>array());}}$stmt->close();
    if($ids){$visibleIds=array();foreach(array_keys($ids) as $id){if(!function_exists('userProfileDetails') || userProfileDetails((int)$id))$visibleIds[]=(int)$id;}$ids=array_fill_keys($visibleIds,true);if(!$ids)megaApiReply(true,'ok',array('items'=>array_values($users)));$in=implode(',',array_map('intval',array_keys($ids)));$now=time();$q=$mysqli->query("SELECT e.user_id,e.service_type,e.service_data FROM boom_mega_store_entitlements e WHERE e.user_id IN ({$in}) AND e.status='active' AND (e.expires_at=0 OR e.expires_at>{$now}) ORDER BY e.created_at DESC LIMIT 4000");if($q){while($e=$q->fetch_assoc()){$uid=(int)$e['user_id'];foreach($users as &$u){if((int)$u['user_id']===$uid){$type=$e['service_type'];if(!isset($u['services'][$type]))$u['services'][$type]=megaApiJson($e['service_data']);break;}}unset($u);}}}
    foreach($users as &$u){foreach($u['services'] as $type=>&$service){if(isset($service['asset_id'])){$asset=megaStoreAsset((int)$service['asset_id'],(int)$u['user_id']);if($asset)$service['asset_url']=$asset['file_path'];else unset($service['asset_url']);} }unset($service);}unset($u);
    megaApiReply(true,'ok',array('items'=>array_values($users)));
}
if($action==='profile_assets'){
    $target=(int)($_POST['user_id']??0);if($target<1)megaApiReply(false,'مستخدم غير صالح.');if(function_exists('userProfileDetails') && !userProfileDetails($target))megaApiReply(false,'الملف غير متاح وفق إعدادات الخصوصية.');$out=megaStorePublicProfileData($target);if(!$out)megaApiReply(false,'الملف غير متاح.');megaApiReply(true,'ok',array('profile'=>$out));
}
if($action==='admin_state'){
    megaApiAdmin();$stats=array();
    $q=$mysqli->query("SELECT COUNT(*) total FROM boom_mega_store_orders WHERE status='completed'");$stats['orders']=$q?(int)$q->fetch_assoc()['total']:0;
    $q=$mysqli->query("SELECT COUNT(*) total FROM boom_mega_store_entitlements WHERE status='active'");$stats['active']=$q?(int)$q->fetch_assoc()['total']:0;
    $q=$mysqli->query("SELECT COALESCE(SUM(CASE WHEN currency_type=1 THEN total_price ELSE 0 END),0) gold,COALESCE(SUM(CASE WHEN currency_type=2 THEN total_price ELSE 0 END),0) ruby FROM boom_mega_store_orders WHERE status='completed'");$stats['sales']=$q?$q->fetch_assoc():array('gold'=>0,'ruby'=>0);
    $categories=array();$q=$mysqli->query("SELECT c.*,(SELECT COUNT(*) FROM boom_mega_store_products p WHERE p.category_id=c.category_id) AS product_count FROM boom_mega_store_categories c ORDER BY c.section_key,c.sort_order,c.category_id");if($q)while($r=$q->fetch_assoc())$categories[]=$r;
    $products=array();$q=$mysqli->query("SELECT p.*,c.category_name,c.section_key FROM boom_mega_store_products p LEFT JOIN boom_mega_store_categories c ON c.category_id=p.category_id ORDER BY c.section_key,c.sort_order,p.sort_order,p.product_id");if($q)while($r=$q->fetch_assoc()){$r['service_config']=megaApiJson($r['service_config']);$products[]=$r;}
    $assets=array();$q=$mysqli->query("SELECT * FROM boom_mega_store_assets WHERE asset_status='active' ORDER BY created_at DESC");if($q)while($r=$q->fetch_assoc()){$r['url']=megaStoreSafePath($r['file_path']);$assets[]=$r;}$cashSettings=megaStoreCashSettings();$cashStats=array('pending'=>0,'approved'=>0,'rejected'=>0);$q=$mysqli->query("SELECT status,COUNT(*) AS total FROM boom_mega_store_cash_orders GROUP BY status");if($q)while($r=$q->fetch_assoc())$cashStats[$r['status']]=(int)$r['total'];
    $themes=array();foreach(glob(BOOM_PATH.'/css/themes/*',GLOB_ONLYDIR)?:array() as $dir){$theme=basename($dir);if(is_file($dir.'/'.$theme.'.css'))$themes[]=$theme;}$ranks=array();if(function_exists('rankList')){foreach(rankList() as $rank){$rank=(int)$rank;if($rank<2 || in_array($rank,array(69,70,80,90,100,999),true)||(function_exists('botRank')&&$rank===botRank()))continue;$ranks[]=array('rank'=>$rank,'title'=>function_exists('rankTitle')?rankTitle($rank):(string)$rank);}}usort($ranks,function($a,$b){return (int)$b['rank']<=>(int)$a['rank'];});$menuRanksOptions=array();if(function_exists('rankList')){foreach(rankList() as $rank){$rank=(int)$rank;if($rank===69||$rank===999)continue;$menuRanksOptions[]=array('rank'=>$rank,'title'=>function_exists('rankTitle')?rankTitle($rank):(string)$rank);}}usort($menuRanksOptions,function($a,$b){return (int)$b['rank']<=>(int)$a['rank'];});megaApiReply(true,'ok',array('settings'=>$settings,'cash_settings'=>$cashSettings,'cash_stats'=>$cashStats,'stats'=>$stats,'categories'=>$categories,'products'=>$products,'assets'=>$assets,'ranks'=>$ranks,'menu_ranks_options'=>$menuRanksOptions,'themes'=>$themes));
}
if($action==='save_settings'){
    megaApiAdmin();$name=trim((string)($_POST['store_name']??''));$desc=trim((string)($_POST['store_description']??''));if($name===''||megaApiLength($name)>120||megaApiLength($desc)>500)megaApiReply(false,'اسم المتجر أو الوصف غير صالح.');
    $colors=array();foreach(array('primary_color','secondary_color','surface_color','text_color') as $key){$v=(string)($_POST[$key]??'');if(!preg_match('/\A#[0-9a-fA-F]{6}\z/',$v))megaApiReply(false,'لون غير صالح.');$colors[$key]=$v;}
    $flags=array();foreach(array('enabled','section_memberships','section_addons','section_features','section_purchases','section_cash','allow_gold','allow_ruby','member_upload_image','member_upload_audio','member_upload_video','member_upload_font','member_upload_archive') as $key)$flags[$key]=!empty($_POST[$key])?1:0;$menuRaw=array_key_exists('menu_ranks',$_POST)?$_POST['menu_ranks']:json_decode((string)($settings['menu_ranks']??'[]'),true);if(is_string($menuRaw)){$decodedMenuRanks=json_decode($menuRaw,true);$menuRaw=is_array($decodedMenuRanks)?$decodedMenuRanks:array();}if(!is_array($menuRaw))$menuRaw=array();$validMenuRanks=array();if(function_exists('rankList')){foreach(rankList() as $rr){$rr=(int)$rr;if($rr!==69 && $rr!==999)$validMenuRanks[]=$rr;}}$menuRanks=array_values(array_unique(array_intersect(array_map('intval',$menuRaw),$validMenuRanks)));$menuRanksJson=json_encode($menuRanks);$logo=trim((string)($_POST['logo_path']??$settings['logo_path']));$banner=trim((string)($_POST['banner_path']??$settings['banner_path']));$goldIcon=trim((string)($_POST['gold_icon_path']??$settings['gold_icon_path']));$rubyIcon=trim((string)($_POST['ruby_icon_path']??$settings['ruby_icon_path']));if(($logo!==''&&megaStoreSafePath($logo)==='')||($banner!==''&&megaStoreSafePath($banner)==='')||($goldIcon!==''&&megaStoreSafePath($goldIcon)==='')||($rubyIcon!==''&&megaStoreSafePath($rubyIcon)===''))megaApiReply(false,'أحد ملفات هوية المتجر غير صالح.');
    $maxMb=max(1,min(200,(int)($_POST['max_upload_mb']??30)));$video=max(5,min(300,(int)($_POST['max_video_seconds']??30)));$font=(string)($_POST['font_family']??'inherit');if(!in_array($font,array('inherit','Tahoma','Arial','sans-serif','monospace'),true))$font='inherit';$fontScale=max(80,min(130,(int)($_POST['font_scale']??100)));$titleScale=max(80,min(150,(int)($_POST['title_scale']??100)));$now=time();
    $stmt=$mysqli->prepare("UPDATE boom_mega_store_settings SET store_name=?,store_description=?,logo_path=?,banner_path=?,primary_color=?,secondary_color=?,surface_color=?,text_color=?,font_family=?,font_scale=?,title_scale=?,enabled=?,section_memberships=?,section_addons=?,section_features=?,section_purchases=?,section_cash=?,allow_gold=?,allow_ruby=?,menu_ranks=?,max_upload_mb=?,max_video_seconds=?,member_upload_image=?,member_upload_audio=?,member_upload_video=?,member_upload_font=?,member_upload_archive=?,gold_icon_path=?,ruby_icon_path=?,updated_at=? WHERE id=1");if(!$stmt)megaApiReply(false,'تعذر حفظ إعدادات المتجر.');
    $stmt->bind_param('sssssssssiiiiiiiiiisiiiiiiissi',$name,$desc,$logo,$banner,$colors['primary_color'],$colors['secondary_color'],$colors['surface_color'],$colors['text_color'],$font,$fontScale,$titleScale,$flags['enabled'],$flags['section_memberships'],$flags['section_addons'],$flags['section_features'],$flags['section_purchases'],$flags['section_cash'],$flags['allow_gold'],$flags['allow_ruby'],$menuRanksJson,$maxMb,$video,$flags['member_upload_image'],$flags['member_upload_audio'],$flags['member_upload_video'],$flags['member_upload_font'],$flags['member_upload_archive'],$goldIcon,$rubyIcon,$now);$ok=$stmt->execute();$stmt->close();megaStoreLog('settings_save','settings',1,0,'تعديل هوية وإعدادات المتجر');megaApiReply($ok,'تم حفظ إعدادات المتجر.');
}
if($action==='save_category'){
    megaApiAdmin();$id=(int)($_POST['category_id']??0);$section=(string)($_POST['section_key']??'features');$key=trim((string)($_POST['category_key']??''));$name=trim((string)($_POST['category_name']??''));$desc=trim((string)($_POST['description']??''));$icon=trim((string)($_POST['icon']??'fa-box'));$sort=(int)($_POST['sort_order']??0);$enabled=!empty($_POST['is_enabled'])?1:0;
    if(!in_array($section,array('memberships','addons','features'),true)||!preg_match('/\A[a-zA-Z0-9_-]{2,80}\z/',$key)||$name===''||megaApiLength($name)>120||megaApiLength($desc)>400||!preg_match('/\Afa-[a-z0-9-]{2,50}\z/',$icon))megaApiReply(false,'بيانات القسم غير صالحة.');$now=time();
    if($id>0){$stmt=$mysqli->prepare("UPDATE boom_mega_store_categories SET section_key=?,category_key=?,category_name=?,description=?,icon=?,sort_order=?,is_enabled=?,updated_at=? WHERE category_id=?");if(!$stmt)megaApiReply(false,'تعذر تجهيز حفظ القسم.');$stmt->bind_param('sssssiiii',$section,$key,$name,$desc,$icon,$sort,$enabled,$now,$id);}else{$stmt=$mysqli->prepare("INSERT INTO boom_mega_store_categories (section_key,category_key,category_name,description,icon,sort_order,is_enabled,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)");if(!$stmt)megaApiReply(false,'تعذر تجهيز حفظ القسم.');$stmt->bind_param('sssssiiii',$section,$key,$name,$desc,$icon,$sort,$enabled,$now,$now);}
    if(!$stmt)megaApiReply(false,'تعذر تجهيز حفظ القسم.');$ok=$stmt->execute();$newId=$id?:$stmt->insert_id;$stmt->close();if(!$ok)megaApiReply(false,'تعذر حفظ القسم؛ تحقق من عدم تكرار مفتاحه.');megaStoreLog('category_save','category',$newId,0,$name);megaApiReply(true,'تم حفظ القسم.',array('category_id'=>(int)$newId));
}
if($action==='toggle_category'){
    megaApiAdmin();$id=(int)($_POST['category_id']??0);$enabled=!empty($_POST['enabled'])?1:0;$stmt=$mysqli->prepare("UPDATE boom_mega_store_categories SET is_enabled=?,updated_at=? WHERE category_id=?");$now=time();$stmt->bind_param('iii',$enabled,$now,$id);$ok=$stmt->execute();$stmt->close();megaStoreLog('category_toggle','category',$id,0,$enabled?'تفعيل':'إيقاف');megaApiReply($ok,'تم تحديث القسم.');
}
if($action==='save_product'){
    megaApiAdmin();
    $id=(int)($_POST['product_id']??0);$category=(int)($_POST['category_id']??0);$key=trim((string)($_POST['product_key']??''));$name=trim((string)($_POST['product_name']??''));$desc=trim((string)($_POST['description']??''));$icon=trim((string)($_POST['icon']??'fa-star'));$image=trim((string)($_POST['image_path']??''));$service=trim((string)($_POST['service_type']??'manual'));
    $currency=max(1,min(3,(int)($_POST['currency_mode']??1)));$gold=max(0,(int)($_POST['price_gold']??0));$ruby=max(0,(int)($_POST['price_ruby']??0));$cashEnabled=!empty($_POST['cash_enabled'])?1:0;$cashRaw=trim((string)($_POST['price_cash']??'0'));if(!preg_match('/\A[0-9]{1,12}(?:\.[0-9]{1,2})?\z/',$cashRaw))megaApiReply(false,'سعر الشراء النقدي غير صالح.');$cashPrice=number_format((float)$cashRaw,2,'.','');$stockLimit=max(0,(int)($_POST['stock_limit']??0));$stockRemain=max(0,(int)($_POST['stock_remaining']??0));$maxUser=max(0,(int)($_POST['max_per_user']??0));$duration=max(0,(int)($_POST['duration_seconds']??0));$delivery=(string)($_POST['delivery_mode']??'automatic');$upload=!empty($_POST['allow_upload'])?1:0;$library=!empty($_POST['allow_library'])?1:0;$renew=!empty($_POST['allow_renew'])?1:0;$enabled=!empty($_POST['is_enabled'])?1:0;$sort=(int)($_POST['sort_order']??0);$configRaw=(string)($_POST['service_config']??'{}');$config=megaApiJson($configRaw);$configJson=json_encode($config,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $configColorKeys=array('card_bg','card_border','card_text','card_tag_color');
    foreach($configColorKeys as $cfgKey){if(isset($config[$cfgKey])){if(preg_match('/\A#[0-9a-fA-F]{6}\z/',(string)$config[$cfgKey]))$config[$cfgKey]=strtoupper((string)$config[$cfgKey]);else unset($config[$cfgKey]);}}
    if(isset($config['card_effect']) && !in_array($config['card_effect'],array('none','glow','pulse','shake','shine'),true))$config['card_effect']='none';
    if(isset($config['card_label']))$config['card_label']=substr(trim(strip_tags((string)$config['card_label'])),0,96);
    if(isset($config['frame_scale']))$config['frame_scale']=max(80,min(180,(int)$config['frame_scale']));
    if(isset($config['card_opacity']))$config['card_opacity']=max(0,min(100,(int)$config['card_opacity']));
    if(isset($config['opacity']))$config['opacity']=max(0,min(100,(int)$config['opacity']));
    if(isset($config['effect_speed']))$config['effect_speed']=max(0.2,min(10,(float)$config['effect_speed']));
    foreach(array('frame_profile','frame_online') as $cfgKey){if(isset($config[$cfgKey]))$config[$cfgKey]=!empty($config[$cfgKey])?1:0;}
    $configJson=json_encode($config,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $validServices=array('rank','level','name_change','name_color','name_gradient','name_neon','name_flash','name_glow','name_background','name_font','name_custom_font','message_style','profile_icon_color','profile_music','profile_background','profile_video_background','profile_video_audio','profile_shadow','avatar_frame','companion','online_status_text','online_status_color','online_status_background','online_status_frame','chat_background_public','chat_background_private','chat_effect','private_message_request','profile_lock','theme','featured_message','manual');
    if($category<1||!preg_match('/\A[a-zA-Z0-9_-]{2,100}\z/',$key)||$name===''||megaApiLength($name)>160||megaApiLength($desc)>600||!preg_match('/\Afa-[a-z0-9-]{2,50}\z/',$icon)||!in_array($service,$validServices,true)||!in_array($delivery,array('automatic','upload','library','customize','manual','select'),true)||$currency<1||$currency>3||strlen($configJson)>20000)megaApiReply(false,'بيانات المنتج غير صالحة.');
    if(in_array($service,array('private_message_request','profile_lock'),true)){$delivery='automatic';$upload=0;$library=0;}
    if(in_array($service,array('name_change','name_color','name_gradient','name_neon','name_font','message_style','chat_effect','theme','featured_message','name_flash','name_glow','name_background','profile_icon_color','profile_shadow','online_status_text','online_status_color'),true) && $delivery!=='customize')megaApiReply(false,'هذه الخدمة تحتاج إعداداً من العضو بعد الشراء؛ اختر التسليم بالتخصيص.');
    if(!$cashEnabled && $currency!==2 && $gold<1)megaApiReply(false,'حدد سعراً موجباً بالذهب أو فعّل البيع النقدي.');
    if(!$cashEnabled && $currency!==1 && $ruby<1)megaApiReply(false,'حدد سعراً موجباً بالياقوت أو فعّل البيع النقدي.');
    if($cashEnabled && (float)$cashPrice<=0)megaApiReply(false,'حدد سعراً نقدياً موجباً.');
    if($stockLimit===0)$stockRemain=0;
    if($stockLimit>0 && $stockRemain>$stockLimit)megaApiReply(false,'المخزون المتبقي أكبر من المخزون المحدد.');
    if($image!=='' && megaStoreSafePath($image)==='')megaApiReply(false,'صورة المنتج يجب أن تكون من مكتبة المتجر أو ملفاته المعتمدة.');
    $cat=$mysqli->prepare("SELECT category_id FROM boom_mega_store_categories WHERE category_id=? LIMIT 1");if(!$cat)megaApiReply(false,'تعذر فحص القسم.');$cat->bind_param('i',$category);$cat->execute();$cat->store_result();$found=$cat->num_rows>0;$cat->close();if(!$found)megaApiReply(false,'القسم المختار غير موجود.');$now=time();
    if($id>0){
        $stmt=$mysqli->prepare("UPDATE boom_mega_store_products SET category_id=?,product_key=?,product_name=?,description=?,icon=?,image_path=?,service_type=?,service_config=?,currency_mode=?,price_gold=?,price_ruby=?,stock_limit=?,stock_remaining=?,max_per_user=?,duration_seconds=?,delivery_mode=?,allow_upload=?,allow_library=?,allow_renew=?,is_enabled=?,sort_order=?,updated_at=? WHERE product_id=?");
        if(!$stmt)megaApiReply(false,'تعذر تجهيز تحديث المنتج.');
        $stmt->bind_param('isssssssiiiiiiisiiiiiii',$category,$key,$name,$desc,$icon,$image,$service,$configJson,$currency,$gold,$ruby,$stockLimit,$stockRemain,$maxUser,$duration,$delivery,$upload,$library,$renew,$enabled,$sort,$now,$id);
    }else{
        $stmt=$mysqli->prepare("INSERT INTO boom_mega_store_products (category_id,product_key,product_name,description,icon,image_path,service_type,service_config,currency_mode,price_gold,price_ruby,stock_limit,stock_remaining,max_per_user,duration_seconds,delivery_mode,allow_upload,allow_library,allow_renew,is_enabled,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        if(!$stmt)megaApiReply(false,'تعذر تجهيز إضافة المنتج.');
        $stmt->bind_param('isssssssiiiiiiisiiiiiii',$category,$key,$name,$desc,$icon,$image,$service,$configJson,$currency,$gold,$ruby,$stockLimit,$stockRemain,$maxUser,$duration,$delivery,$upload,$library,$renew,$enabled,$sort,$now,$now);
    }
    $ok=$stmt->execute();$newId=$id?:$stmt->insert_id;$stmt->close();if(!$ok)megaApiReply(false,'تعذر حفظ المنتج؛ تحقق من عدم تكرار مفتاحه.');$cashSave=$mysqli->prepare("UPDATE boom_mega_store_products SET cash_enabled=?,price_cash=? WHERE product_id=?");if(!$cashSave)megaApiReply(false,'تعذر حفظ سعر البيع النقدي.');$cashSave->bind_param('isi',$cashEnabled,$cashPrice,$newId);$cashOk=$cashSave->execute();$cashSave->close();if(!$cashOk)megaApiReply(false,'تعذر حفظ سعر البيع النقدي.');megaStoreLog('product_save','product',$newId,0,$name);megaApiReply(true,'تم حفظ المنتج.',array('product_id'=>(int)$newId));
}
if($action==='toggle_product'){
    megaApiAdmin();$id=(int)($_POST['product_id']??0);$enabled=!empty($_POST['enabled'])?1:0;$stmt=$mysqli->prepare("UPDATE boom_mega_store_products SET is_enabled=?,updated_at=? WHERE product_id=?");$now=time();$stmt->bind_param('iii',$enabled,$now,$id);$ok=$stmt->execute();$stmt->close();megaStoreLog('product_toggle','product',$id,0,$enabled?'تفعيل':'إيقاف');megaApiReply($ok,'تم تحديث حالة المنتج.');
}
if($action==='archive_product'){
    megaApiAdmin();$id=(int)($_POST['product_id']??0);$stmt=$mysqli->prepare("UPDATE boom_mega_store_products SET is_enabled=0,updated_at=? WHERE product_id=?");$now=time();$stmt->bind_param('ii',$now,$id);$ok=$stmt->execute();$stmt->close();megaStoreLog('product_archive','product',$id,0,'إخفاء المنتج دون حذف المشتريات.');megaApiReply($ok,'تم إخفاء المنتج مع الحفاظ على المشتريات السابقة.');
}
if($action==='admin_upload_brand'){
    megaApiAdmin();$slot=(string)($_POST['slot']??'logo');$slots=array('logo'=>'logo_path','banner'=>'banner_path','gold_icon'=>'gold_icon_path','ruby_icon'=>'ruby_icon_path');if(!isset($slots[$slot]))megaApiReply(false,'موضع الصورة غير صالح.');$settings=megaStoreSettings();$upload=megaApiUpload('file','library',0,0,0,'image',(int)$settings['max_upload_mb']);if(!$upload[0])megaApiReply(false,$upload[1]);$column=$slots[$slot];$path=$upload[3];$stmt=$mysqli->prepare("UPDATE boom_mega_store_settings SET `{$column}`=?,updated_at=? WHERE id=1");if(!$stmt){@unlink(BOOM_PATH.'/'.$path);megaApiReply(false,'تعذر حفظ صورة الهوية.');}$now=time();$stmt->bind_param('si',$path,$now);$ok=$stmt->execute();$stmt->close();if(!$ok){@unlink(BOOM_PATH.'/'.$path);megaApiReply(false,'تعذر حفظ صورة الهوية.');}megaStoreLog('brand_upload','settings',1,0,$slot);megaApiReply(true,'تم حفظ صورة الهوية.',array('path'=>$path,'url'=>$path));
}
if($action==='admin_upload_asset'){
    megaApiAdmin();$type=(string)($_POST['asset_type']??'image');$productId=(int)($_POST['product_id']??0);if($productId>0){$product=megaStoreProduct($productId,false);if(!$product)megaApiReply(false,'الخدمة المحددة غير موجودة.');}$settings=megaStoreSettings();$upload=megaApiUpload('file','library',0,$productId,0,$type,(int)$settings['max_upload_mb']);if(!$upload[0])megaApiReply(false,$upload[1]);megaStoreLog('library_upload','asset',(int)$upload[2],0,$upload[6]);megaApiReply(true,'تم رفع الملف إلى مكتبة المتجر.',array('asset_id'=>$upload[2],'url'=>$upload[3],'mime'=>$upload[4]));
}
if($action==='admin_assets'){
    megaApiAdmin();$type=trim((string)($_POST['asset_type']??''));$sql="SELECT * FROM boom_mega_store_assets WHERE asset_scope='library' AND asset_status='active'";if($type!==''){$type=$mysqli->real_escape_string($type);$sql.=" AND asset_type='".$type."'";}$sql.=" ORDER BY created_at DESC";$q=$mysqli->query($sql);$items=array();if($q)while($r=$q->fetch_assoc()){$r['url']=megaStoreSafePath($r['file_path']);$items[]=$r;}megaApiReply(true,'ok',array('items'=>$items));
}
if($action==='delete_asset'){
    megaApiAdmin();$id=(int)($_POST['asset_id']??0);$stmt=$mysqli->prepare("UPDATE boom_mega_store_assets SET asset_status='deleted' WHERE asset_id=? AND asset_scope='library'");$stmt->bind_param('i',$id);$ok=$stmt->execute();$stmt->close();megaStoreLog('asset_delete','asset',$id,0,'تعطيل ملف مكتبة.');megaApiReply($ok,'تم حذف الملف من المكتبة.');
}
if($action==='admin_user_purchases'){
    megaApiAdmin();$term=trim((string)($_POST['term']??''));$items=array();if($term==='')megaApiReply(true,'ok',array('users'=>array(),'items'=>array()));
    if(filter_var($term,FILTER_VALIDATE_EMAIL)){$stmt=$mysqli->prepare("SELECT user_id,user_name,user_email,user_tumb,user_rank FROM boom_users WHERE user_email=? AND user_delete=0 AND user_bot=0 LIMIT 15");$stmt->bind_param('s',$term);}else{$like='%'.$term.'%';$stmt=$mysqli->prepare("SELECT user_id,user_name,user_email,user_tumb,user_rank FROM boom_users WHERE user_name LIKE ? AND user_delete=0 AND user_bot=0 ORDER BY user_name LIMIT 15");$stmt->bind_param('s',$like);}
    $stmt->execute();$res=$stmt->get_result();$users=array();if($res)while($u=$res->fetch_assoc()){$users[]=array('user_id'=>(int)$u['user_id'],'name'=>$u['user_name'],'email'=>$u['user_email'],'avatar'=>myAvatar($u['user_tumb']),'rank'=>function_exists('rankTitle')?rankTitle((int)$u['user_rank']):(string)$u['user_rank']);}$stmt->close();megaApiReply(true,'ok',array('users'=>$users));
}
if($action==='admin_user_entitlements'){
    megaApiAdmin();$target=(int)($_POST['user_id']??0);$stmt=$mysqli->prepare("SELECT e.*,p.product_name,p.icon,p.service_type,o.currency_type,o.total_price,o.order_code,o.created_at AS purchased_at FROM boom_mega_store_entitlements e LEFT JOIN boom_mega_store_products p ON p.product_id=e.product_id LEFT JOIN boom_mega_store_orders o ON o.order_id=e.order_id WHERE e.user_id=? ORDER BY e.created_at DESC");if(!$stmt)megaApiReply(false,'تعذر تحميل مشتريات العضو.');$stmt->bind_param('i',$target);$stmt->execute();$res=$stmt->get_result();$items=array();if($res)while($r=$res->fetch_assoc()){$r['service_data']=megaApiJson($r['service_data']);$items[]=$r;}$stmt->close();megaApiReply(true,'ok',array('items'=>$items));
}
if($action==='admin_complete_manual'){megaApiAdmin();$entId=(int)($_POST['entitlement_id']??0);$stmt=$mysqli->prepare("SELECT e.user_id,e.status,e.service_data,p.service_type,p.duration_seconds FROM boom_mega_store_entitlements e INNER JOIN boom_mega_store_products p ON p.product_id=e.product_id WHERE e.entitlement_id=? LIMIT 1 FOR UPDATE");if(!$stmt)megaApiReply(false,'تعذر قراءة الخدمة.');$stmt->bind_param('i',$entId);$stmt->execute();$res=$stmt->get_result();$e=$res?$res->fetch_assoc():array();$stmt->close();if(!$e||$e['service_type']!=='manual'||$e['status']!=='pending')megaApiReply(false,'هذه الخدمة ليست بانتظار التنفيذ اليدوي.');$now=time();$manualData=megaApiJson($e['service_data']);$start=max($now,(int)($manualData['scheduled_start']??0));$duration=max(0,(int)$e['duration_seconds']);$expires=$duration>0?$start+$duration:0;$up=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET status='active',starts_at=?,expires_at=? WHERE entitlement_id=? AND status='pending'");if(!$up)megaApiReply(false,'تعذر اعتماد تنفيذ الخدمة.');$up->bind_param('iii',$start,$expires,$entId);$ok=$up->execute();$changed=$up->affected_rows;$up->close();if(!$ok||$changed<1)megaApiReply(false,'تعذر اعتماد تنفيذ الخدمة.');megaStoreLog('manual_service_completed','entitlement',$entId,(int)$e['user_id'],'اعتماد تنفيذ يدوي من الإدارة.');if(function_exists('redisUpdateUser'))redisUpdateUser((int)$e['user_id']);megaApiReply(true,'تم اعتماد تنفيذ الخدمة وبدء مدتها.');}
if($action==='admin_cancel_all_entitlements'){megaApiAdmin();$target=(int)($_POST['user_id']??0);if($target<1)megaApiReply(false,'عضو غير صالح.');$q=$mysqli->prepare("SELECT entitlement_id FROM boom_mega_store_entitlements WHERE user_id=? AND status<>'cancelled' ORDER BY created_at DESC");if(!$q)megaApiReply(false,'تعذر قراءة مشتريات العضو.');$q->bind_param('i',$target);$q->execute();$res=$q->get_result();$ids=array();if($res){while($r=$res->fetch_assoc())$ids[]=(int)$r['entitlement_id'];}$q->close();$cancelled=0;foreach($ids as $id){if(megaApiCancelEntitlement($id))$cancelled++;}megaStoreLog('admin_cancel_all','user',$target,$target,'إلغاء جميع الخدمات والملكيات للعضو.');megaApiReply(true,'تم إلغاء '.$cancelled.' خدمة من حساب العضو.',array('cancelled'=>$cancelled));}
if($action==='admin_cancel_entitlement'){megaApiAdmin();$id=(int)($_POST['entitlement_id']??0);$ok=megaApiCancelEntitlement($id);megaApiReply($ok,'تم إلغاء الخدمة والاحتفاظ بسجل الشراء.');}
if($action==='admin_grant_product'){
    megaApiAdmin();$target=(int)($_POST['user_id']??0);$productId=(int)($_POST['product_id']??0);$duration=(int)($_POST['duration_seconds']??0);$qty=max(1,min(99,(int)($_POST['quantity']??1)));$product=megaStoreProduct($productId,false);
    if(!$product || $target<1)megaApiReply(false,'بيانات المنتج أو العضو غير صالحة.');
    $user=$mysqli->prepare("SELECT user_id FROM boom_users WHERE user_id=? AND user_delete=0 AND user_bot=0 LIMIT 1");if(!$user)megaApiReply(false,'تعذر فحص العضو.');$user->bind_param('i',$target);$user->execute();$user->store_result();$valid=$user->num_rows>0;$user->close();if(!$valid)megaApiReply(false,'العضو غير موجود.');
    if(!$mysqli->begin_transaction())megaApiReply(false,'تعذر بدء عملية المنح.');
    $now=time();$orderCode='ADMIN-'.bin2hex(random_bytes(8));$snap=json_encode(array('name'=>$product['product_name'],'admin_grant'=>true,'quantity'=>$qty),JSON_UNESCAPED_UNICODE);$order=$mysqli->prepare("INSERT INTO boom_mega_store_orders (order_code,user_id,product_id,product_name,quantity,currency_type,unit_price,total_price,status,snapshot_json,created_at) VALUES (?,?,?,?,?,1,0,0,'completed',?,?)");if(!$order){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل المنح.');}$order->bind_param('siisisi',$orderCode,$target,$productId,$product['product_name'],$qty,$snap,$now);$ok=$order->execute();$orderId=(int)$order->insert_id;$order->close();if(!$ok || !$orderId){$mysqli->rollback();megaApiReply(false,'تعذر تسجيل المنح.');}
    $duration=$duration>0?$duration:(int)$product['duration_seconds'];if($product['service_type']==='rank')$duration=min(315360000,max(0,$duration)*$qty);$exp=$duration>0?$now+$duration:0;$svc=$product['service_type'];$sd=json_encode(array('admin_grant'=>true,'quantity'=>$qty,'product_config'=>megaApiJson($product['service_config'])),JSON_UNESCAPED_UNICODE);$status=(in_array($product['delivery_mode'],array('automatic'),true) || in_array($product['service_type'],array('rank','level','private_message_request','profile_lock'),true))?'active':'pending';
    $e=$mysqli->prepare("INSERT INTO boom_mega_store_entitlements (order_id,user_id,product_id,service_type,quantity,status,starts_at,expires_at,service_data,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)");if(!$e){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية المنتج.');}$e->bind_param('iiisisiisi',$orderId,$target,$productId,$svc,$qty,$status,$now,$exp,$sd,$now);$ok=$e->execute();$ent=(int)$e->insert_id;$e->close();if(!$ok || !$ent){$mysqli->rollback();megaApiReply(false,'تعذر إنشاء ملكية المنتج.');}
    $grantData=megaApiJson($product['service_config']);
    if($status==='active' && $svc==='rank'){
        $rank=(int)($grantData['rank']??0);if(!megaApiValidStoreRank($rank)){$mysqli->rollback();megaApiReply(false,'رتبة المنتج غير صالحة.');}
        $rd=$mysqli->prepare("SELECT user_rank FROM boom_users WHERE user_id=? FOR UPDATE");$rd->bind_param('i',$target);$rd->execute();$rr=$rd->get_result();$cur=$rr?$rr->fetch_assoc():array();$rd->close();if(!$cur){$mysqli->rollback();megaApiReply(false,'تعذر قراءة الرتبة السابقة.');}
        $baseline=(int)$cur['user_rank'];$old=$mysqli->prepare("SELECT entitlement_id,service_data FROM boom_mega_store_entitlements WHERE user_id=? AND service_type='rank' AND status='active' AND entitlement_id<>? ORDER BY created_at ASC FOR UPDATE");$oldIds=array();if($old){$old->bind_param('ii',$target,$ent);$old->execute();$or=$old->get_result();if($or){while($item=$or->fetch_assoc()){$od=megaApiJson($item['service_data']);if(isset($od['previous_rank']))$baseline=(int)$od['previous_rank'];$oldIds[]=(int)$item['entitlement_id'];}}$old->close();}foreach($oldIds as $oldId){$mk=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET status='superseded' WHERE entitlement_id=? AND status='active'");if($mk){$mk->bind_param('i',$oldId);$mk->execute();$mk->close();}}
        $grantData['previous_rank']=$baseline;$grantData['applied_rank']=$rank;$rd=$mysqli->prepare("UPDATE boom_users SET user_rank=? WHERE user_id=?");$rd->bind_param('ii',$rank,$target);$rankOk=$rd->execute();$rd->close();if(!$rankOk){$mysqli->rollback();megaApiReply(false,'تعذر تفعيل الرتبة.');}
    } elseif($status==='active' && $svc==='level'){$unitLevels=max(1,min(1000,(int)($grantData['levels']??1)));$levels=max(1,min(1000,$unitLevels*$qty));$rd=$mysqli->prepare("UPDATE boom_users SET user_level=user_level+? WHERE user_id=? AND user_delete=0 AND user_bot=0");if(!$rd){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}$rd->bind_param('ii',$levels,$target);$levelOk=$rd->execute() && $rd->affected_rows===1;$rd->close();if(!$levelOk){$mysqli->rollback();megaApiReply(false,'تعذر تطبيق المستوى.');}$grantData['level_delta']=$levels;}
    if(in_array($svc,array('rank','level'),true)){$newSd=json_encode(array_merge(array('admin_grant'=>true,'quantity'=>$qty),array('product_config'=>$grantData),$svc==='rank'?array('previous_rank'=>$grantData['previous_rank'],'applied_rank'=>$grantData['applied_rank']):array('level_delta'=>$grantData['level_delta'])),JSON_UNESCAPED_UNICODE);$rd=$mysqli->prepare("UPDATE boom_mega_store_entitlements SET service_data=? WHERE entitlement_id=?");$rd->bind_param('si',$newSd,$ent);$rd->execute();$rd->close();}
    $mysqli->commit();megaStoreLog('admin_grant' ,'entitlement',$ent,$target,$product['product_name']);megaApiReply(true,'تم منح المنتج للعضو.',array('entitlement_id'=>$ent));
}
if($action==='admin_logs'){
    megaApiAdmin();$q=$mysqli->query("SELECT l.*,u.user_name AS actor_name,t.user_name AS target_name FROM boom_mega_store_logs l LEFT JOIN boom_users u ON u.user_id=l.actor_id LEFT JOIN boom_users t ON t.user_id=l.target_user_id ORDER BY l.created_at DESC LIMIT 300");$rows=array();if($q)while($r=$q->fetch_assoc())$rows[]=$r;megaApiReply(true,'ok',array('logs'=>$rows));
}
if($action==='private_request_create'){
    $ownerId=(int)($_POST['target_user_id']??0);$result=megaStoreCreatePrivateRequest($ownerId,$uid);
    megaApiReply($result[0],$result[1],array('status'=>$result[2]??'new'));
}
if($action==='private_request_info'){
    $requestId=(int)($_POST['request_id']??0);$q=$mysqli->prepare("SELECT request_id,requester_id,status FROM boom_mega_store_private_access WHERE request_id=? AND owner_id=? LIMIT 1");
    if(!$q)megaApiReply(false,'تعذر قراءة الطلب.');$q->bind_param('ii',$requestId,$uid);$q->execute();$r=$q->get_result();$item=$r?$r->fetch_assoc():array();$q->close();
    if(!$item||$item['status']!=='pending')megaApiReply(false,'الطلب غير موجود أو تمت معالجته.');$person=userDetails((int)$item['requester_id']);if(!$person)megaApiReply(false,'حساب طالب المراسلة غير متاح.');
    megaApiReply(true,'ok',array('request'=>array('request_id'=>(int)$item['request_id'],'user_id'=>(int)$person['user_id'],'name'=>(string)$person['user_name'],'avatar'=>myAvatar($person['user_tumb']))));
}
if($action==='private_request_decide'){
    $requestId=(int)($_POST['request_id']??0);$decision=(string)($_POST['decision']??'');$result=megaStoreDecidePrivateRequest($requestId,$uid,$decision);
    if(!$result[0])megaApiReply(false,$result[1]);$extra=$result[2]??array();$person=userDetails((int)($extra['requester_id']??0));
    if($decision==='approve' && $person)$extra['requester']=array('user_id'=>(int)$person['user_id'],'name'=>(string)$person['user_name'],'avatar'=>myAvatar($person['user_tumb']));
    megaApiReply(true,$result[1],$extra);
}
megaApiReply(false,'طلب غير معروف.');
?>
