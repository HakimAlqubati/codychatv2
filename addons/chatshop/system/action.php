<?php
$load_addons = 'chatshop';
require(__DIR__ . '/../../../system/config_addons.php');
require_once __DIR__ . '/bridge.php';
header('Content-Type: application/json; charset=utf-8');

function csReply($ok, $data = [], $message = ''){
    echo json_encode(['ok'=>(bool)$ok, 'data'=>$data, 'message'=>$message], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    die();
}

// Enforce the add-on's configured minimum rank on every API request, not only in the menu.
if(!boomAllow((int)($addons['addons_access'] ?? 0)) && !canManageAddons()){
    csReply(false, [], 'ليست لديك صلاحية الوصول إلى متجر الدردشة.');
}
function csDecode($raw, $fallback = []){
    $x = json_decode((string)$raw, true);
    return is_array($x) ? $x : $fallback;
}
function csJson($value){
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
function csSafeChoice($value, $depth = 0){
    if($depth > 4){ return []; }
    $out=[];
    foreach($value as $key=>$item){
        if(count($out) >= 40){ break; }
        $key=substr(preg_replace('/[^a-zA-Z0-9_.-]/','',(string)$key),0,60);
        if($key===''){ continue; }
        if(is_array($item)){
            $out[$key]=csSafeChoice($item,$depth+1);
        } elseif(is_bool($item) || is_null($item) || is_numeric($item)){
            $out[$key]=$item;
        } elseif(is_string($item)){
            $out[$key]=mb_substr($item,0,500);
        }
    }
    return $out;
}
function csCanonicalValue($value){
    if(!is_array($value)){ return $value; }
    $isList=array_keys($value)===range(0,count($value)-1);
    if(!$isList){ ksort($value,SORT_STRING); }
    foreach($value as $k=>$v){ $value[$k]=csCanonicalValue($v); }
    return $value;
}
function csChoiceScopeKey($choice){
    $canonical=csCanonicalValue(is_array($choice)?$choice:[]);
    $json=json_encode($canonical,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
    return 'choice-'.substr(hash('sha256',(string)$json),0,40);
}
function csChoiceLabel($choice){
    if(!is_array($choice)){ return ''; }
    foreach(['selected_label','label','musicName','music_name','selectedOptionLabel'] as $key){
        if(isset($choice[$key]) && is_scalar($choice[$key])){
            $v=trim((string)$choice[$key]);
            if($v!==''){ return mb_substr($v,0,120); }
        }
    }
    foreach($choice as $key=>$value){
        if(preg_match('/(?:Id|_id)$/i',(string)$key) && is_scalar($value) && (string)$value!==''){
            return mb_substr((string)$value,0,120);
        }
    }
    return '';
}
function csFFmpegBinary(){
    static $binary=null;
    if($binary!==null){ return $binary; }
    $binary='';
    foreach(['/usr/bin/ffmpeg','/usr/local/bin/ffmpeg','/bin/ffmpeg'] as $candidate){
        if(is_file($candidate) && is_executable($candidate)){ $binary=$candidate; return $binary; }
    }
    $disabled=array_map('trim',explode(',',(string)ini_get('disable_functions')));
    if(function_exists('shell_exec') && !in_array('shell_exec',$disabled,true)){
        $found=trim((string)@shell_exec('command -v ffmpeg 2>/dev/null'));
        if($found!=='' && $found[0]==='/' && is_file($found) && is_executable($found)){ $binary=$found; }
    }
    return $binary;
}
function csFFprobeBinary(){
    static $binary=null;
    if($binary!==null){ return $binary; }
    $binary='';
    foreach(['/usr/bin/ffprobe','/usr/local/bin/ffprobe','/bin/ffprobe'] as $candidate){
        if(is_file($candidate) && is_executable($candidate)){ $binary=$candidate; return $binary; }
    }
    $disabled=array_map('trim',explode(',',(string)ini_get('disable_functions')));
    if(function_exists('shell_exec') && !in_array('shell_exec',$disabled,true)){
        $found=trim((string)@shell_exec('command -v ffprobe 2>/dev/null'));
        if($found!=='' && $found[0]==='/' && is_file($found) && is_executable($found)){ $binary=$found; }
    }
    return $binary;
}
function csFFprobeDuration($file){
    $binary=csFFprobeBinary();
    if($binary==='' || !function_exists('proc_open')){ return null; }
    $pipes=[];
    $proc=@proc_open([$binary,'-v','error','-show_entries','format=duration','-of','default=noprint_wrappers=1:nokey=1',$file],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
    if(!is_resource($proc)){ return null; }
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); fclose($pipes[2]);
    $status=proc_close($proc);
    if($status!==0 || !is_numeric(trim((string)$out))){ return null; }
    return (float)trim((string)$out);
}
function csAudit($action, $object = '', $target = 0, $details = []){
    global $mysqli, $data;
    $actor = (int)$data['user_id'];
    $target = (int)$target;
    $a = $mysqli->real_escape_string(substr((string)$action, 0, 60));
    $o = $mysqli->real_escape_string(substr((string)$object, 0, 120));
    $j = $mysqli->real_escape_string(csJson($details));
    $now = time();
    $mysqli->query("INSERT INTO boom_chatshop_audit (actor_id,target_user_id,action_key,object_key,detail_json,created_at) VALUES ('$actor','$target','$a','$o','$j','$now')");
}
function csProductByKey($key, $lock = false){
    global $mysqli;
    $key=(string)$key;
    if(in_array($key,['rank.special','rank.worthy','rank.kings','rank.vip','rank.legends','rank.greats','feature.create-room','addon.music','addon.custom'],true)){ return []; }
    $key = $mysqli->real_escape_string($key);
    $q = $mysqli->query("SELECT * FROM boom_chatshop_products WHERE product_key = '$key' LIMIT 1" . ($lock ? ' FOR UPDATE' : ''));
    return ($q && $q->num_rows) ? $q->fetch_assoc() : [];
}
function csRolesAllowed($json, $rank){
    $roles = csDecode($json, []);
    if(!$roles){ return true; }
    return in_array((int)$rank, array_map('intval', $roles), true);
}
function csRankFree($json, $rank){
    $roles = csDecode($json, []);
    return ($roles && in_array((int)$rank, array_map('intval', $roles), true));
}
function csProductPrice($product, $duration, $rank, $option = []){
    if($duration === 'once' && ($product['product_key'] ?? '') !== 'addon.special-msg'){ return false; }
    $durations = csDecode($product['duration_json'] ?? '', []);
    if(empty($durations[$duration])){ return false; }
    if(csRankFree($product['free_roles'] ?? '', $rank)){
        return ['amount'=>0, 'currency'=>'gold', 'free'=>true];
    }
    $buyRoles = csDecode($product['buy_roles'] ?? '', []);
    if(!$buyRoles || !in_array((int)$rank, array_map('intval', $buyRoles), true)){
        return false;
    }
    $prices = csDecode($product['prices_json'] ?? '', []);
    $rankKey=(string)(int)$rank;
    $entry=$prices['by_rank'][$rankKey][$duration] ?? $prices[$duration] ?? [];
    if(!empty($option['price_override'])){
        $override = csDecode($option['price_override'], []);
        if(isset($override['by_rank'][$rankKey][$duration]) && is_array($override['by_rank'][$rankKey][$duration])){
            $entry=$override['by_rank'][$rankKey][$duration];
        } elseif(isset($override[$duration]) && is_array($override[$duration])) {
            $entry=$override[$duration];
        }
    }
    if(!is_array($entry)){ return false; }
    foreach(['gold','ruby'] as $currency){
        if(isset($entry[$currency]) && is_numeric($entry[$currency]) && (int)$entry[$currency] >= 0){
            return ['amount'=>(int)$entry[$currency], 'currency'=>$currency, 'free'=>false];
        }
    }
    return false;
}
function csProductOptions($productId,$userId=0){
    global $mysqli;
    $id=(int)$productId; $uid=(int)$userId; $now=time();
    $ownedClause='';
    if($uid>0){
        $ownedClause=" OR EXISTS (SELECT 1 FROM boom_chatshop_entitlements e WHERE e.product_id=o.product_id AND e.user_id='$uid' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') AND (e.option_key='*' OR e.option_key=o.option_key))";
    }
    $q=$mysqli->query("SELECT o.option_key,o.option_label,o.option_data,o.price_override,o.asset_path,o.enabled FROM boom_chatshop_options o WHERE o.product_id='$id' AND (o.enabled=1$ownedClause) ORDER BY o.sort_order ASC,o.option_id ASC");
    $out=[];
    if($q){ while($r=$q->fetch_assoc()){ $r['option_data']=csDecode($r['option_data'],[]); $r['price_override']=csDecode($r['price_override'],[]); $r['enabled']=(int)$r['enabled']; $out[]=$r; } }
    return $out;
}
function csUserPurchases($uid){
    global $mysqli;
    $uid=(int)$uid; $now=time();
    $q=$mysqli->query("SELECT purchase_id,product_id,option_id,product_key,product_name_snapshot,option_snapshot,price,currency,duration_key,bought_at,starts_at,ends_at,status,meta_json FROM boom_chatshop_purchases WHERE user_id='$uid' ORDER BY purchase_id DESC LIMIT 250");
    $out=[];
    if($q){ while($r=$q->fetch_assoc()){
        $meta=csDecode($r['meta_json'] ?? '',[]); $r['option_key']=(string)($meta['selected_option_key'] ?? (($meta['option_key'] ?? '')==='*'?'':($meta['option_key'] ?? ''))); $r['choice']=is_array($meta['choice'] ?? null)?$meta['choice']:[]; unset($r['meta_json']);
        $r['active'] = ($r['status']==='active' && (empty($r['ends_at']) || (int)$r['ends_at']>$now));
        $out[]=$r;
    }}
    return $out;
}

function csSectionCanView($section,$rank,$config=null){
    if(!is_array($config)){ $config=csStoreConfig(); }
    $defaults=[
        'memberships'=>['title'=>'شراء العضويات','description'=>'أسبوعي · شهري · دائم','enabled'=>true,'min_rank'=>0],
        'addons'=>['title'=>'الإضافات','description'=>'إطارات، مرافق، خلفيات، تأثيرات','enabled'=>true,'min_rank'=>0],
        'features'=>['title'=>'الميزات','description'=>'لافتات، ألوان، توهج، وتأثيرات الاسم','enabled'=>true,'min_rank'=>0],
        'purchases'=>['title'=>'مشترياتي','description'=>'متابعة وإدارة مشترياتك','enabled'=>true,'min_rank'=>0],
    ];
    $item=$config['section_cards'][$section] ?? ($defaults[$section] ?? []);
    if(!$item || empty($item['enabled'])){ return false; }
    if(array_key_exists($section,$config['sections'] ?? []) && empty($config['sections'][$section])){ return false; }
    return (int)$rank >= max(0,min(100,(int)($item['min_rank'] ?? 0)));
}

function csStoreConfig(){
    global $mysqli;
    $q=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='store_config' LIMIT 1");
    $defaults=['title'=>'متجر الدردشة','description'=>'متجر إضافات وميزات CodyChat','banner'=>'','sections'=>['memberships'=>true,'addons'=>true,'features'=>true,'purchases'=>true],'section_cards'=>['memberships'=>['title'=>'شراء العضويات','description'=>'أسبوعي · شهري · دائم','enabled'=>true,'min_rank'=>0],'addons'=>['title'=>'الإضافات','description'=>'إطارات، مرافق، خلفيات، تأثيرات','enabled'=>true,'min_rank'=>0],'features'=>['title'=>'الميزات','description'=>'لافتات، ألوان، توهج، وتأثيرات الاسم','enabled'=>true,'min_rank'=>0],'purchases'=>['title'=>'مشترياتي','description'=>'متابعة وإدارة مشترياتك','enabled'=>true,'min_rank'=>0]],'level_badge'=>['enabled'=>true,'min_width'=>22,'height'=>16,'radius'=>6,'offset_x'=>-7,'offset_y'=>-7,'font_size'=>9,'background'=>'#6d28d9'],'sidebar'=>['enabled'=>true,'anchor'=>'news','position'=>'after','anchor_text'=>'']];
    if($q && $q->num_rows){ $stored=csDecode($q->fetch_assoc()['setting_value'],[]); return array_replace_recursive($defaults,$stored); }
    return $defaults;
}
function csPublicSidebarConfig(){
    $cfg=csStoreConfig();
    csReply(true,['sidebar'=>$cfg['sidebar'] ?? ['enabled'=>true,'anchor'=>'news','position'=>'after','anchor_text'=>'']]);
}
function csAdminSaveConfig(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $cfg=csDecode($_POST['config_json'] ?? '', null);
    if(!is_array($cfg)){ csReply(false,[],'إعدادات المتجر غير صالحة.'); }
    $cfg['title']=substr(trim((string)($cfg['title'] ?? 'متجر الدردشة')),0,100);
    $cfg['description']=substr(trim((string)($cfg['description'] ?? '')),0,300);
    $cfg['banner']=substr(trim((string)($cfg['banner'] ?? '')),0,255);
    $badge=is_array($cfg['level_badge'] ?? null)?$cfg['level_badge']:[];
    $badge['enabled']=!array_key_exists('enabled',$badge) || !empty($badge['enabled']);
    $badge['min_width']=max(18,min(42,(int)($badge['min_width'] ?? 22)));
    $badge['height']=max(12,min(26,(int)($badge['height'] ?? 16)));
    $badge['radius']=max(2,min(12,(int)($badge['radius'] ?? 6)));
    $badge['offset_x']=max(-20,min(20,(int)($badge['offset_x'] ?? -7)));
    $badge['offset_y']=max(-20,min(20,(int)($badge['offset_y'] ?? -7)));
    $badge['font_size']=max(7,min(13,(int)($badge['font_size'] ?? 9)));
    $badge['background']=preg_match('/^#[0-9a-f]{6}$/i',(string)($badge['background'] ?? ''))?(string)$badge['background']:'#6d28d9';
    $cfg['level_badge']=$badge;
    $sidebar=is_array($cfg['sidebar'] ?? null)?$cfg['sidebar']:[];
    $anchor=(string)($sidebar['anchor'] ?? 'news');
    if(!in_array($anchor,['top','bottom','news','categories','friends_wall','custom'],true)){$anchor='news';}
    $position=(string)($sidebar['position'] ?? 'after');
    if(!in_array($position,['before','after'],true)){$position='after';}
    $anchorText=mb_substr(trim(strip_tags((string)($sidebar['anchor_text'] ?? ''))),0,80);
    $cfg['sidebar']=['enabled'=>!array_key_exists('enabled',$sidebar) || !empty($sidebar['enabled']),'anchor'=>$anchor,'position'=>$position,'anchor_text'=>$anchorText];
    $sectionDefaults=['memberships'=>['title'=>'شراء العضويات','description'=>'أسبوعي · شهري · دائم'],'addons'=>['title'=>'الإضافات','description'=>'إطارات، مرافق، خلفيات، تأثيرات'],'features'=>['title'=>'الميزات','description'=>'لافتات، ألوان، توهج، وتأثيرات الاسم'],'purchases'=>['title'=>'مشترياتي','description'=>'متابعة وإدارة مشترياتك']];
    $sectionInput=is_array($cfg['section_cards'] ?? null)?$cfg['section_cards']:[];
    $sectionCards=[]; $sections=[];
    foreach($sectionDefaults as $id=>$fallback){
        $item=is_array($sectionInput[$id] ?? null)?$sectionInput[$id]:[];
        $sectionCards[$id]=[
            'title'=>mb_substr(trim((string)($item['title'] ?? $fallback['title'])),0,80) ?: $fallback['title'],
            'description'=>mb_substr(trim((string)($item['description'] ?? $fallback['description'])),0,180),
            'enabled'=>!array_key_exists('enabled',$item) || !empty($item['enabled']),
            'min_rank'=>max(0,min(100,(int)($item['min_rank'] ?? 0))),
        ];
        $sections[$id]=$sectionCards[$id]['enabled'];
    }
    $cfg['section_cards']=$sectionCards;
    $cfg['sections']=$sections;
    $json=$mysqli->real_escape_string(csJson($cfg)); $now=time();
    if(!$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('store_config','$json','$now') ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=VALUES(updated_at)")){ csReply(false,[],'تعذر حفظ إعدادات المتجر.'); }
    csAudit('store_config','store');
    csReply(true,['config'=>$cfg],'تم حفظ إعدادات الصفحة الرئيسية.');
}

function csCatalog($admin = false){
    global $mysqli, $data;
    $catalogConfig=$admin?[]:csStoreConfig();
    $q=$mysqli->query("SELECT * FROM boom_chatshop_products WHERE product_key NOT IN ('rank.special','rank.worthy','rank.kings','rank.vip','rank.legends','rank.greats','feature.create-room','addon.music','addon.custom') AND product_type<>'custom' ORDER BY category_key ASC, sort_order ASC, product_id ASC");
    $out=[];
    if($q){ while($p=$q->fetch_assoc()){
        if(!$admin){
            $sectionKey=$p['product_type']==='membership'?'memberships':($p['product_type']==='addon'?'addons':($p['product_type']==='feature'?'features':''));
            if($sectionKey!=='' && !csSectionCanView($sectionKey,(int)$data['user_rank'],$catalogConfig)){ continue; }
            if(!(int)$p['enabled'] || !(int)$p['visible']){ continue; }
            if(!csRolesAllowed($p['view_roles'], $data['user_rank'])){ continue; }
            $buyRoles=csDecode($p['buy_roles'],[]); $freeRoles=csDecode($p['free_roles'],[]);
            $p['can_buy'] = in_array((int)$data['user_rank'],array_map('intval',$buyRoles),true) || in_array((int)$data['user_rank'],array_map('intval',$freeRoles),true);
            if(!csRolesAllowed($p['price_roles'], $data['user_rank'])){ $p['prices_json']='{}'; }
        }
        $p['duration_json']=csDecode($p['duration_json'], []);
        $p['prices_json']=csDecode($p['prices_json'], []);
        $p['settings_json']=csDecode($p['settings_json'], []);
        $p['options']=csProductOptions($p['product_id'],$admin?0:(int)$data['user_id']);
        $out[]=$p;
    }}
    return $out;
}
function csBootstrap(){
    global $data, $mysqli, $setting;
    if(function_exists('chatShopEnsurePlacardFeature')){ chatShopEnsurePlacardFeature(); }
    if(function_exists('chatShopEnsureVipFrameProduct')){ chatShopEnsureVipFrameProduct(); }
    $uid=(int)$data['user_id'];
    if(function_exists('chatShopSyncExpiredMemberships')){ chatShopSyncExpiredMemberships($uid); }
    if(function_exists('chatShopSyncExpiredFeatures')){ chatShopSyncExpiredFeatures($uid); }
    $fresh=$mysqli->query("SELECT user_name,user_tumb,user_rank,user_gold,user_ruby,user_theme FROM boom_users WHERE user_id='$uid' LIMIT 1");
    $u=($fresh && $fresh->num_rows) ? $fresh->fetch_assoc() : $data;
    $storeConfig=csStoreConfig();
    $canViewPurchases=csSectionCanView('purchases',(int)($u['user_rank'] ?? 0),$storeConfig);
    return [
        'user'=>[
            'id'=>$uid,
            'name'=>(string)$u['user_name'],
            'avatar'=>myAvatar($u['user_tumb']),
            'rank'=>(int)$u['user_rank'],
            'rank_name'=>rankTitle((int)$u['user_rank']),
            'gold'=>(int)$u['user_gold'],
            'ruby'=>(int)$u['user_ruby'],
            'theme'=>((string)($u['user_theme'] ?? 'system')==='system' || !canTheme()) ? (string)($setting['default_theme'] ?? 'Cody') : (string)$u['user_theme'],
        ],
        'themes'=>function_exists('chatShopThemeCatalog')?chatShopThemeCatalog():[],
        'products'=>csCatalog(false),
        'ranks'=>function_exists('chatShopMembershipRanks') ? chatShopMembershipRanks() : [],
        'purchases'=>$canViewPurchases?csUserPurchases($uid):[],
        'user_settings'=>function_exists('chatShopAllUserSettings')?chatShopAllUserSettings($uid):[],
        'entitlement_scopes'=>function_exists('chatShopUserEntitlementScopes')?chatShopUserEntitlementScopes($uid):[],
        'viewer_decor'=>function_exists('chatShopViewerDecor')?chatShopViewerDecor($uid):['public'=>null,'private'=>null,'effect'=>null],
        'manager'=>canManageAddons() ? true : false,
        'media_capabilities'=>['ffmpeg'=>csFFmpegBinary()!=='','ffprobe'=>csFFprobeBinary()!=='' && function_exists('proc_open'),'proc_open'=>function_exists('proc_open')],
        'config'=>$storeConfig,
    ];
}
function csBuy(){
    global $mysqli, $data;
    $key = trim((string)($_POST['product_key'] ?? ''));
    if($key==='addon.special-msg'){ csReply(false,[],'الرسالة المميزة تُحاسب لكل رسالة عبر مسار النشر المخصص فقط.'); }
    $duration = trim((string)($_POST['duration'] ?? ''));
    $optionKey = trim((string)($_POST['option_key'] ?? ''));
    $choiceRaw = (string)($_POST['choice_json'] ?? '{}');
    $choiceData = json_decode($choiceRaw, true);
    if(!is_array($choiceData) || strlen($choiceRaw) > 12000){ csReply(false, [], 'خيارات المنتج غير صالحة.'); }
    $choiceData = csSafeChoice($choiceData);
    $requestKey = trim((string)($_POST['request_key'] ?? ''));
    if(!preg_match('/^[a-z0-9][a-z0-9._-]{1,99}$/i', $key) || !in_array($duration, ['week','month','permanent'], true)){
        csReply(false, [], 'بيانات عملية الشراء غير صحيحة.');
    }
    if(!preg_match('/^[a-f0-9]{64}$/i', $requestKey)){ csReply(false, [], 'معرف العملية غير صالح.'); }
    $now=time();

    $mysqli->begin_transaction();
    try{
        $existing = $mysqli->query("SELECT purchase_id,user_id,status FROM boom_chatshop_purchases WHERE request_key='".$mysqli->real_escape_string($requestKey)."' LIMIT 1");
        if($existing && $existing->num_rows){
            $old=$existing->fetch_assoc();
            if((int)$old['user_id'] !== (int)$data['user_id']){ throw new Exception('مفتاح العملية مستخدم بالفعل.'); }
            $mysqli->commit();
            csReply(true, ['purchase_id'=>(int)$old['purchase_id'],'duplicate'=>true,'bootstrap'=>csBootstrap()], 'تمت معالجة العملية مسبقًا.');
        }
        $product=csProductByKey($key, true);
        if(empty($product) || !(int)$product['enabled'] || !(int)$product['visible']){ throw new Exception('هذا المنتج غير متاح للشراء.'); }
        $productSettings=csDecode($product['settings_json'] ?? '',[]);
        $purchaseMode=($key!=='addon.vip-frame' && ($product['product_type'] ?? '')!=='membership' && ($productSettings['option_purchase_mode'] ?? 'per_option')==='service')?'service':'per_option';
        $optionCountsQ=$mysqli->query("SELECT COUNT(*) AS total_count,SUM(CASE WHEN enabled=1 THEN 1 ELSE 0 END) AS enabled_count FROM boom_chatshop_options WHERE product_id='".(int)$product['product_id']."'");
        if(!$optionCountsQ){ throw new Exception('تعذر قراءة مكتبة خيارات المنتج.'); }
        $optionCounts=$optionCountsQ->fetch_assoc();
        $totalOptionCount=(int)($optionCounts['total_count'] ?? 0);
        $enabledOptionCount=(int)($optionCounts['enabled_count'] ?? 0);
        if($totalOptionCount>0 && $enabledOptionCount===0){ throw new Exception('لا توجد خيارات منشورة للشراء في هذه الخدمة حاليًا.'); }
        $hasOptions=$enabledOptionCount>0;
        $effectiveMode=($duration==='permanent'?'per_option':$purchaseMode);
        $option=[]; $optionId=0;
        if($hasOptions && $optionKey!==''){
            $ok=$mysqli->real_escape_string($optionKey); $pid=(int)$product['product_id'];
            $oq=$mysqli->query("SELECT * FROM boom_chatshop_options WHERE product_id='$pid' AND option_key='$ok' AND enabled=1 LIMIT 1");
            if(!$oq || !$oq->num_rows){ throw new Exception('الخيار المحدد غير متاح.'); }
            $option=$oq->fetch_assoc(); $optionId=(int)$option['option_id'];
            $libraryData=csDecode($option['option_data'] ?? '',[]);
            if(is_array($libraryData)){ $choiceData=array_replace($choiceData,$libraryData); }
            if(!empty($option['asset_path'])){ $choiceData['library_asset_path']=(string)$option['asset_path']; }
        }
        if($hasOptions && $effectiveMode==='per_option' && $optionKey===''){
            throw new Exception('اختر عنصرًا واحدًا من مكتبة الخدمة قبل الشراء.');
        }
        if(!$hasOptions){ $optionKey=''; $option=[]; $optionId=0; }
        $choiceScopeKey=csChoiceScopeKey($choiceData);
        $purchaseScopeKey=($effectiveMode==='service' && $duration!=='permanent')?'*':($hasOptions?$optionKey:$choiceScopeKey);
        if($purchaseScopeKey===''){ throw new Exception('تعذر تحديد الخيار الذي ستملكه.'); }
        $uid=(int)$data['user_id'];
        $uq=$mysqli->query("SELECT user_id,user_name,user_theme,user_gold,user_ruby,user_sgold,user_sruby,user_rank,vip_end FROM boom_users WHERE user_id='$uid' FOR UPDATE");
        if(!$uq || !$uq->num_rows){ throw new Exception('تعذر التحقق من حساب العضو.'); }
        $wallet=$uq->fetch_assoc();
        $currentRank=(int)$wallet['user_rank'];
        $usernameMeta=[]; $themeMeta=[]; $themeId='';
        if($key==='feature.change-username'){
            $newName=trim((string)($choiceData['newUsernameDraft'] ?? ''));
            if($newName==='' || !function_exists('validName') || !validName($newName)){ throw new Exception('الاسم الجديد لا يطابق قواعد CodyChat.'); }
            if($newName===(string)$wallet['user_name']){ throw new Exception('الاسم الجديد هو اسمك الحالي بالفعل.'); }
            $newNameEsc=$mysqli->real_escape_string($newName);
            $dup=$mysqli->query("SELECT user_id FROM boom_users WHERE user_name='$newNameEsc' AND user_id<>'$uid' LIMIT 1");
            if($dup && $dup->num_rows){ throw new Exception('هذا الاسم مستخدم بالفعل.'); }
            $previousName=(string)$wallet['user_name'];
            $oldActive=$mysqli->query("SELECT p.meta_json FROM boom_chatshop_purchases p INNER JOIN boom_chatshop_entitlements e ON e.purchase_id=p.purchase_id WHERE p.user_id='$uid' AND p.product_key='feature.change-username' AND p.status='active' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') ORDER BY p.purchase_id ASC LIMIT 1");
            if($oldActive && $oldActive->num_rows){$oldMeta=csDecode($oldActive->fetch_assoc()['meta_json'],[]);$previousName=(string)($oldMeta['previous_username'] ?? $previousName);}
            $logUser=$data; $logUser['user_name']=(string)$wallet['user_name']; $logUser['user_id']=$uid;
            if(function_exists('changeNameLog')){changeNameLog($logUser,$newName);}
            if(!$mysqli->query("UPDATE boom_users SET user_name='$newNameEsc' WHERE user_id='$uid'")){throw new Exception('تعذر تحديث اسم العضو في CodyChat.');}
            if(function_exists('boomConsole')){boomConsole('rename_user',['target'=>$uid,'custom'=>(string)$wallet['user_name']]);}
            $choiceData['newUsernameDraft']=$newName;
            $usernameMeta=['username_change'=>true,'granted_username'=>$newName,'previous_username'=>$previousName];
        }
        if($key==='feature.theme'){
            $themeOptionData=is_array($option['option_data'] ?? null)?$option['option_data']:csDecode($option['option_data'] ?? '',[]);
            $themeId=(string)($themeOptionData['theme_id'] ?? '');
            if($optionKey==='' || !$themeId || !function_exists('chatShopValidTheme') || !chatShopValidTheme($themeId)){
                throw new Exception('اختر مظهرًا مستقلًا صالحًا من مكتبة متجر الدردشة.');
            }
            // Store theme is applied through an isolated ChatShop class, never CodyChat's native theme.
        }
        $membershipRank=0;
        $membershipSnapshot=['previous_rank'=>$currentRank,'previous_vip_end'=>(int)$wallet['vip_end']];
        if(($product['product_type'] ?? '') === 'membership'){
            $membershipRank=(int)($productSettings['rank_id'] ?? 0);
            if(!function_exists('chatShopIsMembershipRank') || !chatShopIsMembershipRank($membershipRank)){ throw new Exception('العضوية غير مرتبطة برتبة عضو قابلة للبيع في CodyChat.'); }
            if($currentRank >= 69 || $currentRank <= 0){ throw new Exception('لا يمكن بيع أو ترقية الرتب الإدارية من خلال المتجر.'); }
            $otherMembership=$mysqli->query("SELECT e.entitlement_id,p.product_id FROM boom_chatshop_entitlements e INNER JOIN boom_chatshop_products p ON p.product_id=e.product_id WHERE e.user_id='$uid' AND p.product_type='membership' AND p.product_id<>'".(int)$product['product_id']."' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') LIMIT 1 FOR UPDATE");
            if($otherMembership && $otherMembership->num_rows){ throw new Exception('لديك عضوية أخرى فعالة. انتهِ منها أو ألغها قبل شراء رتبة عضوية مختلفة.'); }
        }
        if(!csRolesAllowed($product['view_roles'], $currentRank)){ throw new Exception('لا تملك صلاحية عرض هذا المنتج.'); }
        $sectionKey=($product['product_type'] ?? '')==='membership'?'memberships':((($product['product_type'] ?? '')==='addon')?'addons':((($product['product_type'] ?? '')==='feature')?'features':''));
        if($sectionKey!=='' && !csSectionCanView($sectionKey,$currentRank,csStoreConfig())){ throw new Exception('هذا القسم غير متاح لرتبتك الحالية.'); }
        $price=csProductPrice($product, $duration, $currentRank, ($effectiveMode==='service' && $duration!=='permanent') ? [] : $option);
        if($price===false){ throw new Exception('الشراء غير مسموح لهذه الرتبة أو هذه المدة غير مفعلة.'); }
        $amount=(int)$price['amount']; $currency=$price['currency'];
        if($amount < 0){ throw new Exception('السعر غير صالح.'); }
        if($amount>0){
            if($currency==='gold'){
                $st=$mysqli->prepare("UPDATE boom_users SET user_gold=user_gold-?, user_sgold=user_sgold+? WHERE user_id=? AND user_gold>=?");
            } else {
                $st=$mysqli->prepare("UPDATE boom_users SET user_ruby=user_ruby-?, user_sruby=user_sruby+? WHERE user_id=? AND user_ruby>=?");
            }
            if(!$st){ throw new Exception('تعذر تجهيز عملية الخصم.'); }
            $st->bind_param('iiii',$amount,$amount,$uid,$amount);
            $st->execute(); $affected=$st->affected_rows; $st->close();
            if($affected!==1){ throw new Exception('رصيدك غير كافٍ.'); }
        }
        $base=$now;
        $pid=(int)$product['product_id'];
        $scopeEsc=$mysqli->real_escape_string($purchaseScopeKey);
        $scopeSql=" AND option_key='$scopeEsc'";
        $activeQ=$mysqli->query("SELECT ends_at,purchase_id FROM boom_chatshop_entitlements WHERE user_id='$uid' AND product_id='$pid' AND status='active' AND starts_at<='$now' AND (ends_at IS NULL OR ends_at>'$now')$scopeSql ORDER BY purchase_id ASC FOR UPDATE");
        $maxEnd=0; $hasPermanent=false; $existingPurchaseId=0;
        if($activeQ){ while($activeRow=$activeQ->fetch_assoc()){
            if($existingPurchaseId===0){ $existingPurchaseId=(int)$activeRow['purchase_id']; }
            if($activeRow['ends_at']===null){ $hasPermanent=true; }
            else { $maxEnd=max($maxEnd,(int)$activeRow['ends_at']); }
        }}
        if($membershipRank > 0 && $existingPurchaseId > 0){
            $snapshotQ=$mysqli->query("SELECT meta_json FROM boom_chatshop_purchases WHERE purchase_id='$existingPurchaseId' LIMIT 1");
            if($snapshotQ && $snapshotQ->num_rows){
                $oldMeta=csDecode($snapshotQ->fetch_assoc()['meta_json'],[]);
                if(!empty($oldMeta['membership'])){
                    $membershipSnapshot=['previous_rank'=>(int)($oldMeta['previous_rank'] ?? $currentRank),'previous_vip_end'=>(int)($oldMeta['previous_vip_end'] ?? $wallet['vip_end'])];
                }
            }
        }
        if($duration==='permanent' && $hasPermanent){ throw new Exception('تملك هذا المنتج بصورة دائمة بالفعل.'); }
        if($duration!=='permanent' && $maxEnd>$now){ $base=$maxEnd; }
        $days=['week'=>7,'month'=>30,'permanent'=>0][$duration];
        $end=$days===0 ? null : ($base + $days*86400);
        $name=$mysqli->real_escape_string($product['product_name']);
        $pkey=$mysqli->real_escape_string($key);
        $choiceLabel=$hasOptions?(string)($option['option_label'] ?? ''):csChoiceLabel($choiceData);
        if($choiceLabel===''){$choiceLabel=($effectiveMode==='service' && $duration!=='permanent')?'كل خيارات الخدمة':'الخيار المحدد';}
        $oname=$mysqli->real_escape_string($effectiveMode==='service' && $duration!=='permanent'?'كل خيارات الخدمة':$choiceLabel);
        $currencyEsc=$mysqli->real_escape_string($currency);
        $durationEsc=$mysqli->real_escape_string($duration);
        $rkey=$mysqli->real_escape_string($requestKey);
        $entitlementOptionKey=$purchaseScopeKey;
        $selectedOptionKey=$hasOptions?$optionKey:$choiceScopeKey;
        $metaData=['free'=>(bool)$price['free'],'option_key'=>$entitlementOptionKey,'selected_option_key'=>$selectedOptionKey,'choice'=>$choiceData,'purchase_mode'=>$effectiveMode,'rank_at_purchase'=>(int)$wallet['user_rank']];
        if($membershipRank > 0){ $metaData=array_merge($metaData,['membership'=>true,'granted_rank'=>$membershipRank,'previous_rank'=>$membershipSnapshot['previous_rank'],'previous_vip_end'=>$membershipSnapshot['previous_vip_end']]); }
        $metaData=array_merge($metaData,$usernameMeta,$themeMeta);
        $meta=csJson($metaData);
        $metaEsc=$mysqli->real_escape_string($meta);
        $endsSql=$end===null ? 'NULL' : "'".(int)$end."'";
        $ins=$mysqli->query("INSERT INTO boom_chatshop_purchases (request_key,user_id,product_id,option_id,product_key,product_name_snapshot,option_snapshot,price,currency,duration_key,bought_at,starts_at,ends_at,status,source,meta_json) VALUES ('$rkey','$uid','$pid','$optionId','$pkey','$name','$oname','$amount','$currencyEsc','$durationEsc','$now','$base',$endsSql,'active','shop','$metaEsc')");
        if(!$ins){ throw new Exception('تعذر تسجيل عملية الشراء.'); }
        $purchaseId=(int)$mysqli->insert_id;
        $choice=csJson(['option_key'=>$entitlementOptionKey,'selected_option_key'=>$optionKey,'choice'=>$choiceData,'purchase_mode'=>$effectiveMode]); $choiceEsc=$mysqli->real_escape_string($choice);
        if(!$mysqli->query("INSERT INTO boom_chatshop_entitlements (user_id,product_id,product_key,purchase_id,option_key,choice_json,starts_at,ends_at,status,created_at,updated_at) VALUES ('$uid','$pid','$pkey','$purchaseId' ,'".$mysqli->real_escape_string($entitlementOptionKey)."','$choiceEsc','$base',$endsSql,'active','$now','$now')")){ throw new Exception('تعذر إنشاء ملكية المنتج.'); }
        if(!$mysqli->query("INSERT INTO boom_chatshop_user_settings (user_id,product_key,active,setting_json,updated_at) VALUES ('$uid','$pkey',1,'$choiceEsc','$now') ON DUPLICATE KEY UPDATE active=1, setting_json=VALUES(setting_json), updated_at=VALUES(updated_at)")){ throw new Exception('تعذر حفظ إعداد المنتج.'); }
        if($membershipRank > 0){
            $nativeVipEnd = ($end === null) ? 2147483647 : (int)$end;
            if(!$mysqli->query("UPDATE boom_users SET user_rank='$membershipRank',vip_end='$nativeVipEnd' WHERE user_id='$uid'")){ throw new Exception('تعذر تفعيل رتبة CodyChat للعضوية.'); }
        }
        csAudit('purchase',$key,$uid,['purchase_id'=>$purchaseId,'price'=>$amount,'currency'=>$currency,'duration'=>$duration,'rank_id'=>$membershipRank]);
        $mysqli->commit();
        if(function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
        $msg = $amount===0 ? ('تم تفعيل '.$product['product_name'].' مجانًا.') : ('تم شراء '.$product['product_name'].' بنجاح لمدة '.($duration==='week'?'أسبوع':($duration==='month'?'شهر':'دائم')).'، وتم خصم '.$amount.' من رصيد '.($currency==='gold'?'الذهب':'الياقوت').'.');
        boomNotify('custom',['target'=>$uid,'custom'=>$msg,'icon'=>'gift']);
        csReply(true,['purchase_id'=>$purchaseId,'theme_id'=>$themeId,'bootstrap'=>csBootstrap()],$msg);
    }catch(Throwable $e){
        $mysqli->rollback();
        csReply(false,[], $e->getMessage());
    }
}
function csPublishSpecial(){
    global $mysqli, $data, $setting;
    $key='addon.special-msg';
    $requestKey=trim((string)($_POST['request_key'] ?? ''));
    $choiceRaw=(string)($_POST['choice_json'] ?? '{}');
    $choice=json_decode($choiceRaw,true);
    if(!preg_match('/^[a-f0-9]{64}$/i',$requestKey) || !is_array($choice) || strlen($choiceRaw)>12000){ csReply(false,[],'بيانات الرسالة غير صالحة.'); }
    $choice=csSafeChoice($choice);
    $rawText=trim((string)($choice['specialMsgText'] ?? ''));
    $design=(string)($choice['specialMsgDesignId'] ?? 'default');
    if($rawText==='' || mb_strlen($rawText)>(int)($setting['max_main'] ?? 3000)){ csReply(false,[],'اكتب رسالة ضمن الحد المسموح.'); }
    if(!preg_match('/^(default|purple|blue|red|green|gold|royal|pink-blue|pink|rainbow|charcoal|sky|sunset|marine|night|fiery|aurora|black-gold|sleek-white|neon-green|candy|msg-extra-(?:0[1-9]|[1-4][0-9]|50))$/',$design)){ csReply(false,[],'التصميم المحدد غير صالح.'); }
    $allowedAddons=['appear','glow','shimmer','pulse','shake','frame','bigFont'];
    $requestedAddons=is_array($choice['specialMsgAddons'] ?? null)?$choice['specialMsgAddons']:[];
    $addons=[]; foreach($allowedAddons as $addon){ $addons[$addon]=!empty($requestedAddons[$addon]); }
    if(mainBlocked() || !inRoom()){ csReply(false,[],'لا يمكن إرسال الرسالة الآن وفق حالة الشات.'); }
    $content=escape($rawText);
    $content=wordFilter($content,1);
    $content=textFilter($content);
    if(!validText($content) || trim(strip_tags($content))===''){ csReply(false,[],'محتوى الرسالة غير مقبول.'); }
    $room=(int)$data['user_roomid'];
    $uid=(int)$data['user_id'];
    $now=time();
    $mysqli->begin_transaction();
    try{
        $rkey=$mysqli->real_escape_string($requestKey);
        $existing=$mysqli->query("SELECT purchase_id,meta_json,user_id FROM boom_chatshop_purchases WHERE request_key='$rkey' LIMIT 1");
        if($existing && $existing->num_rows){
            $old=$existing->fetch_assoc();
            if((int)$old['user_id']!==$uid){ throw new Exception('معرف العملية مستخدم بالفعل.'); }
            $meta=csDecode($old['meta_json'],[]);
            $messageId=(int)($meta['message_id'] ?? 0);
            $mysqli->commit();
            $log=$messageId>0?createLog(getChatLog($messageId)):null;
            csReply(true,['purchase_id'=>(int)$old['purchase_id'],'duplicate'=>true,'log'=>$log,'bootstrap'=>csBootstrap()],'تمت معالجة الرسالة مسبقًا.');
        }
        $product=csProductByKey($key,true);
        if(empty($product) || !(int)$product['enabled'] || !(int)$product['visible']){ throw new Exception('خدمة الرسالة المميزة غير متاحة.'); }
        if(($product['product_type'] ?? '')!=='addon' || !csRolesAllowed($product['view_roles'],$data['user_rank'])){ throw new Exception('لا تملك صلاحية استخدام الرسالة المميزة.'); }
        $walletQ=$mysqli->query("SELECT user_gold,user_ruby,user_rank FROM boom_users WHERE user_id='$uid' FOR UPDATE");
        if(!$walletQ || !$walletQ->num_rows){ throw new Exception('تعذر التحقق من المحفظة.'); }
        $wallet=$walletQ->fetch_assoc();
        $rank=(int)$wallet['user_rank'];
        if(!csSectionCanView('addons',$rank,csStoreConfig())){ throw new Exception('قسم الإضافات غير متاح لرتبتك الحالية.'); }
        $price=csProductPrice($product,'once',$rank,[]);
        if($price===false){ throw new Exception('إرسال الرسالة أو السعر غير متاح لرتبتك.'); }
        $amount=(int)$price['amount']; $currency=$price['currency'];
        if($amount>0){
            if($currency==='gold'){
                $st=$mysqli->prepare("UPDATE boom_users SET user_gold=user_gold-?,user_sgold=user_sgold+? WHERE user_id=? AND user_gold>=?");
            } else {
                $st=$mysqli->prepare("UPDATE boom_users SET user_ruby=user_ruby-?,user_sruby=user_sruby+? WHERE user_id=? AND user_ruby>=?");
            }
            if(!$st){ throw new Exception('تعذر تجهيز الخصم.'); }
            $st->bind_param('iiii',$amount,$amount,$uid,$amount); $st->execute(); $affected=$st->affected_rows; $st->close();
            if($affected!==1){ throw new Exception('رصيدك غير كافٍ.'); }
        }
        $ghosted=function_exists('isGhosted') && isGhosted($data)?1:0;
        $custom=csJson(['chatshop'=>'special_message','design'=>$design,'addons'=>$addons]);
        $post=$mysqli->prepare("INSERT INTO boom_chat (post_date,user_id,post_message,post_roomid,type,log_rank,pghost,custom) VALUES (?,?,?,?,?,?,?,?)");
        if(!$post){ throw new Exception('تعذر تجهيز نشر الرسالة العامة.'); }
        $type='public__message'; $logRank=999;
        $post->bind_param('iisisiis',$now,$uid,$content,$room,$type,$logRank,$ghosted,$custom);
        if(!$post->execute()){ $post->close(); throw new Exception('تعذر نشر الرسالة في الدردشة العامة.'); }
        $messageId=(int)$post->insert_id; $post->close();
        $productId=(int)$product['product_id'];
        $productName=$mysqli->real_escape_string((string)$product['product_name']);
        $currencyEsc=$mysqli->real_escape_string($currency);
        $meta=$mysqli->real_escape_string(csJson(['special_message'=>true,'design'=>$design,'addons'=>$addons,'message_id'=>$messageId]));
        $ins=$mysqli->query("INSERT INTO boom_chatshop_purchases (request_key,user_id,product_id,option_id,product_key,product_name_snapshot,option_snapshot,price,currency,duration_key,bought_at,starts_at,ends_at,status,source,meta_json) VALUES ('$rkey','$uid','$productId',0,'$key','$productName','','$amount','$currencyEsc','once','$now','$now',NULL,'completed','shop','$meta')");
        if(!$ins){ throw new Exception('تعذر تسجيل عملية نشر الرسالة.'); }
        $purchaseId=(int)$mysqli->insert_id;
        csAudit('special_message_publish',$key,$uid,['purchase_id'=>$purchaseId,'message_id'=>$messageId,'price'=>$amount,'currency'=>$currency]);
        $mysqli->commit();
        chatAction($room);
        if(function_exists('addExp')){ addExp('chat'); }
        if(function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
        $log=createLog(getChatLog($messageId));
        boomNotify('custom',['target'=>$uid,'custom'=>'تم نشر رسالتك المميزة في الدردشة العامة بنجاح.','icon'=>'comment']);
        csReply(true,['purchase_id'=>$purchaseId,'message_id'=>$messageId,'log'=>$log,'bootstrap'=>csBootstrap()],'تم نشر رسالتك المميزة في الدردشة العامة.');
    }catch(Throwable $e){
        $mysqli->rollback();
        csReply(false,[],$e->getMessage());
    }
}

function csDeleteSupersededUserMedia($userId,$relativePath,$supersededProductKeys=[]){
    global $mysqli;
    $uid=(int)$userId; $path=(string)$relativePath;
    if($uid<1 || !preg_match('~^addons/chatshop/upload/'.preg_quote((string)$uid,'~').'/([a-f0-9]{40})\.(?:jpg|jpeg|png|webp|gif|avif|bmp|tif|tiff|svg|mp3|m4a|aac|ogg|opus|wav|flac|mp4|webm|mov|avi|mkv|ogv)$~i',$path,$m)){ return false; }
    $pathEsc=$mysqli->real_escape_string($path);
    $upload=$mysqli->query("SELECT upload_id,product_key FROM boom_chatshop_uploads WHERE user_id='$uid' AND file_path='$pathEsc' LIMIT 1");
    if(!$upload || !$upload->num_rows){ return false; }
    $ownerProduct=(string)$upload->fetch_assoc()['product_key'];
    $allowed=['feature.profile-bg','feature.profile-video','feature.profile-song','addon.public-bg','addon.private-bg'];
    if(!in_array($ownerProduct,$allowed,true)){ return false; }
    $excluded=array_values(array_unique(array_map('strval',$supersededProductKeys)));
    $q=$mysqli->query("SELECT product_key,setting_json FROM boom_chatshop_user_settings WHERE user_id='$uid' AND active=1");
    if($q){
        while($row=$q->fetch_assoc()){
            if(in_array((string)$row['product_key'],$excluded,true)){ continue; }
            $decoded=json_decode((string)$row['setting_json'],true);
            if(!is_array($decoded)){ continue; }
            $raw=json_encode($decoded,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
            if(is_string($raw) && strpos($raw,$path)!==false){ return false; }
        }
    }
    $root=realpath(__DIR__.'/../upload/'.$uid);
    $file=realpath(__DIR__.'/../upload/'.$uid.'/'.basename($path));
    if(!$root || !$file || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !is_file($file)){ return false; }
    $mysqli->query("DELETE FROM boom_chatshop_uploads WHERE user_id='$uid' AND file_path='$pathEsc'");
    return @unlink($file);
}

function csValidateMediaChoice($userId,$productKey,$choice){
    $uid=(int)$userId;
    $rules=[
        'feature.profile-bg'=>[
            'profileBgUrl'=>['feature.profile-bg',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']],
            'image_url'=>['feature.profile-bg',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']],
        ],
        'addon.public-bg'=>[
            'publicBgUrl'=>['addon.public-bg',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']],
        ],
        'addon.private-bg'=>[
            'privateBgUrl'=>['addon.private-bg',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']],
        ],
        'feature.profile-video'=>[
            'profileVideoUrl'=>['feature.profile-video',['mp4','webm','mov','avi','mkv','ogv']],
            'video_url'=>['feature.profile-video',['mp4','webm','mov','avi','mkv','ogv']],
            'extractedAudioUrl'=>['feature.profile-video',['mp3']],
        ],
        'feature.profile-video-sound'=>[
            'video_url'=>['feature.profile-video',['mp4','webm','mov','avi','mkv','ogv']],
        ],
        'feature.profile-song'=>[
            'profileSongUrl'=>['feature.profile-song',['mp3','m4a','aac','ogg','opus','wav','flac']],
            'song_url'=>['feature.profile-song',['mp3','m4a','aac','ogg','opus','wav','flac']],
        ],
    ];
    foreach($rules[$productKey] ?? [] as $field=>$rule){
        $path=trim((string)($choice[$field] ?? ''));
        if($path===''){ continue; }
        if(!function_exists('chatShopUserMediaPath') || chatShopUserMediaPath($uid,$path,$rule[0],$rule[1])===''){
            return false;
        }
    }
    return true;
}

function csActivate(){
    global $mysqli, $data;
    $key=trim((string)($_POST['product_key'] ?? ''));
    $optionKey=trim((string)($_POST['option_key'] ?? ''));
    $raw=(string)($_POST['choice_json'] ?? '{}');
    $choice=json_decode($raw,true);
    if(!preg_match('/^[a-z0-9][a-z0-9._-]{1,99}$/i',$key) || !is_array($choice) || strlen($raw)>12000){ csReply(false,[],'بيانات التفعيل غير صالحة.'); }
    $choice=csSafeChoice($choice);
    $uid=(int)$data['user_id']; $now=time(); $keyEsc=$mysqli->real_escape_string($key);
    $p=csProductByKey($key);
    if(empty($p) || !(int)$p['enabled']){ csReply(false,[],'الخدمة غير متاحة.'); }
    $optionCountsQ=$mysqli->query("SELECT COUNT(*) AS total_count,SUM(CASE WHEN enabled=1 THEN 1 ELSE 0 END) AS enabled_count FROM boom_chatshop_options WHERE product_id='".(int)$p['product_id']."'");
    if(!$optionCountsQ){ csReply(false,[],'تعذر قراءة مكتبة خيارات الخدمة.'); }
    $optionCounts=$optionCountsQ->fetch_assoc();
    $totalOptionCount=(int)($optionCounts['total_count'] ?? 0);
    $enabledOptionCount=(int)($optionCounts['enabled_count'] ?? 0);
    $hasOptions=$totalOptionCount>0;
    $activeOption=[];
    if($hasOptions){
        if($optionKey===''){ csReply(false,[],'اختر عنصرًا تملكه من مكتبة الخدمة.'); }
        $ok=$mysqli->real_escape_string($optionKey);
        $valid=$mysqli->query("SELECT option_id,option_data,asset_path,enabled FROM boom_chatshop_options WHERE product_id='".(int)$p['product_id']."' AND option_key='$ok' LIMIT 1");
        if(!$valid || !$valid->num_rows){ csReply(false,[],'الخيار المحدد لم يعد موجودًا في المكتبة.'); }
        $activeOption=$valid->fetch_assoc();
        $optionData=csDecode($activeOption['option_data'] ?? '',[]);
        if(is_array($optionData)){ $choice=array_replace($choice,$optionData); }
        if(!empty($activeOption['asset_path'])){ $choice['library_asset_path']=(string)$activeOption['asset_path']; }
        $selectedKey=$optionKey;
    } else {
        $selectedKey=csChoiceScopeKey($choice);
    }
    $selectedEsc=$mysqli->real_escape_string($selectedKey);
    $ent=$mysqli->query("SELECT option_key FROM boom_chatshop_entitlements WHERE user_id='$uid' AND product_key='$keyEsc' AND status='active' AND starts_at<='$now' AND (ends_at IS NULL OR ends_at>'$now') AND (option_key='*' OR option_key='$selectedEsc') ORDER BY ends_at IS NULL DESC,ends_at DESC LIMIT 1");
    if(!$ent || !$ent->num_rows){ csReply(false,[],'لا تملك هذا الخيار أو انتهت صلاحيته.'); }
    $owned=$ent->fetch_assoc();
    if($owned['option_key']!=='*' && $owned['option_key']!==$selectedKey){ csReply(false,[],'لا تملك هذا الخيار.'); }
    if($hasOptions && (int)($activeOption['enabled'] ?? 0)!==1 && $owned['option_key']!=='*' && $owned['option_key']!==$selectedKey){ csReply(false,[],'الخيار مخفي ولا تملك استحقاقًا سابقًا له.'); }
    if(!csValidateMediaChoice($uid,$key,$choice)){ csReply(false,[],'ملف الوسائط المحدد لا يعود إلى حسابك أو لا يطابق نوع الخدمة. ارفع الملف من المتجر ثم أعد الحفظ.'); }
    $mysqli->begin_transaction();
    $themeId='';
    $obsoleteMedia=[];
    $supersededKeys=[];
    if($key==='feature.theme'){
        $optionData=isset($activeOption['option_data'])?csDecode($activeOption['option_data'],[]):[];
        $themeId=(string)($optionData['theme_id'] ?? '');
        if(!function_exists('chatShopValidTheme') || !chatShopValidTheme($themeId)){
            $mysqli->rollback();
            csReply(false,[],'المظهر المحدد غير موجود في مكتبة متجر الدردشة.');
        }
    }
    $choice['option_key']=$selectedKey;
    $payload=csJson(['option_key'=>$owned['option_key'],'selected_option_key'=>$selectedKey,'choice'=>$choice,'entitlement_scope'=>$owned['option_key'],'purchase_mode'=>$owned['option_key']==='*'?'service':'per_option']);
    $payloadEsc=$mysqli->real_escape_string($payload);
    $mediaFieldsByProduct=[
        'feature.profile-bg'=>['profileBgUrl','image_url'],
        'feature.profile-video'=>['profileVideoUrl','video_url','extractedAudioUrl'],
        'feature.profile-video-sound'=>['video_url'],
        'feature.profile-song'=>['profileSongUrl','song_url'],
        'addon.public-bg'=>['publicBgUrl'],
        'addon.private-bg'=>['privateBgUrl'],
    ];
    $otherKeys=[];
    if($key==='feature.profile-bg'){
        $otherKeys=['feature.profile-video','feature.profile-video-sound'];
    } elseif($key==='feature.profile-video'){
        $otherKeys=['feature.profile-bg','feature.profile-video-sound'];
    }
    if(isset($mediaFieldsByProduct[$key])){
        $supersededKeys=array_values(array_unique(array_merge([$key],$otherKeys)));
        $newMediaPaths=[];
        foreach($mediaFieldsByProduct[$key] as $newField){
            $newPath=trim((string)($choice[$newField] ?? ''));
            if($newPath!==''){ $newMediaPaths[$newPath]=true; }
        }
        foreach($supersededKeys as $oldKey){
            $oldEsc=$mysqli->real_escape_string($oldKey);
            $oldQ=$mysqli->query("SELECT setting_json FROM boom_chatshop_user_settings WHERE user_id='$uid' AND product_key='$oldEsc' LIMIT 1 FOR UPDATE");
            if($oldQ && $oldQ->num_rows){
                $oldSetting=csDecode($oldQ->fetch_assoc()['setting_json'],[]);
                $oldChoice=is_array($oldSetting['choice'] ?? null)?$oldSetting['choice']:$oldSetting;
                foreach($mediaFieldsByProduct[$oldKey] ?? [] as $mediaField){
                    $oldPath=trim((string)($oldChoice[$mediaField] ?? ''));
                    if($oldPath!=='' && !isset($newMediaPaths[$oldPath])){ $obsoleteMedia[$oldPath]=true; }
                }
            }
        }
        foreach($otherKeys as $otherKey){
            $otherEsc=$mysqli->real_escape_string($otherKey);
            $mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,updated_at='$now' WHERE user_id='$uid' AND product_key='$otherEsc'");
        }
    }
    $mysqli->query("INSERT INTO boom_chatshop_user_settings (user_id,product_key,active,setting_json,updated_at) VALUES ('$uid','$keyEsc',1,'$payloadEsc','$now') ON DUPLICATE KEY UPDATE active=1,setting_json=VALUES(setting_json),updated_at=VALUES(updated_at)");
    if($mysqli->error){ $mysqli->rollback(); csReply(false,[],'تعذر حفظ اختيارك.'); }
    csAudit('activate_option',$key.':'.$optionKey,$uid);
    $mysqli->commit();
    if($obsoleteMedia){ foreach(array_keys($obsoleteMedia) as $oldMediaPath){ csDeleteSupersededUserMedia($uid,$oldMediaPath,$supersededKeys); } }
    if($themeId!=='' && function_exists('redisUpdateUser')){redisUpdateUser($uid);}
    csReply(true,['setting'=>json_decode($payload,true),'theme_id'=>$themeId],'تم حفظ الاختيار وتفعيله.');
}
function csCancelOwn(){
    global $mysqli, $data;
    $id=(int)($_POST['purchase_id'] ?? 0); $uid=(int)$data['user_id']; $now=time();
    $mysqli->begin_transaction();
    $q=$mysqli->query("SELECT * FROM boom_chatshop_purchases WHERE purchase_id='$id' AND user_id='$uid' AND status='active' FOR UPDATE");
    if(!$q || !$q->num_rows){ $mysqli->rollback(); csReply(false,[],'عملية الشراء غير موجودة أو غير نشطة.'); }
    $p=$q->fetch_assoc();
    $mysqli->query("UPDATE boom_chatshop_purchases SET status='cancelled', revoked_at='$now' WHERE purchase_id='$id'");
    $mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE purchase_id='$id'");
    $membershipRestored=function_exists('chatShopRestoreMembership') ? chatShopRestoreMembership($uid,$p) : false;
    $usernameRestored=function_exists('chatShopRestoreUsername') ? chatShopRestoreUsername($uid,$p) : false;
    $themeRestored=function_exists('chatShopRestoreTheme') ? chatShopRestoreTheme($uid,$p) : false;
    $key=$mysqli->real_escape_string($p['product_key']);
    $remain=$mysqli->query("SELECT entitlement_id FROM boom_chatshop_entitlements WHERE user_id='$uid' AND product_key='$key' AND status='active' AND (ends_at IS NULL OR ends_at>'$now') LIMIT 1");
    if(!$remain || !$remain->num_rows){ $mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,updated_at='$now' WHERE user_id='$uid' AND product_key='$key'"); }
    csAudit('member_cancel',$p['product_key'],$uid,['purchase_id'=>$id]);
    $mysqli->commit();
    if(($membershipRestored || $usernameRestored || $themeRestored) && function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
    csReply(true,['bootstrap'=>csBootstrap()],'تم إلغاء الميزة دون إعادة الرصيد.');
}
function csSanitizeSvgFile($path){
    if(!class_exists('DOMDocument')){ return false; }
    $raw=@file_get_contents($path);
    if(!is_string($raw) || strlen($raw)>5*1024*1024 || stripos($raw,'<!DOCTYPE')!==false || stripos($raw,'<!ENTITY')!==false){ return false; }
    $dom=new DOMDocument(); $old=libxml_use_internal_errors(true);
    $ok=$dom->loadXML($raw,LIBXML_NONET|LIBXML_NOBLANKS|LIBXML_NOERROR|LIBXML_NOWARNING);
    libxml_clear_errors(); libxml_use_internal_errors($old);
    if(!$ok || !$dom->documentElement || strtolower((string)$dom->documentElement->localName)!=='svg'){ return false; }
    $remove=[];
    $nodes=$dom->getElementsByTagName('*');
    for($i=$nodes->length-1;$i>=0;$i--){
        $node=$nodes->item($i); $tag=strtolower((string)$node->localName);
        if(in_array($tag,['script','foreignobject','iframe','object','embed','audio','video','animate','animatetransform','animatemotion','set','a'],true)){ $remove[]=$node; continue; }
        if($tag==='style' && preg_match('~@import|expression\s*\(|behavior\s*:|-moz-binding|url\s*\(~i',(string)$node->textContent)){ $remove[]=$node; continue; }
        if($node->hasAttributes()){
            $attrs=[];
            foreach($node->attributes as $attr){
                $name=strtolower((string)$attr->name); $value=trim((string)$attr->value);
                if(strpos($name,'on')===0 || preg_match('/javascript:|vbscript:|data:text\/html|url\s*\(|-moz-binding|expression\s*\(/i',$value)){ $attrs[]=$name; }
                if(in_array($name,['href','xlink:href'],true) && $value!=='' && $value[0]!=='#'){ $attrs[]=$name; }
            }
            foreach(array_unique($attrs) as $name){ $node->removeAttribute($name); }
        }
    }
    foreach($remove as $node){ if($node->parentNode){$node->parentNode->removeChild($node);} }
    $clean=$dom->saveXML($dom->documentElement);
    if(!is_string($clean) || strpos($clean,'<svg')===false || file_put_contents($path,$clean)===false){ return false; }
    return true;
}
function csUpload(){
    global $mysqli, $data, $setting;
    $mode=(string)($_POST['mode'] ?? '');
    $admin=($mode==='admin_asset');
    if($admin && !canManageAddons()){ csReply(false,[],'ليست لديك صلاحية رفع ملفات الإدارة.'); }
    if(!$admin && $mode!=='member_asset'){ csReply(false,[],'نوع الرفع غير معروف.'); }
    $productKey=trim((string)($_POST['product_key'] ?? ''));
    $uid=(int)$data['user_id'];
    if(!$admin){
        if(!$productKey || !chatShopHasEntitlement($uid,$productKey)){ csReply(false,[],'يجب امتلاك الخدمة قبل رفع ملف مرتبط بها.'); }
    }
    if(empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])){ csReply(false,[],'لم يتم استلام ملف صالح.'); }
    $f=$_FILES['file'];
    if($f['error']!==UPLOAD_ERR_OK){ csReply(false,[],'فشل الرفع: تحقق من إعدادات حجم الرفع في CodyChat والخادم.'); }
    $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($f['tmp_name']);
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','image/avif'=>'avif','image/bmp'=>'bmp','image/x-ms-bmp'=>'bmp','image/tiff'=>'tiff','image/svg+xml'=>'svg','audio/mpeg'=>'mp3','audio/mp4'=>'m4a','audio/aac'=>'aac','audio/ogg'=>'ogg','audio/opus'=>'opus','audio/wav'=>'wav','audio/x-wav'=>'wav','audio/flac'=>'flac','audio/x-flac'=>'flac','video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov','video/x-msvideo'=>'avi','video/x-matroska'=>'mkv','video/ogg'=>'ogv'];
    if(!isset($allowed[$mime])){ csReply(false,[],'نوع الملف غير مدعوم. استخدم صورة أو فيديو أو ملفًا صوتيًا متوافقًا مع نوع الميزة.'); }
    $isImage=strpos($mime,'image/')===0; $isAudio=strpos($mime,'audio/')===0; $isVideo=strpos($mime,'video/')===0;
    if($mime==='image/svg+xml' && !csSanitizeSvgFile($f['tmp_name'])){ csReply(false,[],'تعذر تنظيف ملف SVG أو أنه يحتوي عناصر غير آمنة.'); }
    if($admin && !$isImage){ csReply(false,[],'خلفيات الإدارة تقبل صورًا آمنة فقط.'); }
    if(!$admin){
        $validType=false;
        if($productKey==='feature.profile-bg' || $productKey==='addon.public-bg' || $productKey==='addon.private-bg'){ $validType=$isImage; }
        elseif($productKey==='feature.profile-video' || $productKey==='feature.profile-video-sound'){ $validType=$isVideo; }
        elseif($productKey==='feature.profile-song'){ $validType=$isAudio; }
        if(!$validType){ csReply(false,[],'نوع الملف لا يطابق خدمة الرفع المحددة.'); }
        if($productKey==='feature.profile-video'){
            $videoProduct=csProductByKey('feature.profile-video');
            $videoSettings=csDecode($videoProduct['settings_json'] ?? '',[]);
            $maxDuration=(int)($videoSettings['max_video_seconds'] ?? 0);
            if($maxDuration>0){
                $duration=csFFprobeDuration($f['tmp_name']);
                if($duration===null){ csReply(false,[],'حدد المدير مدة قصوى للفيديو، لكن الخادم لا يملك ffprobe للتحقق من المدة. عطّل الحد أو ثبّت ffprobe.'); }
                if($duration>$maxDuration){ csReply(false,[],'مدة الفيديو تتجاوز الحد الذي حدده مدير المتجر.'); }
            }
        }
    }
    // Reuse the actual CodyChat per-category limits (MB), not a duplicate Shop limit.
    $limitMb=$isAudio?(float)($setting['max_music'] ?? 0):(float)($setting['file_weight'] ?? 0);
    if($limitMb<=0){ csReply(false,[],'حد الرفع غير مضبوط في إعدادات CodyChat.'); }
    $serverMax=ini_get('upload_max_filesize');
    $postMax=ini_get('post_max_size');
    $toBytes=function($value){
        $value=trim((string)$value); if($value==='')return PHP_INT_MAX;
        $unit=strtolower(substr($value,-1)); $n=(float)$value;
        if($unit==='g')$n*=1024*1024*1024; elseif($unit==='m')$n*=1024*1024; elseif($unit==='k')$n*=1024;
        return (int)$n;
    };
    $maxBytes=min((int)($limitMb*1024*1024),$toBytes($serverMax),$toBytes($postMax));
    if($f['size']<1 || $f['size']>$maxBytes){ csReply(false,[],'حجم الملف يتجاوز حد CodyChat أو حد PHP الحالي.'); }
    $folder=__DIR__.'/../upload/'.$uid;
    if(!is_dir($folder) && !mkdir($folder,0750,true)){ csReply(false,[],'تعذر تجهيز مجلد التخزين.'); }
    $file=bin2hex(random_bytes(20)).'.'.$allowed[$mime];
    $target=$folder.'/'.$file;
    if(!move_uploaded_file($f['tmp_name'],$target)){ csReply(false,[],'تعذر حفظ الملف.'); }
    @chmod($target,0640);
    $relative='addons/chatshop/upload/'.$uid.'/'.$file;
    $fn=$mysqli->real_escape_string(substr(basename($f['name']),0,180));
    $rp=$mysqli->real_escape_string($relative); $mt=$mysqli->real_escape_string($mime); $pk=$mysqli->real_escape_string(substr($productKey,0,100)); $size=(int)$f['size']; $now=time();
    $ins=$mysqli->query("INSERT INTO boom_chatshop_uploads (user_id,product_key,file_path,file_name,mime_type,file_size,created_at) VALUES ('$uid','$pk','$rp','$fn','$mt','$size','$now')");
    if(!$ins){ @unlink($target); csReply(false,[],'تعذر تسجيل ملف الرفع.'); }
    csAudit('upload',$productKey,$uid,['mime'=>$mime,'bytes'=>$size]);
    csReply(true,['url'=>$relative,'name'=>$fn,'mime'=>$mime,'size'=>$size],'تم رفع الملف وحفظه على الخادم.');
}
function csAdminList(){
    if(function_exists('chatShopEnsurePlacardFeature')){ chatShopEnsurePlacardFeature(); }
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    csReply(true,['products'=>csCatalog(true),'config'=>csStoreConfig(),'ranks'=>function_exists('chatShopMembershipRanks')?chatShopMembershipRanks():[],'media_capabilities'=>['ffmpeg'=>csFFmpegBinary()!=='','ffprobe'=>csFFprobeBinary()!=='' && function_exists('proc_open'),'proc_open'=>function_exists('proc_open')]]);
}
function csAdminOptionsList(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $key=$mysqli->real_escape_string(trim((string)($_POST['product_key'] ?? '')));
    $product=csProductByKey($key);
    if(empty($product)){ csReply(false,[],'المنتج غير موجود.'); }
    if(($product['product_type'] ?? '')==='membership' || $key==='addon.special-msg'){ csReply(false,[],'هذا المنتج لا يستخدم مكتبة خيارات؛ العضويات تختار رتبة والرسالة المميزة تُحاسب لكل رسالة.'); }
    $all=$mysqli->query("SELECT option_id,option_key,option_label,option_data,price_override,asset_path,sort_order,enabled FROM boom_chatshop_options WHERE product_id='".(int)$product['product_id']."' ORDER BY sort_order ASC,option_id ASC");
    if(!$all){ csReply(false,[],'تعذر تحميل مكتبة خيارات المنتج.'); }
    $options=[];
    while($r=$all->fetch_assoc()){ $r['option_data']=csDecode($r['option_data'],[]); $r['price_override']=csDecode($r['price_override'],[]); $options[]=$r; }
    csReply(true,['product'=>$product,'options'=>$options,'themes'=>function_exists('chatShopThemeCatalog')?chatShopThemeCatalog():[]]);
}
function csAdminOptionSave(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $productKey=trim((string)($_POST['product_key'] ?? ''));
    $product=csProductByKey($productKey);
    if(empty($product)){ csReply(false,[],'المنتج غير موجود.'); }
    if(($product['product_type'] ?? '')==='membership' || $productKey==='addon.special-msg'){ csReply(false,[],'لا يمكن إضافة خيارات مستقلة للعضويات أو الرسالة المميزة.'); }
    $optionKey=trim((string)($_POST['option_key'] ?? ''));
    $label=trim((string)($_POST['option_label'] ?? ''));
    if(!preg_match('/^[a-z0-9][a-z0-9._-]{1,99}$/i',$optionKey) || $label==='' || mb_strlen($label)>160){ csReply(false,[],'معرف الخيار واسمه مطلوبان.'); }
    $rawData=(string)($_POST['option_data'] ?? '{}'); $data=json_decode($rawData,true);
    $rawPrice=(string)($_POST['price_override'] ?? '{}'); $price=json_decode($rawPrice,true);
    if(!is_array($data) || !is_array($price) || strlen($rawData)>12000 || strlen($rawPrice)>5000){ csReply(false,[],'بيانات الخيار أو سعره غير صالحة.'); }
    $data=csSafeChoice($data); $price=csSafeChoice($price);
    if($productKey==='addon.companion'){
        $data['show_public_chat']=!array_key_exists('show_public_chat',$data) || !empty($data['show_public_chat']);
        $data['show_online_list']=!array_key_exists('show_online_list',$data) || !empty($data['show_online_list']);
        $data['companion_size']=max(10,min(36,(int)($data['companion_size'] ?? 18)));
        $data['companion_offset_x']=max(-12,min(12,(int)($data['companion_offset_x'] ?? 0)));
        $data['companion_offset_y']=max(-12,min(12,(int)($data['companion_offset_y'] ?? 0)));
    }
    if($productKey==='feature.theme'){
        $themeId=(string)($data['theme_id'] ?? '');
        if(!function_exists('chatShopValidTheme') || !chatShopValidTheme($themeId)){csReply(false,[],'اختر ثيمًا موجودًا فعليًا في ملفات CodyChat.');}
        $data['theme_id']=$themeId;
    }
    if(in_array($productKey,['addon.frame','addon.vip-frame'],true)){
        $defaultSize=$productKey==='addon.vip-frame'?158:128;
        $data['frame_width_pct']=max(60,min(250,(int)($data['frame_width_pct'] ?? $defaultSize)));
        $data['frame_height_pct']=max(60,min(250,(int)($data['frame_height_pct'] ?? $defaultSize)));
        $data['frame_offset_x']=max(-40,min(40,(int)($data['frame_offset_x'] ?? 0)));
        $data['frame_offset_y']=max(-40,min(40,(int)($data['frame_offset_y'] ?? 0)));
        $data['show_public_chat']=!array_key_exists('show_public_chat',$data) || !empty($data['show_public_chat']);
    }
    $asset=trim((string)($_POST['asset_path'] ?? ''));
    if($asset!==''){ $verifiedAsset=csVerifiedAdminAssetPath($asset); if($verifiedAsset===''){ csReply(false,[],'ملف المكتبة غير موجود أو أن مساره خارج مجلد الوسائط الآمن.'); } $asset=$verifiedAsset; }
    $sort=(int)($_POST['sort_order'] ?? 0); $enabled=!empty($_POST['enabled'])?1:0;
    $pid=(int)$product['product_id']; $optionId=(int)($_POST['option_id'] ?? 0);
    if($productKey==='addon.vip-frame' && $optionKey==='vip-frame-001' && $optionId===0){
        $deletedSeed=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='addon.vip-frame-option-deleted-vip-frame-001' LIMIT 1");
        if(!$deletedSeed){ csReply(false,[],'تعذر التحقق من سجل حذف الإطار الافتراضي.'); }
        if($deletedSeed->num_rows && (string)$deletedSeed->fetch_assoc()['setting_value']==='1'){ csReply(false,[],'هذا المعرف محذوف نهائيًا؛ استخدم معرفًا جديدًا للإطار.'); }
    }
    $k=$mysqli->real_escape_string($optionKey); $l=$mysqli->real_escape_string($label);
    $dj=$mysqli->real_escape_string(csJson($data)); $pj=$mysqli->real_escape_string(csJson($price)); $ap=$mysqli->real_escape_string($asset); $now=time();
    if($optionId>0){
        $existing=$mysqli->query("SELECT option_key FROM boom_chatshop_options WHERE option_id='$optionId' AND product_id='$pid' LIMIT 1");
        if(!$existing || !$existing->num_rows){ csReply(false,[],'خيار المكتبة المحدد غير تابع لهذا المنتج.'); }
        $existingKey=(string)$existing->fetch_assoc()['option_key'];
        if($existingKey!==$optionKey){ csReply(false,[],'معرف الخيار المحفوظ ثابت لحماية مشتريات الأعضاء؛ أنشئ خيارًا جديدًا بدل تغييره.'); }
        $sql="UPDATE boom_chatshop_options SET option_label='$l',option_data='$dj',price_override='$pj',asset_path='$ap',sort_order='$sort',enabled='$enabled' WHERE option_id='$optionId' AND product_id='$pid'";
    } else {
        $duplicate=$mysqli->query("SELECT option_id FROM boom_chatshop_options WHERE product_id='$pid' AND option_key='$k' LIMIT 1");
        if(!$duplicate){ csReply(false,[],'تعذر التحقق من معرف الخيار.'); }
        if($duplicate->num_rows){ csReply(false,[],'معرف الخيار مستخدم بالفعل؛ لم يتم استبدال أي عنصر موجود.'); }
        $sql="INSERT INTO boom_chatshop_options (product_id,option_key,option_label,option_data,price_override,asset_path,sort_order,enabled) VALUES ('$pid','$k','$l','$dj','$pj','$ap','$sort','$enabled')";
    }
    if(!$mysqli->query($sql)){ csReply(false,[],'تعذر حفظ الخيار.'); }
    csAudit('option_save',$productKey.':'.$optionKey);
    csReply(true,[],'تم حفظ خيار المكتبة.');
}
function csVerifiedAdminAssetPath($assetPath){
    $path=trim((string)$assetPath);
    if($path===''){ return ''; }
    if(!preg_match('~^addons/chatshop/upload/([0-9]+)/([a-f0-9]{40})\.(?:jpg|jpeg|png|webp|gif|avif|bmp|tif|tiff|svg)$~i',$path,$m)){ return ''; }
    $base=realpath(__DIR__.'/../upload');
    $ownerRoot=realpath(__DIR__.'/../upload/'.(int)$m[1]);
    $file=realpath(__DIR__.'/../upload/'.(int)$m[1].'/'.$m[2].'.'.strtolower(pathinfo($path,PATHINFO_EXTENSION)));
    if(!$base || !$ownerRoot || !$file || strpos($ownerRoot,$base.DIRECTORY_SEPARATOR)!==0 || strpos($file,$ownerRoot.DIRECTORY_SEPARATOR)!==0 || !is_file($file)){ return ''; }
    return $path;
}

function csDeleteOrphanAdminAsset($assetPath){
    global $mysqli;
    $path=(string)$assetPath;
    if(!preg_match('~^addons/chatshop/upload/([0-9]+)/([a-f0-9]{40})\.(?:jpg|jpeg|png|webp|gif|avif|bmp|tif|tiff|svg|mp3|m4a|aac|ogg|opus|wav|flac|mp4|webm|mov|avi|mkv|ogv)$~i',$path,$m)){ return false; }
    $owner=(int)$m[1]; $name=$m[2].'.'.strtolower(pathinfo($path,PATHINFO_EXTENSION));
    $escaped=$mysqli->real_escape_string($path);
    $refs=$mysqli->query("SELECT option_id FROM boom_chatshop_options WHERE asset_path='$escaped' LIMIT 1");
    $productRefs=$mysqli->query("SELECT product_id FROM boom_chatshop_products WHERE settings_json LIKE '%$escaped%' LIMIT 1");
    $settingRefs=$mysqli->query("SELECT setting_id FROM boom_chatshop_user_settings WHERE setting_json LIKE '%$escaped%' LIMIT 1");
    if(!$refs || !$productRefs || !$settingRefs){ return false; }
    if($refs->num_rows || $productRefs->num_rows || $settingRefs->num_rows){ return false; }
    $root=realpath(__DIR__.'/../upload');
    $ownerRoot=realpath(__DIR__.'/../upload/'.$owner);
    $file=realpath(__DIR__.'/../upload/'.$owner.'/'.$name);
    if(!$root || !$ownerRoot || !$file || strpos($ownerRoot,$root.DIRECTORY_SEPARATOR)!==0 || strpos($file,$ownerRoot.DIRECTORY_SEPARATOR)!==0 || !is_file($file)){ return false; }
    if(!$mysqli->query("DELETE FROM boom_chatshop_uploads WHERE user_id='$owner' AND file_path='$escaped'")){ return false; }
    return @unlink($file);
}
function csAdminOptionHide(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $id=(int)($_POST['option_id'] ?? 0);
    $q=$mysqli->query("SELECT o.option_key,p.product_key FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE o.option_id='$id' LIMIT 1");
    if(!$q || !$q->num_rows){ csReply(false,[],'الخيار غير موجود.'); }
    $r=$q->fetch_assoc();
    if(!$mysqli->query("UPDATE boom_chatshop_options SET enabled=0 WHERE option_id='$id'")){ csReply(false,[],'تعذر إخفاء الخيار.'); }
    csAudit('option_hide',$r['product_key'].':'.$r['option_key']);
    csReply(true,[],'تم إخفاء الخيار من السوق مع الإبقاء على مشتريات الأعضاء وتأثيرها الحالي.');
}
function csAdminOptionDelete(){
    global $mysqli,$data;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $id=(int)($_POST['option_id'] ?? 0);
    $q=$mysqli->query("SELECT o.option_key,o.option_label,o.product_id,o.asset_path,p.product_key,p.product_type FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE o.option_id='$id' LIMIT 1");
    if(!$q || !$q->num_rows){ csReply(false,[],'الخيار غير موجود.'); }
    $r=$q->fetch_assoc();
    if(($r['product_type'] ?? '')==='membership' || ($r['product_key'] ?? '')==='addon.special-msg'){ csReply(false,[],'هذا المنتج لا يسمح بإدارة مكتبة خيارات.'); }
    $pid=(int)$r['product_id']; $uidAdmin=(int)$data['user_id']; $now=time();
    $optionKey=(string)$r['option_key']; $keyEsc=$mysqli->real_escape_string($optionKey);
    $productKey=(string)$r['product_key']; $productEsc=$mysqli->real_escape_string($productKey);
    $asset=(string)$r['asset_path'];
    if(!$mysqli->begin_transaction()){ csReply(false,[],'تعذر بدء معاملة الحذف.'); }
    $affectedUsers=[];
    $fail=function() use ($mysqli){ $mysqli->rollback(); csReply(false,[],'تعذر إكمال الحذف؛ أُلغيت جميع التغييرات ولم تتغير الملكيات.'); };
    // Revoke only this option. A service-wide subscription remains valid for other options.
    if(!$mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE product_id='$pid' AND option_key='$keyEsc' AND status='active'")){ $fail(); }
    $optionPurchases=$mysqli->query("SELECT p.purchase_id,EXISTS(SELECT 1 FROM boom_chatshop_entitlements e WHERE e.purchase_id=p.purchase_id AND e.option_key='*' AND e.status='active') AS has_service_scope FROM boom_chatshop_purchases p WHERE p.product_id='$pid' AND p.option_id='$id' AND p.status='active' FOR UPDATE");
    if(!$optionPurchases){ $fail(); }
    while($pr=$optionPurchases->fetch_assoc()){
        if((int)$pr['has_service_scope']!==1){
            $purchaseId=(int)$pr['purchase_id'];
            if(!$mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_by='$uidAdmin',revoked_at='$now' WHERE purchase_id='$purchaseId' AND status='active'")){ $fail(); }
        }
    }
    $settingsQ=$mysqli->query("SELECT user_id,setting_json FROM boom_chatshop_user_settings WHERE product_key='$productEsc' AND active=1 FOR UPDATE");
    if(!$settingsQ){ $fail(); }
    while($sr=$settingsQ->fetch_assoc()){
        $payload=csDecode($sr['setting_json'],[]);
        $choice=is_array($payload['choice'] ?? null)?$payload['choice']:$payload;
        $selected=(string)($payload['selected_option_key'] ?? $payload['option_key'] ?? $choice['option_key'] ?? '');
        if($selected===$optionKey){
            $member=(int)$sr['user_id'];
            if(!$mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,setting_json='{}',updated_at='$now' WHERE user_id='$member' AND product_key='$productEsc'")){ $fail(); }
            $affectedUsers[$member]=true;
        }
    }
    if(!$mysqli->query("DELETE FROM boom_chatshop_options WHERE option_id='$id' LIMIT 1") || $mysqli->affected_rows!==1){ $fail(); }
    if($productKey==='addon.vip-frame' && $optionKey==='vip-frame-001'){
        if(!$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('addon.vip-frame-option-deleted-vip-frame-001','1','$now') ON DUPLICATE KEY UPDATE setting_value='1',updated_at=VALUES(updated_at)")){ $fail(); }
    }
    csAudit('option_delete_revoke',$productKey.':'.$optionKey,0,['option_id'=>$id,'affected_users'=>count($affectedUsers)]);
    if(!$mysqli->commit()){ $mysqli->rollback(); csReply(false,[],'تعذر اعتماد حذف الخيار.'); }
    csDeleteOrphanAdminAsset($asset);
    if(function_exists('redisUpdateUser')){ foreach(array_keys($affectedUsers) as $memberId){ redisUpdateUser((int)$memberId); } }
    csReply(true,['deleted'=>true,'affected_users'=>count($affectedUsers)],'حُذف الخيار نهائيًا وأزيل تأثيره الحالي من أعضائه؛ سجل الشراء محفوظ.');
}
function csAdminDeleteProduct(){
    global $mysqli,$data;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $key=trim((string)($_POST['product_key'] ?? ''));
    if(!preg_match('/^[a-z0-9][a-z0-9._-]{1,99}$/i',$key)){ csReply(false,[],'معرف المنتج غير صالح.'); }
    $keyEsc=$mysqli->real_escape_string($key); $now=time(); $adminId=(int)$data['user_id'];
    $pq=$mysqli->query("SELECT * FROM boom_chatshop_products WHERE product_key='$keyEsc' LIMIT 1");
    if(!$pq || !$pq->num_rows){ csReply(false,[],'المنتج غير موجود.'); }
    $product=$pq->fetch_assoc(); $pid=(int)$product['product_id'];
    $assets=[];
    $opts=$mysqli->query("SELECT asset_path FROM boom_chatshop_options WHERE product_id='$pid'");
    if(!$opts){ csReply(false,[],'تعذر قراءة مكتبة المنتج؛ لم يتم الحذف.'); }
    while($or=$opts->fetch_assoc()){ if((string)$or['asset_path']!=='')$assets[]=(string)$or['asset_path']; }
    $settings=csDecode($product['settings_json'],[]); if(!empty($settings['admin_background_url']))$assets[]=(string)$settings['admin_background_url'];
    $purchases=[]; $users=[];
    if(!$mysqli->begin_transaction()){ csReply(false,[],'تعذر بدء معاملة الحذف.'); }
    $fail=function() use ($mysqli){ $mysqli->rollback(); csReply(false,[],'تعذر إكمال حذف المنتج؛ أُلغيت جميع التغييرات.'); };
    $purchaseQ=$mysqli->query("SELECT * FROM boom_chatshop_purchases WHERE product_id='$pid' AND status='active' FOR UPDATE");
    if(!$purchaseQ){ $fail(); }
    while($pr=$purchaseQ->fetch_assoc()){$purchases[]=$pr;$users[(int)$pr['user_id']]=true;}
    $entitlementUsers=$mysqli->query("SELECT user_id FROM boom_chatshop_entitlements WHERE product_id='$pid' AND status='active' FOR UPDATE");
    if(!$entitlementUsers){ $fail(); }
    while($er=$entitlementUsers->fetch_assoc()){$users[(int)$er['user_id']]=true;}
    $settingUsers=$mysqli->query("SELECT user_id FROM boom_chatshop_user_settings WHERE product_key='$keyEsc' AND active=1 FOR UPDATE");
    if(!$settingUsers){ $fail(); }
    while($sr=$settingUsers->fetch_assoc()){$users[(int)$sr['user_id']]=true;}
    if(!$mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE product_id='$pid' AND status='active'")){ $fail(); }
    if(!$mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_by='$adminId',revoked_at='$now' WHERE product_id='$pid' AND status='active'")){ $fail(); }
    if(!$mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,setting_json='{}',updated_at='$now' WHERE product_key='$keyEsc'")){ $fail(); }
    if(!$mysqli->query("DELETE FROM boom_chatshop_options WHERE product_id='$pid'")){ $fail(); }
    if($key==='feature.name-placard'){
        if(!$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('feature.name-placard-deleted','1','$now') ON DUPLICATE KEY UPDATE setting_value='1',updated_at=VALUES(updated_at)")){ $fail(); }
    }
    if($key==='addon.vip-frame'){
        if(!$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('addon.vip-frame-deleted','1','$now') ON DUPLICATE KEY UPDATE setting_value='1',updated_at=VALUES(updated_at)")){ $fail(); }
    }
    if(!$mysqli->query("DELETE FROM boom_chatshop_products WHERE product_id='$pid' LIMIT 1") || $mysqli->affected_rows!==1){ $fail(); }
    $restored=[];
    foreach($purchases as $purchase){
        $member=(int)$purchase['user_id']; $did=false;
        if(function_exists('chatShopRestoreMembership')){$did=chatShopRestoreMembership($member,$purchase)||$did;}
        if(function_exists('chatShopRestoreUsername')){$did=chatShopRestoreUsername($member,$purchase)||$did;}
        if(function_exists('chatShopRestoreTheme')){$did=chatShopRestoreTheme($member,$purchase)||$did;}
        if($did){$restored[$member]=true;}
    }
    csAudit('product_delete_revoke',$key,0,['product_id'=>$pid,'revoked_purchases'=>count($purchases),'restored_users'=>count($restored)]);
    if(!$mysqli->commit()){ $mysqli->rollback(); csReply(false,[],'تعذر اعتماد حذف المنتج.'); }
    foreach(array_unique($assets) as $assetPath){csDeleteOrphanAdminAsset($assetPath);}
    if(function_exists('redisUpdateUser')){foreach(array_keys($users) as $memberId){redisUpdateUser((int)$memberId);}}
    csReply(true,['deleted'=>true,'revoked_purchases'=>count($purchases)],'حُذف المنتج نهائيًا وأزيلت تأثيراته الحالية وأُلغيت ملكياته النشطة؛ بقيت سجلات المشتريات محفوظة.');
}
function csAdminSave(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $key=trim((string)($_POST['product_key'] ?? ''));
    if(!preg_match('/^[a-z0-9][a-z0-9._-]{1,99}$/i',$key)){ csReply(false,[],'معرف المنتج غير صالح.'); }
    if($key==='addon.custom' || $key==='feature.create-room'){ csReply(false,[],'هذا المنتج غير مدعوم في كتالوج المتجر الحالي.'); }
    $name=trim((string)($_POST['product_name'] ?? ''));
    if($name==='' || mb_strlen($name)>160){ csReply(false,[],'اسم المنتج مطلوب وبحد أقصى 160 حرفًا.'); }
    $type=in_array($_POST['product_type'] ?? '',['membership','addon','feature'],true)?$_POST['product_type']:'feature';
    $category=trim((string)($_POST['category_key'] ?? 'features'));
    $existingProduct=csProductByKey($key);
    if(!empty($existingProduct)){
        $type=(string)$existingProduct['product_type'];
        $category=(string)$existingProduct['category_key'];
    }
    if(!preg_match('/^[a-z0-9_-]{1,40}$/i',$category)){ csReply(false,[],'القسم غير صالح.'); }
    $icon=preg_match('/^fa-[a-z0-9-]{1,70}$/i',$_POST['product_icon'] ?? '')?$_POST['product_icon']:'fa-bag-shopping';
    $color=preg_match('/^#[0-9a-f]{6}$/i',$_POST['product_color'] ?? '')?$_POST['product_color']:'#6d28d9';
    $jsonFields=['view_roles','price_roles','buy_roles','free_roles','duration_json','prices_json','settings_json'];
    $parsed=[];
    foreach($jsonFields as $f){
        $raw=(string)($_POST[$f] ?? ''); $v=json_decode($raw,true);
        if(!is_array($v)){ csReply(false,[],'صيغة إعداد '.$f.' يجب أن تكون JSON صحيحة.'); }
        if(in_array($f,['view_roles','price_roles','buy_roles','free_roles'],true)){
            $v=array_values(array_unique(array_filter(array_map('intval',$v),fn($n)=>$n>=0 && $n<=100)));
        }
        $parsed[$f]=$mysqli->real_escape_string(csJson($v));
    }
    $productSettings=csDecode(stripslashes($parsed['settings_json']),[]);
    if($key==='addon.vip-frame'){
        $productSettings['option_purchase_mode']='per_option';
    } elseif($type==='feature' || ($type==='addon' && $key!=='addon.special-msg')){
        $productSettings['option_purchase_mode']=($productSettings['option_purchase_mode'] ?? 'per_option')==='service'?'service':'per_option';
    } else {
        unset($productSettings['option_purchase_mode']);
    }
    if($key==='feature.profile-video'){
        $productSettings['max_video_seconds']=max(0,min(3600,(int)($productSettings['max_video_seconds'] ?? 0)));
        $productSettings['extract_audio_enabled']=!empty($productSettings['extract_audio_enabled']);
    } else {
        unset($productSettings['max_video_seconds'],$productSettings['extract_audio_enabled']);
    }
    if($key==='addon.special-msg'){
        $duration=csDecode(stripslashes($parsed['duration_json']),[]);
        $duration['week']=false; $duration['month']=false; $duration['permanent']=false;
        $parsed['duration_json']=$mysqli->real_escape_string(csJson($duration));
    }
    $background=(string)($productSettings['admin_background_url'] ?? '');
    if($background!==''){
        $verifiedBackground=csVerifiedAdminAssetPath($background);
        if($verifiedBackground===''){ csReply(false,[],'خلفية بطاقة الإدارة غير موجودة أو مسارها غير آمن.'); }
        $productSettings['admin_background_url']=$verifiedBackground;
    }
    $parsed['settings_json']=$mysqli->real_escape_string(csJson($productSettings));
    if($type==='membership'){
        $memberSettings=$productSettings;
        $rankId=(int)($memberSettings['rank_id'] ?? 0);
        if(!function_exists('chatShopIsMembershipRank') || !chatShopIsMembershipRank($rankId)){ csReply(false,[],'اختر رتبة عضوية أصلية موجودة في CodyChat.'); }
        $existingMemberships=$mysqli->query("SELECT product_key,settings_json FROM boom_chatshop_products WHERE product_type='membership' AND product_key<>'".$mysqli->real_escape_string($key)."'");
        if($existingMemberships){
            while($existingMembership=$existingMemberships->fetch_assoc()){
                $existingSettings=csDecode($existingMembership['settings_json'],[]);
                if((int)($existingSettings['rank_id'] ?? 0)===$rankId){ csReply(false,[],'هذه الرتبة مرتبطة بعضوية أخرى بالفعل؛ عدّل المنتج الموجود بدل إنشاء قيمة مكررة.'); }
            }
        }
        $category='memberships';
    }
    $description=$mysqli->real_escape_string(substr(trim((string)($_POST['product_desc'] ?? '')),0,500));
    $nameEsc=$mysqli->real_escape_string($name); $keyEsc=$mysqli->real_escape_string($key); $typeEsc=$mysqli->real_escape_string($type); $catEsc=$mysqli->real_escape_string($category); $iconEsc=$mysqli->real_escape_string($icon); $colorEsc=$mysqli->real_escape_string($color);
    $sort=(int)($_POST['sort_order'] ?? 0); $enabled=!empty($_POST['enabled'])?1:0; $visible=!empty($_POST['visible'])?1:0; $now=time();
    $previousAdminBackground='';
    $previousProductQ=$mysqli->query("SELECT settings_json FROM boom_chatshop_products WHERE product_key='$keyEsc' LIMIT 1");
    if($previousProductQ && $previousProductQ->num_rows){$previousSettings=csDecode($previousProductQ->fetch_assoc()['settings_json'],[]);$previousAdminBackground=(string)($previousSettings['admin_background_url'] ?? '');}
    $sql="INSERT INTO boom_chatshop_products (product_key,product_type,category_key,product_name,product_desc,product_icon,product_color,sort_order,enabled,visible,view_roles,price_roles,buy_roles,free_roles,duration_json,prices_json,settings_json,created_at,updated_at) VALUES ('$keyEsc','$typeEsc','$catEsc','$nameEsc','$description','$iconEsc','$colorEsc','$sort','$enabled','$visible','{$parsed['view_roles']}','{$parsed['price_roles']}','{$parsed['buy_roles']}','{$parsed['free_roles']}','{$parsed['duration_json']}','{$parsed['prices_json']}','{$parsed['settings_json']}','$now','$now') ON DUPLICATE KEY UPDATE product_type=VALUES(product_type),category_key=VALUES(category_key),product_name=VALUES(product_name),product_desc=VALUES(product_desc),product_icon=VALUES(product_icon),product_color=VALUES(product_color),sort_order=VALUES(sort_order),enabled=VALUES(enabled),visible=VALUES(visible),view_roles=VALUES(view_roles),price_roles=VALUES(price_roles),buy_roles=VALUES(buy_roles),free_roles=VALUES(free_roles),duration_json=VALUES(duration_json),prices_json=VALUES(prices_json),settings_json=VALUES(settings_json),updated_at=VALUES(updated_at)";
    if(!$mysqli->query($sql)){ csReply(false,[],'تعذر حفظ المنتج.'); }
    $newAdminBackground=(string)($productSettings['admin_background_url'] ?? '');
    if($previousAdminBackground!=='' && $previousAdminBackground!==$newAdminBackground){csDeleteOrphanAdminAsset($previousAdminBackground);}
    csAudit('product_save',$key,0,['enabled'=>$enabled,'visible'=>$visible]);
    csReply(true,['products'=>csCatalog(true)],'تم حفظ المنتج.');
}
function csAdminHide(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $key=$mysqli->real_escape_string((string)($_POST['product_key'] ?? ''));
    $mysqli->query("UPDATE boom_chatshop_products SET visible=0,enabled=0,updated_at='".time()."' WHERE product_key='$key'");
    csAudit('product_hide',$key);
    csReply(true,[],'تم إخفاء المنتج من الكتالوج مع الإبقاء على ملكياته السابقة.');
}
function csAdminSearchUsers(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $term=trim((string)($_POST['query'] ?? ''));
    if($term==='' || mb_strlen($term)>100){ csReply(false,[],'أدخل اسم عضو أو بريده.'); }
    $t=$mysqli->real_escape_string($term);
    $q=$mysqli->query("SELECT user_id,user_name,user_email,user_tumb,user_rank,user_gold,user_ruby FROM boom_users WHERE user_name LIKE '%$t%' OR user_email LIKE '%$t%' ORDER BY user_id DESC LIMIT 25");
    $users=[]; if($q){ while($r=$q->fetch_assoc()){ $r['user_id']=(int)$r['user_id']; $r['user_rank']=(int)$r['user_rank']; $r['user_gold']=(int)$r['user_gold']; $r['user_ruby']=(int)$r['user_ruby']; $r['avatar']=myAvatar($r['user_tumb']); $users[]=$r; }}
    csReply(true,['users'=>$users]);
}
function csAdminUserPurchases(){
    global $mysqli;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $uid=(int)($_POST['user_id'] ?? 0);
    $q=$mysqli->query("SELECT purchase_id,product_key,product_name_snapshot,option_snapshot,price,currency,duration_key,bought_at,ends_at,status FROM boom_chatshop_purchases WHERE user_id='$uid' ORDER BY purchase_id DESC LIMIT 500");
    $rows=[]; if($q){ while($r=$q->fetch_assoc()){ $rows[]=$r; }}
    csReply(true,['purchases'=>$rows]);
}
function csAdminRevoke(){
    global $mysqli,$data;
    if(!canManageAddons()){ csReply(false,[],'الوصول مرفوض.'); }
    $id=(int)($_POST['purchase_id'] ?? 0); $now=time();
    $mysqli->begin_transaction();
    $q=$mysqli->query("SELECT * FROM boom_chatshop_purchases WHERE purchase_id='$id' AND status='active' FOR UPDATE");
    if(!$q || !$q->num_rows){ $mysqli->rollback(); csReply(false,[],'الشراء غير نشط أو غير موجود.'); }
    $p=$q->fetch_assoc(); $uid=(int)$p['user_id'];
    $mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_by='".(int)$data['user_id']."',revoked_at='$now' WHERE purchase_id='$id'");
    $mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE purchase_id='$id'");
    $membershipRestored=function_exists('chatShopRestoreMembership') ? chatShopRestoreMembership($uid,$p) : false;
    $usernameRestored=function_exists('chatShopRestoreUsername') ? chatShopRestoreUsername($uid,$p) : false;
    $themeRestored=function_exists('chatShopRestoreTheme') ? chatShopRestoreTheme($uid,$p) : false;
    $key=$mysqli->real_escape_string($p['product_key']);
    $remain=$mysqli->query("SELECT entitlement_id FROM boom_chatshop_entitlements WHERE user_id='$uid' AND product_key='$key' AND status='active' AND (ends_at IS NULL OR ends_at>'$now') LIMIT 1");
    if(!$remain || !$remain->num_rows){ $mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,updated_at='$now' WHERE user_id='$uid' AND product_key='$key'"); }
    csAudit('admin_revoke',$p['product_key'],$uid,['purchase_id'=>$id]);
    $mysqli->commit();
    if(($membershipRestored || $usernameRestored || $themeRestored) && function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
    boomNotify('custom',['target'=>$uid,'custom'=>'تم إلغاء تفعيل مشترياتك من قبل الإدارة.','icon'=>'warning']);
    csReply(true,[],'تم إلغاء الملكية دون رد الذهب أو الياقوت.');
}
function csAdminRevokeAll(){
    global $mysqli,$data;
    if(!canManageAddons() || (int)($_POST['confirm_all'] ?? 0)!==1){ csReply(false,[],'يلزم تأكيد إداري صريح.'); }
    $now=time();
    $countQ=$mysqli->query("SELECT COUNT(*) AS n FROM boom_chatshop_purchases WHERE status='active'");
    $count=$countQ?(int)$countQ->fetch_assoc()['n']:0;
    $membershipQ=$mysqli->query("SELECT p.* FROM boom_chatshop_purchases p INNER JOIN boom_chatshop_products pr ON pr.product_id=p.product_id WHERE p.status='active' AND pr.product_type='membership' ORDER BY p.user_id ASC,p.ends_at DESC,p.purchase_id DESC");
    $membershipPurchases=[]; if($membershipQ){ while($row=$membershipQ->fetch_assoc()){ $membershipPurchases[]=$row; }}
    $specialQ=$mysqli->query("SELECT * FROM boom_chatshop_purchases WHERE status='active' AND product_key IN ('feature.change-username','feature.theme') ORDER BY user_id ASC,purchase_id ASC");
    $specialPurchases=[]; if($specialQ){while($row=$specialQ->fetch_assoc()){$specialPurchases[]=$row;}}
    $mysqli->begin_transaction();
    $mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_by='".(int)$data['user_id']."',revoked_at='$now' WHERE status='active'");
    $mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE status='active'");
    $mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,updated_at='$now'");
    $byUser=[];
    foreach($membershipPurchases as $membershipPurchase){ $byUser[(int)$membershipPurchase['user_id']][]=$membershipPurchase; }
    if(function_exists('chatShopRestoreMembershipBatch')){
        foreach($byUser as $memberId=>$memberPurchases){ chatShopRestoreMembershipBatch($memberId,$memberPurchases); }
    }
    $specialByUser=[]; foreach($specialPurchases as $sp){$specialByUser[(int)$sp['user_id']][]=$sp;}
    foreach($specialByUser as $memberId=>$items){foreach($items as $sp){if($sp['product_key']==='feature.change-username' && function_exists('chatShopRestoreUsername')){chatShopRestoreUsername($memberId,$sp);}if($sp['product_key']==='feature.theme' && function_exists('chatShopRestoreTheme')){chatShopRestoreTheme($memberId,$sp);}}}
    csAudit('revoke_all','all',0,['purchase_count'=>$count]);
    $mysqli->commit();
    if(function_exists('redisUpdateUser')){ foreach(array_unique(array_merge(array_keys($byUser),array_keys($specialByUser ?? []))) as $memberId){ redisUpdateUser((int)$memberId); } }
    csReply(true,['revoked_purchases'=>$count],'تم إلغاء جميع الملكيات النشطة دون رد الأرصدة.');
}
function csExtractProfileVideoAudio(){
    global $mysqli,$data,$setting;
    $uid=(int)$data['user_id'];
    if(!function_exists('chatShopHasEntitlement') || !chatShopHasEntitlement($uid,'feature.profile-video')){
        csReply(false,[],'يجب امتلاك فيديو خلفية الملف أولًا.');
    }
    $product=csProductByKey('feature.profile-video');
    $settings=csDecode($product['settings_json'] ?? '',[]);
    if(empty($settings['extract_audio_enabled'])){ csReply(false,[],'استخراج صوت الفيديو متوقف من إدارة الإضافة.'); }
    $binary=csFFmpegBinary();
    if($binary==='' || !function_exists('proc_open')){ csReply(false,[],'FFmpeg غير متاح على الاستضافة حاليًا؛ يمكن تفعيل الميزة بعد تثبيته.'); }
    $q=$mysqli->query("SELECT setting_json FROM boom_chatshop_user_settings WHERE user_id='$uid' AND product_key='feature.profile-video' AND active=1 LIMIT 1 FOR UPDATE");
    if(!$q || !$q->num_rows){ csReply(false,[],'لم يتم حفظ فيديو في الملف الشخصي بعد.'); }
    $stored=csDecode($q->fetch_assoc()['setting_json'],[]);
    $choice=is_array($stored['choice'] ?? null)?$stored['choice']:[];
    $videoUrl=(string)($choice['profileVideoUrl'] ?? $choice['video_url'] ?? '');
    if(!preg_match('~^addons/chatshop/upload/'.preg_quote((string)$uid,'~').'/[a-f0-9]{40}\.(?:mp4|webm|mov|avi|mkv|ogv)$~i',$videoUrl)){
        csReply(false,[],'مسار الفيديو المحفوظ غير صالح.');
    }
    $filename=basename($videoUrl);
    $userDir=realpath(__DIR__.'/../upload/'.$uid);
    $source=realpath(__DIR__.'/../upload/'.$uid.'/'.$filename);
    if(!$userDir || !$source || strpos($source,$userDir.DIRECTORY_SEPARATOR)!==0 || !is_file($source)){
        csReply(false,[],'ملف الفيديو غير موجود في مساحة تخزين حسابك.');
    }
    $outName=bin2hex(random_bytes(20)).'.mp3';
    $target=$userDir.DIRECTORY_SEPARATOR.$outName;
    $pipes=[];
    $proc=@proc_open([$binary,'-v','error','-y','-i',$source,'-vn','-codec:a','libmp3lame','-q:a','4','-f','mp3',$target],
        [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,null,['bypass_shell'=>true]);
    if(!is_resource($proc)){ csReply(false,[],'تعذر تشغيل FFmpeg من PHP.'); }
    fclose($pipes[0]);
    $stdout=stream_get_contents($pipes[1]); fclose($pipes[1]);
    $stderr=stream_get_contents($pipes[2]); fclose($pipes[2]);
    $status=proc_close($proc);
    if($status!==0 || !is_file($target) || filesize($target)<1){
        @unlink($target);
        csReply(false,[],'لم يستطع FFmpeg استخراج مسار صوت صالح من الفيديو.');
    }
    $maxMb=(float)($setting['max_music'] ?? 0);
    $maxBytes=$maxMb>0?(int)($maxMb*1024*1024):0;
    $size=(int)filesize($target);
    if($maxBytes<1 || $size>$maxBytes){
        @unlink($target);
        csReply(false,[],'حجم الصوت المستخرج يتجاوز حد الموسيقى الأصلي في CodyChat.');
    }
    @chmod($target,0640);
    $relative='addons/chatshop/upload/'.$uid.'/'.$outName;
    $oldAudio=(string)($choice['extractedAudioUrl'] ?? '');
    $choice['extractedAudioUrl']=$relative;
    $choice['extractedAudioName']=mb_substr(pathinfo((string)($choice['profileVideoUrl'] ?? 'video'),PATHINFO_FILENAME),0,90);
    $stored['choice']=$choice;
    $stored['selected_option_key']=(string)($stored['selected_option_key'] ?? $stored['option_key'] ?? '');
    $stored['option_key']=(string)($stored['option_key'] ?? '');
    $now=time(); $pathEsc=$mysqli->real_escape_string($relative);
    $nameEsc=$mysqli->real_escape_string($choice['extractedAudioName']);
    $mime='audio/mpeg'; $productKey='feature.profile-video';
    $mysqli->begin_transaction();
    $ins=$mysqli->query("INSERT INTO boom_chatshop_uploads (user_id,product_key,file_path,file_name,mime_type,file_size,created_at) VALUES ('$uid','$productKey','$pathEsc','$nameEsc','$mime','$size','$now')");
    $json=$mysqli->real_escape_string(csJson($stored));
    if(!$ins || !$mysqli->query("UPDATE boom_chatshop_user_settings SET setting_json='$json',updated_at='$now' WHERE user_id='$uid' AND product_key='feature.profile-video' AND active=1")){
        $mysqli->rollback(); @unlink($target); csReply(false,[],'تعذر حفظ الموسيقى المستخرجة في ملفك الشخصي.');
    }
    if($oldAudio!=='' && preg_match('~^addons/chatshop/upload/'.preg_quote((string)$uid,'~').'/[a-f0-9]{40}\.mp3$~i',$oldAudio)){
        $oldName=basename($oldAudio);
        $mysqli->query("DELETE FROM boom_chatshop_uploads WHERE user_id='$uid' AND file_path='".$mysqli->real_escape_string($oldAudio)."'");
    }
    csAudit('video_audio_extract','feature.profile-video',$uid,['bytes'=>$size]);
    $mysqli->commit();
    if($oldAudio!=='' && isset($oldName)){
        $oldFile=realpath($userDir.DIRECTORY_SEPARATOR.$oldName);
        if($oldFile && strpos($oldFile,$userDir.DIRECTORY_SEPARATOR)===0 && $oldFile!==$source && $oldFile!==$target){ @unlink($oldFile); }
    }
    csReply(true,['url'=>$relative,'name'=>$nameEsc,'size'=>$size],'تم استخراج صوت الفيديو وحفظه كموسيقى في معاينة الملف الشخصي.');
}
function csPrivateName(){
    global $mysqli;
    $target=(int)($_POST['target_id'] ?? 0);
    if($target<1){ csReply(false,[],'المستخدم غير صالح.'); }
    $q=$mysqli->query("SELECT user_id,user_name,user_color,user_font FROM boom_users WHERE user_id='$target' LIMIT 1");
    if(!$q || !$q->num_rows){ csReply(false,[],'المستخدم غير موجود.'); }
    $user=$q->fetch_assoc();
    $html=function_exists('chatShopNameMarkup')?chatShopNameMarkup($target,(string)$user['user_name'],'private',myColorFont($user)):htmlspecialchars((string)$user['user_name'],ENT_QUOTES,'UTF-8');
    csReply(true,['html'=>$html]);
}

function csNativePrivateRequestAllowed($recipient){
    global $data;
    if(empty($recipient) || (int)($recipient['user_id'] ?? 0)===(int)$data['user_id'] || !userCanPrivate($recipient)){
        return false;
    }
    if((function_exists('privateBlocked') && privateBlocked()) || ignored($recipient) || ignoring($recipient)){
        return false;
    }
    $targetPrivate=(int)($recipient['user_private'] ?? 1);
    $myPrivate=(int)($data['user_private'] ?? 1);
    if(($targetPrivate===0 || $myPrivate===0) && !canBypassPrivate($recipient)){
        return false;
    }
    if(($targetPrivate===2 || $myPrivate===2) && !haveFriendship($recipient) && !canBypassPrivate($recipient)){
        return false;
    }
    if(($targetPrivate===3 || $myPrivate===3) && isGuest($data)){
        return false;
    }
    return true;
}
function csDMStatus(){
    global $mysqli,$data;
    $target=(int)($_POST['target_id'] ?? 0); $me=(int)$data['user_id'];
    if($target<1 || $target===$me){ csReply(false,[],'المستلم غير صالح.'); }
    $out=['gated'=>false,'can_send'=>false,'outgoing_requires'=>false,'outgoing_pending'=>false,'incoming_pending'=>false,'incoming_request_id'=>0,'outgoing_approved'=>false,'incoming_approved'=>false,'request_allowed'=>false];
    if(!chatShopInstalled()){ csReply(true,$out); }
    $targetUser=userRelationDetails($target);
    $out['outgoing_approved']=chatShopPrivateApproved($me,$target);
    if(chatShopRequiresPrivateRequest($me)){
        $incomingApproval=$mysqli->query("SELECT approval_id FROM boom_chatshop_dm_approvals WHERE requester_id='$target' AND recipient_id='$me' AND revoked_at=0 LIMIT 1");
        $out['incoming_approved']=($incomingApproval && $incomingApproval->num_rows>0);
    }
    if(function_exists('chatShopPrivateRequestStyle')){
        $out['request_style']=chatShopPrivateRequestStyle($target);
        $out['incoming_request_style']=chatShopPrivateRequestStyle($me);
    }
    if(!empty($targetUser)){
        $out['can_send']=function_exists('canSendPrivate')?canSendPrivate($targetUser):false;
        $out['request_allowed']=csNativePrivateRequestAllowed($targetUser);
    }
    if(chatShopRequiresPrivateRequest($target) && !$out['outgoing_approved']){
        $out['outgoing_requires']=true;
        $q=$mysqli->query("SELECT request_id FROM boom_chatshop_dm_requests WHERE requester_id='$me' AND recipient_id='$target' AND request_status='pending' LIMIT 1");
        $out['outgoing_pending']=($q && $q->num_rows>0);
        $out['gated']=true;
    }
    if(chatShopRequiresPrivateRequest($me)){
        $q=$mysqli->query("SELECT request_id FROM boom_chatshop_dm_requests WHERE requester_id='$target' AND recipient_id='$me' AND request_status='pending' LIMIT 1");
        if($q && $q->num_rows){
            $r=$q->fetch_assoc();
            $out['incoming_pending']=true;
            $out['incoming_request_id']=(int)$r['request_id'];
            $out['gated']=true;
        }
    }
    csReply(true,$out);
}
function csDMRequest(){
    global $mysqli,$data;
    $target=(int)($_POST['target_id'] ?? 0); $from=(int)$data['user_id'];
    if($target<1 || $target===$from){ csReply(false,[],'المستلم غير صالح.'); }
    $user=userRelationDetails($target);
    if(empty($user) || !chatShopRequiresPrivateRequest($target)){ csReply(false,[],'هذا العضو لا يستخدم طلبات المراسلة.'); }
    if(!csNativePrivateRequestAllowed($user)){ csReply(false,[],'إعدادات الخصوصية أو الحظر لا تسمح بإرسال الطلب.'); }
    $since=time()-600;
    $rate=$mysqli->query("SELECT COUNT(*) AS n FROM boom_chatshop_dm_requests WHERE requester_id='$from' AND created_at>'$since'");
    if($rate && (int)$rate->fetch_assoc()['n']>=3){ csReply(false,[],'تجاوزت عدد طلبات المراسلة المسموح بها مؤقتًا.'); }
    $now=time();
    $mysqli->begin_transaction();
    $ok=$mysqli->query("INSERT INTO boom_chatshop_dm_requests (requester_id,recipient_id,request_status,created_at,updated_at) VALUES ('$from','$target','pending','$now','$now') ON DUPLICATE KEY UPDATE request_status='pending',created_at=VALUES(created_at),updated_at=VALUES(updated_at)");
    if(!$ok){ $mysqli->rollback(); csReply(false,[],'تعذر حفظ طلب المراسلة.'); }
    csAudit('dm_request',$from.'>'.$target,$target);
    $mysqli->commit();
    $fromName=htmlspecialchars((string)$data['user_name'],ENT_QUOTES,'UTF-8');
    boomNotify('custom',['target'=>$target,'custom'=>'هذا العضو يريد التحدث معك: '.$fromName,'source'=>'user','sourceid'=>$from,'icon'=>'comment']);
    csReply(true,[],'تم إرسال طلب المراسلة.');
}
function csDMRespond(){
    global $mysqli,$data;
    $requestId=(int)($_POST['request_id'] ?? 0); $accept=(int)($_POST['accept'] ?? 0); $uid=(int)$data['user_id']; $now=time();
    if($requestId<1 || !in_array($accept,[0,1],true)){ csReply(false,[],'بيانات الطلب غير صالحة.'); }
    $mysqli->begin_transaction();
    $q=$mysqli->query("SELECT * FROM boom_chatshop_dm_requests WHERE request_id='$requestId' AND recipient_id='$uid' AND request_status='pending' LIMIT 1 FOR UPDATE");
    if(!$q || !$q->num_rows){ $mysqli->rollback(); csReply(false,[],'طلب المراسلة غير موجود أو تمت معالجته.'); }
    $r=$q->fetch_assoc(); $from=(int)$r['requester_id'];
    if($accept===1){
        $fromUser=userRelationDetails($from);
        if(empty($fromUser) || !csNativePrivateRequestAllowed($fromUser)){
            $mysqli->rollback();
            csReply(false,[],'تغيّرت إعدادات الخصوصية أو الحظر؛ لا يمكن قبول هذا الطلب.');
        }
        $approved=$mysqli->query("INSERT INTO boom_chatshop_dm_approvals (requester_id,recipient_id,created_at,revoked_at) VALUES ('$from','$uid','$now',0) ON DUPLICATE KEY UPDATE created_at=VALUES(created_at),revoked_at=0");
        if(!$approved){ $mysqli->rollback(); csReply(false,[],'تعذر حفظ موافقة المراسلة.'); }
        $custom='تمت الموافقة على طلب مراسلتك.';
        $actionKey='dm_approve';
    } else {
        $custom='تم رفض طلب المراسلة.';
        $actionKey='dm_reject';
    }
    if(!$mysqli->query("UPDATE boom_chatshop_dm_requests SET request_status='".($accept===1?'approved':'rejected')."',updated_at='$now' WHERE request_id='$requestId' AND recipient_id='$uid' AND request_status='pending'")){
        $mysqli->rollback(); csReply(false,[],'تعذر تحديث حالة طلب المراسلة.');
    }
    csAudit($actionKey,$from.'>'.$uid,$from);
    $mysqli->commit();
    boomNotify('custom',['target'=>$from,'custom'=>$custom,'source'=>'user','sourceid'=>$uid,'icon'=>'comment']);
    csReply(true,[],$custom);
}

function csDMRevoke(){
    global $mysqli,$data;
    $other=(int)($_POST['other_id'] ?? 0); $uid=(int)$data['user_id']; $now=time();
    if($other<1 || $other===$uid){ csReply(false,[],'المستخدم غير صالح.'); }
    $mysqli->begin_transaction();
    $q=$mysqli->query("UPDATE boom_chatshop_dm_approvals SET revoked_at='$now' WHERE requester_id='$other' AND recipient_id='$uid' AND revoked_at=0");
    if(!$q){ $mysqli->rollback(); csReply(false,[],'تعذر إلغاء موافقة المراسلة.'); }
    csAudit('dm_revoke',$other.'>'.$uid,$other);
    $mysqli->commit();
    csReply(true,[],'تم إلغاء الموافقة.');
}


$action=(string)($_POST['action'] ?? '');
switch($action){
    case 'bootstrap': csReply(true,csBootstrap()); break;
    case 'buy': csBuy(); break;
    case 'publish_special_message': csPublishSpecial(); break;
    case 'activate': csActivate(); break;
    case 'cancel_own': csCancelOwn(); break;
    case 'upload': csUpload(); break;
    case 'extract_video_audio': csExtractProfileVideoAudio(); break;
    case 'admin_list': csAdminList(); break;
    case 'sidebar_config': csPublicSidebarConfig(); break;
    case 'admin_save_config': csAdminSaveConfig(); break;
    case 'admin_save': csAdminSave(); break;
    case 'admin_options_list': csAdminOptionsList(); break;
    case 'admin_option_save': csAdminOptionSave(); break;
    case 'admin_option_delete': csAdminOptionDelete(); break;
    case 'admin_option_hide': csAdminOptionHide(); break;
    case 'admin_hide': csAdminHide(); break;
    case 'admin_delete': csAdminDeleteProduct(); break;
    case 'admin_search_users': csAdminSearchUsers(); break;
    case 'admin_user_purchases': csAdminUserPurchases(); break;
    case 'admin_revoke': csAdminRevoke(); break;
    case 'admin_revoke_all': csAdminRevokeAll(); break;
    case 'private_name': csPrivateName(); break;
    case 'dm_status': csDMStatus(); break;
    case 'dm_request': csDMRequest(); break;
    case 'dm_respond': csDMRespond(); break;
    case 'dm_revoke': csDMRevoke(); break;
    default: csReply(false,[],'طلب غير معروف.');
}
?>
