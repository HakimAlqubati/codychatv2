<?php
/*
 * Extension layer for the existing CodyChat Store catalog.
 * Keeps the original 18 category IDs, native order engine and wallet untouched.
 */
if (!function_exists('csStoreEnsureExtensionSchema')) {
function csStoreEnsureExtensionColumn($table, $column, $definition) {
    global $mysqli;
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$column);
    $q = $mysqli->query("SHOW COLUMNS FROM `{$table}` WHERE Field='{$column}'");
    if (!$q) return false;
    if ($q->num_rows > 0) return true;
    return (bool)$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
}
function csStoreEnsureExtensionSchema() {
    global $mysqli;
    static $ready = false;
    if ($ready) return true;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    // Run DDL only once per installation; a version marker makes page requests lightweight.
    $version = $mysqli->query("SELECT meta_value FROM cs_store_meta WHERE meta_key='store_subscription_schema_v1' LIMIT 1");
    if ($version && $version->num_rows > 0) { $ready = true; return true; }
    $sql = array();
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_subscription_plans (
      plan_id int(11) NOT NULL AUTO_INCREMENT,
      category_id varchar(48) NOT NULL,
      plan_name varchar(120) NOT NULL,
      subscription_mode tinyint(1) NOT NULL DEFAULT 1,
      duration_days int(11) NOT NULL DEFAULT 30,
      price int(11) unsigned NOT NULL DEFAULT 0,
      currency tinyint(1) NOT NULL DEFAULT 1,
      allowed_product_ids longtext NULL,
      description_mode varchar(16) NOT NULL DEFAULT 'auto',
      description_text varchar(500) NOT NULL DEFAULT '',
      badge_text varchar(60) NOT NULL DEFAULT '',
      badge_visible tinyint(1) NOT NULL DEFAULT 0,
      is_active tinyint(1) NOT NULL DEFAULT 1,
      sort_order int(11) NOT NULL DEFAULT 0,
      created_at int(11) NOT NULL DEFAULT 0,
      updated_at int(11) NOT NULL DEFAULT 0,
      PRIMARY KEY(plan_id), KEY cs_plan_category(category_id,is_active,sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_subscriptions (
      subscription_id bigint(20) NOT NULL AUTO_INCREMENT,
      user_id int(11) NOT NULL,
      category_id varchar(48) NOT NULL,
      plan_id int(11) NOT NULL DEFAULT 0,
      subscription_mode tinyint(1) NOT NULL DEFAULT 1,
      product_id int(11) NOT NULL DEFAULT 0,
      allowed_product_ids longtext NULL,
      price_paid int(11) unsigned NOT NULL DEFAULT 0,
      currency tinyint(1) NOT NULL DEFAULT 1,
      starts_at int(11) NOT NULL DEFAULT 0,
      expires_at int(11) NOT NULL DEFAULT 0,
      status tinyint(1) NOT NULL DEFAULT 1,
      description varchar(500) NOT NULL DEFAULT '',
      PRIMARY KEY(subscription_id), KEY cs_sub_user_category(user_id,category_id,status,expires_at), KEY cs_sub_expiry(status,expires_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_entitlements (
      user_id int(11) NOT NULL,
      product_id int(11) NOT NULL,
      category_id varchar(48) NOT NULL,
      subscription_id bigint(20) NOT NULL,
      expires_at int(11) NOT NULL DEFAULT 0,
      is_active tinyint(1) NOT NULL DEFAULT 1,
      PRIMARY KEY(user_id,product_id,subscription_id), KEY cs_entitlement_active(user_id,product_id,is_active,expires_at), KEY cs_entitlement_sub(subscription_id,is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_effect_backups (
      user_id int(11) NOT NULL,
      effect_key varchar(48) NOT NULL,
      subscription_id bigint(20) NOT NULL,
      had_previous tinyint(1) NOT NULL DEFAULT 0,
      previous_product_id int(11) NOT NULL DEFAULT 0,
      previous_expires_at int(11) NOT NULL DEFAULT 0,
      previous_category_id varchar(48) NOT NULL DEFAULT '',
      previous_effect_value varchar(2000) NOT NULL DEFAULT '',
      previous_effect_meta longtext NULL,
      previous_frame_value varchar(255) NOT NULL DEFAULT '',
      previous_room_id int(11) NOT NULL DEFAULT 0,
      PRIMARY KEY(user_id,effect_key,subscription_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_product_locations (
      product_id int(11) NOT NULL,
      location_key varchar(48) NOT NULL,
      is_enabled tinyint(1) NOT NULL DEFAULT 1,
      config_json longtext NULL,
      PRIMARY KEY(product_id,location_key), KEY cs_location_enabled(location_key,is_enabled)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_admin_log (
      log_id bigint(20) NOT NULL AUTO_INCREMENT,
      actor_id int(11) NOT NULL DEFAULT 0,
      user_id int(11) NOT NULL DEFAULT 0,
      category_id varchar(48) NOT NULL DEFAULT '',
      product_id int(11) NOT NULL DEFAULT 0,
      action_key varchar(48) NOT NULL,
      details longtext NULL,
      created_at int(11) NOT NULL DEFAULT 0,
      PRIMARY KEY(log_id), KEY cs_log_created(created_at), KEY cs_log_product(product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_name_banners (
      banner_id int(11) NOT NULL AUTO_INCREMENT,
      product_id int(11) NOT NULL DEFAULT 0,
      banner_name varchar(120) NOT NULL,
      image_file varchar(190) NOT NULL,
      height_px int(11) NOT NULL DEFAULT 30,
      max_width_px int(11) NOT NULL DEFAULT 240,
      name_offset_y int(11) NOT NULL DEFAULT 0,
      is_enabled tinyint(1) NOT NULL DEFAULT 1,
      created_at int(11) NOT NULL DEFAULT 0,
      PRIMARY KEY(banner_id), UNIQUE KEY cs_banner_product(product_id), KEY cs_banner_enabled(is_enabled)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_purchase_requests (
      user_id int(11) NOT NULL,
      request_key varchar(64) NOT NULL,
      action_key varchar(16) NOT NULL,
      created_at int(11) NOT NULL DEFAULT 0,
      PRIMARY KEY(user_id,request_key), KEY cs_purchase_request_created(created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    foreach ($sql as $query) if (!$mysqli->query($query)) return false;
    if (!csStoreEnsureExtensionColumn('cs_store_categories','service_type',"varchar(48) NOT NULL DEFAULT ''")) return false;
    if (!csStoreEnsureExtensionColumn('cs_store_categories','is_custom',"tinyint(1) NOT NULL DEFAULT 0")) return false;
    if (!csStoreEnsureExtensionColumn('cs_store_categories','is_deleted',"tinyint(1) NOT NULL DEFAULT 0")) return false;
    if (!csStoreEnsureExtensionColumn('cs_store_effect_backups','previous_room_id',"int(11) NOT NULL DEFAULT 0")) return false;
    $native = array('name_colors','userlist_glow','fancy_name','nick_styles','text_colors','chat_colors','ANO_chat_colors','mood_color','AA_room_style','ex_room_style','private_bg','private_box_color','vip_frames','standard_frames');
    $safe = implode("','", $native);
    $mysqli->query("UPDATE cs_store_categories SET service_type=category_id WHERE service_type='' AND category_id IN ('{$safe}')");
    // Never allow an old addon state to silently reactivate entitlements after reinstall.
    if (csStoreGetMeta('store_lifecycle','') === '') csStoreSetMeta('store_lifecycle','installed');
    if (!csStoreSetMeta('store_subscription_schema_v1','1')) return false;
    $ready = true;
    return true;
}
function csStoreSupportedServiceTypes() {
    return array(
      'name_colors'=>'ألوان الأسماء (الدردشة وقائمة المتصلين)',
      'fancy_name'=>'زخرفة الاسم وتأثيراته',
      'nick_styles'=>'أنماط وخلفيات الاسم',
      'name_banner'=>'لافتة خلف الاسم (نقطة ربط الاسم)',
      'text_colors'=>'ألوان وخطوط نص الرسائل',
      'message_banner'=>'خلفية الرسالة العامة (فقاعة الرسالة)',
      'userlist_glow'=>'توهج بطاقة العضو في قائمة المتصلين',
      'chat_colors'=>'ألوان واجهة الشات',
      'mood_color'=>'لون الحالة في قائمة المتصلين',
      'AA_room_style'=>'قوالب خلفية الغرفة',
      'private_bg'=>'خلفية المحادثة الخاصة',
      'private_box_color'=>'ألوان عناصر صندوق الخاص',
      'vip_frames'=>'إطارات الصور (صور الأعضاء)',
      'standard_frames'=>'إطارات الصور العادية'
    );
}
function csStoreServiceType($categoryId) {
    global $mysqli;
    static $cache = array();
    $categoryId = (string)$categoryId;
    if (isset($cache[$categoryId])) return $cache[$categoryId];
    $st = $mysqli->prepare('SELECT service_type FROM cs_store_categories WHERE category_id=? LIMIT 1');
    if (!$st) return $categoryId;
    $st->bind_param('s',$categoryId); $st->execute(); $q=$st->get_result(); $r=$q?$q->fetch_assoc():null; $st->close();
    $type = trim((string)($r['service_type'] ?? ''));
    if ($type === '') $type = $categoryId;
    $cache[$categoryId] = $type;
    return $type;
}
function csStoreAvailableLocations($serviceType) {
    $common = array(
      'public_chat'=>'الدردشة العامة',
      'online_list'=>'قائمة المتصلين',
      'private_chat'=>'الرسائل الخاصة',
      'profile'=>'الملف الشخصي'
    );
    $map = array(
      'name_colors'=>array('public_chat'=>'اسم العضو في الدردشة العامة','online_list'=>'اسم العضو في قائمة المتصلين','private_chat'=>'اسم العضو في الرسائل الخاصة'),
      'fancy_name'=>array('public_chat'=>'اسم العضو في الدردشة العامة','online_list'=>'اسم العضو في قائمة المتصلين','private_chat'=>'اسم العضو في الرسائل الخاصة'),
      'nick_styles'=>array('public_chat'=>'اسم العضو في الدردشة العامة','online_list'=>'اسم العضو في قائمة المتصلين','private_chat'=>'اسم العضو في الرسائل الخاصة'),
      'name_banner'=>array('public_chat'=>'خلف الاسم في الدردشة العامة','online_list'=>'خلف الاسم في قائمة المتصلين','private_chat'=>'خلف الاسم في الرسائل الخاصة'),
      'text_colors'=>array('public_chat'=>'نص الرسائل العامة'),
      'message_banner'=>array('public_chat'=>'فقاعة الرسالة العامة'),
      'userlist_glow'=>array('online_list'=>'بطاقة العضو في قائمة المتصلين'),
      'chat_colors'=>array('public_chat'=>'واجهة الشات الرئيسية'),
      'ANO_chat_colors'=>array('public_chat'=>'واجهة الشات الرئيسية'),
      'mood_color'=>array('online_list'=>'الحالة أسفل اسم العضو في قائمة المتصلين'),
      'AA_room_style'=>array('public_chat'=>'خلفية الغرفة الحالية'),
      'ex_room_style'=>array('public_chat'=>'خلفية الغرفة الحالية'),
      'private_bg'=>array('private_chat'=>'خلفية مساحة المحادثة الخاصة'),
      'private_box_color'=>array('private_chat'=>'عناصر نافذة المحادثة الخاصة'),
      'vip_frames'=>array('public_chat'=>'صورة العضو في الدردشة العامة','online_list'=>'صورة العضو في قائمة المتصلين','profile'=>'صورة الملف الشخصي'),
      'standard_frames'=>array('public_chat'=>'صورة العضو في الدردشة العامة','online_list'=>'صورة العضو في قائمة المتصلين','profile'=>'صورة الملف الشخصي')
    );
    return $map[$serviceType] ?? array();
}
function csStoreProductLocations($productId) {
    global $mysqli;
    $pid=(int)$productId; $out=array();
    $st=$mysqli->prepare('SELECT location_key,is_enabled,config_json FROM cs_store_product_locations WHERE product_id=?');
    if ($st) { $st->bind_param('i',$pid);$st->execute();$q=$st->get_result();if($q)while($r=$q->fetch_assoc())$out[$r['location_key']]=(int)$r['is_enabled']===1?1:0;$st->close(); }
    return $out;
}
function csStoreSubscriptionActive($userId,$categoryId) {
    global $mysqli;
    $uid=(int)$userId;$now=time();$cat=(string)$categoryId;
    $st=$mysqli->prepare('SELECT * FROM cs_store_subscriptions WHERE user_id=? AND category_id=? AND status=1 AND expires_at>? ORDER BY subscription_id DESC LIMIT 1');
    if(!$st)return null;$st->bind_param('isi',$uid,$cat,$now);$st->execute();$q=$st->get_result();$r=$q?$q->fetch_assoc():null;$st->close();return $r?:null;
}
function csStoreSubscriptionAllows($userId,$productId,$categoryId) {
    $sub=csStoreSubscriptionActive($userId,$categoryId); if(!$sub)return false;
    $mode=(int)$sub['subscription_mode'];$pid=(int)$productId;
    if($mode===4) return (int)$sub['product_id']===$pid;
    if($mode===2){$allowed=json_decode((string)$sub['allowed_product_ids'],true);if(!is_array($allowed))return false;return in_array($pid,array_map('intval',$allowed),true);}
    return in_array($mode,array(1,3),true);
}
function csStoreSubscriptionExpiry($userId,$productId,$categoryId) {
    $sub=csStoreSubscriptionActive($userId,$categoryId);
    if(!$sub)return 0;
    return csStoreSubscriptionAllows($userId,$productId,$categoryId)?(int)$sub['expires_at']:0;
}
function csStoreLog($actorId,$userId,$categoryId,$productId,$action,$details='') {
    global $mysqli;
    $st=$mysqli->prepare('INSERT INTO cs_store_admin_log(actor_id,user_id,category_id,product_id,action_key,details,created_at) VALUES(?,?,?,?,?,?,?)');
    if(!$st)return false;$actor=(int)$actorId;$uid=(int)$userId;$pid=(int)$productId;$cat=(string)$categoryId;$a=(string)$action;$d=(string)$details;$now=time();$st->bind_param('iisissi',$actor,$uid,$cat,$pid,$a,$d,$now);$ok=$st->execute();$st->close();return $ok;
}
function csStoreSaveSubscriptionBackup($userId,$subscriptionId,$product) {
    global $mysqli;
    $uid=(int)$userId;$sid=(int)$subscriptionId;$key=csStoreEffectKey((string)$product['category_id'],$product);$room=(int)($GLOBALS['data']['user_roomid']??0);
    if($key==='')return false;
    $prev=null;$frame='';
    if($key==='room_appearance'){
      $room=(int)($GLOBALS['data']['user_roomid']??0);$st=$mysqli->prepare("SELECT product_id,expires_at,category_id,effect_value,effect_meta FROM cs_store_room_effects WHERE room_id=? AND effect_key='room_appearance' LIMIT 1");
      if($st){$st->bind_param('i',$room);$st->execute();$q=$st->get_result();$prev=$q?$q->fetch_assoc():null;$st->close();}
    }else{
      $st=$mysqli->prepare('SELECT product_id,expires_at,category_id,effect_value,effect_meta FROM cs_store_effects WHERE user_id=? AND effect_key=? LIMIT 1');
      if($st){$st->bind_param('is',$uid,$key);$st->execute();$q=$st->get_result();$prev=$q?$q->fetch_assoc():null;$st->close();}
    }
    if($key==='photo_frame'){
      $u=$mysqli->prepare('SELECT photo_frame FROM boom_users WHERE user_id=? LIMIT 1');if($u){$u->bind_param('i',$uid);$u->execute();$q=$u->get_result();$r=$q?$q->fetch_assoc():null;$frame=(string)($r['photo_frame']??'');$u->close();}
    }
    $had=$prev?1:0;$prev=(array)$prev;$pPid=(int)($prev['product_id']??0);$pExp=(int)($prev['expires_at']??0);$pCat=(string)($prev['category_id']??'');$pVal=(string)($prev['effect_value']??'');$pMeta=(string)($prev['effect_meta']??'');
    $st=$mysqli->prepare('INSERT IGNORE INTO cs_store_effect_backups(user_id,effect_key,subscription_id,had_previous,previous_product_id,previous_expires_at,previous_category_id,previous_effect_value,previous_effect_meta,previous_frame_value,previous_room_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
    if(!$st)return false;$st->bind_param('isiiiissssi',$uid,$key,$sid,$had,$pPid,$pExp,$pCat,$pVal,$pMeta,$frame,$room);$ok=$st->execute();$st->close();return $ok;
}
function csStoreRestoreSubscriptionBackup($userId,$subscriptionId) {
    global $mysqli;
    $uid=(int)$userId;$sid=(int)$subscriptionId;
    $q=$mysqli->prepare('SELECT * FROM cs_store_effect_backups WHERE user_id=? AND subscription_id=?');
    if(!$q)return false;$q->bind_param('ii',$uid,$sid);$q->execute();$res=$q->get_result();$rows=array();if($res)while($r=$res->fetch_assoc())$rows[]=$r;$q->close();
    foreach($rows as $b){
      $key=(string)$b['effect_key'];
      if($key==='room_appearance'){
        $room=(int)($b['previous_room_id']??0);
        if($room<1) continue;
        $cur=$mysqli->prepare("SELECT product_id FROM cs_store_room_effects WHERE room_id=? AND effect_key='room_appearance' LIMIT 1");
        $current=null;if($cur){$cur->bind_param('i',$room);$cur->execute();$x=$cur->get_result();$current=$x?$x->fetch_assoc():null;$cur->close();}
        $ent=$mysqli->prepare('SELECT product_id FROM cs_store_entitlements WHERE subscription_id=? AND user_id=?');$subIds=array();if($ent){$ent->bind_param('ii',$sid,$uid);$ent->execute();$x=$ent->get_result();if($x)while($z=$x->fetch_assoc())$subIds[]=(int)$z['product_id'];$ent->close();}
        if($current && in_array((int)$current['product_id'],$subIds,true)){
          if((int)$b['had_previous']===1){$up=$mysqli->prepare("UPDATE cs_store_room_effects SET product_id=?,expires_at=?,category_id=?,effect_value=?,effect_meta=?,updated_at=? WHERE room_id=? AND effect_key='room_appearance'");$now=time();if($up){$up->bind_param('iisssii',$b['previous_product_id'],$b['previous_expires_at'],$b['previous_category_id'],$b['previous_effect_value'],$b['previous_effect_meta'],$now,$room);$up->execute();$up->close();}}
          else{$del=$mysqli->prepare("DELETE FROM cs_store_room_effects WHERE room_id=? AND effect_key='room_appearance'");if($del){$del->bind_param('i',$room);$del->execute();$del->close();}}
        }
      }else{
        $cur=$mysqli->prepare('SELECT product_id FROM cs_store_effects WHERE user_id=? AND effect_key=? LIMIT 1');$current=null;if($cur){$cur->bind_param('is',$uid,$key);$cur->execute();$x=$cur->get_result();$current=$x?$x->fetch_assoc():null;$cur->close();}
        $ent=$mysqli->prepare('SELECT product_id FROM cs_store_entitlements WHERE subscription_id=? AND user_id=?');$subIds=array();if($ent){$ent->bind_param('ii',$sid,$uid);$ent->execute();$x=$ent->get_result();if($x)while($z=$x->fetch_assoc())$subIds[]=(int)$z['product_id'];$ent->close();}
        if($current && in_array((int)$current['product_id'],$subIds,true)){
          if((int)$b['had_previous']===1){$up=$mysqli->prepare('UPDATE cs_store_effects SET product_id=?,expires_at=?,category_id=?,effect_value=?,effect_meta=?,updated_at=? WHERE user_id=? AND effect_key=?');$now=time();if($up){$up->bind_param('iisssiis',$b['previous_product_id'],$b['previous_expires_at'],$b['previous_category_id'],$b['previous_effect_value'],$b['previous_effect_meta'],$now,$uid,$key);$up->execute();$up->close();}}
          else{$del=$mysqli->prepare('DELETE FROM cs_store_effects WHERE user_id=? AND effect_key=?');if($del){$del->bind_param('is',$uid,$key);$del->execute();$del->close();}}
        }
      }
      if($key==='photo_frame'){$frame=(string)$b['previous_frame_value'];$upf=$mysqli->prepare('UPDATE boom_users SET photo_frame=? WHERE user_id=? LIMIT 1');if($upf){$upf->bind_param('si',$frame,$uid);$upf->execute();$upf->close();}}
    }
    $del=$mysqli->prepare('DELETE FROM cs_store_effect_backups WHERE user_id=? AND subscription_id=?');if($del){$del->bind_param('ii',$uid,$sid);$del->execute();$del->close();}
    return true;
}
function csStoreExpireSubscriptions($userId=0) {
    global $mysqli;
    if(!csStoreEnsureExtensionSchema())return false;
    $now=time();$uid=(int)$userId;
    if($uid>0){$st=$mysqli->prepare('SELECT subscription_id,user_id FROM cs_store_subscriptions WHERE user_id=? AND status=1 AND expires_at>0 AND expires_at<=?');$st->bind_param('ii',$uid,$now);}
    else{$st=$mysqli->prepare('SELECT subscription_id,user_id FROM cs_store_subscriptions WHERE status=1 AND expires_at>0 AND expires_at<=?');$st->bind_param('i',$now);}
    if(!$st)return false;$st->execute();$q=$st->get_result();$expired=array();if($q)while($r=$q->fetch_assoc())$expired[]=$r;$st->close();
    foreach($expired as $r){$sid=(int)$r['subscription_id'];$owner=(int)$r['user_id'];csStoreRestoreSubscriptionBackup($owner,$sid);$up=$mysqli->prepare('UPDATE cs_store_subscriptions SET status=0 WHERE subscription_id=? AND status=1');if($up){$up->bind_param('i',$sid);$up->execute();$up->close();}$ent=$mysqli->prepare('UPDATE cs_store_entitlements SET is_active=0 WHERE subscription_id=?');if($ent){$ent->bind_param('i',$sid);$ent->execute();$ent->close();}}
    return true;
}
function csStoreCancelAllSubscriptions($reason='uninstall') {
    global $mysqli;
    if(!csStoreEnsureExtensionSchema())return false;
    $q=$mysqli->query('SELECT subscription_id,user_id FROM cs_store_subscriptions WHERE status=1');$rows=array();if($q)while($r=$q->fetch_assoc())$rows[]=$r;
    foreach($rows as $r){$sid=(int)$r['subscription_id'];$uid=(int)$r['user_id'];csStoreRestoreSubscriptionBackup($uid,$sid);}
    $mysqli->query("UPDATE cs_store_subscriptions SET status=2 WHERE status=1");
    $mysqli->query("UPDATE cs_store_entitlements SET is_active=0 WHERE is_active=1");
    csStoreSetMeta('store_lifecycle',(string)$reason);
    return true;
}
function csStorePlanRows($categoryId) {
    global $mysqli;$out=array();$cat=(string)$categoryId;$st=$mysqli->prepare('SELECT * FROM cs_store_subscription_plans WHERE category_id=? AND is_active=1 ORDER BY sort_order,plan_id');
    if($st){$st->bind_param('s',$cat);$st->execute();$q=$st->get_result();if($q)while($r=$q->fetch_assoc())$out[]=$r;$st->close();}return $out;
}
}
?>
