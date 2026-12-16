<?php
if(!defined('BOOM_PATH')){ return; }
if(!function_exists('vbEnsureDisplayColumns')){
 function vbEnsureDisplayColumns(){
  global $mysqli;
  static $done=null;
  if($done!==null) return $done;
  $defs=array(
   'show_room_staff'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_wall_post'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_news'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_news_blue'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_news_gold'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_room_user'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user_list'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user_square'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_friend'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'size_profile'=>'TINYINT UNSIGNED NOT NULL DEFAULT 18',
   'size_online'=>'TINYINT UNSIGNED NOT NULL DEFAULT 18',
   'size_news'=>'TINYINT UNSIGNED NOT NULL DEFAULT 18',
   'size_room_user'=>'TINYINT UNSIGNED NOT NULL DEFAULT 18'
  );
  $check=$mysqli->query('SHOW COLUMNS FROM boom_verification_settings');
  if(!$check) return $done=false;
  $existing=array();
  while($columnRow=$check->fetch_assoc()) $existing[(string)$columnRow['Field']]=true;
  foreach($defs as $column=>$definition){
   if(!isset($existing[$column])){
    if(!$mysqli->query("ALTER TABLE boom_verification_settings ADD COLUMN `{$column}` {$definition}")) return $done=false;
    if(strpos($column, 'size_') === 0){
     $mysqli->query("UPDATE boom_verification_settings SET `{$column}`=badge_size WHERE setting_id=1");
    }
    $existing[$column]=true;
   }
  }
  return $done=true;
 }
}

if(!function_exists('verificationBadgeAllowedTypesForRank')){
 function verificationBadgeAllowedTypesForRank($rank){
  global $mysqli;
  $rank=(int)$rank;
  if($rank<=0) return array();
  static $cache=array();
  if(array_key_exists($rank,$cache)) return $cache[$rank];
  if($rank>=100){
   $all=array();
   $res=$mysqli->query('SELECT type_id FROM boom_verification_types WHERE active=1');
   if($res){ while($row=$res->fetch_assoc()) $all[]=(int)$row['type_id']; }
   $cache[$rank]=array_values(array_unique($all));
   return $cache[$rank];
  }
  $stmt=$mysqli->prepare('SELECT allowed_types FROM boom_verification_permissions WHERE rank_value=? LIMIT 1');
  if(!$stmt){ $cache[$rank]=array(); return $cache[$rank]; }
  $stmt->bind_param('i',$rank);
  $stmt->execute();
  $result=$stmt->get_result();
  $row=$result?$result->fetch_assoc():null;
  $stmt->close();
  $ids=$row?json_decode((string)$row['allowed_types'],true):array();
  if(!is_array($ids)) $ids=array();
  $cache[$rank]=array_values(array_unique(array_map('intval',$ids)));
  return $cache[$rank];
 }
}
if(!function_exists('verificationBadgeCanGrantType')){
 function verificationBadgeCanGrantType($rank,$typeId){
  $rank=(int)$rank;
  $typeId=(int)$typeId;
  if($typeId<=0 || $rank<=0) return false;
  if($rank>=100) return true;
  return in_array($typeId,verificationBadgeAllowedTypesForRank($rank),true);
 }
}

if(!function_exists('vbVerificationBadgeDataCache')){
 function &vbVerificationBadgeDataCache(){
  if(!isset($GLOBALS['vb_verification_badge_data_cache']) || !is_array($GLOBALS['vb_verification_badge_data_cache'])){
   $GLOBALS['vb_verification_badge_data_cache']=array();
  }
  return $GLOBALS['vb_verification_badge_data_cache'];
 }
}
if(!function_exists('vbVerificationBadgeSettingsCache')){
 function &vbVerificationBadgeSettingsCache(){
  if(!array_key_exists('vb_verification_badge_settings_cache',$GLOBALS)){
   $GLOBALS['vb_verification_badge_settings_cache']=null;
  }
  return $GLOBALS['vb_verification_badge_settings_cache'];
 }
}
if(!function_exists('vbVerificationBadgeNormalize')){
 function vbVerificationBadgeNormalize($row){
  $file=basename((string)$row['icon_file']);
  $iconDir=BOOM_PATH.'/addons/verification_badge/files/icons/';
  $path=$iconDir.$file;
  if($file==='' || !is_file($path) || is_link($path)){
   $builtInIcons=array(1=>'verify_blue.svg',2=>'verify_gold.svg');
   $defaultIcon=$builtInIcons[(int)$row['type_id']]??'';
   if($defaultIcon!==''){
    $defaultPath=$iconDir.$defaultIcon;
    if(is_file($defaultPath) && !is_link($defaultPath)){
     $file=$defaultIcon;
     $path=$defaultPath;
    }
   }
  }
  $row['icon_url']=($file!=='' && is_file($path) && !is_link($path))?'addons/verification_badge/files/icons/'.rawurlencode($file):'';
  $row['type_name']=(string)$row['type_name'];
  $color=(string)$row['label_color'];
  $row['label_color']=preg_match('/^#[0-9a-fA-F]{6}$/',$color)?$color:'#1877f2';
  return $row;
 }
}
if(!function_exists('verificationBadgeSettings')){
 function verificationBadgeSettings(){
  global $mysqli;
  $cache=&vbVerificationBadgeSettingsCache();
  if($cache===null){
   $settings=array(
    'show_profile'=>1,'show_online'=>1,'show_other'=>1,'show_room_staff'=>1,
    'show_wall_post'=>1,'show_news'=>1,'show_news_blue'=>1,'show_news_gold'=>1,'show_room_user'=>1,'show_user_list'=>1,
    'show_user_square'=>1,'show_friend'=>1,'show_user'=>1,'badge_size'=>18,
    'size_profile'=>18,'size_online'=>18,'size_news'=>18,'size_room_user'=>18
   );
   vbEnsureDisplayColumns();
   $s=$mysqli->query('SELECT * FROM boom_verification_settings WHERE setting_id=1 LIMIT 1');
   if($s && ($r=$s->fetch_assoc())) $settings=array_merge($settings,$r);
   $cache=$settings;
  }
  return $cache;
 }
}
if(!function_exists('verificationBadgePrime')){
 function verificationBadgePrime($userIds){
  global $mysqli;
  if(!is_array($userIds) || !is_object($mysqli)) return;
  $cache=&vbVerificationBadgeDataCache();
  $pending=array();
  foreach($userIds as $userId){
   $id=(int)$userId;
   if($id>0 && !array_key_exists($id,$cache)){
    $cache[$id]=null;
    $pending[]=$id;
   }
  }
  $pending=array_values(array_unique($pending));
  if(!$pending) return;
  $idList=implode(',',array_map('intval',$pending));
  $sql="SELECT v.user_id,t.type_id,t.type_name,t.label_text,t.label_color,t.icon_file
        FROM boom_verification_users v
        INNER JOIN boom_verification_types t ON t.type_id=v.type_id
        WHERE v.user_id IN ($idList) AND t.active=1";
  $res=$mysqli->query($sql);
  if($res){
   while($row=$res->fetch_assoc()){
    $cache[(int)$row['user_id']]=vbVerificationBadgeNormalize($row);
   }
  }
  verificationBadgeSettings();
 }
}
if(!function_exists('verificationBadgeData')){
 function verificationBadgeData($userId){
  $id=(int)$userId;
  if($id<=0) return null;
  $cache=&vbVerificationBadgeDataCache();
  if(!array_key_exists($id,$cache)) verificationBadgePrime(array($id));
  return $cache[$id]??null;
 }
}
if(!function_exists('verificationBadgeHtml')){
 function verificationBadgeHtml($user,$position='profile'){
  if(empty($user['user_id'])) return '';
  $badge=verificationBadgeData((int)$user['user_id']);
  if(!$badge) return '';
  $settings=verificationBadgeSettings();
  $allowedPositions=array('profile','online','room_staff','wall_post','news','room_user','user_list','user_square','friend','user');
  $column=in_array($position,$allowedPositions,true)?'show_'.$position:'show_other';
  if(empty($settings[$column])) return '';
  if($position==='news'){
   if((int)$badge['type_id']===1 && empty($settings['show_news_blue'])) return '';
   if((int)$badge['type_id']===2 && empty($settings['show_news_gold'])) return '';
  }
  if($badge['icon_url']==='') return '';
  $sizeKey = 'size_' . (in_array($position,$allowedPositions,true) ? $position : 'other');
  $sizeValue = isset($settings[$sizeKey]) ? (int)$settings[$sizeKey] : (int)($settings['badge_size'] ?? 18);
  $size=max(12,min(40,$sizeValue));
  $name=htmlspecialchars((string)$badge['type_name'],ENT_QUOTES,'UTF-8');
  $src=htmlspecialchars($badge['icon_url'],ENT_QUOTES,'UTF-8');
  $icon='<img src="'.$src.'" alt="'.$name.'" draggable="false" style="display:block;width:'.$size.'px;height:'.$size.'px;max-width:100%;object-fit:contain">';
  $profileName=($position==='profile')?'<span class="member-verification-badge-name">'.$name.'</span>':'';
  $width=($position==='profile')?'auto':$size.'px';
  return '<span class="member-verification-badge" title="'.$name.'" aria-label="'.$name.'" style="display:inline-flex!important;align-items:center;justify-content:center;gap:4px;width:'.$width.';height:'.$size.'px;vertical-align:middle;margin:0 3px;line-height:1;flex:0 0 auto">'.$icon.$profileName.'</span>';
 }
}
?>
