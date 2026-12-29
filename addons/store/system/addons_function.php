<?php
if (!defined('BOOM') && !defined('BOOM_ADDONS')) { die(); }

function storeNormalizeAppearance($value){
    $value = (string)$value;
    return in_array($value, array('basic','developed','professional'), true) ? $value : 'basic';
}

function storeDefaultSettings(){
    return array(
        'store_enabled' => 1,
        'menu_enabled' => 1,
        'menu_label' => 'المتجر',
        'page_title' => 'المتجر',
        'page_description' => '',
        'menu_icon' => 'fa-solid fa-store',
        'menu_icon_color' => '#7C3AED',
        'menu_position' => 2,
        'menu_visible_ranks' => array(),
        'page_access_ranks' => array(),
        'default_currency' => 'SAR',
        'show_currency_pair' => 0,
        'currency_pair_rate' => 0,
        'show_tabs' => array('memberships','coins','gems','levels','likes'),
        'my_purchases_enabled' => 1,
        'my_purchases_cash_enabled' => 1,
        'my_purchases_wallet_enabled' => 1,
        'gift_enabled' => 1,
        'gift_daily_limit' => 10,
        'gift_monthly_limit' => 100,
        'gift_wait_minutes' => 0,
        'prevent_self_gift' => 1,
        'gift_allow_nonfriend' => 1,
        'admin_permissions' => array(),
        'store_appearance' => 'basic',
        'font_family' => "'Almarai', Tahoma, Arial, sans-serif",
        'design' => array(),
    );
}
function storeJsonDecode($value, $fallback = array()){
    $decoded = json_decode((string)$value, true);
    return is_array($decoded) ? $decoded : $fallback;
}
function storeHexToRgb($hex){
    $hex = trim((string)$hex);
    if (!preg_match('/^#[0-9a-f]{6}$/i', $hex)) return '124, 58, 237';
    $v = sscanf(substr($hex, 1), '%02x%02x%02x');
    return (int)$v[0] . ', ' . (int)$v[1] . ', ' . (int)$v[2];
}
function storeApplyPaletteMigration(){
    global $mysqli;
    static $done = false;
    if ($done || !isset($mysqli) || !is_object($mysqli)) return;
    $done = true;
    // A version marker in the existing settings row prevents repeating migration queries.
    $res = @$mysqli->query("SELECT settings_json FROM boom_store_settings WHERE id=1 LIMIT 1");
    if (!$res || !$res->num_rows) return;
    $row = $res->fetch_assoc();
    $settings = json_decode((string)$row['settings_json'], true);
    if (!is_array($settings)) $settings = array();
    if (!empty($settings['palette_migration_v2'])) return;
    // Update only rows that still carry the previous shipped defaults. Custom colors remain untouched.
    @$mysqli->query("UPDATE boom_store_categories SET color='#DC2626', glow_rgb='220, 38, 38', updated_at=".time()." WHERE slug='gems' AND LOWER(color)='#7c3aed' AND REPLACE(glow_rgb,' ','')='124,58,237'");
    @$mysqli->query("UPDATE boom_store_packages SET rgb='220, 38, 38', updated_at=".time()." WHERE package_key IN ('GM1','GM2','GM3','GM4','GM5','GM6','GM7','GM8','GM9','GM10') AND REPLACE(rgb,' ','')='124,58,237'");
    @$mysqli->query("UPDATE boom_store_packages SET rgb='37, 99, 235', description='لمعان نجمة الشات الزرقاء', updated_at=".time()." WHERE package_key='R10' AND REPLACE(rgb,' ','')='124,58,237'");
    @$mysqli->query("UPDATE boom_store_packages SET rgb='124, 58, 237', description='أناقة البنفسجي الفاتح والغامق', updated_at=".time()." WHERE package_key='R9' AND REPLACE(rgb,' ','')='30,58,138'");
    $settings['palette_migration_v2'] = 1;
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $st = @$mysqli->prepare("UPDATE boom_store_settings SET settings_json=? WHERE id=1");
    if ($st) { $st->bind_param('s', $json); $st->execute(); $st->close(); }
}
function storeSettings($refresh = false){
    global $mysqli;
    storeApplyPaletteMigration();
    static $cached = null;
    if (!$refresh && is_array($cached)) return $cached;
    $defaults = storeDefaultSettings();
    $res = $mysqli->query("SELECT settings_json FROM boom_store_settings WHERE id = 1 LIMIT 1");
    if ($res && $res->num_rows) {
        $row = $res->fetch_assoc();
        $cached = array_replace_recursive($defaults, storeJsonDecode($row['settings_json'], array()));
    } else {
        $cached = $defaults;
    }
    return $cached;
}
function storeRankAllowed($list, $rank){
    if (!is_array($list) || count($list) === 0) return true;
    return in_array((int)$rank, array_map('intval', $list), true);
}
function storeCanOpen($user = null){
    global $data;
    if (!is_array($user)) $user = $data;
    $s = storeSettings();
    return !empty($s['store_enabled']) && storeRankAllowed(isset($s['page_access_ranks']) ? $s['page_access_ranks'] : array(), $user['user_rank']);
}
function storeCanSeeMenu($user = null){
    global $data;
    if (!is_array($user)) $user = $data;
    $s = storeSettings();
    return storeCanOpen($user) && !empty($s['menu_enabled']) && storeRankAllowed(isset($s['menu_visible_ranks']) ? $s['menu_visible_ranks'] : array(), $user['user_rank']);
}
function storeAdminCan($permission = 'view'){
    global $data;
    if (function_exists('canManageAddons') && canManageAddons()) return true;
    $settings = storeSettings();
    $permissions = isset($settings['admin_permissions']) && is_array($settings['admin_permissions']) ? $settings['admin_permissions'] : array();
    $rank = (string)(isset($data['user_rank']) ? (int)$data['user_rank'] : 0);
    if (!isset($permissions[$rank]) || !is_array($permissions[$rank])) return false;
    return !empty($permissions[$rank][$permission]) || !empty($permissions[$rank]['manage_all']);
}
function storeJsonResponse($payload, $status = 200){
    if (!headers_sent()) {
        http_response_code((int)$status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function storePostJson($key = 'payload'){
    if (!isset($_POST[$key])) return array();
    $v = json_decode((string)$_POST[$key], true);
    return is_array($v) ? $v : array();
}
function storeIconFiles(){
    $base = dirname(__DIR__) . '/files/icons/';
    $out = array();
    foreach (glob($base . '*') as $f) {
        if (is_file($f) && preg_match('/\.(svg|png|webp|jpg|jpeg)$/i', $f)) $out[] = basename($f);
    }
    sort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}
function storeIconExists($name){
    if ($name === '') return true;
    return in_array(basename((string)$name), storeIconFiles(), true);
}
function storeIconUrl($name){
    if (!storeIconExists((string)$name) || $name === '') return '';
    return 'addons/store/system/icon.php?f=' . rawurlencode((string)$name);
}
function storeFontFiles(){
    $base=dirname(__DIR__).'/files/fonts/'; $out=array();
    foreach(glob($base.'*') as $f){ if(is_file($f) && preg_match('/\.(woff2?|ttf|otf)$/i',$f)) $out[]=basename($f); }
    sort($out,SORT_NATURAL|SORT_FLAG_CASE); return $out;
}
function storePackageConfig($row){
    $row['config'] = storeJsonDecode(isset($row['config_json']) ? $row['config_json'] : '', array());
    if (isset($row['currency']) && $row['currency'] === 'DEF') {
        $settings = storeSettings();
        $row['currency'] = isset($settings['default_currency']) ? $settings['default_currency'] : 'SAR';
    }
    return $row;
}
function storeCategoryConfig($row){
    $row['config'] = storeJsonDecode(isset($row['config_json']) ? $row['config_json'] : '', array());
    return $row;
}
function storeGetCategory($slug){
    global $mysqli;
    $slug = preg_replace('/[^a-z0-9_-]/i', '', (string)$slug);
    $stmt = $mysqli->prepare("SELECT * FROM boom_store_categories WHERE slug = ? AND deleted = 0 LIMIT 1");
    if (!$stmt) return array();
    $stmt->bind_param('s', $slug); $stmt->execute();
    $r = $stmt->get_result(); $row = $r ? $r->fetch_assoc() : null; $stmt->close();
    return $row ? storeCategoryConfig($row) : array();
}
function storeGetPackage($id){
    global $mysqli;
    $id = (int)$id;
    $stmt = $mysqli->prepare("SELECT p.*, c.enabled AS category_enabled, c.visible AS category_visible, c.config_json AS category_config_json FROM boom_store_packages p LEFT JOIN boom_store_categories c ON c.slug = p.category_slug AND c.deleted = 0 WHERE p.id = ? LIMIT 1");
    if (!$stmt) return array();
    $stmt->bind_param('i', $id); $stmt->execute(); $r = $stmt->get_result(); $row = $r ? $r->fetch_assoc() : null; $stmt->close();
    if ($row) {
        $row = storePackageConfig($row);
        $row['category_config'] = storeJsonDecode($row['category_config_json'], array());
    }
    return $row ? $row : array();
}
function storeCanSeePackage($pkg, $rank){
    $c = isset($pkg['config']) ? $pkg['config'] : array();
    return !empty($pkg['visible']) && storeRankAllowed(isset($c['visible_ranks']) ? $c['visible_ranks'] : array(), $rank);
}
function storeCanBuyPackage($pkg, $rank){
    $category = isset($pkg['category_config']) && is_array($pkg['category_config']) ? $pkg['category_config'] : array();
    $package = isset($pkg['config']) && is_array($pkg['config']) ? $pkg['config'] : array();
    return storeCanSeePackage($pkg, $rank)
        && !empty($pkg['enabled'])
        && !empty($pkg['category_enabled'])
        && storeRankAllowed(isset($package['buy_ranks']) ? $package['buy_ranks'] : array(), $rank)
        && storeRankAllowed(isset($category['buy_ranks']) ? $category['buy_ranks'] : array(), $rank);
}
function storePublicPackage($pkg, $rank){
    $canBuy = storeCanBuyPackage($pkg, $rank);
    $available = array();
    if (!empty($pkg['cash_enabled'])) $available[] = 'cash';
    if (!empty($pkg['gold_enabled']) && (int)$pkg['gold_cost'] > 0) $available[] = 'gold';
    if (!empty($pkg['ruby_enabled']) && (int)$pkg['ruby_cost'] > 0) $available[] = 'ruby';
    return array(
        'id'=>(int)$pkg['id'], 'key'=>$pkg['package_key'], 'category'=>$pkg['category_slug'],
        'section'=>$pkg['section_name'], 'name'=>$pkg['name'], 'description'=>$pkg['description'],
        'kind'=>$pkg['product_type'], 'amount'=>(int)$pkg['amount'], 'cash_price'=>(float)$pkg['cash_price'],
        'currency'=>$pkg['currency'], 'gold_cost'=>(int)$pkg['gold_cost'], 'ruby_cost'=>(int)$pkg['ruby_cost'],
        'cash_enabled'=>(int)$pkg['cash_enabled'], 'gold_enabled'=>(int)$pkg['gold_enabled'], 'ruby_enabled'=>(int)$pkg['ruby_enabled'],
        'enabled'=>(int)$pkg['enabled'], 'visible'=>(int)$pkg['visible'], 'popular'=>(int)$pkg['popular'],
        'badge_text'=>$pkg['badge_text'], 'discount_text'=>$pkg['discount_text'], 'icon'=>$pkg['icon_path'],
        'icon_url'=>storeIconUrl($pkg['icon_path']), 'rgb'=>$pkg['rgb'], 'grant_type'=>$pkg['grant_type'],
        'grant_value'=>(int)$pkg['grant_value'], 'can_buy'=>$canBuy ? 1 : 0,
        'available_methods'=>$available, 'gift_enabled'=>!empty($pkg['config']['gift_enabled']) && !empty(storeSettings()['gift_enabled']) ? 1 : 0,
        'config'=>$pkg['config'], 'purchase'=>array('allow_multiple'=>!empty($pkg['config']['allow_multiple'])?1:0,'min_quantity'=>max(1,(int)(isset($pkg['config']['min_quantity'])?$pkg['config']['min_quantity']:1)),'max_quantity'=>max(1,(int)(isset($pkg['config']['max_quantity'])?$pkg['config']['max_quantity']:1)),'gift_min_quantity'=>max(1,(int)(isset($pkg['config']['gift_min_quantity'])?$pkg['config']['gift_min_quantity']:1)),'gift_max_quantity'=>max(1,(int)(isset($pkg['config']['gift_max_quantity'])?$pkg['config']['gift_max_quantity']:1)))
    );
}
function storeUserBalances($userId){
    global $mysqli;
    $id = (int)$userId;
    $r = $mysqli->query("SELECT user_gold, user_ruby, user_level FROM boom_users WHERE user_id = '$id' LIMIT 1");
    if (!$r || !$r->num_rows) return array('coins'=>null,'gems'=>null,'levels'=>null,'likes'=>null,'available'=>0);
    $u = $r->fetch_assoc();
    $likes = 0;
    $lr = $mysqli->query("SELECT COUNT(id) AS total FROM boom_pro_like WHERE target = '$id'");
    if ($lr) { $x = $lr->fetch_assoc(); $likes = (int)$x['total']; }
    return array('coins'=>(int)$u['user_gold'], 'gems'=>(int)$u['user_ruby'], 'levels'=>(int)$u['user_level'], 'likes'=>$likes, 'available'=>1);
}
function storeAudit($action, $entity, $entityId, $before = array(), $after = array()){
    global $mysqli, $data;
    $admin = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $a = json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $b = json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $stmt = $mysqli->prepare("INSERT INTO boom_store_logs (admin_id, action_name, entity_name, entity_id, before_json, after_json, created_at) VALUES (?,?,?,?,?,?,?)");
    if ($stmt) { $now=time(); $stmt->bind_param('ississi', $admin, $action, $entity, $entityId, $a, $b, $now); $stmt->execute(); $stmt->close(); }
}
function storeMethodRows(){
    global $mysqli;
    $out=array(); $q=$mysqli->query("SELECT * FROM boom_store_methods ORDER BY sort_order ASC, id ASC");
    if($q){ while($r=$q->fetch_assoc()){ $r['config']=storeJsonDecode($r['config_json'],array()); unset($r['config_json']); $out[]=$r; } }
    return $out;
}
function storeMethodAllowed($method, $pkg, $rank){
    if (empty($method['enabled'])) return false;
    $cfg = isset($method['config']) ? $method['config'] : storeJsonDecode($method['config_json'], array());
    if (!storeRankAllowed(isset($cfg['allowed_ranks']) ? $cfg['allowed_ranks'] : array(), $rank)) return false;
    if (!empty($cfg['categories']) && !in_array($pkg['category_slug'], $cfg['categories'], true)) return false;
    if (!empty($cfg['package_keys']) && !in_array($pkg['package_key'], $cfg['package_keys'], true)) return false;
    if (!empty($cfg['currencies']) && !in_array($pkg['currency'], $cfg['currencies'], true)) return false;
    return true;
}
function storeWriteWalletConsoleLog($buyerId, $recipientId, $method, $cost, $packageName, $orderNo){
    global $mysqli, $data;
    $buyerId=(int)$buyerId; $recipientId=(int)$recipientId;
    if($buyerId<=0 || $recipientId<=0 || !in_array($method,array('gold','ruby'),true)) return false;
    $unit=$method==='gold'?'نقود الشات':'ياقوت الشات';
    $safeName=htmlspecialchars((string)$packageName,ENT_QUOTES,'UTF-8');
    $safeOrder=htmlspecialchars((string)$orderNo,ENT_QUOTES,'UTF-8');
    $text='عملية متجر CodyChat: %hunter% اشترى '.$safeName.' باستخدام '.$unit.' بقيمة '.number_format((int)$cost).'. المستلم: %target% — الطلب '.$safeOrder;
    $text=mb_substr($text,0,390,'UTF-8');
    $hunter=$buyerId; $target=$recipientId; $room=isset($data['user_roomid'])?(int)$data['user_roomid']:0;
    $ctype='custom'; $rank=0; $delay=0; $reason=''; $custom=(string)$orderNo; $custom2=(string)((int)$cost); $now=time();
    $st=$mysqli->prepare("INSERT INTO boom_console (hunter,target,room,ctype,crank,delay,reason,ctext,custom,custom2,cdate) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    if(!$st) return false;
    $st->bind_param('iiisiissssi',$hunter,$target,$room,$ctype,$rank,$delay,$reason,$text,$custom,$custom2,$now);
    $ok=$st->execute(); $st->close();
    return $ok;
}

function storeOutboxAdd($orderId, $recipientId, $actorId, $message, $kind){
    global $mysqli;
    $stmt=$mysqli->prepare("INSERT IGNORE INTO boom_store_outbox (order_id, recipient_id, actor_id, message_text, notice_kind, delivered, created_at) VALUES (?,?,?,?,?,0,?)");
    if(!$stmt) return false;
    $now=time(); $stmt->bind_param('iiissi',$orderId,$recipientId,$actorId,$message,$kind,$now);
    $ok=$stmt->execute(); $stmt->close(); return $ok;
}
function storeDeliverOutbox(){
    global $mysqli;
    $q=$mysqli->query("SELECT id FROM boom_store_outbox WHERE delivered = 0 ORDER BY id ASC LIMIT 30");
    if(!$q) return;
    while($r=$q->fetch_assoc()){
        $id=(int)$r['id'];
        $mysqli->begin_transaction();
        $st=$mysqli->prepare("SELECT * FROM boom_store_outbox WHERE id = ? AND delivered = 0 FOR UPDATE");
        if(!$st){ $mysqli->rollback(); continue; }
        $st->bind_param('i',$id); $st->execute(); $rr=$st->get_result(); $n=$rr?$rr->fetch_assoc():null; $st->close();
        if(!$n){ $mysqli->commit(); continue; }
        $notifier=(int)$n['actor_id']; $notified=(int)$n['recipient_id']; $date=time(); $sourceid=(int)$n['order_id'];
        $custom=$mysqli->real_escape_string($n['message_text']);
        $icon=$n['notice_kind']==='gift'?'gift':($n['notice_kind']==='ruby'?'ruby':($n['notice_kind']==='gold'?'gold':($n['notice_kind']==='purchase'?'level':'level')));
        $sql="INSERT INTO boom_notification (notifier,notified,notify_type,notify_date,notify_source,notify_id,notify_rank,notify_delay,notify_reason,notify_custom,notify_custom2,notify_icon,notify_class,notify_data) VALUES ($notifier,$notified,'custom',$date,'store',$sourceid,0,0,'','$custom','','{$icon}','','')";
        $ok=$mysqli->query($sql);
        if($ok) $ok=$mysqli->query("UPDATE boom_store_outbox SET delivered = 1, delivered_at = '$date' WHERE id = '$id' AND delivered = 0");
        if($ok && $mysqli->affected_rows===1) $ok=$mysqli->query("UPDATE boom_users SET naction = naction + 1 WHERE user_id = '$notified'");
        else $ok=false;
        if($ok){
            $mysqli->commit();
            if(function_exists('redisUpdateNotify')) redisUpdateNotify($notified);
            if(function_exists('redisUpdateUser')) redisUpdateUser($notified);
        } else { $mysqli->rollback(); }
    }
}
function storePackageSnapshot($pkg){
    return array(
        'id'=>(int)$pkg['id'],'key'=>$pkg['package_key'],'name'=>$pkg['name'],'description'=>$pkg['description'],
        'category_slug'=>$pkg['category_slug'],'product_type'=>$pkg['product_type'],'amount'=>(int)$pkg['amount'],
        'cash_price'=>(float)$pkg['cash_price'],'currency'=>$pkg['currency'],'gold_cost'=>(int)$pkg['gold_cost'],
        'ruby_cost'=>(int)$pkg['ruby_cost'],'grant_type'=>$pkg['grant_type'],'grant_value'=>(int)$pkg['grant_value'],
        'icon_path'=>$pkg['icon_path'],'config'=>isset($pkg['config'])?$pkg['config']:array()
    );
}
function storePreparePurchasePackage($pkg, $quantity, $isGift){
    $cfg=isset($pkg['config'])&&is_array($pkg['config'])?$pkg['config']:array();
    $quantity=max(1,(int)$quantity);
    $allowMultiple=!empty($cfg['allow_multiple']) && $pkg['product_type']!=='rank';
    $min=$allowMultiple?max(1,min(1000,(int)(isset($cfg['min_quantity'])?$cfg['min_quantity']:1))):1;
    $max=$allowMultiple?max($min,min(1000,(int)(isset($cfg['max_quantity'])?$cfg['max_quantity']:1))):1;
    if($isGift){
        $giftMin=max(1,min(1000,(int)(isset($cfg['gift_min_quantity'])?$cfg['gift_min_quantity']:$min)));
        $giftMax=max($giftMin,min(1000,(int)(isset($cfg['gift_max_quantity'])?$cfg['gift_max_quantity']:$max)));
        $min=max($min,$giftMin); $max=min($max,$giftMax);
    }
    if($quantity<$min || $quantity>$max) return array(false,'الكمية المطلوبة خارج الحدود التي حددها المسؤول');
    if($quantity>1 && !$allowMultiple) return array(false,'هذه الباقة لا تسمح بتكرار الشراء في طلب واحد');
    $out=$pkg;
    $out['amount']=(int)$pkg['amount']*$quantity;
    $out['cash_price']=(float)$pkg['cash_price']*$quantity;
    $out['gold_cost']=(int)$pkg['gold_cost']*$quantity;
    $out['ruby_cost']=(int)$pkg['ruby_cost']*$quantity;
    if($out['amount']>1000000000 || $out['cash_price']>1000000000000 || $out['gold_cost']>1000000000 || $out['ruby_cost']>1000000000) return array(false,'الكمية الإجمالية تتجاوز الحد المسموح');
    if($out['product_type']==='likes' && $out['amount']>25000) return array(false,'إجمالي الإعجابات في الطلب يتجاوز الحد التشغيلي المسموح');
    return array(true,$out);
}
function storeApplyProduct($snapshot, $recipientId){
    global $mysqli, $setting, $data;
    $uid=(int)$recipientId; $amount=(int)$snapshot['amount']; $kind=$snapshot['product_type'];
    if($uid<=0 || $amount<0) return array(false,'بيانات المنتج أو المستلم غير صالحة');
    if($kind==='gold'){
        $st=$mysqli->prepare("UPDATE boom_users SET user_gold = user_gold + ? WHERE user_id = ? AND user_delete = 0");
        if(!$st) return array(false,'تعذر تحديث رصيد النقود'); $st->bind_param('ii',$amount,$uid); $st->execute(); $ok=$st->affected_rows===1; $st->close();
        return array($ok,$ok?'تمت إضافة النقود':'تعذر إضافة النقود');
    }
    if($kind==='ruby'){
        $st=$mysqli->prepare("UPDATE boom_users SET user_ruby = user_ruby + ? WHERE user_id = ? AND user_delete = 0");
        if(!$st) return array(false,'تعذر تحديث رصيد الياقوت'); $st->bind_param('ii',$amount,$uid); $st->execute(); $ok=$st->affected_rows===1; $st->close();
        return array($ok,$ok?'تمت إضافة الجواهر':'تعذر إضافة الجواهر');
    }
    if($kind==='levels'){
        if(!function_exists('useLevel') || !useLevel() || !function_exists('canLevel')) return array(false,'نظام المستويات الأصلي في الشات غير متاح حالياً');
        $check=$mysqli->query("SELECT user_id,user_name,user_rank,user_bot,user_delete FROM boom_users WHERE user_id = '$uid' AND user_delete = 0 LIMIT 1");
        if(!$check || !$check->num_rows || !canLevel($check->fetch_assoc())) return array(false,'هذا الحساب غير مؤهل لاكتساب المستويات وفق نظام الشات');
        $st=$mysqli->prepare("UPDATE boom_users SET user_level = user_level + ? WHERE user_id = ? AND user_delete = 0");
        if(!$st) return array(false,'تعذر تحديث المستوى'); $st->bind_param('ii',$amount,$uid); $st->execute(); $ok=$st->affected_rows===1; $st->close();
        return array($ok,$ok?'تمت إضافة المستويات':'تعذر إضافة المستويات');
    }
    if($kind==='likes'){
        $systemId=isset($setting['system_id'])?(int)$setting['system_id']:0;
        if($systemId<=0 || $amount<=0 || $amount>25000) return array(false,'إعداد مصدر الإعجابات غير صالح أو الكمية تتجاوز الحد');
        $chunk=500; $left=$amount; $now=time();
        while($left>0){
            $take=min($chunk,$left); $vals=array();
            for($i=0;$i<$take;$i++) $vals[]="($systemId,$uid,$now)";
            if(!$mysqli->query("INSERT INTO boom_pro_like (hunter,target,like_date) VALUES ".implode(',',$vals))) return array(false,'تعذر إضافة الإعجابات');
            $left-=$take;
        }
        return array(true,'تمت إضافة الإعجابات');
    }
    if($kind==='rank'){
        $grantType=isset($snapshot['grant_type'])?$snapshot['grant_type']:'none'; $grant=(int)(isset($snapshot['grant_value'])?$snapshot['grant_value']:0);
        if($grantType==='system_rank'){
            if($grant<1 || $grant>998 || $grant===69) return array(false,'لم يتم ربط هذه الباقة بقوة رتبة CodyChat صحيحة');
            $current=$mysqli->query("SELECT user_rank FROM boom_users WHERE user_id='$uid' AND user_delete=0 LIMIT 1");
            if(!$current || !$current->num_rows) return array(false,'المستلم غير موجود');
            if((int)$current->fetch_assoc()['user_rank'] >= $grant) return array(false,'رتبة العضو الحالية مساوية أو أعلى من هذه الباقة');
            $st=$mysqli->prepare("UPDATE boom_users SET user_rank = ?, user_action = user_action + 1 WHERE user_id = ? AND user_delete = 0");
            if(!$st) return array(false,'تعذر تفعيل رتبة العضو'); $st->bind_param('ii',$grant,$uid); $st->execute(); $ok=$st->affected_rows===1; $st->close();
            if($ok && function_exists('redisUpdateUser')) redisUpdateUser($uid);
            return array($ok,$ok?'تم تفعيل رتبة الشات':'تعذر تفعيل رتبة الشات');
        }
        if($grantType==='room_rank'){
            if(!function_exists('roomRankList') || !in_array($grant,roomRankList(),true) || $grant<=0 || $grant===9) return array(false,'لم يتم ربط هذه الباقة برتبة غرفة صحيحة');
            $ur=$mysqli->query("SELECT user_roomid FROM boom_users WHERE user_id = '$uid' AND user_delete = 0 LIMIT 1");
            if(!$ur || !$ur->num_rows) return array(false,'المستلم غير موجود'); $room=(int)$ur->fetch_assoc()['user_roomid'];
            if($room<=0) return array(false,'يجب أن يكون المستلم داخل غرفة حتى يتم تفعيل رتبتها');
            $currentRole=$mysqli->query("SELECT user_role FROM boom_users WHERE user_id='$uid' AND user_roomid='$room' LIMIT 1");
            if(!$currentRole || !$currentRole->num_rows) return array(false,'تعذر تحديد رتبة الغرفة الحالية');
            if((int)$currentRole->fetch_assoc()['user_role'] >= $grant) return array(false,'رتبة الغرفة الحالية مساوية أو أعلى من هذه الباقة');
            $st=$mysqli->prepare("UPDATE boom_users SET user_role = ?, user_action = user_action + 1 WHERE user_id = ? AND user_roomid = ?");
            if(!$st) return array(false,'تعذر تفعيل رتبة الغرفة'); $st->bind_param('iii',$grant,$uid,$room); $st->execute(); $ok=$st->affected_rows===1; $st->close();
            if($ok && function_exists('redisUpdateUser')) redisUpdateUser($uid);
            return array($ok,$ok?'تم تفعيل رتبة الغرفة':'تعذر تفعيل رتبة الغرفة');
        }
        return array(false,'لم يحدد المسؤول رتبة CodyChat التي تمنحها هذه الباقة بعد');
    }
    return array(false,'نوع المنتج غير مدعوم');
}
function storeGiftAllowed($buyer, $recipient, $pkg, $quantity=1){
    global $mysqli;
    $s=storeSettings(); $pc=isset($pkg['config'])?$pkg['config']:array();
    if(empty($s['gift_enabled']) || empty($pc['gift_enabled'])) return array(false,'الإهداء غير متاح لهذه الباقة');
    if(!empty($s['prevent_self_gift']) && (int)$buyer===(int)$recipient) return array(false,'لا يمكن إهداء الباقة إلى نفسك');
    if((int)$recipient<=0) return array(false,'المستلم غير صالح');
    $giftMin=max(1,(int)(isset($pc['gift_min_quantity'])?$pc['gift_min_quantity']:1));
    $giftMax=max($giftMin,(int)(isset($pc['gift_max_quantity'])?$pc['gift_max_quantity']:1000));
    if((int)$quantity<$giftMin || (int)$quantity>$giftMax) return array(false,'كمية الإهداء خارج الحدود المسموحة لهذه الباقة');
    if(empty($s['gift_allow_nonfriend']) && (int)$buyer!==(int)$recipient){
        $friend=$mysqli->query("SELECT id FROM boom_friends WHERE ((hunter='".(int)$buyer."' AND target='".(int)$recipient."') OR (hunter='".(int)$recipient."' AND target='".(int)$buyer."')) AND fstatus='3' LIMIT 1");
        if(!$friend || !$friend->num_rows) return array(false,'الإهداء متاح للأصدقاء فقط');
    }
    $r=$mysqli->query("SELECT user_id,user_delete,user_status,user_banned,user_kick,user_bot FROM boom_users WHERE user_id = '".(int)$recipient."' LIMIT 1");
    if(!$r || !$r->num_rows) return array(false,'المستلم غير موجود'); $u=$r->fetch_assoc();
    if((int)$u['user_delete']!==0 || (int)$u['user_banned']>time() || (int)$u['user_kick']>time() || (int)$u['user_bot']>0) return array(false,'هذا الحساب غير مؤهل لاستقبال الهدايا');
    $daily=(int)$s['gift_daily_limit']; $monthly=(int)$s['gift_monthly_limit']; $wait=(int)$s['gift_wait_minutes'];
    if(isset($pc['gift_daily_limit']) && (int)$pc['gift_daily_limit']>0) $daily=(int)$pc['gift_daily_limit'];
    if(isset($pc['gift_monthly_limit']) && (int)$pc['gift_monthly_limit']>0) $monthly=(int)$pc['gift_monthly_limit'];
    if(isset($pc['gift_wait_minutes']) && (int)$pc['gift_wait_minutes']>0) $wait=(int)$pc['gift_wait_minutes'];
    $buyer=(int)$buyer; $today=strtotime('today'); $month=strtotime(date('Y-m-01'));
    if($daily>0){ $q=$mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE user_id = '$buyer' AND is_gift = 1 AND execution_status = 'completed' AND created_at >= '$today'"); if($q && (int)$q->fetch_assoc()['c'] >= $daily) return array(false,'وصلت إلى الحد اليومي للإهداءات'); }
    if($monthly>0){ $q=$mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE user_id = '$buyer' AND is_gift = 1 AND execution_status = 'completed' AND created_at >= '$month'"); if($q && (int)$q->fetch_assoc()['c'] >= $monthly) return array(false,'وصلت إلى الحد الشهري للإهداءات'); }
    if($wait>0){ $since=time()-($wait*60); $q=$mysqli->query("SELECT id FROM boom_store_orders WHERE user_id = '$buyer' AND is_gift = 1 AND execution_status = 'completed' AND created_at >= '$since' LIMIT 1"); if($q && $q->num_rows) return array(false,'يرجى الانتظار قبل إرسال هدية أخرى'); }
    return array(true,'مسموح');
}
function storeCanUserBuy($pkg, $user){
    $rank = (int)$user['user_rank'];
    if (!storeCanOpen($user)) return false;
    $category = storeGetCategory($pkg['category_slug']);
    if (!$category || empty($category['visible']) || empty($category['enabled'])) return false;
    if (!storeRankAllowed(isset($category['config']['visible_ranks']) ? $category['config']['visible_ranks'] : array(), $rank)) return false;
    if (!isset($pkg['category_config']) || !is_array($pkg['category_config'])) $pkg['category_config'] = $category['config'];
    if (!isset($pkg['category_enabled'])) $pkg['category_enabled'] = (int)$category['enabled'];
    return storeCanSeePackage($pkg, $rank) && storeCanBuyPackage($pkg, $rank);
}
function storeCreateRequestKey(){
    try { return bin2hex(random_bytes(18)); } catch(Exception $e) { return sha1(uniqid((string)mt_rand(),true)); }
}
function storeInsertOrder($buyerId,$recipientId,$pkg,$method,$isGift,$requestKey,$cashMethod=''){
    global $mysqli,$data;
    $pkgId=(int)$pkg['id']; $qty=(int)$pkg['amount'];
    $snapshot=json_encode(storePackageSnapshot($pkg),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $orderNo='ST'.date('ymdHis').strtoupper(substr(storeCreateRequestKey(),0,8));
    $currency=$method==='cash'?$pkg['currency']:$method;
    $amount=$method==='cash'?(float)$pkg['cash_price']:($method==='gold'?(int)$pkg['gold_cost']:(int)$pkg['ruby_cost']);
    $status=$method==='cash'?'pending_payment':'processing'; $paymentStatus=$method==='cash'?'pending':'paid'; $executionStatus='pending';
    $now=time();
    $sql="INSERT INTO boom_store_orders (order_no,request_key,user_id,recipient_id,package_id,package_snapshot,quantity,payment_method,payment_channel,currency,price_amount,is_gift,payment_status,execution_status,status,created_at) VALUES ('".$mysqli->real_escape_string($orderNo)."','".$mysqli->real_escape_string($requestKey)."',$buyerId,$recipientId,$pkgId,'".$mysqli->real_escape_string($snapshot)."',$qty,'".$mysqli->real_escape_string($method)."','".$mysqli->real_escape_string($cashMethod)."','".$mysqli->real_escape_string($currency)."',$amount,$isGift,'$paymentStatus','$executionStatus','$status',$now)";
    if(!$mysqli->query($sql)){
        if($mysqli->errno===1062){
            $k=$mysqli->real_escape_string($requestKey); $q=$mysqli->query("SELECT * FROM boom_store_orders WHERE request_key='$k' LIMIT 1");
            if($q && $q->num_rows){
                $old=$q->fetch_assoc();
                $same=(int)$old['user_id']===(int)$buyerId && (int)$old['recipient_id']===(int)$recipientId && (int)$old['package_id']===$pkgId
                    && (string)$old['payment_method']===(string)$method && (string)$old['payment_channel']===(string)$cashMethod && (int)$old['quantity']===$qty;
                if($same) return array(true,$old,true);
                return array(false,'معرف الطلب مستخدم مسبقاً لعملية مختلفة');
            }
        }
        return array(false,'تعذر حفظ الطلب');
    }
    $id=(int)$mysqli->insert_id;
    return array(true,array('id'=>$id,'order_no'=>$orderNo,'request_key'=>$requestKey,'payment_method'=>$method,'payment_channel'=>$cashMethod,'currency'=>$currency,'price_amount'=>$amount,'status'=>$status,'payment_status'=>$paymentStatus,'execution_status'=>$executionStatus,'package_snapshot'=>$snapshot,'user_id'=>$buyerId,'recipient_id'=>$recipientId,'package_id'=>$pkgId,'quantity'=>$qty,'is_gift'=>$isGift),false);
}
function storeCompleteCashOrder($orderId){
    global $mysqli,$setting;
    $orderId=(int)$orderId; if($orderId<=0) return array(false,'رقم الطلب غير صالح');
    $mysqli->begin_transaction();
    $q=$mysqli->query("SELECT * FROM boom_store_orders WHERE id = '$orderId' FOR UPDATE");
    if(!$q || !$q->num_rows){ $mysqli->rollback(); return array(false,'الطلب غير موجود'); }
    $order=$q->fetch_assoc();
    if($order['execution_status']==='completed'){ $mysqli->commit(); return array(true,'تم تنفيذ الطلب سابقا'); }
    if($order['payment_status']!=='paid'){ $mysqli->rollback(); return array(false,'يجب تأكيد وصول الدفع أولا'); }
    $snap=storeJsonDecode($order['package_snapshot'],array());
    if(empty($snap)){ $mysqli->rollback(); return array(false,'بيانات المنتج المحفوظة غير صالحة'); }
    $result=storeApplyProduct($snap,(int)$order['recipient_id']);
    if(!$result[0]){
        $errorText=$result[1];
        $mysqli->rollback();
        $err=$mysqli->real_escape_string($errorText);
        $mysqli->query("UPDATE boom_store_orders SET execution_status='failed', status='failed_execution', execution_error='$err' WHERE id='$orderId' AND execution_status <> 'completed'");
        return array(false,$errorText);
    }
    $now=time(); $mysqli->query("UPDATE boom_store_orders SET execution_status='completed', status='completed', executed_at='$now', execution_error='' WHERE id='$orderId'");
    $buyer=(int)$order['user_id']; $recipient=(int)$order['recipient_id']; $isGift=(int)$order['is_gift'];
    $qty=(int)$order['quantity']; $name=htmlspecialchars(isset($snap['name'])?$snap['name']:'المنتج',ENT_QUOTES,'UTF-8');
    $senderName='عضو الشات'; $recipientName='العضو';
    $sr=$mysqli->query("SELECT user_name FROM boom_users WHERE user_id='$buyer' LIMIT 1"); if($sr && $sr->num_rows) $senderName=htmlspecialchars($sr->fetch_assoc()['user_name'],ENT_QUOTES,'UTF-8');
    $rr=$mysqli->query("SELECT user_name FROM boom_users WHERE user_id='$recipient' LIMIT 1"); if($rr && $rr->num_rows) $recipientName=htmlspecialchars($rr->fetch_assoc()['user_name'],ENT_QUOTES,'UTF-8');
    $unit=$snap['product_type']==='levels'?'مستوى':($snap['product_type']==='likes'?'إعجاب':($snap['product_type']==='ruby'?'جوهرة':($snap['product_type']==='gold'?'نقود':'رتبة')));
    $amountText=number_format((float)$order['price_amount']).' '.($order['currency']==='USD'?'USD':($order['currency']==='SAR'?'SAR':$order['currency']));
    if($isGift){
        $message="أهدى لك {$senderName} {$name} (الكمية: ".number_format($qty)." {$unit}). ألف مبروك، نتمنى لك المزيد من التميز!";
        $noticeOk=storeOutboxAdd($orderId,$recipient,$buyer,$message,'gift');
        $noticeOk=storeOutboxAdd($orderId,$buyer,$buyer,"تم تنفيذ إهداء {$name} إلى {$recipientName} بنجاح. قيمة الطلب: {$amountText}. شكراً لك على هديتك الجميلة!",'gift') && $noticeOk;
    } else {
        $noticeOk=storeOutboxAdd($orderId,$buyer,$buyer,"ألف مبروك! تم تنفيذ طلبك بنجاح وإضافة {$name} إلى حسابك. الكمية المضافة: ".number_format($qty)." {$unit}. المبلغ: {$amountText}.",'purchase');
    }
    if(!$noticeOk){
        $mysqli->rollback();
        $err=$mysqli->real_escape_string('تعذر حفظ إشعار العملية في صندوق الإشعارات');
        $mysqli->query("UPDATE boom_store_orders SET execution_status='failed', status='failed_execution', execution_error='$err' WHERE id='$orderId' AND execution_status <> 'completed'");
        return array(false,'تم إيقاف اعتماد الطلب لأن إشعار العملية لم يُحفظ؛ يمكنك إعادة التنفيذ من الإدارة');
    }
    $mysqli->commit();
    if(function_exists('redisUpdateUser')){ redisUpdateUser($buyer); redisUpdateUser($recipient); }
    storeDeliverOutbox();
    return array(true,'تم تنفيذ الطلب بنجاح');
}
function storeInternalPurchase($pkgId,$method,$recipientId,$requestKey,$quantity=1){
    global $mysqli,$data,$setting;
    $buyer=(int)$data['user_id']; $pkg=storeGetPackage($pkgId);
    if(!$pkg || !storeCanUserBuy($pkg,$data)) return array(false,'الباقة غير متاحة أو لا تملك صلاحية شرائها');
    if(!in_array($method,array('gold','ruby'),true)) return array(false,'طريقة الشراء الداخلي غير صالحة');
    if($pkg['product_type']==='rank' && ($pkg['grant_type']==='none' || (int)$pkg['grant_value']<=0)) return array(false,'لم يربط المسؤول هذه الباقة بقوة رتبة CodyChat بعد');
    $isGift=(int)$recipientId!==$buyer; $prepared=storePreparePurchasePackage($pkg,$quantity,$isGift); if(!$prepared[0]) return $prepared; $pkg=$prepared[1];
    if($method==='gold' && (empty($pkg['gold_enabled']) || (int)$pkg['gold_cost']<=0)) return array(false,'الشراء بالذهب غير متاح لهذه الباقة');
    if($method==='ruby' && (empty($pkg['ruby_enabled']) || (int)$pkg['ruby_cost']<=0)) return array(false,'الشراء بالياقوت غير متاح لهذه الباقة');
    if(!preg_match('/^[A-Za-z0-9_-]{16,80}$/',(string)$requestKey)) return array(false,'معرف العملية غير صالح');
    if($isGift){ $g=storeGiftAllowed($buyer,$recipientId,$pkg,$quantity); if(!$g[0]) return $g; }
    $cost=$method==='gold'?(int)$pkg['gold_cost']:(int)$pkg['ruby_cost'];
    $mysqli->begin_transaction();
    $key=$mysqli->real_escape_string($requestKey); $dupe=$mysqli->query("SELECT * FROM boom_store_orders WHERE request_key='$key' LIMIT 1 FOR UPDATE");
    if($dupe && $dupe->num_rows){
        $old=$dupe->fetch_assoc();
        $same=(int)$old['user_id']===$buyer && (int)$old['recipient_id']===(int)$recipientId && (int)$old['package_id']===(int)$pkg['id']
            && (string)$old['payment_method']===$method && (int)$old['quantity']===(int)$pkg['amount'];
        $done=$same && $old['execution_status']==='completed'; $mysqli->commit();
        if(!$same) return array(false,'معرف العملية مستخدم مسبقاً لعملية مختلفة');
        return array($done,$done?'تم تنفيذ العملية سابقا':'الطلب موجود بالفعل');
    }
    $now=time(); $balanceCol=$method==='gold'?'user_gold':'user_ruby';
    $deduct=$mysqli->query("UPDATE boom_users SET $balanceCol = $balanceCol - $cost WHERE user_id = '$buyer' AND $balanceCol >= $cost AND user_delete = 0");
    if(!$deduct || $mysqli->affected_rows!==1){ $mysqli->rollback(); return array(false,'رصيدك غير كاف أو تعذر التحقق منه'); }
    $ins=storeInsertOrder($buyer,(int)$recipientId,$pkg,$method,$isGift,$requestKey,'');
    if(!$ins[0]){ $mysqli->rollback(); return array(false,is_string($ins[1])?$ins[1]:'تعذر إنشاء الطلب'); }
    if(!empty($ins[2])){ $old=$ins[1]; $mysqli->rollback(); return array(isset($old['execution_status']) && $old['execution_status']==='completed',isset($old['execution_status']) && $old['execution_status']==='completed'?'تم تنفيذ العملية سابقا':'العملية موجودة بالفعل وقيد المعالجة'); }
    $order=$ins[1]; $orderId=(int)$order['id'];
    $snap=storePackageSnapshot($pkg); $grant=storeApplyProduct($snap,(int)$recipientId);
    if(!$grant[0]){ $mysqli->rollback(); return array(false,$grant[1]); }
    $newBalanceQ=$mysqli->query("SELECT $balanceCol AS balance FROM boom_users WHERE user_id='$buyer' LIMIT 1"); $remaining=$newBalanceQ?(int)$newBalanceQ->fetch_assoc()['balance']:0;
    $mysqli->query("UPDATE boom_store_orders SET payment_status='paid', execution_status='completed', status='completed', executed_at='$now', balance_after='$remaining' WHERE id='$orderId'");
    if(!storeWriteWalletConsoleLog($buyer,(int)$recipientId,$method,$cost,$pkg['name'],$order['order_no'])){
        $mysqli->rollback();
        return array(false,'تعذر تسجيل العملية في سجل نظام الشات؛ لم يتم اعتماد الخصم أو الإضافة');
    }
    $buyerName=htmlspecialchars(isset($data['user_name'])?$data['user_name']:'عضو الشات',ENT_QUOTES,'UTF-8'); $name=htmlspecialchars($pkg['name'],ENT_QUOTES,'UTF-8'); $qty=(int)$pkg['amount']; $unit=$method==='gold'?'نقود الشات':'ياقوت الشات';
    $recipientName='العضو'; $rn=$mysqli->query("SELECT user_name FROM boom_users WHERE user_id='".(int)$recipientId."' LIMIT 1"); if($rn && $rn->num_rows) $recipientName=htmlspecialchars($rn->fetch_assoc()['user_name'],ENT_QUOTES,'UTF-8');
    $itemUnit=$pkg['product_type']==='levels'?'مستوى':($pkg['product_type']==='likes'?'إعجاب':($pkg['product_type']==='ruby'?'جوهرة':($pkg['product_type']==='gold'?'نقود':'رتبة')));
    if($isGift){
        $noticeOk=storeOutboxAdd($orderId,(int)$recipientId,$buyer,"أهدى لك {$buyerName} {$name} (الكمية: ".number_format($qty)." {$itemUnit}). ألف مبروك!",'gift');
        $noticeOk=storeOutboxAdd($orderId,$buyer,$buyer,"تم تنفيذ إهداء {$name} إلى {$recipientName} بنجاح. تم خصم ".number_format($cost)." {$unit}، ورصيدك المتبقي ".number_format($remaining).'.','gift') && $noticeOk;
    } else {
        $noticeOk=storeOutboxAdd($orderId,$buyer,$buyer,"ألف مبروك! تم تنفيذ طلبك بنجاح وإضافة {$name} إلى حسابك. الكمية المضافة: ".number_format($qty)." {$itemUnit}. تم خصم ".number_format($cost)." {$unit}، ورصيدك المتبقي ".number_format($remaining).'.','purchase');
    }
    if(!$noticeOk){ $mysqli->rollback(); return array(false,'تعذر حفظ إشعار العملية، لم يتم اعتماد الخصم أو الإضافة'); }
    $mysqli->commit();
    if(function_exists('redisUpdateUser')){ redisUpdateUser($buyer); redisUpdateUser((int)$recipientId); }
    storeDeliverOutbox();
    return array(true,array('order_no'=>$order['order_no'],'balance_after'=>$remaining,'message'=>'تم تنفيذ الشراء بنجاح'));
}
function storeCreateCashRequest($pkgId,$methodKey,$recipientId,$requestKey,$quantity=1){
    global $mysqli,$data;
    $buyer=(int)$data['user_id']; $pkg=storeGetPackage($pkgId);
    if(!$pkg || !storeCanUserBuy($pkg,$data) || empty($pkg['cash_enabled'])) return array(false,'الشراء النقدي غير متاح لهذه الباقة');
    if($pkg['product_type']==='rank' && ($pkg['grant_type']==='none' || (int)$pkg['grant_value']<=0)) return array(false,'لم يربط المسؤول هذه الباقة بقوة رتبة CodyChat بعد');
    $recipientId=(int)$recipientId; if($recipientId<=0) $recipientId=$buyer; $isGift=$recipientId!==$buyer;
    $prepared=storePreparePurchasePackage($pkg,$quantity,$isGift); if(!$prepared[0]) return $prepared; $pkg=$prepared[1];
    if(!preg_match('/^[A-Za-z0-9_-]{16,80}$/',(string)$requestKey)) return array(false,'معرف العملية غير صالح');
    $methods=storeMethodRows(); $method=null;
    foreach($methods as $m){ if($m['method_key']===$methodKey && storeMethodAllowed($m,$pkg,(int)$data['user_rank'])){ $method=$m; break; } }
    if(!$method) return array(false,'وسيلة الدفع غير متاحة لهذه الباقة أو لرتبتك');
    if($isGift){ $g=storeGiftAllowed($buyer,$recipientId,$pkg,$quantity); if(!$g[0]) return $g; }
    $ins=storeInsertOrder($buyer,$recipientId,$pkg,'cash',$isGift,$requestKey,$methodKey);
    if(!$ins[0]) return array(false,is_string($ins[1])?$ins[1]:'تعذر إنشاء الطلب');
    $order=$ins[1]; $cfg=isset($method['config'])?$method['config']:array();
    storeAudit('create_cash_order','order',(int)$order['id'],array(),array('order_no'=>$order['order_no'],'package'=>$pkg['package_key'],'method'=>$methodKey));
    return array(true,array('order_no'=>$order['order_no'],'order_id'=>(int)$order['id'],'amount'=>$pkg['cash_price'],'currency'=>$pkg['currency'],'method'=>$method['name'],'method_key'=>$methodKey,'method_config'=>$cfg,'quantity'=>(int)$pkg['amount'],'status'=>'pending_payment'));
}
function storeFindMembers($term,$limit=10){
    global $mysqli,$data;
    $term=trim((string)$term); if(mb_strlen($term,'UTF-8')<2) return array();
    $safe=$mysqli->real_escape_string($term); $uid=(int)$data['user_id'];
    $q=$mysqli->query("SELECT user_id,user_name,user_tumb,user_rank,user_role,user_roomid,user_status,user_bot,user_delete,user_banned,user_kick FROM boom_users WHERE user_delete=0 AND user_bot=0 AND user_id <> '$uid' AND user_name LIKE '%$safe%' ORDER BY user_name ASC LIMIT ".(int)$limit);
    $out=array(); if($q){ while($u=$q->fetch_assoc()){
        if((int)$u['user_banned']>time() || (int)$u['user_kick']>time()) continue;
        $out[]=array('id'=>(int)$u['user_id'],'name'=>$u['user_name'],'avatar'=>myAvatar($u['user_tumb']),'rank'=>(int)$u['user_rank'],'rank_name'=>rankTitle((int)$u['user_rank']));
    }} return $out;
}
?>
