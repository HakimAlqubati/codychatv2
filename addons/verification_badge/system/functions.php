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
   'show_room_user'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user_list'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user_square'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_friend'=>'TINYINT(1) NOT NULL DEFAULT 1',
   'show_user'=>'TINYINT(1) NOT NULL DEFAULT 1'
  );
  foreach($defs as $column=>$definition){
   $check=$mysqli->query("SHOW COLUMNS FROM boom_verification_settings LIKE '".$mysqli->real_escape_string($column)."'");
   if(!$check) return $done=false;
   if($check->num_rows===0 && !$mysqli->query("ALTER TABLE boom_verification_settings ADD COLUMN `{$column}` {$definition}")) return $done=false;
  }
  return $done=true;
 }
}
if(!function_exists('verificationBadgeData')){
 function verificationBadgeData($userId){
  global $mysqli;
  static $cache=array();
  static $isInstalled=null;
  $id=(int)$userId;
  if($id<=0) return null;
  if(array_key_exists($id,$cache)) return $cache[$id];
  $cache[$id]=null;
  if($isInstalled===null){$active=$mysqli->query("SELECT addons_id FROM boom_addons WHERE addons='verification_badge' LIMIT 1");$isInstalled=($active && $active->num_rows>0);}
  if(!$isInstalled) return null;
  $stmt=$mysqli->prepare('SELECT t.type_name,t.label_text,t.label_color,t.icon_file FROM boom_verification_users v INNER JOIN boom_verification_types t ON t.type_id=v.type_id WHERE v.user_id=? AND t.active=1 LIMIT 1');
  if(!$stmt) return null;
  $stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();
  if($row){
   $file=basename((string)$row['icon_file']);
   $path=BOOM_PATH.'/addons/verification_badge/files/icons/'.$file;
   $row['icon_url']=($file!=='' && is_file($path) && !is_link($path))?'addons/verification_badge/files/icons/'.rawurlencode($file):'';
   $row['label_text']=htmlspecialchars((string)$row['label_text'],ENT_QUOTES,'UTF-8');
   $row['type_name']=htmlspecialchars((string)$row['type_name'],ENT_QUOTES,'UTF-8');
   $color=(string)$row['label_color'];$row['label_color']=preg_match('/^#[0-9a-fA-F]{6}$/',$color)?$color:'#1877f2';
  }
  return $cache[$id]=$row;
 }
 function verificationBadgeHtml($user,$position='profile'){
  global $mysqli;
  if(empty($user['user_id'])) return '';
  $badge=verificationBadgeData((int)$user['user_id']);
  if(!$badge) return '';
  static $settingsCache=null;
  if($settingsCache===null){
   $settingsCache=array('show_profile'=>1,'show_online'=>1,'show_other'=>1,'show_room_staff'=>1,'show_wall_post'=>1,'show_news'=>1,'show_room_user'=>1,'show_user_list'=>1,'show_user_square'=>1,'show_friend'=>1,'show_user'=>1,'badge_size'=>18);
   vbEnsureDisplayColumns();
   $s=$mysqli->query('SELECT * FROM boom_verification_settings WHERE setting_id=1 LIMIT 1');
   if($s && ($r=$s->fetch_assoc())) $settingsCache=array_merge($settingsCache,$r);
  }
  $settings=$settingsCache;
  $allowedPositions=array('profile','online','room_staff','wall_post','news','room_user','user_list','user_square','friend','user');
  $column=in_array($position,$allowedPositions,true)?'show_'.$position:'show_other';
  if(empty($settings[$column])) return '';
  $size=max(12,min(40,(int)$settings['badge_size']));
  $label=$badge['label_text'];$name=$badge['type_name'];$color=$badge['label_color'];$icon='';
  if($badge['icon_url']!=='') $icon='<img src="'.htmlspecialchars($badge['icon_url'],ENT_QUOTES,'UTF-8').'" alt="" style="width:'.$size.'px;height:'.$size.'px;object-fit:contain;vertical-align:middle">';
  return '<span class="member-verification-badge" title="'.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'" style="display:inline-flex;align-items:center;gap:3px;vertical-align:middle;margin:0 3px;font-size:12px;font-weight:700;color:'.$color.'">'.'<span>'.$label.'</span>'.$icon.'</span>';
 }
}
?>
