<?php
$load_addons='chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
header('Content-Type: application/json; charset=utf-8');
function csReply($ok,$message='',$extra=array()){
    echo json_encode(array_merge(array('success'=>$ok,'message'=>$message),$extra),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function csStoreClaimPurchaseRequest($userId,$requestKey,$actionKey){
    global $mysqli;
    $uid=(int)$userId;$key=trim((string)$requestKey);$action=(string)$actionKey;
    if($uid<1 || !preg_match('/\A[a-zA-Z0-9_-]{12,64}\z/',$key))return false;
    $now=time();$mysqli->query("DELETE FROM cs_store_purchase_requests WHERE created_at<'".($now-2592000)."'");
    $st=$mysqli->prepare('INSERT IGNORE INTO cs_store_purchase_requests(user_id,request_key,action_key,created_at) VALUES(?,?,?,?)');
    if(!$st)return false;$st->bind_param('issi',$uid,$key,$action,$now);$ok=$st->execute() && $st->affected_rows===1;$st->close();return $ok;
}
function csStoreUploadImage($field,$folder,$maxSize=4194304,$allowed=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif')){
    if(!isset($_FILES[$field]) || !is_array($_FILES[$field])) return false;
    $f=$_FILES[$field];
    if(!isset($f['error'],$f['tmp_name'],$f['size']) || (int)$f['error']!==UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return false;
    if((int)$f['size']<1 || (int)$f['size']>(int)$maxSize) return false;
    if(!function_exists('finfo_open') || !function_exists('finfo_file') || !function_exists('getimagesize')) return false;
    $info=@getimagesize($f['tmp_name']);
    if(!$info || empty($info['mime']) || !isset($allowed[$info['mime']])) return false;
    $width=(int)($info[0]??0);$height=(int)($info[1]??0);
    if($width<1 || $height<1 || $width>4000 || $height>4000 || ($width*$height)>10000000) return false;
    $fi=@finfo_open(FILEINFO_MIME_TYPE);if(!$fi)return false;
    $mime=@finfo_file($fi,$f['tmp_name']);@finfo_close($fi);
    if($mime!==$info['mime'] || !isset($allowed[$mime])) return false;
    $folder=(string)$folder;
    if($folder==='' || !preg_match('/\A[a-zA-Z0-9_-]+(?:\/[a-zA-Z0-9_-]+)*\z/',$folder)) return false;
    $root=realpath(__DIR__.'/../files');if($root===false)return false;
    $base=$root.DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$folder);
    if(!is_dir($base) && !@mkdir($base,0755,true)) return false;
    $realBase=realpath($base);
    if($realBase===false || strpos($realBase,$root.DIRECTORY_SEPARATOR)!==0 || is_link($base)) return false;
    try{$suffix=bin2hex(random_bytes(12));}catch(Throwable $e){return false;}
    $name='cs_'.$suffix.'.'.$allowed[$mime];
    $dest=$realBase.DIRECTORY_SEPARATOR.$name;
    if(file_exists($dest) || !move_uploaded_file($f['tmp_name'],$dest)) return false;
    @chmod($dest,0644);
    return $name;
}
function csStoreDeleteUpload($folder,$name){
    $name=basename((string)$name);
    if($name==='' || !preg_match('/\A[a-zA-Z0-9_.-]{1,120}\z/',$name)) return false;
    $base=realpath(__DIR__.'/../files/'.$folder);
    if($base===false || !is_dir($base)) return false;
    $file=$base.DIRECTORY_SEPARATOR.$name;
    if(is_file($file) && !is_link($file)) return @unlink($file);
    return false;
}
function csStoreCsvRanks($value){
    $value=trim((string)$value);
    if($value==='') return '';
    $parts=preg_split('/[,;\s]+/',$value);$out=array();
    foreach($parts as $p){if($p==='*'){$out[]='*';continue;}if(!ctype_digit($p))return false;$n=(int)$p;if($n<1||$n>100)return false;$out[]=(string)$n;}
    return implode(',',array_unique($out));
}
function csStoreCsvUsers($value){
    $value=trim((string)$value);if($value==='')return '';$parts=preg_split('/[,;\s]+/',$value);$out=array();
    foreach($parts as $p){if(!ctype_digit($p))return false;$n=(int)$p;if($n<1)return false;$out[]=(string)$n;}
    return implode(',',array_unique($out));
}
$action=isset($_POST['action'])?(string)$_POST['action']:'';

if($action==='set_private_bg_opacity'){
    if(csStoreGetMeta('store_enabled','1')!=='1')csReply(false,'المتجر متوقف مؤقتاً.');
    $uid=(int)$data['user_id'];$opacity=max(0,min(100,(int)($_POST['opacity']??100)));$now=time();
    $own=$mysqli->prepare("SELECT c.* FROM cs_store_orders o JOIN cs_store_categories c ON c.category_id=o.category_id WHERE o.user_id=? AND o.category_id='private_bg' AND o.order_status=1 AND (o.expires_at=0 OR o.expires_at>?) AND c.is_enabled=1 LIMIT 1");
    if(!$own)csReply(false,'تعذر التحقق من ملكية الخلفية.');$own->bind_param('ii',$uid,$now);$own->execute();$oq=$own->get_result();$ownRow=$oq?$oq->fetch_assoc():null;$own->close();
    if(!$ownRow || !csStoreCanViewCategory($ownRow,$data) || !csStoreCanBuyCategory($ownRow,$data))csReply(false,'يجب امتلاك خدمة خلفية الخاص النشطة مع صلاحية استخدامها.');
    $st=$mysqli->prepare("SELECT effect_meta FROM cs_store_effects WHERE user_id=? AND effect_key='private_background' LIMIT 1");
    if(!$st)csReply(false,'تعذر قراءة إعداد الخلفية.');$st->bind_param('i',$uid);$st->execute();$q=$st->get_result();$row=$q?$q->fetch_assoc():null;$st->close();
    if(!$row)csReply(false,'ارفع خلفية أو فعّل منتج خلفية أولاً.');$meta=json_decode($row['effect_meta'],true);if(!is_array($meta))$meta=array();$meta['opacity']=$opacity;$json=json_encode($meta,JSON_UNESCAPED_SLASHES);
    $up=$mysqli->prepare("UPDATE cs_store_effects SET effect_meta=?,updated_at=? WHERE user_id=? AND effect_key='private_background'");if(!$up)csReply(false,'تعذر حفظ الشفافية.');$up->bind_param('sii',$json,$now,$uid);$ok=$up->execute();$up->close();
    csReply((bool)$ok,'تم حفظ شفافية خلفية الخاص.');
}

if($action==='admin_category_create'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $name=trim(strip_tags((string)($_POST['category_name']??'')));
    $desc=trim(strip_tags((string)($_POST['category_desc']??'')));
    $type=(string)($_POST['service_type']??'');$types=csStoreSupportedServiceTypes();
    $icon=(string)($_POST['category_icon']??'fa-magic');
    $icons=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-comments','fa-trophy','fa-picture-o','fa-shopping-bag','fa-headphones','fa-diamond','fa-user','fa-whatsapp','fa-user-circle');
    if($name===''||mb_strlen($name)>120||mb_strlen($desc)>255||!isset($types[$type])||!in_array($icon,$icons,true))csReply(false,'تحقق من اسم القسم ووصفه ونوع الخدمة والأيقونة.');
    $sortQ=$mysqli->query('SELECT COALESCE(MAX(sort_order),180)+10 AS n FROM cs_store_categories');$sortRow=$sortQ?$sortQ->fetch_assoc():array('n'=>190);$sort=(int)($sortRow['n']??190);
    $slug='custom_'.substr(hash('sha256',strtolower($name).'|'.microtime(true).'|'.random_bytes(8)),0,24);
    $st=$mysqli->prepare('INSERT INTO cs_store_categories(category_id,category_name,category_icon,category_desc,is_enabled,view_ranks,buy_ranks,sort_order,home_order,home_icon,home_style,home_layout,service_type,is_custom) VALUES(?,?,?,?,1,\'\',\'\',?,?,?,?,?,?,1)');
    if(!$st)csReply(false,'تعذر تجهيز إنشاء القسم.');
    $homeOrder=$sort;$homeIcon=$icon;$homeStyle='neutral';$homeLayout='classic';
    $st->bind_param('ssssiissss',$slug,$name,$icon,$desc,$sort,$homeOrder,$homeIcon,$homeStyle,$homeLayout,$type);
    $ok=$st->execute();$st->close();
    csStoreLog((int)$data['user_id'],0,$slug,0,'category_create',$name.' | '.$type);
    csReply((bool)$ok,$ok?'تم إنشاء القسم الجديد دون تعديل الأقسام الأصلية.':'تعذر إنشاء القسم.',array('category_id'=>$slug));
}
if($action==='admin_plan_save'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $planId=(int)($_POST['plan_id']??0);$cat=(string)($_POST['category_id']??'');$name=trim(strip_tags((string)($_POST['plan_name']??'')));
    $mode=(int)($_POST['subscription_mode']??1);$days=(int)($_POST['duration_days']??30);$price=(int)($_POST['price']??0);$currency=((int)($_POST['currency']??1)===2)?2:1;
    $idsRaw=trim((string)($_POST['allowed_product_ids']??''));$descMode=(string)($_POST['description_mode']??'auto');$desc=trim(strip_tags((string)($_POST['description_text']??'')));
    $badge=trim(strip_tags((string)($_POST['badge_text']??'')));$badgeVisible=!empty($_POST['badge_visible'])?1:0;$active=isset($_POST['is_active'])?1:0;$sort=(int)($_POST['sort_order']??0);
    $check=$mysqli->prepare('SELECT category_id FROM cs_store_categories WHERE category_id=? LIMIT 1');if(!$check)csReply(false,'القسم غير صحيح.');$check->bind_param('s',$cat);$check->execute();$cq=$check->get_result();$exists=$cq&&$cq->num_rows>0;$check->close();
    if(!$exists||$name===''||mb_strlen($name)>120||!in_array($mode,array(1,2,3,4),true)||$days<1||$days>3650||$price<0||!in_array($descMode,array('auto','product','manual'),true)||mb_strlen($desc)>500||mb_strlen($badge)>60)csReply(false,'بيانات الباقة غير صالحة.');
    $allowed=array();if($idsRaw!==''){foreach(preg_split('/[,;\s]+/',$idsRaw) as $v){if(!ctype_digit($v)||(int)$v<1)csReply(false,'معرفات المنتجات المشمولة غير صحيحة.');$allowed[]=(int)$v;}$allowed=array_values(array_unique($allowed));}
    if($mode===2){if(!$allowed)csReply(false,'النمط الثاني يحتاج تحديد منتج واحد على الأقل.');foreach($allowed as $pid){$v=$mysqli->prepare('SELECT product_id FROM cs_store_products WHERE product_id=? AND category_id=? LIMIT 1');if(!$v)csReply(false,'تعذر التحقق من المنتجات.');$v->bind_param('is',$pid,$cat);$v->execute();$vq=$v->get_result();$valid=$vq&&$vq->num_rows>0;$v->close();if(!$valid)csReply(false,'توجد منتجات غير تابعة لهذا القسم في المجموعة.');}}
    $allowedJson=json_encode($allowed,JSON_UNESCAPED_UNICODE);$now=time();
    if($planId>0){$st=$mysqli->prepare('UPDATE cs_store_subscription_plans SET plan_name=?,subscription_mode=?,duration_days=?,price=?,currency=?,allowed_product_ids=?,description_mode=?,description_text=?,badge_text=?,badge_visible=?,is_active=?,sort_order=?,updated_at=? WHERE plan_id=? AND category_id=?');if(!$st)csReply(false,'تعذر تجهيز تعديل الباقة.');$st->bind_param('siiiissssiiiiis',$name,$mode,$days,$price,$currency,$allowedJson,$descMode,$desc,$badge,$badgeVisible,$active,$sort,$now,$planId,$cat);}
    else{$st=$mysqli->prepare('INSERT INTO cs_store_subscription_plans(category_id,plan_name,subscription_mode,duration_days,price,currency,allowed_product_ids,description_mode,description_text,badge_text,badge_visible,is_active,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');if(!$st)csReply(false,'تعذر تجهيز إنشاء الباقة.');$st->bind_param('ssiiiissssiiiii',$cat,$name,$mode,$days,$price,$currency,$allowedJson,$descMode,$desc,$badge,$badgeVisible,$active,$sort,$now,$now);}
    $ok=$st->execute();$savedId=$planId>0?$planId:(int)$st->insert_id;$st->close();
    csStoreLog((int)$data['user_id'],0,$cat,0,'plan_save',$name.' | mode='.$mode.' | plan='.$savedId);
    csReply((bool)$ok,$ok?'تم حفظ الباقة.':'تعذر حفظ الباقة.');
}
if($action==='admin_plan_delete'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');$id=(int)($_POST['plan_id']??0);if($id<1)csReply(false,'الباقة غير صحيحة.');
    $active=$mysqli->prepare('SELECT COUNT(*) AS n FROM cs_store_subscriptions WHERE plan_id=? AND status=1 AND expires_at>?');$now=time();if(!$active)csReply(false,'تعذر فحص الاشتراكات.');$active->bind_param('ii',$id,$now);$active->execute();$q=$active->get_result();$n=(int)(($q?$q->fetch_assoc():array('n'=>1))['n']??1);$active->close();
    if($n>0){$st=$mysqli->prepare('UPDATE cs_store_subscription_plans SET is_active=0,updated_at=? WHERE plan_id=?');$st->bind_param('ii',$now,$id);$ok=$st->execute();$st->close();}
    else{$st=$mysqli->prepare('DELETE FROM cs_store_subscription_plans WHERE plan_id=?');$st->bind_param('i',$id);$ok=$st->execute();$st->close();}
    csReply((bool)$ok,$n>0?'أوقفت الباقة للحفاظ على سجلات الاشتراكات النشطة.':'تم حذف الباقة.');
}
if($action==='admin_locations_save'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');$pid=(int)($_POST['product_id']??0);$st=$mysqli->prepare('SELECT p.category_id,c.service_type FROM cs_store_products p JOIN cs_store_categories c ON c.category_id=p.category_id WHERE p.product_id=? LIMIT 1');if(!$st)csReply(false,'المنتج غير موجود.');$st->bind_param('i',$pid);$st->execute();$q=$st->get_result();$prod=$q?$q->fetch_assoc():null;$st->close();if(!$prod)csReply(false,'المنتج غير موجود.');
    $type=trim((string)$prod['service_type']);if($type==='')$type=(string)$prod['category_id'];$allowed=csStoreAvailableLocations($type);$selected=$_POST['locations']??array();if(!is_array($selected))$selected=array();$selected=array_values(array_filter($selected,function($loc)use($allowed){return is_string($loc)&&isset($allowed[$loc]);}));if(!$selected)csReply(false,'اختر مكان ظهور واحداً على الأقل؛ ألغِ اختيار الخدمة أو أوقفها بدلاً من حفظ قائمة فارغة.');
    $mysqli->begin_transaction();try{$del=$mysqli->prepare('DELETE FROM cs_store_product_locations WHERE product_id=?');if(!$del)throw new Exception('تعذر تحديث المواقع.');$del->bind_param('i',$pid);$del->execute();$del->close();$ins=$mysqli->prepare('INSERT INTO cs_store_product_locations(product_id,location_key,is_enabled,config_json) VALUES(?,?,1,NULL)');if(!$ins)throw new Exception('تعذر حفظ أماكن الظهور.');foreach($selected as $loc){$loc=(string)$loc;if(!isset($allowed[$loc]))continue;$ins->bind_param('is',$pid,$loc);if(!$ins->execute())throw new Exception('تعذر حفظ أحد أماكن الظهور.');}$ins->close();if(!$mysqli->commit())throw new Exception('تعذر اعتماد أماكن الظهور.');}catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
    csStoreLog((int)$data['user_id'],0,(string)$prod['category_id'],$pid,'locations_save',implode(',',array_map('strval',$selected)));
    csReply(true,'تم حفظ أماكن الظهور المدعومة لهذا المنتج.');
}
if($action==='buy_plan'){
    if(csStoreGetMeta('store_lifecycle','installed')!=='installed' || csStoreGetMeta('store_enabled','1')!=='1')csReply(false,'المتجر متوقف حالياً.');
    $planId=(int)($_POST['plan_id']??0);$productId=(int)($_POST['product_id']??0);$uid=(int)$data['user_id'];$now=time();
    $st=$mysqli->prepare('SELECT p.*,c.is_enabled,c.buy_ranks AS category_buy_ranks FROM cs_store_subscription_plans p JOIN cs_store_categories c ON c.category_id=p.category_id WHERE p.plan_id=? AND p.is_active=1 LIMIT 1');if(!$st)csReply(false,'تعذر قراءة الباقة.');$st->bind_param('i',$planId);$st->execute();$q=$st->get_result();$plan=$q?$q->fetch_assoc():null;$st->close();
    if(!$plan||(int)$plan['is_enabled']!==1)csReply(false,'الباقة غير متاحة.');if(!csStoreRankAllowed($plan['category_buy_ranks']??'',(int)($data['user_rank']??0)))csReply(false,'رتبتك لا تسمح بالاشتراك في هذا القسم.');
    $mode=(int)$plan['subscription_mode'];$allowed=json_decode((string)$plan['allowed_product_ids'],true);if(!is_array($allowed))$allowed=array();$allowed=array_values(array_unique(array_map('intval',$allowed)));
    $selectedProduct=null;if(in_array($mode,array(1,2,3,4),true)&&$productId>0){$p=$mysqli->prepare('SELECT p.*,c.view_ranks AS category_view_ranks,c.buy_ranks AS category_buy_ranks FROM cs_store_products p JOIN cs_store_categories c ON c.category_id=p.category_id WHERE p.product_id=? AND p.category_id=? AND p.is_active=1 AND c.is_enabled=1 LIMIT 1');if(!$p)csReply(false,'المنتج غير صالح.');$p->bind_param('is',$productId,$plan['category_id']);$p->execute();$pq=$p->get_result();$selectedProduct=$pq?$pq->fetch_assoc():null;$p->close();}
    if($mode===4 && (!$selectedProduct || !csStoreCanBuyProduct($selectedProduct,$data)))csReply(false,'اختر منتجاً صالحاً من القسم قبل الاشتراك.');
    if($selectedProduct && !csStoreCanBuyProduct($selectedProduct,$data))csReply(false,'رتبتك لا تسمح باستخدام المنتج المحدد ضمن الاشتراك.');
    if($mode===2 && count($allowed)===0)csReply(false,'مجموعة المنتجات في هذه الباقة غير محددة.');
    if($mode===2 && $productId>0 && !in_array($productId,$allowed,true))csReply(false,'هذا المنتج ليس ضمن المجموعة المشمولة بالاشتراك.');
    if($mode===1 || $mode===3){if($productId>0 && !$selectedProduct)csReply(false,'المنتج المحدد غير صالح.');}
    $price=(int)$plan['price'];$currency=(int)$plan['currency']===2?2:1;$days=(int)$plan['duration_days'];$expires=$now+($days*86400);
    if(!$mysqli->begin_transaction())csReply(false,'تعذر بدء الاشتراك.');
    try{
      if(!csStoreClaimPurchaseRequest($uid,(string)($_POST['request_id']??''),'buy_plan'))throw new Exception('تم استلام طلب الشراء هذا مسبقاً؛ لم يتم خصم الرصيد مرة أخرى.');
      $field=$currency===2?'user_ruby':'user_gold';$spent=$currency===2?'user_sruby':'user_sgold';
      if($price>0){if(function_exists('useWallet')&&!useWallet())throw new Exception('المحفظة غير مفعلة حالياً.');$debit=$mysqli->prepare("UPDATE boom_users SET {$field}={$field}-?,{$spent}={$spent}+? WHERE user_id=? AND {$field}>=?");if(!$debit)throw new Exception('تعذر تجهيز الخصم.');$debit->bind_param('iiii',$price,$price,$uid,$price);$debit->execute();$affected=$debit->affected_rows;$debit->close();if($affected!==1)throw new Exception('رصيدك غير كافٍ.');}
      $old=$mysqli->prepare('SELECT subscription_id FROM cs_store_subscriptions WHERE user_id=? AND category_id=? AND status=1 FOR UPDATE');if($old){$old->bind_param('is',$uid,$plan['category_id']);$old->execute();$oq=$old->get_result();$oldIds=array();if($oq)while($or=$oq->fetch_assoc())$oldIds[]=(int)$or['subscription_id'];$old->close();foreach($oldIds as $oldId){csStoreRestoreSubscriptionBackup($uid,$oldId);$u=$mysqli->prepare('UPDATE cs_store_subscriptions SET status=0 WHERE subscription_id=?');if($u){$u->bind_param('i',$oldId);$u->execute();$u->close();}$u=$mysqli->prepare('UPDATE cs_store_entitlements SET is_active=0 WHERE subscription_id=?');if($u){$u->bind_param('i',$oldId);$u->execute();$u->close();}}}
      $desc='';
      if((string)$plan['description_mode']==='product' && $selectedProduct)$desc=(string)$selectedProduct['product_desc'];
      elseif((string)$plan['description_mode']==='manual')$desc=(string)$plan['description_text'];
      else{$desc=($mode===1?'اشتراك يتيح اختيار أي منتج متاح في القسم وتغييره طوال المدة.':($mode===2?'اشتراك يتيح المنتجات المحددة في مجموعة هذه الباقة فقط.':($mode===3?'اشتراك مخصص للخدمة أو القسم المحدد في هذه الباقة.':'اشتراك يمنحك المنتج الذي اخترته وحده طوال المدة.')));}
      if($desc==='')$desc=(string)$plan['plan_name'];$ins=$mysqli->prepare('INSERT INTO cs_store_subscriptions(user_id,category_id,plan_id,subscription_mode,product_id,allowed_product_ids,price_paid,currency,starts_at,expires_at,status,description) VALUES(?,?,?,?,?,?,?,?,?,?,1,?)');if(!$ins)throw new Exception('تعذر حفظ الاشتراك.');$uidCat=(string)$plan['category_id'];$allowedJson=(string)$plan['allowed_product_ids'];$ins->bind_param('isiiisiiiis',$uid,$uidCat,$planId,$mode,$productId,$allowedJson,$price,$currency,$now,$expires,$desc);
      if(!$ins->execute())throw new Exception('تعذر حفظ الاشتراك.');$subscriptionId=(int)$ins->insert_id;$ins->close();
      if($selectedProduct){
        if(!csStoreSaveSubscriptionBackup($uid,$subscriptionId,$selectedProduct))throw new Exception('تعذر حفظ الخدمة السابقة لاستعادتها عند انتهاء الاشتراك.');
        if(!csStoreApplyProduct($selectedProduct,'','','',''))throw new Exception('تعذر تفعيل المنتج المختار ضمن الاشتراك.');
        $key=csStoreEffectKey((string)$selectedProduct['category_id'],$selectedProduct);
        if($key==='room_appearance'){$room=(int)$data['user_roomid'];$up=$mysqli->prepare("UPDATE cs_store_room_effects SET expires_at=? WHERE room_id=? AND effect_key='room_appearance'");if($up){$up->bind_param('ii',$expires,$room);$up->execute();$up->close();}}
        else{$up=$mysqli->prepare('UPDATE cs_store_effects SET expires_at=? WHERE user_id=? AND effect_key=?');if($up){$up->bind_param('iis',$expires,$uid,$key);$up->execute();$up->close();}}
        $ent=$mysqli->prepare('INSERT INTO cs_store_entitlements(user_id,product_id,category_id,subscription_id,expires_at,is_active) VALUES(?,?,?,?,?,1)');if(!$ent)throw new Exception('تعذر حفظ استحقاق المنتج.');$ent->bind_param('iisii',$uid,$productId,$uidCat,$subscriptionId,$expires);if(!$ent->execute())throw new Exception('تعذر حفظ استحقاق المنتج.');$ent->close();
      }
      if(!$mysqli->commit())throw new Exception('تعذر اعتماد الاشتراك؛ لم يتم تأكيد الخصم أو التفعيل.');if(function_exists('redisUpdateUser'))redisUpdateUser($uid);csStoreLog($uid,$uid,$uidCat,$productId,'subscription_purchase','plan='.$planId.'; mode='.$mode);csReply(true,'تم تفعيل الاشتراك بنجاح.',array('reload'=>1));
    }catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
}

if($action==='buy'){
    if(csStoreGetMeta('store_lifecycle','installed')!=='installed' || csStoreGetMeta('store_enabled','1')!=='1')csReply(false,'المتجر متوقف حالياً.');
    $pid=(int)($_POST['product_id']??0);$uid=(int)$data['user_id'];
    $st=$mysqli->prepare("SELECT p.*,c.is_enabled,c.view_ranks AS category_view_ranks,c.buy_ranks AS category_buy_ranks FROM cs_store_products p JOIN cs_store_categories c ON c.category_id=p.category_id WHERE p.product_id=? AND p.is_active=1 LIMIT 1");
    if(!$st)csReply(false,'تعذر التحقق من المنتج.');$st->bind_param('i',$pid);$st->execute();$q=$st->get_result();$p=$q?$q->fetch_assoc():null;$st->close();
    if(!$p)csReply(false,'المنتج غير متاح حالياً.');
    if(!(int)$p['is_enabled'])csReply(false,'هذا القسم متوقف حالياً.');
    if(!csStoreCanViewProduct($p,$data))csReply(false,'لا تملك صلاحية مشاهدة هذا المنتج.');
    
    $value=trim((string)($_POST['selected_value']??''));$custom=trim((string)($_POST['custom_text']??''));
    $font=trim((string)($_POST['custom_font']??''));$weight=trim((string)($_POST['custom_weight']??''));
    if(!$mysqli->begin_transaction()) csReply(false,'تعذر بدء عملية الشراء بأمان.');
    try{
        if(!csStoreClaimPurchaseRequest($uid,(string)($_POST['request_id']??''),'buy'))throw new Exception('تم استلام طلب الشراء هذا مسبقاً؛ لم يتم خصم الرصيد مرة أخرى.');
        $now=time();
        $ord=$mysqli->prepare("SELECT * FROM cs_store_orders WHERE user_id=? AND product_id=? FOR UPDATE");
        if(!$ord)throw new Exception('تعذر قراءة سجل الملكية.');$ord->bind_param('ii',$uid,$pid);$ord->execute();$or=$ord->get_result();$order=$or?$or->fetch_assoc():null;$ord->close();
        $active=$order && (int)$order['order_status']===1 && ((int)$order['expires_at']===0 || (int)$order['expires_at']>$now);
        if(!$active && !csStoreCanBuyProduct($p,$data))throw new Exception('رتبتك لا تسمح بشراء هذا المنتج.');
        $subscriptionUntil=(!$active && function_exists('csStoreSubscriptionExpiry'))?csStoreSubscriptionExpiry($uid,$pid,(string)$p['category_id']):0;
        $subscriptionRow=$subscriptionUntil>0?csStoreSubscriptionActive($uid,(string)$p['category_id']):null;
        $subscriptionAllowed=$subscriptionUntil>$now && $subscriptionRow;
        $free=csStoreProductIsFree($p,$data);$price=($free||$subscriptionAllowed)?0:(int)$p['price'];$currency=((int)$p['currency']===2)?2:1;$paid=0;
        if(!$active && !$subscriptionAllowed && $price>0){
            if(function_exists('useWallet') && !useWallet()) throw new Exception('المحفظة غير مفعلة حالياً.');
            $field=$currency===2?'user_ruby':'user_gold';$spent=$currency===2?'user_sruby':'user_sgold';
            $debit=$mysqli->prepare("UPDATE boom_users SET {$field}={$field}-?, {$spent}={$spent}+? WHERE user_id=? AND {$field}>=?");
            if(!$debit)throw new Exception('تعذر تجهيز الخصم.');$debit->bind_param('iiii',$price,$price,$uid,$price);$debit->execute();$affected=$debit->affected_rows;$debit->close();
            if($affected!==1)throw new Exception('رصيدك غير كافٍ.');$paid=$price;
        }
        $expires=0;
        if($active){$expires=(int)$order['expires_at'];}
        elseif((int)$p['duration_days']>0){$base=($order && (int)$order['expires_at']>$now)?(int)$order['expires_at']:$now;$expires=$base+((int)$p['duration_days']*86400);}
        $cat=(string)$p['category_id'];
        if(!$subscriptionAllowed){
          $save=$mysqli->prepare("INSERT INTO cs_store_orders(product_id,user_id,category_id,price_paid,currency,order_status,bought_at,expires_at) VALUES(?,?,?,?,?,1,?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id),price_paid=IF(VALUES(price_paid)>0,VALUES(price_paid),price_paid),currency=VALUES(currency),bought_at=IF(order_status=0,VALUES(bought_at),bought_at),order_status=1,expires_at=VALUES(expires_at)");
          if(!$save)throw new Exception('تعذر حفظ الملكية.');$save->bind_param('iisiiii',$pid,$uid,$cat,$paid,$currency,$now,$expires);$save->execute();$save->close();
        }else{
          $subscriptionId=(int)$subscriptionRow['subscription_id'];
          if(!csStoreSaveSubscriptionBackup($uid,$subscriptionId,$p))throw new Exception('تعذر حفظ التأثير السابق لاستعادته عند انتهاء الاشتراك.');
        }
        if(!csStoreApplyProduct($p,$value,$custom,$font,$weight))throw new Exception('تعذر تطبيق هذه الخدمة. تحقق من قيمة المنتج أو ملفاته.');
        if($subscriptionAllowed){
          $key=csStoreEffectKey((string)$p['category_id'],$p);
          if($key==='room_appearance'){$room=(int)$data['user_roomid'];$ex=$mysqli->prepare("UPDATE cs_store_room_effects SET expires_at=? WHERE room_id=? AND effect_key='room_appearance'");if($ex){$ex->bind_param('ii',$subscriptionUntil,$room);$ex->execute();$ex->close();}}
          else{$ex=$mysqli->prepare('UPDATE cs_store_effects SET expires_at=? WHERE user_id=? AND effect_key=?');if($ex){$ex->bind_param('iis',$subscriptionUntil,$uid,$key);$ex->execute();$ex->close();}}
          $ent=$mysqli->prepare('INSERT INTO cs_store_entitlements(user_id,product_id,category_id,subscription_id,expires_at,is_active) VALUES(?,?,?,?,?,1) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at),is_active=1');if(!$ent)throw new Exception('تعذر حفظ استحقاق الاشتراك.');$sid=(int)$subscriptionRow['subscription_id'];$ent->bind_param('iisii',$uid,$pid,$cat,$sid,$subscriptionUntil);$ent->execute();$ent->close();
        }
        if(!$mysqli->commit()) throw new Exception('تعذر اعتماد عملية الشراء؛ لم يتم تأكيدها.');
        if(function_exists('redisUpdateUser'))redisUpdateUser($uid);
        if($active)csReply(true,'تم تطبيق المنتج الذي تملكه دون خصم جديد.',array('owned'=>1,'reload'=>0));
        csReply(true,$subscriptionAllowed?'تم تفعيل المنتج ضمن اشتراكك دون خصم إضافي.':($price===0?'تم تفعيل المنتج مجاناً.':'تم الشراء والتفعيل بنجاح.'),array('owned'=>1,'reload'=>1));
    }catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
}

if($action==='member_cancel' || $action==='member_renew'){
    $pid=(int)($_POST['product_id']??0);$uid=(int)$data['user_id'];$now=time();
    if(!$mysqli->begin_transaction()) csReply(false,'تعذر بدء تحديث الاشتراك بأمان.');
    try{
        $st=$mysqli->prepare("SELECT o.*,p.product_name,p.duration_days,p.is_active,p.category_id,p.price,p.currency,p.is_free,p.min_rank,p.view_ranks,p.buy_ranks,p.free_ranks,p.free_users,p.effect_value,p.effect_slot,c.is_enabled,c.view_ranks AS category_view_ranks,c.buy_ranks AS category_buy_ranks FROM cs_store_orders o JOIN cs_store_products p ON p.product_id=o.product_id JOIN cs_store_categories c ON c.category_id=p.category_id WHERE o.user_id=? AND o.product_id=? FOR UPDATE");
        if(!$st)throw new Exception('تعذر قراءة عملية الشراء.');$st->bind_param('ii',$uid,$pid);$st->execute();$q=$st->get_result();$row=$q?$q->fetch_assoc():null;$st->close();
        if(!$row || (int)$row['order_status']!==1)throw new Exception('الخدمة غير موجودة ضمن مشترياتك النشطة.');
        $key=csStoreEffectKey($row['category_id'],$row);
        if($action==='member_cancel'){
            $up=$mysqli->prepare("UPDATE cs_store_orders SET order_status=0,expires_at=? WHERE user_id=? AND product_id=? AND order_status=1");
            if(!$up)throw new Exception('تعذر إلغاء الخدمة.');$up->bind_param('iii',$now,$uid,$pid);$up->execute();$changed=$up->affected_rows;$up->close();if($changed!==1)throw new Exception('تعذر إلغاء الخدمة.');
            if($key==='room_appearance'){
                $rooms=array();$find=$mysqli->prepare("SELECT room_id FROM cs_store_room_effects WHERE owner_id=? AND effect_key='room_appearance' AND (product_id=? OR (product_id=0 AND category_id=?))");
                if($find){$catForRoom=(string)$row['category_id'];$find->bind_param('iis',$uid,$pid,$catForRoom);$find->execute();$fq=$find->get_result();if($fq){while($fr=$fq->fetch_assoc())$rooms[]=(int)$fr['room_id'];}$find->close();}
                $del=$mysqli->prepare("DELETE FROM cs_store_room_effects WHERE owner_id=? AND effect_key='room_appearance' AND (product_id=? OR (product_id=0 AND category_id=?))");
                if($del){$catForRoom=(string)$row['category_id'];$del->bind_param('iis',$uid,$pid,$catForRoom);$del->execute();$del->close();}
                foreach(array_unique($rooms) as $roomToRefresh)$mysqli->query("UPDATE boom_users SET user_action=user_action+1 WHERE user_roomid='".(int)$roomToRefresh."'");
            }elseif($key==='photo_frame'){
                $frameValue=(string)$row['effect_value'];$clear=$mysqli->prepare("UPDATE boom_users SET photo_frame='' WHERE user_id=? AND photo_frame=?");if($clear){$clear->bind_param('is',$uid,$frameValue);$clear->execute();$clear->close();}
                $del=$mysqli->prepare("DELETE FROM cs_store_effects WHERE user_id=? AND effect_key='photo_frame' AND product_id=?");if($del){$del->bind_param('ii',$uid,$pid);$del->execute();$del->close();}
            }elseif($key!==''){
                $del=$mysqli->prepare("DELETE FROM cs_store_effects WHERE user_id=? AND effect_key=? AND (product_id=? OR (product_id=0 AND category_id=?))");
                if($del){$categoryForEffect=(string)$row['category_id'];$del->bind_param('isis',$uid,$key,$pid,$categoryForEffect);$del->execute();$del->close();}
            }
            if(!$mysqli->commit()) throw new Exception('تعذر اعتماد إلغاء الخدمة.');
            if(function_exists('redisUpdateUser'))redisUpdateUser($uid);
            csReply(true,'تم إلغاء الخدمة وإيقاف تأثيرها. لا يتم رد قيمة الشراء السابقة.');
        }
        if(!(int)$row['is_active'] || !(int)$row['is_enabled'])throw new Exception('القسم أو الخدمة متوقفان ولا يمكن التجديد الآن.');
        if((int)$row['duration_days']<1)throw new Exception('هذه الخدمة دائمة ولا تحتاج إلى تجديد.');
        if(!csStoreCanViewProduct($row,$data) || !csStoreCanBuyProduct($row,$data))throw new Exception('رتبتك الحالية لا تسمح بتجديد هذه الخدمة.');
        $free=csStoreProductIsFree($row,$data);$price=$free?0:(int)$row['price'];$currency=((int)$row['currency']===2)?2:1;
        if($price>0){
            if(function_exists('useWallet') && !useWallet())throw new Exception('المحفظة غير مفعلة حالياً.');
            $field=$currency===2?'user_ruby':'user_gold';$spent=$currency===2?'user_sruby':'user_sgold';
            $debit=$mysqli->prepare("UPDATE boom_users SET {$field}={$field}-?,{$spent}={$spent}+? WHERE user_id=? AND {$field}>=?");
            if(!$debit)throw new Exception('تعذر تجهيز خصم التجديد.');$debit->bind_param('iiii',$price,$price,$uid,$price);$debit->execute();$affected=$debit->affected_rows;$debit->close();if($affected!==1)throw new Exception('رصيدك غير كافٍ للتجديد.');
        }
        $base=max($now,(int)$row['expires_at']);$expires=$base+((int)$row['duration_days']*86400);
        $up=$mysqli->prepare("UPDATE cs_store_orders SET order_status=1,price_paid=IF(? > 0,? ,price_paid),currency=?,bought_at=?,expires_at=? WHERE user_id=? AND product_id=?");
        if(!$up)throw new Exception('تعذر حفظ مدة التجديد.');$up->bind_param('iiiiiii',$price,$price,$currency,$now,$expires,$uid,$pid);$up->execute();$ok=$up->affected_rows>=0;$up->close();if(!$ok)throw new Exception('تعذر حفظ التجديد.');
        if(!csStoreApplyProduct($row,'','','',''))throw new Exception('تم التحقق من الرصيد لكن تعذر إعادة تطبيق الخدمة؛ ألغيت العملية.');
        if(!$mysqli->commit()) throw new Exception('تعذر اعتماد التجديد.');
        if(function_exists('redisUpdateUser'))redisUpdateUser($uid);
        csReply(true,$price>0?'تم خصم قيمة التجديد وتمديد الخدمة وتطبيقها.':'تم تمديد الخدمة المجانية وتطبيقها.',array('reload'=>1,'expires_at'=>$expires));
    }catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
}

if($action==='member_upload'){
    $cat=(string)($_POST['category_id']??'');
    if($cat!=='private_bg')csReply(false,'الرفع متاح للخلفية الشخصية فقط؛ رفع الإطارات والألوان والتوهج مخصص للإدارة.');
    if(csStoreGetMeta('store_enabled','1')!=='1')csReply(false,'المتجر متوقف مؤقتاً.');
    $uid=(int)$data['user_id'];
    $st=$mysqli->prepare("SELECT o.expires_at,c.* FROM cs_store_orders o JOIN cs_store_categories c ON c.category_id=o.category_id WHERE o.user_id=? AND o.category_id='private_bg' AND o.order_status=1 AND (o.expires_at=0 OR o.expires_at>?) AND c.is_enabled=1 ORDER BY (o.expires_at=0) DESC,o.expires_at DESC LIMIT 1");
    if(!$st)csReply(false,'تعذر التحقق من ملكية خدمة الخلفية.');
    $now=time();$st->bind_param('ii',$uid,$now);$st->execute();$q=$st->get_result();$ownRow=$q?$q->fetch_assoc():null;$st->close();
    if(!$ownRow || !csStoreCanViewCategory($ownRow,$data) || !csStoreCanBuyCategory($ownRow,$data))csReply(false,'يجب امتلاك خدمة الخلفية الشخصية النشطة مع صلاحية استخدامها.');
    $name=csStoreUploadImage('file','user_uploads',4194304,array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'));
    if(!$name)csReply(false,'الخلفية غير صالحة. استخدم PNG أو JPG أو WEBP أو GIF حتى 4 ميغابايت وبأبعاد لا تتجاوز الحدود الآمنة.');
    $value='addons/chat_store/files/user_uploads/'.$name;
    $metaJson=json_encode(array('image'=>$value,'custom_upload'=>1),JSON_UNESCAPED_SLASHES);
    $expiry=(int)$ownRow['expires_at'];$now=time();$key='private_background';
    $save=$mysqli->prepare("INSERT INTO cs_store_effects(user_id,effect_key,product_id,expires_at,category_id,effect_value,effect_meta,updated_at) VALUES(?,?,0,?,?,?,?,?) ON DUPLICATE KEY UPDATE product_id=0,expires_at=VALUES(expires_at),category_id=VALUES(category_id),effect_value=VALUES(effect_value),effect_meta=VALUES(effect_meta),updated_at=VALUES(updated_at)");
    if(!$save){csStoreDeleteUpload('user_uploads',$name);csReply(false,'تعذر حفظ الخلفية الشخصية.');}
    $save->bind_param('isisssi',$uid,$key,$expiry,$cat,$value,$metaJson,$now);$ok=$save->execute();$save->close();
    if(!$ok){csStoreDeleteUpload('user_uploads',$name);csReply(false,'تعذر حفظ الخلفية؛ تم تنظيف الملف المرفوع.');}
    if(function_exists('redisUpdateUser'))redisUpdateUser($uid);
    csReply(true,'تم رفع الخلفية الشخصية وتفعيلها لحسابك فقط.',array('reload'=>1));
}

if($action==='clear_effect'){
    $pid=(int)($_POST['product_id']??0);$uid=(int)$data['user_id'];
    $st=$mysqli->prepare("SELECT p.* FROM cs_store_products p JOIN cs_store_orders o ON o.product_id=p.product_id WHERE p.product_id=? AND o.user_id=? AND o.order_status=1 LIMIT 1");
    if(!$st)csReply(false,'تعذر التحقق من الملكية.');$st->bind_param('ii',$pid,$uid);$st->execute();$q=$st->get_result();$p=$q?$q->fetch_assoc():null;$st->close();if(!$p)csReply(false,'هذا المنتج غير مملوك لك.');
    $key=csStoreEffectKey($p['category_id'],$p);$ok=false;
    if($key==='room_appearance'){$room=(int)$data['user_roomid'];$st=$mysqli->prepare("DELETE FROM cs_store_room_effects WHERE room_id=? AND effect_key='room_appearance' AND product_id=?");$st->bind_param('ii',$room,$pid);$ok=$st->execute();$st->close();$mysqli->query("UPDATE boom_users SET user_action=user_action+1 WHERE user_roomid='$room'");}
    elseif($key!==''){$st=$mysqli->prepare("DELETE FROM cs_store_effects WHERE user_id=? AND effect_key=? AND product_id=?");$st->bind_param('isi',$uid,$key,$pid);$ok=$st->execute();$st->close();}
    csReply((bool)$ok,'تم إيقاف التأثير. بقي المنتج في مشترياتك.',array('reload'=>1));
}

if($action==='admin_save_product'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $pid=(int)($_POST['product_id']??0);$cat=(string)($_POST['category_id']??'');
    $nativeCategoryIds=array('name_colors','userlist_glow','fancy_name','nick_styles','text_colors','chat_colors','ANO_chat_colors','mood_color','AA_room_style','ex_room_style','private_bg','private_box_color','vip_frames','standard_frames');
    $catCheck=$mysqli->prepare("SELECT category_id,service_type,is_custom FROM cs_store_categories WHERE category_id=? LIMIT 1");if(!$catCheck)csReply(false,'القسم غير صحيح.');$catCheck->bind_param('s',$cat);$catCheck->execute();$cq=$catCheck->get_result();$catRow=$cq?$cq->fetch_assoc():null;$validCat=(bool)$catRow;$catCheck->close();if(!$validCat)csReply(false,'القسم غير صحيح.');$serviceType=trim((string)($catRow['service_type']??''));if($serviceType==='')$serviceType=$cat;if(!in_array($cat,$nativeCategoryIds,true)&&((int)$catRow['is_custom']!==1||!isset(csStoreSupportedServiceTypes()[$serviceType])))csReply(false,'هذا القسم لا يدعم إضافة منتجات من النموذج العام.');$cat=$cat;
    $name=trim((string)($_POST['product_name']??''));$desc=trim((string)($_POST['product_desc']??''));$value=trim((string)($_POST['effect_value']??''));$slot=trim((string)($_POST['effect_slot']??''));
    $price=max(0,(int)($_POST['price']??0));$currency=((int)($_POST['currency']??1)===2)?2:1;$free=!empty($_POST['is_free'])?1:0;$active=isset($_POST['is_active'])?1:0;$rank=max(1,(int)($_POST['min_rank']??1));$days=max(0,min(3650,(int)($_POST['duration_days']??0)));$order=(int)($_POST['sort_order']??0);
    $viewRanks=csStoreCsvRanks($_POST['view_ranks']??'');$buyRanks=csStoreCsvRanks($_POST['buy_ranks']??'');$freeRanks=csStoreCsvRanks($_POST['free_ranks']??'');$freeUsers=csStoreCsvUsers($_POST['free_users']??'');
    if($viewRanks===false||$buyRanks===false||$freeRanks===false||$freeUsers===false)csReply(false,'قوائم الرتب أو الأعضاء تحتوي قيماً غير صحيحة. استخدم أرقاماً مفصولة بفواصل.');
    if($name===''||mb_strlen($name)>140||mb_strlen($desc)>500)csReply(false,'تحقق من اسم المنتج والوصف.');
    if(!$free && $price<1)csReply(false,'حدد سعراً أكبر من صفر أو فعّل خيار مجاني للجميع.');
    $validationType=$serviceType;
    if(in_array($validationType,array('userlist_glow','chat_colors','mood_color','private_box_color','fancy_name','ANO_chat_colors'),true) && $value!=='' && csStoreValidCssValue($value)===false)csReply(false,'قيمة اللون أو التدرج غير صالحة.');
    if($validationType==='name_colors' && $value!=='' && csStoreValidCssValue($value)===false && !csStoreAssetClassExists('name_colors',$value))csReply(false,'قيمة لون الاسم غير صالحة.');
    if($validationType==='text_colors' && $value!=='' && csStoreValidCssValue($value)===false && !csStoreAssetClassExists('text_colors',$value))csReply(false,'قيمة لون النص غير صالحة أو غير موجودة في ملفات المتجر.');
    if($validationType==='nick_styles' && $value!=='' && csStoreValidCssValue($value)===false && !csStoreAssetClassExists('nick_styles',$value))csReply(false,'نمط الاسم غير صالح أو غير موجود في ملفات المتجر.');
    if(in_array($validationType,array('AA_room_style','ex_room_style'),true) && !preg_match('/^[ab]_custom(?:[1-9]|1[0-5])$/',$value))csReply(false,'قالب الغرفة غير صالح.');
    if(in_array($validationType,array('vip_frames','standard_frames'),true)){ $parts=csStoreFrameParts($value);if(!$parts||$parts['pool']!==($validationType==='vip_frames'?'vip':'standard'))csReply(false,'اختر إطاراً صالحاً من مجموعة القسم المحدد.'); }
    if($validationType==='private_box_color' && !preg_match('/^(top_bg|input_bg|incoming_bg|incoming_text|outgoing_bg|outgoing_text|composer_bg|composer_text|actions|dates|content_bg|top_text)$/',$slot))csReply(false,'حدد منطقة لون صحيحة في صندوق الخاص.');
    if($validationType!=='private_box_color')$slot='';
    $image='';if(!empty($_FILES['product_image']['name'])){$up=csStoreUploadImage('product_image','products');if(!$up)csReply(false,'صورة المنتج غير صالحة أو أكبر من 4 ميغابايت.');$image=$up;}
    if($pid>0){
        $old=$mysqli->prepare("SELECT product_image FROM cs_store_products WHERE product_id=? LIMIT 1");if(!$old){if($image!=='')csStoreDeleteUpload('products',$image);csReply(false,'تعذر قراءة المنتج.');}$old->bind_param('i',$pid);$old->execute();$oldq=$old->get_result();$oldrow=$oldq?$oldq->fetch_assoc():null;$old->close();if(!$oldrow){if($image!=='')csStoreDeleteUpload('products',$image);csReply(false,'المنتج غير موجود.');}if($image==='')$image=$oldrow['product_image'];
        $st=$mysqli->prepare("UPDATE cs_store_products SET category_id=?,product_name=?,product_desc=?,effect_value=?,effect_slot=?,product_image=?,price=?,currency=?,is_free=?,is_active=?,min_rank=?,view_ranks=?,buy_ranks=?,free_ranks=?,free_users=?,duration_days=?,sort_order=?,updated_at=? WHERE product_id=?");
        if(!$st){if(!empty($_FILES['product_image']['name']))csStoreDeleteUpload('products',$image);csReply(false,'تعذر تجهيز الحفظ.');}$now=time();$st->bind_param('ssssssiiiiissssiiii',$cat,$name,$desc,$value,$slot,$image,$price,$currency,$free,$active,$rank,$viewRanks,$buyRanks,$freeRanks,$freeUsers,$days,$order,$now,$pid);$ok=$st->execute();$st->close();if(!$ok && !empty($_FILES['product_image']['name']))csStoreDeleteUpload('products',$image);
    }else{
        $st=$mysqli->prepare("INSERT INTO cs_store_products(seed_code,category_id,product_name,product_desc,effect_value,effect_slot,product_image,price,currency,is_free,is_active,min_rank,view_ranks,buy_ranks,free_ranks,free_users,duration_days,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        if(!$st){if($image!=='')csStoreDeleteUpload('products',$image);csReply(false,'تعذر تجهيز المنتج.');}$now=time();$seedCode='manual_'.bin2hex(random_bytes(12));$st->bind_param('sssssssiiiiissssiiii',$seedCode,$cat,$name,$desc,$value,$slot,$image,$price,$currency,$free,$active,$rank,$viewRanks,$buyRanks,$freeRanks,$freeUsers,$days,$order,$now,$now);$ok=$st->execute();$st->close();if(!$ok && $image!=='')csStoreDeleteUpload('products',$image);
    }
    csReply((bool)$ok,$ok?'تم حفظ المنتج داخل المتجر.':'تعذر حفظ المنتج؛ لم يتم الاحتفاظ بملف صور غير مرتبط.');
}
if($action==='admin_store_reactivate'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $ok=csStoreSetMeta('store_lifecycle','installed') && csStoreSetMeta('store_enabled','1');
    csStoreLog((int)$data['user_id'],0,'',0,'store_reactivate','reactivated_without_restoring_previous_entitlements');
    csReply((bool)$ok,$ok?'تم تفعيل المتجر. لم تتم استعادة أي اشتراكات أو خدمات سابقة تلقائياً.':'تعذر تفعيل المتجر.');
}
if($action==='admin_name_banner_save'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $pid=(int)($_POST['product_id']??0);$name=trim(strip_tags((string)($_POST['product_name']??'')));
    $desc=trim(strip_tags((string)($_POST['product_desc']??'')));$price=max(0,(int)($_POST['price']??0));
    $currency=((int)($_POST['currency']??1)===2)?2:1;$days=max(1,min(3650,(int)($_POST['duration_days']??30)));
    $height=max(16,min(80,(int)($_POST['height_px']??30)));$maxWidth=max(80,min(400,(int)($_POST['max_width_px']??240)));
    $offset=max(-30,min(30,(int)($_POST['name_offset_y']??0)));$enabled=isset($_POST['is_active'])?1:0;
    if($name===''||mb_strlen($name)>140||mb_strlen($desc)>500||$price<0)csReply(false,'تحقق من اسم اللافتة ووصفها وسعرها.');
    $cat='name_banners';$check=$mysqli->prepare('SELECT category_id FROM cs_store_categories WHERE category_id=? AND service_type=\'name_banner\' LIMIT 1');
    if(!$check)csReply(false,'قسم اللافتات غير جاهز.');$check->bind_param('s',$cat);$check->execute();$cq=$check->get_result();$valid=$cq&&$cq->num_rows>0;$check->close();if(!$valid)csReply(false,'افتح إدارة اللافتات لتجهيز قسمها أولاً.');
    $image='';if(!empty($_FILES['product_image']['name'])){$image=csStoreUploadImage('product_image','products');if(!$image)csReply(false,'ملف اللافتة غير صالح أو يتجاوز حدود الرفع.');}
    $oldImage='';
    if($pid>0){$old=$mysqli->prepare('SELECT product_image FROM cs_store_products WHERE product_id=? AND category_id=? LIMIT 1');if(!$old)csReply(false,'تعذر قراءة اللافتة.');$old->bind_param('is',$pid,$cat);$old->execute();$oq=$old->get_result();$orow=$oq?$oq->fetch_assoc():null;$old->close();if(!$orow){if($image!=='')csStoreDeleteUpload('products',$image);csReply(false,'اللافتة غير موجودة.');}$oldImage=(string)$orow['product_image'];if($image==='')$image=$oldImage;}
    elseif($image==='')csReply(false,'ارفع صورة اللافتة أولاً.');
    $now=time();$free=$price===0?1:0;$effectValue='banner';$slot='';$rank=1;$empty='';$freeRanks='';$freeUsers='';$sort=0;
    if($pid>0){$st=$mysqli->prepare('UPDATE cs_store_products SET product_name=?,product_desc=?,effect_value=?,product_image=?,price=?,currency=?,is_free=?,is_active=?,min_rank=?,view_ranks=?,buy_ranks=?,free_ranks=?,free_users=?,duration_days=?,sort_order=?,updated_at=? WHERE product_id=? AND category_id=?');if(!$st)csReply(false,'تعذر تجهيز تعديل اللافتة.');$st->bind_param('ssssiiiiissssiiiis',$name,$desc,$effectValue,$image,$price,$currency,$free,$enabled,$rank,$empty,$empty,$freeRanks,$freeUsers,$days,$sort,$now,$pid,$cat);$ok=$st->execute();$st->close();}
    else{$seed='name_banner_'.bin2hex(random_bytes(10));$st=$mysqli->prepare('INSERT INTO cs_store_products(seed_code,category_id,product_name,product_desc,effect_value,effect_slot,product_image,price,currency,is_free,is_active,min_rank,view_ranks,buy_ranks,free_ranks,free_users,duration_days,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');if(!$st){csStoreDeleteUpload('products',$image);csReply(false,'تعذر إنشاء اللافتة.');}$st->bind_param('sssssssiiiiissssiiii',$seed,$cat,$name,$desc,$effectValue,$slot,$image,$price,$currency,$free,$enabled,$rank,$empty,$empty,$freeRanks,$freeUsers,$days,$sort,$now,$now);$ok=$st->execute();$pid=(int)$st->insert_id;$st->close();}
    if(!$ok){if($image!==''&&$image!==$oldImage)csStoreDeleteUpload('products',$image);csReply(false,'تعذر حفظ اللافتة.');}
    $banner=$mysqli->prepare('INSERT INTO cs_store_name_banners(product_id,banner_name,image_file,height_px,max_width_px,name_offset_y,is_enabled,created_at) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE banner_name=VALUES(banner_name),image_file=VALUES(image_file),height_px=VALUES(height_px),max_width_px=VALUES(max_width_px),name_offset_y=VALUES(name_offset_y),is_enabled=VALUES(is_enabled)');if(!$banner)csReply(false,'تم حفظ المنتج لكن تعذر حفظ أبعاد اللافتة.');$banner->bind_param('issiiiii',$pid,$name,$image,$height,$maxWidth,$offset,$enabled,$now);$saved=$banner->execute();$banner->close();
    csStoreLog((int)$data['user_id'],0,$cat,$pid,'name_banner_save',$name);csReply((bool)$saved,$saved?'تم حفظ اللافتة وأبعادها المستقلة.':'تعذر حفظ إعدادات اللافتة.');
}
if($action==='admin_name_banner_delete'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $pid=(int)($_POST['product_id']??0);
    $p=$mysqli->prepare("SELECT product_id FROM cs_store_products WHERE product_id=? AND category_id='name_banners' LIMIT 1");
    if(!$p)csReply(false,'تعذر التحقق من اللافتة.');$p->bind_param('i',$pid);$p->execute();$q=$p->get_result();$found=$q&&$q->num_rows>0;$p->close();
    if(!$found)csReply(false,'اللافتة غير موجودة.');
    // Reuse the same transactional revocation path as every other product.
    $action='admin_product_delete';
}
if($action==='admin_product_state'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');$pid=(int)($_POST['product_id']??0);$active=(int)($_POST['is_active']??0)?1:0;
    $st=$mysqli->prepare("UPDATE cs_store_products SET is_active=?,updated_at=? WHERE product_id=?");$now=time();$st->bind_param('iii',$active,$now,$pid);$ok=$st->execute();$st->close();csReply((bool)$ok,'تم تحديث حالة المنتج.');
}
if($action==='admin_category_state'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');$cat=(string)($_POST['category_id']??'');$enabled=(int)($_POST['is_enabled']??0)?1:0;
    $st=$mysqli->prepare("UPDATE cs_store_categories SET is_enabled=? WHERE category_id=?");if(!$st)csReply(false,'تعذر الحفظ.');$st->bind_param('is',$enabled,$cat);$ok=$st->execute();$st->close();csReply((bool)$ok,'تم تحديث القسم.');
}
if($action==='admin_custom_category_delete'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $cat=trim((string)($_POST['category_id']??''));
    $st=$mysqli->prepare('SELECT category_id,category_name,is_custom FROM cs_store_categories WHERE category_id=? AND is_deleted=0 LIMIT 1');
    if(!$st)csReply(false,'تعذر قراءة القسم.');$st->bind_param('s',$cat);$st->execute();$q=$st->get_result();$category=$q?$q->fetch_assoc():null;$st->close();
    if(!$category || (int)$category['is_custom']!==1 || $cat==='name_banners')csReply(false,'يمكن حذف الأقسام المنشأة من المدير فقط؛ الأقسام الأصلية وإدارة لافتات الأسماء محمية.');
    if(!$mysqli->begin_transaction())csReply(false,'تعذر بدء حذف القسم بأمان.');
    try{
      $products=array();$ps=$mysqli->prepare('SELECT product_id,effect_value,category_id FROM cs_store_products WHERE category_id=?');
      if(!$ps)throw new Exception('تعذر قراءة منتجات القسم.');$ps->bind_param('s',$cat);$ps->execute();$pq=$ps->get_result();if($pq)while($r=$pq->fetch_assoc())$products[]=$r;$ps->close();
      $subs=$mysqli->prepare('SELECT subscription_id,user_id FROM cs_store_subscriptions WHERE category_id=? AND status=1');
      if($subs){$subs->bind_param('s',$cat);$subs->execute();$sq=$subs->get_result();$rows=array();if($sq)while($r=$sq->fetch_assoc())$rows[]=$r;$subs->close();foreach($rows as $r){csStoreRestoreSubscriptionBackup((int)$r['user_id'],(int)$r['subscription_id']);$sid=(int)$r['subscription_id'];$up=$mysqli->prepare('UPDATE cs_store_subscriptions SET status=2 WHERE subscription_id=?');if($up){$up->bind_param('i',$sid);$up->execute();$up->close();}}}
      $u=$mysqli->prepare('UPDATE cs_store_orders SET order_status=0,expires_at=? WHERE category_id=? AND order_status=1');$now=time();if(!$u)throw new Exception('تعذر إلغاء مشتريات القسم.');$u->bind_param('is',$now,$cat);if(!$u->execute())throw new Exception('تعذر إلغاء مشتريات القسم.');$u->close();
      $u=$mysqli->prepare('UPDATE cs_store_entitlements SET is_active=0,expires_at=? WHERE category_id=? AND is_active=1');if($u){$u->bind_param('is',$now,$cat);$u->execute();$u->close();}
      $u=$mysqli->prepare('UPDATE cs_store_products SET is_active=0,updated_at=? WHERE category_id=?');if(!$u)throw new Exception('تعذر إيقاف منتجات القسم.');$u->bind_param('is',$now,$cat);$u->execute();$u->close();
      $roomIds=array();$rf=$mysqli->prepare('SELECT room_id FROM cs_store_room_effects WHERE category_id=?');if($rf){$rf->bind_param('s',$cat);$rf->execute();$rq=$rf->get_result();if($rq)while($rr=$rq->fetch_assoc())$roomIds[]=(int)$rr['room_id'];$rf->close();}
      $frameType=csStoreServiceType($cat);if(in_array($frameType,array('vip_frames','standard_frames'),true)){foreach($products as $product){$frame=(string)$product['effect_value'];if($frame!==''){$clear=$mysqli->prepare("UPDATE boom_users SET photo_frame='' WHERE photo_frame=?");if($clear){$clear->bind_param('s',$frame);$clear->execute();$clear->close();}}}}
      $u=$mysqli->prepare('DELETE FROM cs_store_effects WHERE category_id=?');if($u){$u->bind_param('s',$cat);$u->execute();$u->close();}
      $u=$mysqli->prepare('DELETE FROM cs_store_room_effects WHERE category_id=?');if($u){$u->bind_param('s',$cat);$u->execute();$u->close();}
      $u=$mysqli->prepare('UPDATE cs_store_categories SET is_enabled=0,is_deleted=1 WHERE category_id=? AND is_custom=1');if(!$u)throw new Exception('تعذر أرشفة القسم.');$u->bind_param('s',$cat);if(!$u->execute())throw new Exception('تعذر أرشفة القسم.');$u->close();
      if(!csStoreLog((int)$data['user_id'],0,$cat,0,'category_delete','custom category and all active entitlements revoked; order history preserved'))throw new Exception('تعذر تسجيل عملية الحذف.');
      if(!$mysqli->commit())throw new Exception('تعذر اعتماد حذف القسم.');
      if(function_exists('redisUpdateUser')){$owners=$mysqli->query("SELECT DISTINCT user_id FROM cs_store_orders WHERE category_id='".$mysqli->real_escape_string($cat)."'");if($owners)while($owner=$owners->fetch_assoc())redisUpdateUser((int)$owner['user_id']);}foreach(array_unique($roomIds) as $roomId){$mysqli->query("UPDATE boom_users SET user_action=user_action+1 WHERE user_roomid='".(int)$roomId."'");}
      csReply(true,'تم حذف القسم المنشأ وإلغاء منتجاته واشتراكاته وتأثيراته. الأقسام الأصلية الـ18 لم تتغير، وسجل المشتريات محفوظ.');
    }catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
}
if($action==='admin_category_save'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $cat=(string)($_POST['category_id']??'');
    $name=trim((string)($_POST['category_name']??''));
    $desc=trim((string)($_POST['category_desc']??''));
    $categoryIcons=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-comments','fa-trophy','fa-picture-o','fa-shopping-bag','fa-headphones','fa-diamond','fa-user','fa-whatsapp','fa-user-circle');
    $icon=(string)($_POST['category_icon']??'fa-magic');
    $view=csStoreCsvRanks($_POST['view_ranks']??'');
    $buy=csStoreCsvRanks($_POST['buy_ranks']??'');
    $sortRaw=$_POST['sort_order']??'0';
    $homeOrderRaw=$_POST['home_order']??$sortRaw;
    $homeIcons=array('fa-paint-brush','fa-sun-o','fa-magic','fa-font','fa-commenting','fa-tint','fa-adjust','fa-smile-o','fa-home','fa-film','fa-file-image-o','fa-comments','fa-trophy','fa-picture-o','fa-shopping-bag','fa-headphones','fa-diamond','fa-user');
    $homeStyles=array('neutral','auto','violet','blue','cyan','pink','indigo','green','teal','slate','gold','silver','orange','rose');
    $homeLayouts=array('classic','compact','stacked','banner','minimal');
    $homeIcon=(string)($_POST['home_icon']??'fa-magic');
    $homeStyle=(string)($_POST['home_style']??'neutral');
    $homeLayout=(string)($_POST['home_layout']??'classic');
    $homePinned=!empty($_POST['home_pinned'])?1:0;
    $cardColor=(string)($_POST['product_card_color']??'#808080');
    $transparencyRaw=$_POST['product_card_transparency']??'95';
    if($view===false||$buy===false)csReply(false,'قائمة رتب القسم غير صحيحة. استخدم أرقام الرتب أو *، وافصل بينها بفواصل.');
    if(!is_scalar($sortRaw)||!preg_match('/^-?[0-9]{1,6}$/',(string)$sortRaw)||!is_scalar($homeOrderRaw)||!preg_match('/^-?[0-9]{1,6}$/',(string)$homeOrderRaw))csReply(false,'ترتيب القسم أو البطاقة غير صحيح.');
    if(!in_array($icon,$categoryIcons,true))csReply(false,'أيقونة القسم المحددة غير مدعومة.');
    if(!in_array($homeIcon,$homeIcons,true))csReply(false,'أيقونة بطاقة المتجر غير مدعومة.');
    if(!in_array($homeStyle,$homeStyles,true))csReply(false,'لون بطاقة القسم غير مدعوم.');
    if(!in_array($homeLayout,$homeLayouts,true))csReply(false,'تصميم بطاقة القسم غير مدعوم.');
    if(!preg_match('/^#[0-9a-fA-F]{6}$/',$cardColor))csReply(false,'لون مربع الخدمات غير صالح.');
    if(!is_scalar($transparencyRaw)||!preg_match('/^(?:100|[0-9]{1,2})$/',(string)$transparencyRaw))csReply(false,'نسبة شفافية مربع الخدمات يجب أن تكون بين 0 و100.');
    $sort=max(-100000,min(100000,(int)$sortRaw));
    $homeOrder=max(-100000,min(100000,(int)$homeOrderRaw));
    $cardTransparency=(int)$transparencyRaw;
    if($name===''||mb_strlen($name)>120||mb_strlen($desc)>255)csReply(false,'بيانات القسم غير صحيحة.');
    $check=$mysqli->prepare('SELECT category_id FROM cs_store_categories WHERE category_id=? LIMIT 1');
    if(!$check)csReply(false,'تعذر التحقق من القسم.');
    $check->bind_param('s',$cat);$check->execute();$checkQ=$check->get_result();$exists=$checkQ&&$checkQ->num_rows===1;$check->close();
    if(!$exists)csReply(false,'القسم المطلوب غير موجود.');
    $sql="UPDATE cs_store_categories SET category_name=?,category_desc=?,category_icon=?,view_ranks=?,buy_ranks=?,sort_order=?,home_order=?,home_pinned=?,home_icon=?,home_style=?,home_layout=?,product_card_color=?,product_card_transparency=? WHERE category_id=?";
    $st=$mysqli->prepare($sql);if(!$st)csReply(false,'تعذر تجهيز حفظ القسم.');
    $st->bind_param('sssssiiissssis',$name,$desc,$icon,$view,$buy,$sort,$homeOrder,$homePinned,$homeIcon,$homeStyle,$homeLayout,$cardColor,$cardTransparency,$cat);
    $ok=$st->execute();$st->close();
    csReply((bool)$ok,'تم حفظ اسم القسم ووصفه وأيقوناته وتصميم بطاقته وألوان خدماته وترتيبه وصلاحياته.');
}
if($action==='admin_upload_store_frame'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $cat=(string)($_POST['category_id']??'');if(!in_array($cat,array('vip_frames','standard_frames'),true))csReply(false,'حدد مجموعة الإطار الصحيحة.');
    $pool=$cat==='vip_frames'?'vip':'standard';$base=__DIR__.'/../files/frame/'.$pool.'/';
    if(!is_dir($base) && !mkdir($base,0755,true))csReply(false,'تعذر إنشاء مجلد الإطارات.');
    $price=max(0,(int)($_POST['price']??0));$currency=((int)($_POST['currency']??1)===2)?2:1;$free=!empty($_POST['is_free'])?1:0;
    $rank=max(1,min(100,(int)($_POST['min_rank']??1)));$days=max(0,min(3650,(int)($_POST['duration_days']??0)));
    $viewRanks=csStoreCsvRanks($_POST['view_ranks']??'');$buyRanks=csStoreCsvRanks($_POST['buy_ranks']??'');$freeRanks=csStoreCsvRanks($_POST['free_ranks']??'');$freeUsers=csStoreCsvUsers($_POST['free_users']??'');
    if(!$free && $price<1)csReply(false,'أدخل سعر الإطار أو اختر مجاني للجميع.');
    if($viewRanks===false||$buyRanks===false||$freeRanks===false||$freeUsers===false)csReply(false,'تحقق من قوائم الرتب ومعرفات الأعضاء.');
    $name=csStoreUploadImage('file','frame/'.$pool,3*1024*1024,array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif'));
    if(!$name)csReply(false,'الإطار يقبل PNG أو JPG أو WebP أو GIF حتى 3 ميغابايت. SVG والملفات التنفيذية غير مسموحة للحماية.');
    $label=trim((string)($_POST['product_name']??''));if($label==='')$label=($pool==='vip'?'إطار VIP ':'إطار عادي ').pathinfo($name,PATHINFO_FILENAME);
    $desc=trim((string)($_POST['product_desc']??''));if(mb_strlen($label)>140||mb_strlen($desc)>500){csStoreDeleteUpload('frame/'.$pool,$name);csReply(false,'اسم الإطار أو وصفه أطول من المسموح.');}
    $value=$pool.':'.$name;$seed='storeframe_'.$pool.'_'.substr(sha1($name),0,24);$now=time();
    $sortQuery=$mysqli->prepare("SELECT COALESCE(MAX(sort_order),0)+1 AS n FROM cs_store_products WHERE category_id=?");
    if(!$sortQuery){csStoreDeleteUpload('frame/'.$pool,$name);csReply(false,'تعذر تحديد ترتيب الإطار.');}
    $sortQuery->bind_param('s',$cat);$sortQuery->execute();$sortResult=$sortQuery->get_result();$sortRow=$sortResult?$sortResult->fetch_assoc():null;$sortQuery->close();$sort=max(1,(int)($sortRow['n']??1));
    $st=$mysqli->prepare("INSERT IGNORE INTO cs_store_products(seed_code,category_id,product_name,product_desc,effect_value,effect_slot,product_image,price,currency,is_free,is_active,min_rank,view_ranks,buy_ranks,free_ranks,free_users,duration_days,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,'','',?,?,?,1,?,?,?,?,?,?,?,?,?)");
    if(!$st){csStoreDeleteUpload('frame/'.$pool,$name);csReply(false,'تعذر تجهيز حفظ الإطار.');}
    $st->bind_param('sssssiiiissssiiii',$seed,$cat,$label,$desc,$value,$price,$currency,$free,$rank,$viewRanks,$buyRanks,$freeRanks,$freeUsers,$days,$sort,$now,$now);
    $ok=$st->execute();$duplicate=$st->affected_rows===0;$st->close();
    if(!$ok || $duplicate){csStoreDeleteUpload('frame/'.$pool,$name);csReply(false,$ok?'هذا الإطار موجود مسبقاً في القسم.':'تعذر حفظ الإطار في كتالوج المتجر؛ تم تنظيف الملف.');}
    csReply(true,$free?'تم رفع الإطار وحفظه مجانياً.':'تم رفع الإطار وحفظ سعره وعملته مباشرة في كتالوج المتجر.',array('reload'=>1));
}

if($action==='admin_store_ui_save'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $title=trim(strip_tags((string)($_POST['store_title']??'')));
    $title=preg_replace("/[\\x00-\\x1F\\x7F<>\"\'`]/u",'',$title);
    $title=preg_replace('/\s+/u',' ',$title);
    if($title==='')$title='متجر الخدمات';
    if(mb_strlen($title)>60)csReply(false,'اسم المتجر يجب ألا يتجاوز 60 حرفاً.');
    $anchor=trim((string)($_POST['menu_anchor']??'id:news_menu'));$position=(string)($_POST['menu_position']??'before');
    $storeEnabled=(string)($_POST['store_enabled']??'1')==='0'?'0':'1';
    if(!preg_match('/^(top|id:[a-zA-Z0-9_-]{1,80}|title:.{1,120}|text:.{1,120})$/u',$anchor))csReply(false,'موضع القائمة المحدد غير صالح.');
    if(!in_array($position,array('before','after'),true))$position='before';
    $ok=csStoreSetMeta('store_title',$title)&&csStoreSetMeta('sidebar_anchor',$anchor)&&csStoreSetMeta('sidebar_position',$position)&&csStoreSetMeta('store_enabled',$storeEnabled);
    csReply((bool)$ok,$ok?'تم حفظ اسم المتجر وحالته وموقعه في القائمة الجانبية.':'تعذر حفظ إعدادات واجهة المتجر.');
}

if($action==='admin_product_delete'){
    if(!csStoreIsAdmin())csReply(false,'لا تملك صلاحية الإدارة.');
    $pid=(int)($_POST['product_id']??0);if($pid<1)csReply(false,'رقم الخدمة غير صحيح.');
    $st=$mysqli->prepare('SELECT product_id,product_name,product_image,category_id,effect_value FROM cs_store_products WHERE product_id=? LIMIT 1');
    if(!$st)csReply(false,'تعذر قراءة الخدمة.');$st->bind_param('i',$pid);$st->execute();$q=$st->get_result();$pr=$q?$q->fetch_assoc():null;$st->close();if(!$pr)csReply(false,'الخدمة غير موجودة.');
    $now=time();$cat=(string)$pr['category_id'];
    if(!$mysqli->begin_transaction())csReply(false,'تعذر بدء عملية حذف الخدمة بأمان.');
    try{
      // Restore any previous effect before revoking mode-4 subscriptions.
      $sub=$mysqli->prepare('SELECT subscription_id,user_id FROM cs_store_subscriptions WHERE product_id=? AND status=1');
      if($sub){$sub->bind_param('i',$pid);$sub->execute();$sq=$sub->get_result();$subs=array();if($sq)while($sr=$sq->fetch_assoc())$subs[]=$sr;$sub->close();foreach($subs as $sr){csStoreRestoreSubscriptionBackup((int)$sr['user_id'],(int)$sr['subscription_id']);$sid=(int)$sr['subscription_id'];$u=$mysqli->prepare('UPDATE cs_store_subscriptions SET status=2 WHERE subscription_id=?');if($u){$u->bind_param('i',$sid);$u->execute();$u->close();}$u=$mysqli->prepare('UPDATE cs_store_entitlements SET is_active=0,expires_at=? WHERE subscription_id=?');if($u){$u->bind_param('ii',$now,$sid);$u->execute();$u->close();}}}
      // Remove only this product from group subscriptions; other group members remain usable.
      $plans=$mysqli->query('SELECT plan_id,allowed_product_ids FROM cs_store_subscription_plans WHERE subscription_mode=2');
      if($plans){while($pl=$plans->fetch_assoc()){$ids=json_decode((string)$pl['allowed_product_ids'],true);if(!is_array($ids)||!in_array($pid,array_map('intval',$ids),true))continue;$ids=array_values(array_filter(array_map('intval',$ids),function($v)use($pid){return $v!==$pid;}));$json=json_encode($ids);$up=$mysqli->prepare('UPDATE cs_store_subscription_plans SET allowed_product_ids=?,is_active=?,updated_at=? WHERE plan_id=?');if($up){$active=count($ids)>0?1:0;$planId=(int)$pl['plan_id'];$up->bind_param('siii',$json,$active,$now,$planId);$up->execute();$up->close();}}}
      $u=$mysqli->prepare('UPDATE cs_store_orders SET order_status=0,expires_at=? WHERE product_id=? AND order_status=1');if(!$u)throw new Exception('تعذر إلغاء ملكيات هذا المنتج.');$u->bind_param('ii',$now,$pid);if(!$u->execute())throw new Exception('تعذر إلغاء ملكيات هذا المنتج.');$u->close();
      $u=$mysqli->prepare('UPDATE cs_store_entitlements SET is_active=0,expires_at=? WHERE product_id=? AND is_active=1');if($u){$u->bind_param('ii',$now,$pid);$u->execute();$u->close();}
      $u=$mysqli->prepare('DELETE FROM cs_store_effects WHERE product_id=?');if($u){$u->bind_param('i',$pid);$u->execute();$u->close();}
      $rooms=array();$rf=$mysqli->prepare('SELECT room_id FROM cs_store_room_effects WHERE product_id=?');if($rf){$rf->bind_param('i',$pid);$rf->execute();$rq=$rf->get_result();if($rq)while($rr=$rq->fetch_assoc())$rooms[]=(int)$rr['room_id'];$rf->close();}
      $u=$mysqli->prepare('DELETE FROM cs_store_room_effects WHERE product_id=?');if($u){$u->bind_param('i',$pid);$u->execute();$u->close();}
      if(in_array($cat,array('vip_frames','standard_frames'),true)){$frame=(string)$pr['effect_value'];$u=$mysqli->prepare('UPDATE boom_users SET photo_frame=\'\' WHERE photo_frame=?');if($u){$u->bind_param('s',$frame);$u->execute();$u->close();}}
      foreach(array('cs_store_product_locations','cs_store_name_banners') as $table){$u=$mysqli->prepare("DELETE FROM {$table} WHERE product_id=?");if($u){$u->bind_param('i',$pid);$u->execute();$u->close();}}
      $u=$mysqli->prepare('UPDATE cs_store_products SET is_active=0,updated_at=? WHERE product_id=?');if(!$u)throw new Exception('تعذر إخفاء المنتج المحذوف.');$u->bind_param('ii',$now,$pid);if(!$u->execute())throw new Exception('تعذر إخفاء المنتج المحذوف.');$u->close();
      if(!csStoreLog((int)$data['user_id'],0,$cat,$pid,'product_delete','revoked_all_active_entitlements; history_preserved'))throw new Exception('تعذر تسجيل عملية الحذف.');
      if(!$mysqli->commit())throw new Exception('تعذر اعتماد حذف المنتج.');
      $ownerIds=$mysqli->query("SELECT DISTINCT user_id FROM cs_store_orders WHERE product_id='{$pid}'");if($ownerIds){while($or=$ownerIds->fetch_assoc()){if(function_exists('redisUpdateUser'))redisUpdateUser((int)$or['user_id']);}}foreach(array_unique($rooms) as $roomId){$mysqli->query("UPDATE boom_users SET user_action=user_action+1 WHERE user_roomid='".(int)$roomId."'");}
      csReply(true,'تم حذف المنتج من واجهة المتجر وإلغاء مشترياته واشتراكاته وتأثيراته الفعلية. بقي سجل الشراء محفوظاً للمراجعة.');
    }catch(Throwable $e){$mysqli->rollback();csReply(false,$e->getMessage());}
}

csReply(false,'طلب غير معروف.');
?>
