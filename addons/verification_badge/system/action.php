<?php
$load_addons='verification_badge';
require_once __DIR__.'/../../../system/config_addons.php';
require_once __DIR__.'/functions.php';
header('Content-Type: application/json; charset=utf-8');
function vbReply($ok,$message,$extra=array()){echo json_encode(array_merge(array('ok'=>(bool)$ok,'message'=>(string)$message),$extra),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function vbAudit($action,$target,$details){global $mysqli,$data;$a=(int)$data['user_id'];$t=(int)$target;$now=time();$stmt=$mysqli->prepare('INSERT INTO boom_verification_audit(admin_id,target_id,action_key,details,created_at) VALUES(?,?,?,?,?)');if($stmt){$stmt->bind_param('iissi',$a,$t,$action,$details,$now);$stmt->execute();$stmt->close();}}
function vbSystemConsoleLog($target,$message){
 global $data;
 $target=(int)$target;
 if($target<=0||empty($data['user_id'])||!function_exists('boomConsole'))return false;
 boomConsole('custom',array('target'=>$target,'text'=>(string)$message));
 return true;
}
function vbAdminConfig(){return canManageAddons() && (int)$GLOBALS['data']['user_rank']>=90;}
$action=(string)($_POST['action']??'');
if($action==='search_user'){
 if(!vbAdminConfig())vbReply(false,'البحث عن الأعضاء متاح لإدارة التوثيق فقط.');
 $q=trim((string)($_POST['q']??''));if($q===''||strlen($q)>190)vbReply(false,'أدخل الاسم أو البريد أو رقم العضوية.');
 if(ctype_digit($q)){$stmt=$mysqli->prepare('SELECT user_id,user_name,user_email,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 10');$id=(int)$q;if($stmt)$stmt->bind_param('i',$id);}else{$like='%'.$q.'%';$stmt=$mysqli->prepare('SELECT user_id,user_name,user_email,user_rank,user_bot,user_delete FROM boom_users WHERE (user_name LIKE ? OR user_email LIKE ?) AND user_bot=0 AND user_delete=0 ORDER BY user_id DESC LIMIT 10');if($stmt)$stmt->bind_param('ss',$like,$like);}
 if(!$stmt||!$stmt->execute())vbReply(false,'تعذر البحث.');$res=$stmt->get_result();$users=array();while($u=$res->fetch_assoc()){if((int)$u['user_rank']<=0||(int)$u['user_bot']>0||(int)$u['user_delete']>0)continue;if(!canEditUser($u,70))continue;$users[]=array('id'=>(int)$u['user_id'],'name'=>(string)$u['user_name'],'email'=>(string)$u['user_email'],'rank'=>(int)$u['user_rank']);}$stmt->close();vbReply(true,'',array('users'=>$users));
}
if($action==='assign'){
 $target=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);$type=filter_var($_POST['type_id']??null,FILTER_VALIDATE_INT);if(!$target||$target<=0||!$type||$type<=0)vbReply(false,'اختر العضو ونوع التوثيق.');
 if(!verificationBadgeCanGrantType((int)$data['user_rank'],$type))vbReply(false,'رتبتك غير مخولة بمنح نوع التوثيق المحدد.');
 $uStmt=$mysqli->prepare('SELECT user_id,user_name,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 1');if(!$uStmt)vbReply(false,'تعذر قراءة العضو.');$uStmt->bind_param('i',$target);$uStmt->execute();$r=$uStmt->get_result();$u=$r?$r->fetch_assoc():null;$uStmt->close();$ownerSelf=((int)$data['user_rank']===100 && (int)$data['user_id']===$target);if(!$u||(int)$u['user_rank']<=0||(int)$u['user_bot']>0||(int)$u['user_delete']>0||(!$ownerSelf && !canEditUser($u,70)))vbReply(false,'الحساب غير موجود أو لا تملك صلاحية تعديله.');if($ownerSelf && !in_array((int)$type,array(1,2),true))vbReply(false,'يمكنك اختيار المؤكد الأزرق أو المؤكد الذهبي فقط.');
 $currentStmt=$mysqli->prepare('SELECT type_id FROM boom_verification_users WHERE user_id=? LIMIT 1');
 if(!$currentStmt)vbReply(false,'تعذر قراءة حالة التوثيق الحالية.');
 $currentStmt->bind_param('i',$target);$currentStmt->execute();$currentResult=$currentStmt->get_result();$existingBadge=$currentResult?$currentResult->fetch_assoc():null;$currentStmt->close();
 if($existingBadge && !$ownerSelf && !verificationBadgeCanGrantType((int)$data['user_rank'],(int)$existingBadge['type_id']))vbReply(false,'لا تملك صلاحية تغيير نوع التوثيق الحالي لهذا العضو.');
 $tStmt=$mysqli->prepare('SELECT type_name FROM boom_verification_types WHERE type_id=? AND active=1 LIMIT 1');if(!$tStmt)vbReply(false,'نوع التوثيق غير موجود.');$tStmt->bind_param('i',$type);$tStmt->execute();$tr=$tStmt->get_result();$typeRow=$tr?$tr->fetch_assoc():null;$tStmt->close();if(!$typeRow)vbReply(false,'نوع التوثيق غير موجود.');
 $admin=(int)$data['user_id'];$now=time();$save=$mysqli->prepare('INSERT INTO boom_verification_users(user_id,type_id,granted_by,granted_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE type_id=VALUES(type_id),granted_by=VALUES(granted_by),granted_at=VALUES(granted_at)');if(!$save)vbReply(false,'تعذر حفظ الشارة.');$save->bind_param('iiii',$target,$type,$admin,$now);$ok=$save->execute();$save->close();if(!$ok)vbReply(false,'فشل حفظ الشارة.');vbSystemConsoleLog($target,'%hunter% منح شارة «'.escape((string)$typeRow['type_name']).'» للعضو %target%');if(function_exists('redisUpdateUser'))redisUpdateUser($target);if(function_exists('redisUpdateChatUser'))redisUpdateChatUser($target);vbReply(true,(((int)$type===1||(int)$type===2)?'تم التأكيد.':'تم توثيق العضو بنجاح.'));
}
if($action==='revoke'){
 $target=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
 if(!$target||$target<=0)vbReply(false,'معرف العضو غير صالح.');
 $targetStmt=$mysqli->prepare('SELECT user_id,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 1');
 if(!$targetStmt)vbReply(false,'تعذر قراءة العضو.');
 $targetStmt->bind_param('i',$target);$targetStmt->execute();$targetResult=$targetStmt->get_result();$targetUser=$targetResult?$targetResult->fetch_assoc():null;$targetStmt->close();
 $ownerSelf=((int)$data['user_rank']===100 && (int)$data['user_id']===$target);
 if(!$targetUser||(int)$targetUser['user_rank']<=0||(int)$targetUser['user_bot']>0||(int)$targetUser['user_delete']>0||(!$ownerSelf && !canEditUser($targetUser,70)))vbReply(false,'الحساب غير موجود أو لا تملك صلاحية تعديله.');
 $currentStmt=$mysqli->prepare("SELECT v.type_id,COALESCE(t.type_name,'شارة التوثيق') AS type_name FROM boom_verification_users v LEFT JOIN boom_verification_types t ON t.type_id=v.type_id WHERE v.user_id=? LIMIT 1");
 if(!$currentStmt)vbReply(false,'تعذر قراءة حالة التوثيق.');
 $currentStmt->bind_param('i',$target);$currentStmt->execute();$currentResult=$currentStmt->get_result();$currentBadge=$currentResult?$currentResult->fetch_assoc():null;$currentStmt->close();
 if($currentBadge){
  if(!verificationBadgeCanGrantType((int)$data['user_rank'],(int)$currentBadge['type_id']))vbReply(false,'رتبتك غير مخولة بإزالة نوع التوثيق الحالي.');
  $stmt=$mysqli->prepare('DELETE FROM boom_verification_users WHERE user_id=?');
  if(!$stmt)vbReply(false,'تعذر تجهيز السحب.');
  $stmt->bind_param('i',$target);$ok=$stmt->execute();$stmt->close();
  if(!$ok)vbReply(false,'تعذر سحب الشارة.');
  vbSystemConsoleLog($target,'%hunter% أزال شارة «'.escape((string)$currentBadge['type_name']).'» عن العضو %target%');
  if(function_exists('redisUpdateUser'))redisUpdateUser($target);
  if(function_exists('redisUpdateChatUser'))redisUpdateChatUser($target);
 }
 else if(empty(verificationBadgeAllowedTypesForRank((int)$data['user_rank'])) && (int)$data['user_rank']<100){
  vbReply(false,'رتبتك غير مخولة بإدارة التوثيق.');
 }
 vbReply(true,'تم إزالة التأكيد.');
}
if($action==='save_type'){
 if(!vbAdminConfig())vbReply(false,'إدارة الأنواع متاحة للإدارة العليا فقط.');$id=filter_var($_POST['type_id']??0,FILTER_VALIDATE_INT);if($id===false)$id=0;$name=trim(strip_tags((string)($_POST['type_name']??'')));$label=trim(strip_tags((string)($_POST['label_text']??'مؤكد')));$color=(string)($_POST['label_color']??'');$icon=basename((string)($_POST['icon_file']??''));if($name===''||strlen($name)>240||$label===''||strlen($label)>240||!preg_match('/^#[0-9a-fA-F]{6}$/',$color))vbReply(false,'تحقق من اسم النوع والنص واللون.');if($icon===''||!preg_match('/^[a-zA-Z0-9_.-]+$/',$icon))vbReply(false,'اختر صورة الشارة من المعرض قبل الحفظ.');if(!is_file(BOOM_PATH.'/addons/verification_badge/files/icons/'.$icon)||is_link(BOOM_PATH.'/addons/verification_badge/files/icons/'.$icon))vbReply(false,'الأيقونة غير موجودة في المعرض.');$sort=max(0,min(999,(int)($_POST['sort_order']??0)));$now=time();if($id>0){$stmt=$mysqli->prepare('UPDATE boom_verification_types SET type_name=?,label_text=?,label_color=?,icon_file=?,sort_order=?,updated_at=? WHERE type_id=?');if(!$stmt)vbReply(false,'تعذر تجهيز التعديل.');$stmt->bind_param('ssssiii',$name,$label,$color,$icon,$sort,$now,$id);}else{$stmt=$mysqli->prepare('INSERT INTO boom_verification_types(type_name,label_text,label_color,icon_file,sort_order,is_default,active,created_at,updated_at) VALUES(?,?,?,?,?,0,1,?,?)');if(!$stmt)vbReply(false,'تعذر تجهيز إنشاء النوع.');$stmt->bind_param('ssssiii',$name,$label,$color,$icon,$sort,$now,$now);} $ok=$stmt->execute();$savedId=$id?:$stmt->insert_id;$stmt->close();if(!$ok)vbReply(false,'تعذر حفظ نوع التوثيق.');vbAudit('type_save',0,'Saved verification type #'.$savedId.' '.$name);vbReply(true,'تم حفظ نوع التوثيق.');
}
if($action==='delete_type'){
 if(!vbAdminConfig())vbReply(false,'إدارة الأنواع متاحة للإدارة العليا فقط.');$id=filter_var($_POST['type_id']??null,FILTER_VALIDATE_INT);if(!$id||$id<=0)vbReply(false,'رقم النوع غير صالح.');$stmt=$mysqli->prepare('SELECT is_default FROM boom_verification_types WHERE type_id=? LIMIT 1');if(!$stmt)vbReply(false,'تعذر قراءة النوع.');$stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result();$t=$r?$r->fetch_assoc():null;$stmt->close();if(!$t||!empty($t['is_default']))vbReply(false,'لا يمكن حذف النوع الافتراضي. يمكنك تعديل اسمه أو أيقونته.');$c=$mysqli->prepare('SELECT COUNT(*) AS total FROM boom_verification_users WHERE type_id=?');$c->bind_param('i',$id);$c->execute();$cr=$c->get_result();$cnt=$cr?$cr->fetch_assoc():array('total'=>0);$c->close();if((int)$cnt['total']>0)vbReply(false,'لا يمكن حذف نوع ما زال مستخدماً من أعضاء. اسحب الشارات المرتبطة به أولاً.');$d=$mysqli->prepare('DELETE FROM boom_verification_types WHERE type_id=?');$d->bind_param('i',$id);$ok=$d->execute();$d->close();if(!$ok)vbReply(false,'تعذر حذف النوع.');vbAudit('type_delete',0,'Deleted type #'.$id);vbReply(true,'تم حذف النوع.');
}
if($action==='upload_icon'){
 if(!vbAdminConfig())vbReply(false,'رفع الأيقونات متاح للإدارة العليا فقط.');$f=$_FILES['icon_file']??null;if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']??''))vbReply(false,'اختر صورة صحيحة.');if((int)$f['size']<1||(int)$f['size']>2*1024*1024)vbReply(false,'الحد الأقصى 2 ميجابايت.');$img=@getimagesize($f['tmp_name']);if(!$img)vbReply(false,'الملف ليس صورة سليمة.');$allowed=array('image/png'=>'png','image/jpeg'=>'jpg','image/gif'=>'gif','image/webp'=>'webp');if(!isset($allowed[$img['mime']])||(int)$img[0]>1200||(int)$img[1]>1200)vbReply(false,'استخدم صورة PNG أو JPG أو GIF أو WEBP بحد أقصى 1200×1200.');$dir=BOOM_PATH.'/addons/verification_badge/files/icons';if(!is_dir($dir)||!is_writable($dir))vbReply(false,'مجلد المعرض غير قابل للكتابة.');$name='verify_'.bin2hex(random_bytes(12)).'.'.$allowed[$img['mime']];if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))vbReply(false,'تعذر حفظ الأيقونة.');vbAudit('icon_upload',0,'Uploaded icon '.$name);vbReply(true,'تم رفع الأيقونة.',array('icon'=>$name,'url'=>'addons/verification_badge/files/icons/'.$name));
}
if($action==='save_permission'){
 if(!vbAdminConfig())vbReply(false,'تعديل صلاحيات الرتب متاح للإدارة العليا فقط.');$rank=filter_var($_POST['rank_value']??null,FILTER_VALIDATE_INT);$raw=(string)($_POST['allowed_types']??'[]');$ids=json_decode($raw,true);$validRanks=array();foreach(rankList() as $definedRank){$definedRank=(int)$definedRank;if($definedRank>=70&&$definedRank<100&&$definedRank!==69)$validRanks[]=$definedRank;}if(!in_array(99,$validRanks,true))$validRanks[]=99;if($rank===false||$rank<70||$rank>=100||!in_array((int)$rank,$validRanks,true)||!is_array($ids))vbReply(false,'بيانات الصلاحية غير صحيحة.');$allowed=array();$available=array();$q=$mysqli->query('SELECT type_id FROM boom_verification_types WHERE active=1');if($q)while($r=$q->fetch_assoc())$available[]=(int)$r['type_id'];foreach($ids as $id){$id=(int)$id;if(in_array($id,$available,true))$allowed[]=$id;}$json=json_encode(array_values(array_unique($allowed)));$admin=(int)$data['user_id'];$now=time();$stmt=$mysqli->prepare('INSERT INTO boom_verification_permissions(rank_value,allowed_types,updated_by,updated_at) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE allowed_types=VALUES(allowed_types),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)');if(!$stmt)vbReply(false,'تعذر تجهيز حفظ الصلاحية.');$stmt->bind_param('isii',$rank,$json,$admin,$now);$ok=$stmt->execute();$stmt->close();if(!$ok)vbReply(false,'تعذر حفظ الصلاحيات.');vbAudit('permission',0,'Updated rank permission '.$rank);vbReply(true,'تم حفظ صلاحية الرتبة.');
}
if($action==='save_settings'){
 if(!vbAdminConfig())vbReply(false,'الإعدادات متاحة للإدارة العليا فقط.');
 require_once __DIR__.'/functions.php';
 if(!vbEnsureDisplayColumns())vbReply(false,'تعذر ترقية جدول مواضع الشارة.');
 $keys=array('profile','online','news','room_user');
 $values=array();
 $columns=array();
 foreach($keys as $key){$columns['show_'.$key]=((int)($_POST['show_'.$key]??0)===1)?1:0;}
 $columns['show_news_blue']=((int)($_POST['show_news_blue']??0)===1)?1:0;
 $columns['show_news_gold']=((int)($_POST['show_news_gold']??0)===1)?1:0;
 foreach($keys as $key){$columns['size_'.$key]=max(12,min(40,(int)($_POST['size_'.$key]??18)));}
 $setParts=array();
 foreach($columns as $column=>$value){$setParts[]='`'.$column.'`=?';$values[]=$value;}
 $sql='UPDATE boom_verification_settings SET '.implode(',',$setParts).' WHERE setting_id=1';
 $stmt=$mysqli->prepare($sql);
 if(!$stmt)vbReply(false,'تعذر تجهيز الإعدادات.');
 $bind=array(str_repeat('i',count($values)));
 foreach($values as $index=>&$value)$bind[]=&$value;
 unset($value);
 $bound=call_user_func_array(array($stmt,'bind_param'),$bind);
 $ok=$bound&&$stmt->execute();
 $stmt->close();
 if(!$ok)vbReply(false,'تعذر حفظ الإعدادات.');
 vbAudit('settings',0,'Updated independent display positions and badge sizes');
 vbReply(true,'تم حفظ إعدادات الظهور والأحجام المستقلة.');
}
if($action==='audit'){
 if(!vbAdminConfig())vbReply(false,'السجل متاح للإدارة العليا فقط.');$rows=array();$q=$mysqli->query('SELECT a.*,u.user_name AS admin_name,t.user_name AS target_name FROM boom_verification_audit a LEFT JOIN boom_users u ON u.user_id=a.admin_id LEFT JOIN boom_users t ON t.user_id=a.target_id ORDER BY a.audit_id DESC LIMIT 100');if($q)while($r=$q->fetch_assoc())$rows[]=array('admin'=>$r['admin_name']?:('#'.$r['admin_id']),'target'=>$r['target_name']?:($r['target_id']?'#'.$r['target_id']:'—'),'action'=>$r['action_key'],'details'=>$r['details'],'date'=>date('Y-m-d H:i',(int)$r['created_at']));vbReply(true,'',array('rows'=>$rows));
}
if($action==='clear_audit'){if(!vbAdminConfig())vbReply(false,'غير مصرح.');if(!$mysqli->query('DELETE FROM boom_verification_audit'))vbReply(false,'تعذر مسح السجل.');vbReply(true,'تم مسح السجل.');}
vbReply(false,'طلب غير معروف.');
?>
