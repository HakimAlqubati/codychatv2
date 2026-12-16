<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__.'/integrated_lib.php';
csStoreEnsureSchema();
header('Content-Type: application/json; charset=utf-8');
if (!canManageAddons()) { http_response_code(403); echo json_encode(array('ok'=>false,'message'=>'forbidden')); exit; }
$dir = __DIR__ . '/../files/frame';
if (!is_dir($dir) || is_link($dir)) { http_response_code(500); echo json_encode(array('ok'=>false,'message'=>'frame directory unavailable')); exit; }
if(isset($_POST['save_layout'])){
  $size=max(100,min(190,(int)($_POST['size']??132)));$x=max(0,min(100,(int)($_POST['x']??50)));$y=max(0,min(100,(int)($_POST['y']??50)));
  $settings=array('size'=>$size,'x'=>$x,'y'=>$y);$target=__DIR__.'/../files/frame_layout_settings.json';$tmp=$target.'.tmp';
  $json=json_encode($settings,JSON_UNESCAPED_SLASHES);if($json===false||file_put_contents($tmp,$json,LOCK_EX)===false){echo json_encode(array('ok'=>false,'message'=>'save_failed'));exit;}
  @chmod($tmp,0644);if(!@rename($tmp,$target)){@unlink($tmp);echo json_encode(array('ok'=>false,'message'=>'save_failed'));exit;}echo json_encode(array('ok'=>true));exit;
}
function csSafeFrame($name) {
  $name=basename((string)$name);
  if(!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|jpe?g|webp|gif)\z/i',$name))return '';
  $path=__DIR__.'/../files/frame/'.$name;
  if(!is_file($path)||is_link($path))return '';
  $info=@getimagesize($path);
  return ($info&&in_array($info['mime'],array('image/png','image/jpeg','image/webp','image/gif'),true))?$name:'';
}
if(isset($_POST['upload_frame'])){
  $f=$_FILES['file']??null;
  if(!$f||!isset($f['error'],$f['tmp_name'],$f['size'])||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']<1||$f['size']>3*1024*1024){echo json_encode(array('ok'=>false,'message'=>'invalid upload'));exit;}
  if(!function_exists('finfo_open')){echo json_encode(array('ok'=>false,'message'=>'fileinfo unavailable'));exit;}
  $fi=finfo_open(FILEINFO_MIME_TYPE);$mime=$fi?finfo_file($fi,$f['tmp_name']):'';if($fi)finfo_close($fi);$info=@getimagesize($f['tmp_name']);
  if(!$info||!in_array($mime,array('image/png','image/jpeg','image/webp','image/gif'),true)||$info['mime']!==$mime||$info[0]>4000||$info[1]>4000||($info[0]*$info[1])>10000000){echo json_encode(array('ok'=>false,'message'=>'unsupported image'));exit;}
  try{$ext=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif')[$mime];$name='cs_'.bin2hex(random_bytes(8)).'.'.$ext;}catch(Throwable $e){$ext=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp','image/gif'=>'gif')[$mime];$name='cs_'.str_replace('.','',uniqid('',true)).'.'.$ext;}
  if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){echo json_encode(array('ok'=>false,'message'=>'save failed'));exit;}
  @chmod($dir.'/'.$name,0644);echo json_encode(array('ok'=>true));exit;
}
if(isset($_POST['delete_frame'])){
  $name=csSafeFrame($_POST['delete_frame']);if($name===''){echo '0';exit;}
  $vipValue='vip:'.$name;$standardValue='standard:'.$name;
  $stmt=$mysqli->prepare("SELECT ((SELECT COUNT(*) FROM boom_users WHERE photo_frame IN (?, ?, ?)) + (SELECT COUNT(*) FROM cs_store_products WHERE category_id IN ('vip_frames','standard_frames') AND effect_value IN (?, ?, ?))) AS n");
  if(!$stmt){echo '0';exit;}$stmt->bind_param('ssssss',$name,$vipValue,$standardValue,$vipValue,$standardValue,$name);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():array('n'=>1);$stmt->close();
  if((int)$row['n']>0){echo '0';exit;}
  echo @unlink($dir.'/'.$name)?'1':'0';exit;
}
echo json_encode(array('ok'=>false,'message'=>'bad request'));
?>
