<?php
if(!defined('BOOM')){ return; }

function chatShopInstalled(){
    global $mysqli;
    static $active = null;
    if($active !== null){ return $active; }
    $q = $mysqli->query("SELECT addons_id FROM boom_addons WHERE addons = 'chatshop' LIMIT 1");
    $active = ($q && $q->num_rows > 0);
    return $active;
}
function chatShopHasEntitlement($userId, $productKey){
    global $mysqli;
    static $cache=[];
    $uid=(int)$userId; $productKey=(string)$productKey; $cacheKey=$uid.':'.$productKey;
    if(array_key_exists($cacheKey,$cache)){ return $cache[$cacheKey]; }
    if(!chatShopInstalled()){ return $cache[$cacheKey]=false; }
    $key=$mysqli->real_escape_string($productKey); $now=time();
    $q=$mysqli->query("SELECT entitlement_id FROM boom_chatshop_entitlements WHERE user_id='$uid' AND product_key='$key' AND status='active' AND starts_at<='$now' AND (ends_at IS NULL OR ends_at>'$now') LIMIT 1");
    return $cache[$cacheKey]=($q && $q->num_rows>0);
}

function chatShopRevokeNativeConflicts($userId, $productKeys){
    global $mysqli;
    $uid=(int)$userId;
    if($uid<1 || !chatShopInstalled() || !is_array($productKeys) || !$productKeys){ return false; }
    $allowed=[
        'feature.change-username',
        'feature.name-color',
        'feature.name-font',
        'feature.text-color',
        'feature.text-font',
        'feature.status-text',
        'feature.profile-color',
        'feature.profile-shadow',
        'feature.profile-icons-color',
        'feature.theme'
    ];
    $keys=[];
    foreach($productKeys as $key){
        $key=(string)$key;
        if(in_array($key,$allowed,true) && !in_array($key,$keys,true)){ $keys[]=$key; }
    }
    if(!$keys){ return false; }
    $now=time();
    $escaped=array_map(function($key) use ($mysqli){ return $mysqli->real_escape_string($key); },$keys);
    $sqlKeys="'".implode("','",$escaped)."'";
    if(!$mysqli->begin_transaction()){ return false; }
    $ok=true;
    $ok=$ok && $mysqli->query("UPDATE boom_chatshop_purchases SET status='revoked',revoked_by=0,revoked_at='$now' WHERE user_id='$uid' AND status='active' AND product_key IN ($sqlKeys)");
    $ok=$ok && $mysqli->query("UPDATE boom_chatshop_entitlements SET status='revoked',updated_at='$now' WHERE user_id='$uid' AND status='active' AND product_key IN ($sqlKeys)");
    $ok=$ok && $mysqli->query("UPDATE boom_chatshop_user_settings SET active=0,updated_at='$now' WHERE user_id='$uid' AND product_key IN ($sqlKeys)");
    if(!$ok){ $mysqli->rollback(); return false; }
    return $mysqli->commit();
}

function chatShopSettingEntitlementAllowed($scopes,$productKey,$setting){
    $items=$scopes[$productKey] ?? [];
    if(!$items){ return false; }
    $choice=is_array($setting['choice'] ?? null)?$setting['choice']:$setting;
    $selected=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? $choice['option_key'] ?? '');
    foreach($items as $item){
        $scope=(string)($item['option_key'] ?? '');
        if($scope==='*' || $scope===$selected){ return true; }
    }
    return false;
}
function chatShopSetting($userId, $productKey){
    global $mysqli;
    if(!chatShopInstalled()){ return []; }
    $uid=(int)$userId; $key=$mysqli->real_escape_string((string)$productKey);
    $q=$mysqli->query("SELECT setting_json,active FROM boom_chatshop_user_settings WHERE user_id='$uid' AND product_key='$key' LIMIT 1");
    if(!$q || !$q->num_rows){ return []; }
    $row=$q->fetch_assoc();
    if((int)$row['active']!==1){ return []; }
    $decoded=json_decode((string)$row['setting_json'],true);
    if(!is_array($decoded)){ return []; }
    return chatShopSettingEntitlementAllowed(chatShopUserEntitlementScopes($uid),(string)$productKey,$decoded)?$decoded:[];
}
function chatShopEnsureVipFrameProduct(){
    global $mysqli;
    static $done=false;
    if($done || !chatShopInstalled()){ return; }
    $done=true;
    $removed=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='addon.vip-frame-deleted' LIMIT 1");
    if(!$removed){ $done=false; return; }
    if($removed->num_rows && (string)$removed->fetch_assoc()['setting_value']==='1'){ return; }
    $now=time();
    $settings='{"view_key":"addon-vip-frame","option_purchase_mode":"per_option"}';
    $settingsEsc=$mysqli->real_escape_string($settings);
    $sql="INSERT IGNORE INTO boom_chatshop_products (product_key,product_type,category_key,product_name,product_desc,product_icon,product_color,sort_order,enabled,visible,view_roles,price_roles,buy_roles,free_roles,duration_json,prices_json,settings_json,created_at,updated_at) VALUES ('addon.vip-frame','addon','addons','إيطارات VIP','إطارات VIP مميزة لصورة العضو مع تحكم كامل في الحجم والسعر والصلاحيات','fa-gem','#991b1b',1,0,0,'[]','[]','[]','[]','{\"week\":false,\"month\":false,\"permanent\":false}','{}','$settingsEsc','$now','$now')";
    if(!$mysqli->query($sql)){ $done=false; return; }
    $product=$mysqli->query("SELECT product_id FROM boom_chatshop_products WHERE product_key='addon.vip-frame' LIMIT 1");
    if(!$product || !$product->num_rows){ $done=false; return; }
    $pid=(int)$product->fetch_assoc()['product_id'];
    $seed=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='addon.vip-frame-seed-v1' LIMIT 1");
    if(!$seed){ $done=false; return; }
    if(!$seed->num_rows){
        $optionRemoved=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='addon.vip-frame-option-deleted-vip-frame-001' LIMIT 1");
        if(!$optionRemoved){ $done=false; return; }
        if(!$optionRemoved->num_rows || (string)$optionRemoved->fetch_assoc()['setting_value']!=='1'){
            $asset=$mysqli->real_escape_string('addons/chatshop/upload/0/0bb690cc2382424e955cd83588619fc1ad637502.webp');
            $optionData=$mysqli->real_escape_string('{"frame_width_pct":158,"frame_height_pct":158,"frame_offset_x":0,"frame_offset_y":0,"show_public_chat":true}');
            $option=$mysqli->query("INSERT IGNORE INTO boom_chatshop_options (product_id,option_key,option_label,option_data,price_override,asset_path,sort_order,enabled) VALUES ('$pid','vip-frame-001','إطار VIP المتحرك','$optionData','{}','$asset',0,1)");
            if(!$option){ $done=false; return; }
        }
        $marker=$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('addon.vip-frame-seed-v1','1','$now') ON DUPLICATE KEY UPDATE setting_value='1',updated_at=VALUES(updated_at)");
        if(!$marker){ $done=false; return; }
    }
}

function chatShopEnsurePlacardFeature(){
    global $mysqli;
    static $done=false;
    if($done || !chatShopInstalled()){ return; }
    $done=true;
    $removed=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='feature.name-placard-deleted' LIMIT 1");
    if(!$removed){ $done=false; return; }
    if($removed->num_rows && (string)$removed->fetch_assoc()['setting_value']==='1'){ return; }
    $seeded=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='feature.name-placard-seed-v1' LIMIT 1");
    if(!$seeded){ $done=false; return; }
    if($seeded->num_rows && (string)$seeded->fetch_assoc()['setting_value']==='1'){ return; }
    $now=time();
    $settings='{"view_key":"feature-name-placard","option_purchase_mode":"per_option"}';
    $settingsEsc=$mysqli->real_escape_string($settings);
    $productSql="INSERT IGNORE INTO boom_chatshop_products (product_key,product_type,category_key,product_name,product_desc,product_icon,product_color,sort_order,enabled,visible,view_roles,price_roles,buy_roles,free_roles,duration_json,prices_json,settings_json,created_at,updated_at) VALUES ('feature.name-placard','feature','name','لافتة الاسم','لافتة ثابتة أو متحركة تتمدد تلقائيًا مع اسم العضو','fa-image','#7c3aed',6,0,0,'[]','[]','[]','[]','{\"week\":false,\"month\":false,\"permanent\":false}','{}','$settingsEsc','$now','$now')";
    if(!$mysqli->query($productSql)){ $done=false; return; }
    $productCheck=$mysqli->query("SELECT product_id FROM boom_chatshop_products WHERE product_key='feature.name-placard' LIMIT 1");
    if(!$productCheck || !$productCheck->num_rows){ $done=false; return; }
    $productId=(int)$productCheck->fetch_assoc()['product_id'];
    $seeds=[
        ['placard-flame','لافتة اللهب','{"height_em":1.58,"padding_x_em":0.52,"position":"center"}','addons/chatshop/upload/0/69c9a1c8527423d3494eb846ac41401a6213d486.gif',0],
        ['placard-wings','لافتة الأجنحة','{"height_em":1.62,"padding_x_em":0.58,"position":"center"}','addons/chatshop/upload/0/5d6f44cba733705237eecf1e240b53e40504ddec.gif',1],
        ['placard-purple','لافتة بنفسجية','{"height_em":1.58,"padding_x_em":0.54,"position":"center"}','addons/chatshop/upload/0/a3af60c172025b2fab860fc6b59416d26294b6b4.gif',2],
    ];
    foreach($seeds as $item){
        $key=$mysqli->real_escape_string($item[0]);
        $label=$mysqli->real_escape_string($item[1]);
        $json=$mysqli->real_escape_string($item[2]);
        $asset=$mysqli->real_escape_string($item[3]);
        $sort=(int)$item[4];
        $sql="INSERT IGNORE INTO boom_chatshop_options (product_id,option_key,option_label,option_data,price_override,asset_path,sort_order,enabled) VALUES ('$productId','$key','$label','$json','{}','$asset',$sort,1)";
        if(!$mysqli->query($sql)){ $done=false; return; }
    }
    // Existing databases used sort 6 for the banner and 7 for the name font. Repair them once without shifting fresh installs.
    $banner=$mysqli->query("SELECT sort_order FROM boom_chatshop_products WHERE product_key='feature.banner-name' LIMIT 1");
    if(!$banner){ $done=false; return; }
    if($banner->num_rows && (int)$banner->fetch_assoc()['sort_order']<=6){
        if(!$mysqli->query("UPDATE boom_chatshop_products SET sort_order=7,updated_at='$now' WHERE product_key='feature.banner-name'") ||
           !$mysqli->query("UPDATE boom_chatshop_products SET sort_order=8,updated_at='$now' WHERE product_key='feature.name-font'")){
            $done=false; return;
        }
    }
    $marker=$mysqli->query("INSERT INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('feature.name-placard-seed-v1','1','$now') ON DUPLICATE KEY UPDATE setting_value='1',updated_at=VALUES(updated_at)");
    if(!$marker){ $done=false; return; }
}
function chatShopNamePlacardStyle($userId){
    static $cache=[];
    $uid=(int)$userId;
    if($uid<1){ return ''; }
    if(array_key_exists($uid,$cache)){ return $cache[$uid]; }
    chatShopEnsurePlacardFeature();
    $all=chatShopAllUserSettings($uid);
    foreach(['feature.name-placard','feature.banner-name'] as $productKey){
        $setting=$all[$productKey] ?? [];
        if(!$setting){ continue; }
        $row=chatShopLibraryOption($productKey,$setting);
        if(!$row){ continue; }
        // Hidden items remain usable by owners; only checkout/catalog queries filter enabled=1.
        $asset=chatShopVerifiedLibraryAsset($row['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
        if($asset===''){ continue; }
        $cfg=$row['option_data'] ?? [];
        $height=max(1.2,min(2.15,(float)($cfg['height_em'] ?? 1.58)));
        $padX=max(0.10,min(0.90,(float)($cfg['padding_x_em'] ?? 0.54)));
        $url=htmlspecialchars($asset,ENT_QUOTES,'UTF-8');
        return $cache[$uid]='display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;box-sizing:border-box;font-size:inherit;width:max-content;height:'.$height.'em;min-height:'.$height.'em;max-width:100%;padding:0 '.$padX.'em;line-height:1;white-space:nowrap;overflow:visible;background-image:url(&quot;'.$url.'&quot;);background-size:100% 100%;background-position:center;background-repeat:no-repeat;';
    }
    return $cache[$uid]='';
}
function chatShopAllUserSettings($userId){
    global $mysqli;
    static $cache=[];
    $uid=(int)$userId;
    if($uid<1 || !chatShopInstalled()){ return []; }
    if(isset($cache[$uid])){ return $cache[$uid]; }
    $q=$mysqli->query("SELECT product_key,setting_json FROM boom_chatshop_user_settings WHERE user_id='$uid' AND active=1");
    $scopes=chatShopUserEntitlementScopes($uid); $out=[];
    if($q){ while($r=$q->fetch_assoc()){
        $v=json_decode((string)$r['setting_json'],true);
        if(is_array($v) && chatShopSettingEntitlementAllowed($scopes,(string)$r['product_key'],$v)){$out[$r['product_key']]=$v;}
    }}
    $cache[$uid]=$out;
    return $out;
}

function chatShopUserEntitlementScopes($userId){
    global $mysqli;
    static $cache=[];
    $uid=(int)$userId; if(isset($cache[$uid])){ return $cache[$uid]; }
    $now=time(); $out=[];
    if($uid<1 || !chatShopInstalled()){ return $cache[$uid]=$out; }
    $q=$mysqli->query("SELECT product_key,option_key,ends_at FROM boom_chatshop_entitlements WHERE user_id='$uid' AND status='active' AND starts_at<='$now' AND (ends_at IS NULL OR ends_at>'$now')");
    if($q){ while($r=$q->fetch_assoc()){
        if(!isset($out[$r['product_key']])){ $out[$r['product_key']]=[]; }
        $out[$r['product_key']][]=['option_key'=>(string)$r['option_key'],'ends_at'=>$r['ends_at']===null?null:(int)$r['ends_at']];
    }}
    $cache[$uid]=$out;
    return $out;
}

function chatShopChoiceValue($all,$productKey){
    $setting=$all[$productKey] ?? [];
    return is_array($setting['choice'] ?? null)?$setting['choice']:$setting;
}
function chatShopSafeColor($value,$fallback=''){
    $v=(string)$value;
    return preg_match('/^#[0-9a-f]{3,8}$/i',$v)?$v:$fallback;
}
function chatShopSafeGradient($value){
    $v=(string)$value;
    if(strlen($v)>220 || !preg_match('/^(linear|radial)-gradient\([#a-zA-Z0-9(),.%\s-]+\)$/',$v)){ return ''; }
    return $v;
}
function chatShopSafeBackground($value){
    $v=trim((string)$value);
    if($v==='' || strlen($v)>420 || preg_match('/[;{}<>\\]|url\s*\(/i',$v)){return '';}
    if(preg_match('/^#[0-9a-f]{3,8}$/i',$v) || preg_match('/^rgba?\([0-9, .%]+\)$/i',$v)){return $v;}
    if(preg_match('/^(?:(?:linear|radial)-gradient\([#a-zA-Z0-9(),.%\s-]+\))(?:\s*,\s*(?:(?:linear|radial)-gradient\([#a-zA-Z0-9(),.%\s-]+\)))*$/i',$v)){return $v;}
    return '';
}
function chatShopVerifiedLibraryAsset($assetPath,$extensions=['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']){
    $asset=trim((string)$assetPath);
    $allowed=array_values(array_intersect(['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg','mp3','m4a','aac','ogg','opus','wav','flac','mp4','webm','mov','avi','mkv','ogv'],array_map('strtolower',(array)$extensions)));
    if($asset==='' || !$allowed || !preg_match('~^addons/chatshop/upload/([0-9]+)/([a-f0-9]{40})\.([a-z0-9]+)$~i',$asset,$m)){ return ''; }
    $ext=strtolower($m[3]);
    if(!in_array($ext,$allowed,true)){ return ''; }
    $base=realpath(__DIR__.'/../upload');
    $ownerRoot=realpath(__DIR__.'/../upload/'.(int)$m[1]);
    $file=realpath(__DIR__.'/../upload/'.(int)$m[1].'/'.$m[2].'.'.$ext);
    if(!$base || !$ownerRoot || !$file || strpos($ownerRoot,$base.DIRECTORY_SEPARATOR)!==0 || strpos($file,$ownerRoot.DIRECTORY_SEPARATOR)!==0 || !is_file($file)){ return ''; }
    return $asset;
}
function chatShopLibraryOption($productKey,$setting){
    global $mysqli;
    if(!is_array($setting) || !$setting){ return []; }
    $choice=is_array($setting['choice'] ?? null)?$setting['choice']:$setting;
    $optionKey=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? $choice['option_key'] ?? '');
    if($optionKey==='' || $optionKey==='*'){ return []; }
    $productEsc=$mysqli->real_escape_string((string)$productKey);
    $optionEsc=$mysqli->real_escape_string($optionKey);
    $q=$mysqli->query("SELECT o.option_key,o.option_label,o.option_data,o.asset_path FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE p.product_key='$productEsc' AND o.option_key='$optionEsc' LIMIT 1");
    if(!$q || !$q->num_rows){ return []; }
    $row=$q->fetch_assoc();
    $row['option_data']=json_decode((string)$row['option_data'],true);
    if(!is_array($row['option_data'])){ $row['option_data']=[]; }
    return $row;
}

function chatShopCompanionMarkup($userId,$place){
    global $mysqli;
    static $cache=[];
    $uid=(int)$userId; $cacheKey=$uid.':'.(string)$place;
    if(array_key_exists($cacheKey,$cache)){ return $cache[$cacheKey]; }
    if($uid<1){ return $cache[$cacheKey]=''; }
    $all=chatShopAllUserSettings($uid); $setting=$all['addon.companion'] ?? []; if(!$setting){ return $cache[$cacheKey]=''; }
    $choice=chatShopChoiceValue($all,'addon.companion');
    $optionKey=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? $choice['selectedFrameId'] ?? $choice['selectedCompanionId'] ?? $choice['option_key'] ?? '');
    if($optionKey==='*'){ $optionKey=(string)($setting['selected_option_key'] ?? $choice['selectedFrameId'] ?? $choice['selectedCompanionId'] ?? ''); }
    if($optionKey===''){ return $cache[$cacheKey]=''; }
    $ok=$mysqli->real_escape_string($optionKey);
    $q=$mysqli->query("SELECT o.option_data,o.asset_path,o.option_label FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE p.product_key='addon.companion' AND o.option_key='$ok' LIMIT 1");
    if(!$q || !$q->num_rows){ return $cache[$cacheKey]=''; }
    $r=$q->fetch_assoc(); $cfg=json_decode((string)$r['option_data'],true); if(!is_array($cfg))$cfg=[];
    if($place==='profile'){ return $cache[$cacheKey]=''; }
    $flag=$place==='public'?'show_public_chat':'show_online_list';
    if(array_key_exists($flag,$cfg) && !$cfg[$flag]){ return $cache[$cacheKey]=''; }
    $size=max(10,min(36,(int)($cfg['companion_size'] ?? 18)));
    $x=max(-12,min(12,(int)($cfg['companion_offset_x'] ?? 0)));
    $y=max(-12,min(12,(int)($cfg['companion_offset_y'] ?? 0)));
    $asset=(string)$r['asset_path'];
    $asset=chatShopVerifiedLibraryAsset($asset,['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
    if($asset!==''){
        $src=htmlspecialchars($asset,ENT_QUOTES,'UTF-8');
        return $cache[$cacheKey]='<img class="chatshop-companion" src="'.$src.'" alt="" aria-hidden="true" style="width:'.$size.'px;height:'.$size.'px;transform:translate('.$x.'px,'.$y.'px)" loading="lazy">';
    }
    $emoji=trim((string)($cfg['emoji'] ?? ''));
    if($emoji===''){$emoji=mb_substr((string)$r['option_label'],0,2);}
    $emoji=htmlspecialchars(mb_substr($emoji,0,8),ENT_QUOTES,'UTF-8');
    return $cache[$cacheKey]='<span class="chatshop-companion" aria-hidden="true" style="font-size:'.$size.'px;transform:translate('.$x.'px,'.$y.'px)">'.$emoji.'</span>';
}
function chatShopOnlineBackgroundStyle($userId){
    global $mysqli;
    $uid=(int)$userId;
    if($uid<1){ return ''; }
    $all=chatShopAllUserSettings($uid); $setting=$all['addon.online-bg'] ?? [];
    if(!$setting){ return ''; }
    $choice=is_array($setting['choice'] ?? null)?$setting['choice']:$setting;
    $optionKey=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? $choice['selectedOnlineBgId'] ?? '');
    if($optionKey==='*'){ $optionKey=(string)($setting['selected_option_key'] ?? $choice['selectedOnlineBgId'] ?? ''); }
    if($optionKey===''){ return ''; }
    $row=chatShopLibraryOption('addon.online-bg',$setting);
    if(!$row){ return ''; }
    $asset=chatShopVerifiedLibraryAsset($row['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
    if($asset!==''){
        $url=htmlspecialchars($asset,ENT_QUOTES,'UTF-8');
        return 'background-image:url(&quot;'.$url.'&quot;);background-size:cover;background-position:center;background-repeat:no-repeat;';
    }
    $cfg=$row['option_data'] ?? [];
    $css=is_array($cfg)?chatShopSafeBackground($cfg['background_css'] ?? ''):'';
    return $css!==''?'background:'.$css.';':'';
}
function chatShopStatusMarkup($userId){
    $uid=(int)$userId; $all=chatShopAllUserSettings($uid);
    $text=chatShopChoiceValue($all,'feature.status-text');
    $color=chatShopChoiceValue($all,'feature.status-color');
    $bg=chatShopChoiceValue($all,'feature.status-bg');
    $frame=chatShopChoiceValue($all,'feature.status-frame');
    $glow=chatShopChoiceValue($all,'feature.status-glow');
    $value=trim((string)($text['statusText'] ?? ''));
    if($value===''){ return ''; }
    $css='display:inline-block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;line-height:1.45;vertical-align:middle;';
    $c=chatShopSafeColor($color['selectedStatusColor'] ?? ''); if($c!=='')$css.='color:'.$c.';';
    $b=chatShopSafeColor($bg['selectedStatusBgColor'] ?? ''); if($b!=='')$css.='background:'.$b.';padding:1px 7px;border-radius:7px;';
    $g=chatShopSafeColor($glow['selectedStatusGlowColor'] ?? ''); if($g!=='')$css.='text-shadow:0 0 4px '.$g.',0 0 10px '.$g.';';
    $mode=(string)($frame['selectedStatusFrameMode'] ?? 'none'); $fc=chatShopSafeColor($frame['selectedStatusFrameColor'] ?? '#8b5cf6','#8b5cf6');
    if($mode==='color' || $mode==='glow'){$css.='border:1px solid '.$fc.';border-radius:7px;padding:1px 7px;';}
    if($mode==='glow'){$css.='box-shadow:0 0 6px '.$fc.';';}
    if($mode==='rainbow'){$css.='border:2px solid '.$fc.';border-radius:7px;padding:1px 7px;';}
    $text=htmlspecialchars(mb_substr($value,0,120),ENT_QUOTES,'UTF-8');
    return '<span class="chatshop-status chatshop-status-'.preg_replace('/[^a-z]/','',$mode).'" style="'.$css.'">'.$text.'</span>';
}
function chatShopUserStyle($userId){
    $uid=(int)$userId; $all=chatShopAllUserSettings($uid); $style=['name_css'=>'','name_class'=>'','text_css'=>'','companion_public'=>chatShopCompanionMarkup($uid,'public')];
    $color=chatShopChoiceValue($all,'feature.name-color');
    $gradient=chatShopChoiceValue($all,'feature.gradient-name');
    $neon=chatShopChoiceValue($all,'feature.neon-name');
    $flash=chatShopChoiceValue($all,'feature.flash-name');
    $glitter=chatShopChoiceValue($all,'feature.glitter-name');
    $banner=chatShopChoiceValue($all,'feature.banner-name');
    $font=chatShopChoiceValue($all,'feature.name-font');
    $weight=max(100,min(900,(int)($font['selectedNameFontWeight'] ?? 700)));
    $nameCss='font-weight:'.$weight.';';
    $nc=chatShopSafeColor($color['selectedNameColor'] ?? ''); if($nc!=='')$nameCss.='color:'.$nc.';';
    $grad=chatShopSafeGradient($gradient['selectedNameGradientCss'] ?? '');
    if($grad!=='')$nameCss.='background:'.$grad.';-webkit-background-clip:text;background-clip:text;color:transparent;';
    $neonColor=chatShopSafeColor($neon['selectedNeonColor'] ?? $neon['selectedTextGlowColor'] ?? '');
    if($neonColor!==''){$nameCss.='--chatshop-name-glow:'.$neonColor.';text-shadow:0 0 3px '.$neonColor.',0 0 9px '.$neonColor.',0 0 18px '.$neonColor.';';$style['name_class'].=' chatshop-name-neon';}
    if(!empty($flash['selectedFlashGradient'])){$g=chatShopSafeGradient($flash['selectedFlashGradient']);if($g!==''){$nameCss.='background-image:'.$g.';-webkit-background-clip:text;background-clip:text;color:transparent;';$style['name_class'].=' chatshop-name-flash';}}
    if(!empty($glitter['selectedGlitterGradient'])){$g=chatShopSafeGradient($glitter['selectedGlitterGradient']);if($g!==''){$nameCss.='background-image:'.$g.';-webkit-background-clip:text;background-clip:text;color:transparent;';$style['name_class'].=' chatshop-name-glitter';}}
    $bannerCss=chatShopSafeGradient($banner['selectedBannerGradient'] ?? '');
    $bannerLibrary=chatShopLibraryOption('feature.banner-name',$all['feature.banner-name'] ?? []);
    $bannerLibraryAsset=chatShopVerifiedLibraryAsset($bannerLibrary['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
    // A library placard is a separate outer background layer. Keep text gradients, flash/glitter and neon on the inner name.
    $libraryPlacardActive=(chatShopNamePlacardStyle($uid)!=='');
    if($bannerCss!=='' && !$libraryPlacardActive && $bannerLibraryAsset===''){
        $nameCss.='background:'.$bannerCss.';padding:1px 7px;border-radius:6px;-webkit-background-clip:padding-box;background-clip:padding-box;color:#fff;';
        $style['name_class'].=' chatshop-name-banner';
        $motion=(string)($banner['selectedBannerMotion'] ?? '');
        if(in_array($motion,['sweep','wave','glow','laser','flash'],true)){$style['name_class'].=' chatshop-name-banner-'.$motion;}
    }
    $style['name_css']=$nameCss;
    $textColor=chatShopSafeColor(chatShopChoiceValue($all,'feature.text-color')['selectedTextColor'] ?? '');
    $textGlow=chatShopSafeColor(chatShopChoiceValue($all,'feature.text-glow')['selectedTextGlowColor'] ?? '');
    $textGradient=chatShopSafeGradient(chatShopChoiceValue($all,'feature.text-gradient')['selectedTextGradientCss'] ?? '');
    $textFont=chatShopChoiceValue($all,'feature.text-font');
    $textWeight=max(100,min(900,(int)($textFont['selectedTextFontWeight'] ?? 400)));
    $textCss='font-weight:'.$textWeight.';';
    if($textColor!=='')$textCss.='color:'.$textColor.';';
    if($textGlow!=='')$textCss.='text-shadow:0 0 3px '.$textGlow.',0 0 9px '.$textGlow.',0 0 18px '.$textGlow.';';
    if($textGradient!=='')$textCss.='background:'.$textGradient.';-webkit-background-clip:text;background-clip:text;color:transparent;';
    $style['text_css']=$textCss;
    $style['status_html']=chatShopStatusMarkup($uid);
    $style['companion_online']=chatShopCompanionMarkup($uid,'online');
    return $style;
}
function chatShopNameMarkup($userId,$name,$place='profile',$baseClass=''){
    $uid=(int)$userId;
    chatShopEnsurePlacardFeature();
    $style=chatShopUserStyle($uid);
    $class='username chatshop-name'.($style['name_class'] ?? '');
    $base=preg_replace('/[^a-zA-Z0-9 _-]/','',(string)$baseClass);
    if($base!==''){$class.=' '.$base;}
    $css=htmlspecialchars((string)($style['name_css'] ?? ''),ENT_QUOTES,'UTF-8');
    $label=htmlspecialchars((string)$name,ENT_QUOTES,'UTF-8');
    $nameHtml='<span class="'.$class.'" style="'.$css.'">'.$label.'</span>';
    $placard=chatShopNamePlacardStyle($uid);
    if($placard!==''){$nameHtml='<span class="chatshop-name-placard" style="'.$placard.'">'.$nameHtml.'</span>';}
    $companion='';
    if($place==='public'){$companion=(string)($style['companion_public'] ?? '');}
    elseif($place==='online'){$companion=(string)($style['companion_online'] ?? '');}
    return $nameHtml.$companion;
}
function chatShopProfileAppearance($userId){
    $all=chatShopAllUserSettings((int)$userId);
    $color=chatShopChoiceValue($all,'feature.profile-color');
    $shadow=chatShopChoiceValue($all,'feature.profile-shadow');
    $icons=chatShopChoiceValue($all,'feature.profile-icons-color');
    $raw=(string)($color['selectedProfileColorCss'] ?? '');
    $colorCss='';
    if(preg_match('/^#[0-9a-f]{6}$/i',$raw)){$colorCss='background:'.$raw.';';}
    else{$g=chatShopSafeBackground($raw);if($g!=='')$colorCss='background:'.$g.';';}
    $shadowColor=chatShopSafeColor($shadow['selectedProfileGlowColor'] ?? '');
    $iconColor=chatShopSafeColor($icons['selectedProfileIconColor'] ?? '');
    return ['color_css'=>$colorCss,'shadow_color'=>$shadowColor,'icon_color'=>$iconColor];
}
/** Resolve an uploaded media path only when it belongs to the current user and service. */
function chatShopUserMediaPath($userId,$path,$productKey,$extensions){
    global $mysqli;
    $uid=(int)$userId; $relative=trim((string)$path);
    if($uid<1 || $relative===''){ return ''; }
    $extensions=array_values(array_filter(array_map(function($ext){return strtolower((string)$ext);},(array)$extensions),function($ext){return in_array($ext,['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg','mp3','m4a','aac','ogg','opus','wav','flac','mp4','webm','mov','avi','mkv','ogv'],true);}));
    if(!$extensions){ return ''; }
    $extPattern=implode('|',$extensions);
    if(!preg_match('~^addons/chatshop/upload/'.preg_quote((string)$uid,'~').'/[a-f0-9]{40}\\.('.$extPattern.')$~i',$relative)){ return ''; }
    $relativeEsc=$mysqli->real_escape_string($relative);
    $productEsc=$mysqli->real_escape_string((string)$productKey);
    $q=$mysqli->query("SELECT mime_type FROM boom_chatshop_uploads WHERE user_id='$uid' AND product_key='$productEsc' AND file_path='$relativeEsc' LIMIT 1");
    if(!$q || !$q->num_rows){ return ''; }
    $mime=(string)$q->fetch_assoc()['mime_type'];
    $mimeByExtension=[
        'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'webp'=>['image/webp'],'gif'=>['image/gif'],'avif'=>['image/avif'],'bmp'=>['image/bmp','image/x-ms-bmp'],'tif'=>['image/tiff'],'tiff'=>['image/tiff'],'svg'=>['image/svg+xml'],
        'mp3'=>['audio/mpeg'],'m4a'=>['audio/mp4'],'aac'=>['audio/aac'],'ogg'=>['audio/ogg'],'opus'=>['audio/opus'],'wav'=>['audio/wav','audio/x-wav'],'flac'=>['audio/flac','audio/x-flac'],
        'mp4'=>['video/mp4'],'webm'=>['video/webm'],'mov'=>['video/quicktime'],'avi'=>['video/x-msvideo'],'mkv'=>['video/x-matroska'],'ogv'=>['video/ogg']
    ];
    $extension=strtolower(pathinfo($relative,PATHINFO_EXTENSION));
    if(!in_array($mime,$mimeByExtension[$extension] ?? [],true)){ return ''; }
    $root=realpath(__DIR__.'/../upload/'.$uid);
    $file=realpath(__DIR__.'/../upload/'.$uid.'/'.basename($relative));
    if(!$root || !$file || strpos($file,$root.DIRECTORY_SEPARATOR)!==0 || !is_file($file)){ return ''; }
    return $relative;
}

function chatShopProfileMedia($userId){
    $uid=(int)$userId; $all=chatShopAllUserSettings($uid);
    $video=chatShopChoiceValue($all,'feature.profile-video');
    $sound=chatShopChoiceValue($all,'feature.profile-video-sound');
    $bg=chatShopChoiceValue($all,'feature.profile-bg');
    $song=chatShopChoiceValue($all,'feature.profile-song');
    $videoPath=chatShopUserMediaPath($uid,(string)($video['profileVideoUrl'] ?? $video['video_url'] ?? ''),'feature.profile-video',['mp4','webm','mov','avi','mkv','ogv']);
    $profileBgOption=chatShopLibraryOption('feature.profile-bg',$all['feature.profile-bg'] ?? []);
    $profileBgLibrary=chatShopVerifiedLibraryAsset($profileBgOption['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
    $bgPath=$profileBgLibrary!==''?$profileBgLibrary:chatShopUserMediaPath($uid,(string)($bg['profileBgUrl'] ?? $bg['image_url'] ?? ''),'feature.profile-bg',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
    $songPath=chatShopUserMediaPath($uid,(string)($song['profileSongUrl'] ?? $song['song_url'] ?? ''),'feature.profile-song',['mp3','m4a','aac','ogg','opus','wav','flac']);
    $extractedPath=chatShopUserMediaPath($uid,(string)($video['extractedAudioUrl'] ?? ''),'feature.profile-video',['mp3']);
    $enabled=!empty($sound['profileVideoSound']) || !empty($sound['enabled']);
    $bgDim=max(0,min(75,(int)($bg['bgDimPercent'] ?? 0)))/100;
    $bgLayer=($bg['bgDimLayer'] ?? 'dark')==='light'?'255,255,255':'15,23,42';
    if($videoPath!==''){ $bgPath=''; }
    if($songPath===''){ $songPath=$extractedPath; }
    $songName=trim((string)($song['musicName'] ?? $song['song_name'] ?? ($video['extractedAudioName'] ?? 'موسيقى الفيديو')));
    return ['video'=>$videoPath,'background'=>$bgPath,'background_dim'=>$bgDim,'background_layer'=>$bgLayer,'sound'=>$enabled,'song'=>$songPath,'song_name'=>mb_substr($songName,0,100)];
}
function chatShopViewerDecor($userId){
    $all=chatShopAllUserSettings((int)$userId);
    $out=['public'=>null,'private'=>null,'effect'=>null];
    $buildBg=function($key,$urlField,$cssField) use ($all,$userId){
        $v=chatShopChoiceValue($all,$key);
        $library=chatShopLibraryOption($key,$all[$key] ?? []);
        $libraryUrl=chatShopVerifiedLibraryAsset($library['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
        $url=$libraryUrl!==''?$libraryUrl:chatShopUserMediaPath((int)$userId,(string)($v[$urlField] ?? ''),$key,['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
        $libraryCss=is_array($library['option_data'] ?? null)?chatShopSafeBackground($library['option_data']['background_css'] ?? ''):'';
        $css=$libraryCss!==''?$libraryCss:chatShopSafeBackground($v[$cssField] ?? '');
        $dim=max(0,min(75,(int)($v['bgDimPercent'] ?? 0)))/100;
        $layer=($v['bgDimLayer'] ?? 'dark')==='light'?'255,255,255':'15,23,42';
        if($url==='' && $css===''){return null;}
        return ['url'=>$url,'css'=>$css,'dim'=>$dim,'layer'=>$layer];
    };
    if(chatShopHasEntitlement($userId,'addon.public-bg')){$out['public']=$buildBg('addon.public-bg','publicBgUrl','selectedPublicChatBgCss');}
    if(chatShopHasEntitlement($userId,'addon.private-bg')){$out['private']=$buildBg('addon.private-bg','privateBgUrl','selectedPrivateChatBgCss');}
    if(chatShopHasEntitlement($userId,'addon.chat-effects')){
        $v=chatShopChoiceValue($all,'addon.chat-effects');
        $type=(string)($v['effectType'] ?? 'snow');
        $allowed=['snow','rain','hearts','stars','colors','bubbles','petals','leaves'];
        if(preg_match('/^effect-extra-[0-9]{2}$/',$type)){$allowed[]=$type;}
        if(!in_array($type,$allowed,true)){$type='snow';}
        $glyphs=['snow'=>'❄','rain'=>'╱','hearts'=>'❤','stars'=>'◆','colors'=>'✧','bubbles'=>'○','petals'=>'❀','leaves'=>'🍃'];
        $out['effect']=['type'=>$type,'glyph'=>$glyphs[$type] ?? (string)($v['effectGlyph'] ?? '◆'),'color'=>chatShopSafeColor($v['effectColor'] ?? '#93c5fd','#93c5fd'),'density'=>max(8,min(70,(int)($v['effectDensity'] ?? 24))),'speed'=>max(0.4,min(3.0,(float)($v['effectSpeed'] ?? 1.0)))];
    }
    return $out;
}

function chatShopExtraGradientCss($index,$offset){
    $i=max(0,min(49,(int)$index)); $off=(int)$offset;
    $h1=($i*31+$off)%360; $h2=($i*47+$off+118)%360; $h3=($i*59+$off+224)%360;
    $l1=30+($i%3)*5; $l2=43+($i%4)*3; $l3=35+($i%5)*3;
    $angle=($i*29+35)%360;
    return 'linear-gradient('.$angle.'deg,hsl('.$h1.' 74% '.$l1.'%),hsl('.$h2.' 78% '.$l2.'%),hsl('.$h3.' 76% '.$l3.'%))';
}
function chatShopProfileLockStyle($userId){
    $uid=(int)$userId; $all=chatShopAllUserSettings($uid); $v=chatShopChoiceValue($all,'addon.profile-lock');
    $id=(string)($v['selectedProfileLockStyleId'] ?? 'lock-style-01');
    if(!preg_match('/^lock-style-(0[1-9]|[1-4][0-9]|50)$/',$id)){$id='lock-style-01';}
    $gradient=chatShopExtraGradientCss((int)substr($id,-2)-1,296);
    return 'background:'.$gradient.';color:#fff;';
}
function chatShopPrivateRequestStyle($userId){
    $uid=(int)$userId; $all=chatShopAllUserSettings($uid); $v=chatShopChoiceValue($all,'addon.request-dm');
    $id=(string)($v['selectedRequestDmStyleId'] ?? 'dm-style-01');
    if(!preg_match('/^dm-style-(0[1-9]|[1-4][0-9]|50)$/',$id)){$id='dm-style-01';}
    $gradient=chatShopExtraGradientCss((int)substr($id,-2)-1,236);
    return 'background:'.$gradient.';color:#fff;';
}

function chatShopProfileLocked($profileUserId){
    global $data;
    if(!chatShopHasEntitlement($profileUserId, 'addon.profile-lock')){ return false; }
    if((int)$data['user_id'] === (int)$profileUserId || (int)$data['user_rank'] >= 70){ return false; }
    return true;
}
function chatShopRequiresPrivateRequest($recipientId){
    return chatShopHasEntitlement($recipientId, 'addon.request-dm');
}
function chatShopPrivateApproved($requesterId, $recipientId){
    global $mysqli;
    if(!chatShopInstalled()){ return false; }
    $from = (int)$requesterId; $to = (int)$recipientId;
    $q = $mysqli->query("SELECT approval_id FROM boom_chatshop_dm_approvals WHERE requester_id = '$from' AND recipient_id = '$to' AND revoked_at = 0 LIMIT 1");
    return ($q && $q->num_rows > 0);
}
function chatShopCanSendPrivate($recipient){
    global $data;
    if(empty($recipient) || !chatShopRequiresPrivateRequest($recipient['user_id'])){ return true; }
    if(chatShopPrivateApproved($data['user_id'], $recipient['user_id'])){ return true; }
    return false;
}

function chatShopLevelBadgeConfig(){
    global $mysqli;
    static $config=null;
    if($config !== null){ return $config; }
    $config=['enabled'=>true,'min_width'=>22,'height'=>16,'radius'=>6,'offset_x'=>-7,'offset_y'=>-7,'font_size'=>9,'background'=>'#6d28d9'];
    if(!chatShopInstalled()){ return $config; }
    $q=$mysqli->query("SELECT setting_value FROM boom_chatshop_settings WHERE setting_key='store_config' LIMIT 1");
    if($q && $q->num_rows){
        $stored=json_decode((string)$q->fetch_assoc()['setting_value'],true);
        if(is_array($stored) && is_array($stored['level_badge'] ?? null)){
            $v=$stored['level_badge'];
            $config['enabled']=!array_key_exists('enabled',$v) || !empty($v['enabled']);
            $config['min_width']=max(18,min(42,(int)($v['min_width'] ?? 22)));
            $config['height']=max(12,min(26,(int)($v['height'] ?? 16)));
            $config['radius']=max(2,min(12,(int)($v['radius'] ?? 6)));
            $config['offset_x']=max(-20,min(20,(int)($v['offset_x'] ?? -7)));
            $config['offset_y']=max(-20,min(20,(int)($v['offset_y'] ?? -7)));
            $config['font_size']=max(7,min(13,(int)($v['font_size'] ?? 9)));
            $config['background']=preg_match('/^#[0-9a-f]{6}$/i',(string)($v['background'] ?? ''))?(string)$v['background']:'#6d28d9';
        }
    }
    return $config;
}

/** Native rank options that can safely be sold as memberships in this CodyChat build. */
function chatShopThemeCatalog(){
    return [
        ['id'=>'dark','name'=>'داكن','author'=>'متجر الدردشة','color'=>'#64748b','background'=>'#0f172a'],
        ['id'=>'light','name'=>'فاتح','author'=>'متجر الدردشة','color'=>'#64748b','background'=>'#f8fafc'],
        ['id'=>'dark-violet','name'=>'داكن بنفسجي','author'=>'متجر الدردشة','color'=>'#8b5cf6','background'=>'#1e1238'],
        ['id'=>'turquoise','name'=>'فيروزي','author'=>'متجر الدردشة','color'=>'#14b8a6','background'=>'#0f3538'],
        ['id'=>'dark-blue','name'=>'داكن أزرق','author'=>'متجر الدردشة','color'=>'#3b82f6','background'=>'#0b1c33']
    ];
}
function chatShopUserThemeId($userId){
    $setting=chatShopSetting((int)$userId,'feature.theme');
    if(!$setting){ return ''; }
    $option=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? '');
    if($option==='' || $option==='*'){ return ''; }
    return chatShopThemeForOption($option);
}
function chatShopValidTheme($theme){
    $theme=(string)$theme;
    foreach(chatShopThemeCatalog() as $item){ if($item['id']===$theme){ return true; } }
    return false;
}
function chatShopThemeForOption($optionKey){
    global $mysqli;
    $key=$mysqli->real_escape_string((string)$optionKey);
    $q=$mysqli->query("SELECT o.option_data FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE p.product_key='feature.theme' AND o.option_key='$key' LIMIT 1");
    if(!$q || !$q->num_rows){ return ''; }
    $d=json_decode((string)$q->fetch_assoc()['option_data'],true);
    $theme=is_array($d)?(string)($d['theme_id'] ?? ''):'';
    return chatShopValidTheme($theme)?$theme:'';
}
/* ChatShop themes are isolated CSS classes. They never modify CodyChat user_theme or #actual_theme. */
function chatShopRestoreTheme($userId,$purchase){
    return false;
}
function chatShopRestoreUsername($userId,$purchase){
    global $mysqli;
    $uid=(int)$userId; $meta=json_decode((string)($purchase['meta_json'] ?? ''),true);
    if($uid<1 || !is_array($meta) || empty($meta['username_change'])){ return false; }
    $q=$mysqli->query("SELECT user_name FROM boom_users WHERE user_id='$uid' LIMIT 1");
    if(!$q || !$q->num_rows){ return false; }
    $current=(string)$q->fetch_assoc()['user_name'];
    if($current!==(string)($meta['granted_username'] ?? '')){ return false; }
    $now=time(); $target='';
    $active=$mysqli->query("SELECT p.meta_json FROM boom_chatshop_purchases p INNER JOIN boom_chatshop_entitlements e ON e.purchase_id=p.purchase_id WHERE p.user_id='$uid' AND p.product_key='feature.change-username' AND p.status='active' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') ORDER BY p.purchase_id DESC LIMIT 1");
    if($active && $active->num_rows){
        $a=json_decode((string)$active->fetch_assoc()['meta_json'],true);
        $target=is_array($a)?(string)($a['granted_username'] ?? ''):'';
    }
    if($target===''){ $target=(string)($meta['previous_username'] ?? ''); }
    if($target==='' || !function_exists('validName') || !validName($target)){ return false; }
    $targetEsc=$mysqli->real_escape_string($target); $currentEsc=$mysqli->real_escape_string($current);
    $dupe=$mysqli->query("SELECT user_id FROM boom_users WHERE user_name='$targetEsc' AND user_id<>'$uid' LIMIT 1");
    if($dupe && $dupe->num_rows){ return false; }
    $mysqli->query("UPDATE boom_users SET user_name='$targetEsc' WHERE user_id='$uid' AND user_name='$currentEsc'");
    return $mysqli->affected_rows===1;
}
function chatShopSyncExpiredFeatures($userId){
    global $mysqli;
    static $synced=[]; $uid=(int)$userId; $now=time();
    if($uid<1 || isset($synced[$uid]) || !chatShopInstalled()){ return; }
    $synced[$uid]=true;
    $q=$mysqli->query("SELECT p.* FROM boom_chatshop_purchases p INNER JOIN boom_chatshop_products pr ON pr.product_id=p.product_id WHERE p.user_id='$uid' AND p.status='active' AND p.ends_at IS NOT NULL AND p.ends_at<='$now' AND pr.product_type<>'membership' ORDER BY p.purchase_id ASC");
    if(!$q || !$q->num_rows){ return; }
    $expired=[]; while($row=$q->fetch_assoc()){$expired[]=$row;}
    $mysqli->begin_transaction();
    foreach($expired as $row){$id=(int)$row['purchase_id'];$mysqli->query("UPDATE boom_chatshop_purchases SET status='expired' WHERE purchase_id='$id' AND status='active'");$mysqli->query("UPDATE boom_chatshop_entitlements SET status='expired',updated_at='$now' WHERE purchase_id='$id' AND status='active'");}
    $lastTheme=null; $lastName=null;
    foreach($expired as $row){$meta=json_decode((string)$row['meta_json'],true);if(is_array($meta)&&!empty($meta['theme_change'])){$lastTheme=$row;}if(is_array($meta)&&!empty($meta['username_change'])){$lastName=$row;}}
    if($lastTheme){chatShopRestoreTheme($uid,$lastTheme);}
    if($lastName){chatShopRestoreUsername($uid,$lastName);}
    $mysqli->commit();
    if(function_exists('redisUpdateUser')){redisUpdateUser($uid);}
}

function chatShopMembershipRanks(){
    $out = [];
    if(!function_exists('rankList')){ return $out; }
    $reserved = [0, 1, 69, 999];
    foreach(rankList() as $rank){
        $rank = (int)$rank;
        if($rank < 2 || $rank >= 69 || in_array($rank, $reserved, true)){ continue; }
        $out[] = ['rank'=>$rank, 'name'=>function_exists('rankTitle') ? (string)rankTitle($rank) : ('رتبة '.$rank)];
    }
    usort($out,function($a,$b){ return (int)$a['rank'] <=> (int)$b['rank']; });
    return $out;
}
function chatShopIsMembershipRank($rank){
    $rank = (int)$rank;
    foreach(chatShopMembershipRanks() as $item){ if((int)$item['rank'] === $rank){ return true; } }
    return false;
}
function chatShopSpecialMeta($custom){
    $value = json_decode((string)$custom, true);
    if(!is_array($value) || ($value['chatshop'] ?? '') !== 'special_message'){ return null; }
    $design = (string)($value['design'] ?? 'default');
    if(!preg_match('/^(default|purple|blue|red|green|gold|royal|pink-blue|pink|rainbow|charcoal|sky|sunset|marine|night|fiery|aurora|black-gold|sleek-white|neon-green|candy|msg-extra-(?:0[1-9]|[1-4][0-9]|50))$/', $design)){
        $design = 'default';
    }
    $allowed = ['appear','glow','shimmer','pulse','shake','frame','bigFont'];
    $addons = [];
    foreach($allowed as $key){ $addons[$key] = !empty($value['addons'][$key]); }
    $background='';
    if(preg_match('/^msg-extra-(\d{2})$/',$design,$match)){$background=chatShopExtraGradientCss((int)$match[1]-1,145);}
    return ['design'=>$design, 'addons'=>$addons, 'background'=>$background];
}
function chatShopAvatarFrame($userId){
    global $mysqli;
    static $cache=[];
    $uid=(int)$userId;
    if($uid<1){ return null; }
    if(array_key_exists($uid,$cache)){ return $cache[$uid]; }
    $cache[$uid]=null;
    if(!chatShopInstalled()){ return null; }
    chatShopEnsureVipFrameProduct();
    $all=chatShopAllUserSettings($uid);
    // VIP is the selected display layer when active; a hidden VIP option remains usable by its owner.
    foreach(['addon.vip-frame','addon.frame'] as $productKey){
        $setting=$all[$productKey] ?? [];
        if(!$setting){ continue; }
        $choice=is_array($setting['choice'] ?? null)?$setting['choice']:$setting;
        $optionKey=(string)($setting['selected_option_key'] ?? $setting['option_key'] ?? $choice['selectedFrameId'] ?? '');
        if($optionKey==='*'){ $optionKey=(string)($setting['selected_option_key'] ?? $choice['selectedFrameId'] ?? ''); }
        if($optionKey===''){ continue; }
        $key=$mysqli->real_escape_string($optionKey);
        $productEsc=$mysqli->real_escape_string($productKey);
        $q=$mysqli->query("SELECT o.asset_path,o.option_data FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id WHERE p.product_key='$productEsc' AND o.option_key='$key' LIMIT 1");
        if(!$q || !$q->num_rows){ continue; }
        $row=$q->fetch_assoc();
        $asset=chatShopVerifiedLibraryAsset($row['asset_path'] ?? '',['jpg','jpeg','png','webp','gif','avif','bmp','tif','tiff','svg']);
        if($asset===''){ continue; }
        $settings=json_decode((string)$row['option_data'],true);
        if(!is_array($settings)){ $settings=[]; }
        if(array_key_exists('show_public_chat',$settings) && !$settings['show_public_chat']){ continue; }
        $width=max(60,min(250,(int)($settings['frame_width_pct'] ?? ($productKey==='addon.vip-frame'?158:128))));
        $height=max(60,min(250,(int)($settings['frame_height_pct'] ?? ($productKey==='addon.vip-frame'?158:128))));
        $x=max(-40,min(40,(int)($settings['frame_offset_x'] ?? 0)));
        $y=max(-40,min(40,(int)($settings['frame_offset_y'] ?? 0)));
        $cache[$uid]=['url'=>$asset,'width_pct'=>$width,'height_pct'=>$height,'offset_x'=>$x,'offset_y'=>$y,'product_key'=>$productKey];
        return $cache[$uid];
    }
    return $cache[$uid];
}
/** Safe, server-rendered avatar frame for public chat log templates. */
function chatShopAvatarFrameMarkup($userId){
    $frame=chatShopAvatarFrame((int)$userId);
    if(empty($frame) || empty($frame['url'])){ return ''; }
    $url=htmlspecialchars((string)$frame['url'],ENT_QUOTES,'UTF-8');
    $width=max(60,min(250,(int)($frame['width_pct'] ?? 128)));
    $height=max(60,min(250,(int)($frame['height_pct'] ?? 128)));
    $x=max(-40,min(40,(int)($frame['offset_x'] ?? 0)));
    $y=max(-40,min(40,(int)($frame['offset_y'] ?? 0)));
    $left='calc((100% - '.$width.'%) / 2 + '.$x.'px)';
    $top='calc((100% - '.$height.'%) / 2 + '.$y.'px)';
    return '<img class="chatshop-avatar-frame" src="'.$url.'" alt="" aria-hidden="true" loading="lazy" style="width:'.$width.'%;height:'.$height.'%;left:'.$left.';top:'.$top.'">';
}

/** Small level chip. Its minimum width grows with the number of digits. */
function chatShopLevelBadgeMarkup($userId,$level){
    $uid=(int)$userId; $value=max(0,(int)$level);
    if($uid<1 || $value<1 || !function_exists('useLevel') || !useLevel()){ return ''; }
    $cfg=chatShopLevelBadgeConfig();
    if(empty($cfg['enabled'])){ return ''; }
    $digits=strlen((string)$value);
    $width=max((int)$cfg['min_width'],min(42,(int)$cfg['min_width']+max(0,$digits-2)*5));
    $label=htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
    $style='left:'.(int)$cfg['offset_x'].'px;top:'.(int)$cfg['offset_y'].'px;min-width:'.$width.'px;height:'.(int)$cfg['height'].'px;border-radius:'.(int)$cfg['radius'].'px;background:'.htmlspecialchars((string)$cfg['background'],ENT_QUOTES,'UTF-8').';font-size:'.(int)$cfg['font_size'].'px;';
    return '<span class="chatshop-level-pill" title="المستوى '.$label.'" style="'.$style.'"><span>'.$label.'</span></span>';
}

/** One per-log payload, built once in PHP and reused by each chat layout. */
function chatShopLogDecor($log){
    if(!chatShopInstalled() || !is_array($log)){ return []; }
    $uid=(int)($log['user_id'] ?? 0);
    if($uid<1){ return []; }
    static $cache=[];
    if(!isset($cache[$uid])){
        $style=chatShopUserStyle($uid);
        $cache[$uid]=[
            'text_css'=>htmlspecialchars((string)($style['text_css'] ?? ''),ENT_QUOTES,'UTF-8'),
            'status_html'=>chatShopStatusMarkup($uid),
            'avatar_frame_html'=>chatShopAvatarFrameMarkup($uid),
            'level_badge_html'=>chatShopLevelBadgeMarkup($uid,(int)($log['user_level'] ?? 0)),
        ];
    }
    $base=$cache[$uid];
    $name=(string)($log['user_name'] ?? '');
    return [
        'chatshop_name_html'=>chatShopNameMarkup($uid,$name,'public',function_exists('myColorFont')?myColorFont($log):''),
        'chatshop_status_html'=>$base['status_html'],
        'chatshop_text_css'=>$base['text_css'],
        'chatshop_avatar_frame_html'=>$base['avatar_frame_html'],
        'chatshop_level_badge_html'=>$base['level_badge_html'],
        'chatshop_special'=>chatShopSpecialMeta($log['custom'] ?? ''),
    ];
}

function chatShopRestoreMembership($userId, $purchase){
    global $mysqli;
    $uid = (int)$userId;
    if($uid < 1 || empty($purchase) || !isset($purchase['meta_json'])){ return false; }
    $meta = json_decode((string)$purchase['meta_json'], true);
    if(!is_array($meta) || empty($meta['membership'])){ return false; }
    $grant = (int)($meta['granted_rank'] ?? 0);
    $previousRank = (int)($meta['previous_rank'] ?? 1);
    $previousVipEnd = (int)($meta['previous_vip_end'] ?? 0);
    $end = isset($purchase['ends_at']) && $purchase['ends_at'] !== null ? (int)$purchase['ends_at'] : 2147483647;
    $uq = $mysqli->query("SELECT user_rank,vip_end FROM boom_users WHERE user_id='$uid' LIMIT 1");
    if(!$uq || !$uq->num_rows){ return false; }
    $user = $uq->fetch_assoc();
    // Never overwrite a rank/expiry that an administrator changed after the purchase.
    if((int)$user['user_rank'] !== $grant || (int)$user['vip_end'] !== $end){ return false; }
    $now = time();
    $active = $mysqli->query("SELECT e.ends_at FROM boom_chatshop_entitlements e INNER JOIN boom_chatshop_products p ON p.product_id=e.product_id WHERE e.user_id='$uid' AND p.product_type='membership' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') ORDER BY e.ends_at DESC");
    if($active && $active->num_rows){
        $latestEnd = 0; $permanent = false;
        while($row = $active->fetch_assoc()){
            if($row['ends_at'] === null){ $permanent = true; break; }
            $latestEnd = max($latestEnd, (int)$row['ends_at']);
        }
        $newEnd = $permanent ? 2147483647 : $latestEnd;
        $mysqli->query("UPDATE boom_users SET vip_end='$newEnd' WHERE user_id='$uid' AND user_rank='$grant' AND vip_end='$end'");
        return true;
    }
    $mysqli->query("UPDATE boom_users SET user_rank='$previousRank',vip_end='$previousVipEnd' WHERE user_id='$uid' AND user_rank='$grant' AND vip_end='$end'");
    return true;
}
function chatShopRestoreMembershipBatch($userId, $purchases){
    global $mysqli;
    $uid=(int)$userId;
    if($uid<1 || !is_array($purchases) || !$purchases){ return false; }
    usort($purchases, function($a,$b){ return (int)$a['purchase_id'] <=> (int)$b['purchase_id']; });
    $first=$purchases[0]; $last=$purchases[count($purchases)-1];
    $firstMeta=json_decode((string)($first['meta_json'] ?? ''),true);
    $lastMeta=json_decode((string)($last['meta_json'] ?? ''),true);
    if(!is_array($firstMeta) || !is_array($lastMeta) || empty($firstMeta['membership']) || empty($lastMeta['membership'])){ return false; }
    $grant=(int)($lastMeta['granted_rank'] ?? 0);
    if($grant<1 || $grant!==(int)($firstMeta['granted_rank'] ?? 0)){ return false; }
    $lastEnd=isset($last['ends_at']) && $last['ends_at']!==null ? (int)$last['ends_at'] : 2147483647;
    $prevRank=(int)($firstMeta['previous_rank'] ?? 1);
    $prevEnd=(int)($firstMeta['previous_vip_end'] ?? 0);
    $uq=$mysqli->query("SELECT user_rank,vip_end FROM boom_users WHERE user_id='$uid' LIMIT 1");
    if(!$uq || !$uq->num_rows){ return false; }
    $user=$uq->fetch_assoc();
    if((int)$user['user_rank']!==$grant || (int)$user['vip_end']!==$lastEnd){ return false; }
    $mysqli->query("UPDATE boom_users SET user_rank='$prevRank',vip_end='$prevEnd' WHERE user_id='$uid' AND user_rank='$grant' AND vip_end='$lastEnd'");
    return true;
}
function chatShopSyncExpiredMemberships($userId){
    global $mysqli;
    static $synced = [];
    $uid = (int)$userId;
    if($uid < 1 || isset($synced[$uid]) || !chatShopInstalled()){ return; }
    $synced[$uid] = true;
    $now = time();
    $q = $mysqli->query("SELECT p.* FROM boom_chatshop_purchases p INNER JOIN boom_chatshop_products pr ON pr.product_id=p.product_id WHERE p.user_id='$uid' AND p.status='active' AND p.ends_at IS NOT NULL AND p.ends_at<='$now' AND pr.product_type='membership' ORDER BY p.purchase_id ASC");
    if(!$q || !$q->num_rows){ return; }
    $expired = [];
    while($row = $q->fetch_assoc()){ $expired[] = $row; }
    $mysqli->begin_transaction();
    foreach($expired as $row){
        $id = (int)$row['purchase_id'];
        $mysqli->query("UPDATE boom_chatshop_purchases SET status='expired' WHERE purchase_id='$id' AND status='active'");
        $mysqli->query("UPDATE boom_chatshop_entitlements SET status='expired',updated_at='$now' WHERE purchase_id='$id' AND status='active'");
    }
    $active = $mysqli->query("SELECT e.ends_at,p.meta_json FROM boom_chatshop_entitlements e INNER JOIN boom_chatshop_products pr ON pr.product_id=e.product_id INNER JOIN boom_chatshop_purchases p ON p.purchase_id=e.purchase_id WHERE e.user_id='$uid' AND pr.product_type='membership' AND e.status='active' AND e.starts_at<='$now' AND (e.ends_at IS NULL OR e.ends_at>'$now') ORDER BY e.purchase_id ASC");
    if($active && $active->num_rows){
        $latestEnd=0; $permanent=false; $grant=0;
        while($row=$active->fetch_assoc()){
            if($grant===0){ $meta=json_decode((string)$row['meta_json'],true); $grant=(int)($meta['granted_rank'] ?? 0); }
            if($row['ends_at']===null){ $permanent=true; break; }
            $latestEnd=max($latestEnd,(int)$row['ends_at']);
        }
        $userQ=$mysqli->query("SELECT user_rank,vip_end FROM boom_users WHERE user_id='$uid' LIMIT 1");
        $latestExpiredEnd=isset($expired[count($expired)-1]['ends_at']) && $expired[count($expired)-1]['ends_at']!==null ? (int)$expired[count($expired)-1]['ends_at'] : 0;
        if($userQ && $userQ->num_rows){
            $user=$userQ->fetch_assoc();
            $newEnd=$permanent?2147483647:$latestEnd;
            if($grant>0 && (int)$user['user_rank']===$grant && (int)$user['vip_end']===$latestExpiredEnd){
                $mysqli->query("UPDATE boom_users SET vip_end='$newEnd' WHERE user_id='$uid' AND user_rank='$grant' AND vip_end='$latestExpiredEnd'");
            }
        }
    } else {
        // The earliest active purchase carries the original pre-membership snapshot.
        chatShopRestoreMembershipBatch($uid,$expired);
    }
    $mysqli->commit();
    if(function_exists('redisUpdateUser')){ redisUpdateUser($uid); }
}
