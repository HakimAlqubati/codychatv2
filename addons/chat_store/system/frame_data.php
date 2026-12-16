<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
header('Content-Type: application/json; charset=utf-8');
if(csStoreGetMeta('store_lifecycle','installed')!=='installed' || csStoreGetMeta('store_enabled','1')!=='1'){ echo json_encode(array()); exit; }
$raw = (string)($_POST['ids'] ?? '');
$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)), function($id){ return $id > 0; })));
if (!$ids || count($ids) > 80) { echo json_encode(array()); exit; }
// The integrated store's idempotent schema helper owns the single photo_frame migration.
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));
$stmt = $mysqli->prepare("SELECT user_id, photo_frame FROM boom_users WHERE user_id IN ($placeholders)");
if (!$stmt) { echo json_encode(array()); exit; }
$bind = array($types); foreach ($ids as $key => $value) { $bind[] = &$ids[$key]; }
call_user_func_array(array($stmt, 'bind_param'), $bind);
$stmt->execute(); $result = $stmt->get_result(); $out = array();
$now=time();
while ($row = $result->fetch_assoc()) {
  $value=trim((string)$row['photo_frame']);$uid=(int)$row['user_id'];$path='';
  if(preg_match('/^(vip|standard):([a-zA-Z0-9_-]{1,80}\.(?:png|webp))$/i',$value,$m)){
    $pool=strtolower($m[1]);$name=$m[2];$expectedCat=$pool==='vip'?'vip_frames':'standard_frames';
    $owned=$mysqli->prepare("SELECT p.product_id,p.category_id,c.service_type FROM cs_store_products p JOIN cs_store_categories c ON c.category_id=p.category_id LEFT JOIN cs_store_orders o ON o.user_id=? AND o.product_id=p.product_id AND o.order_status=1 AND (o.expires_at=0 OR o.expires_at>?) LEFT JOIN cs_store_entitlements en ON en.user_id=? AND en.product_id=p.product_id AND en.is_active=1 AND (en.expires_at=0 OR en.expires_at>?) WHERE p.category_id=? AND p.effect_value=? AND p.is_active=1 AND c.is_enabled=1 AND c.is_deleted=0 AND (o.order_id IS NOT NULL OR en.user_id IS NOT NULL) LIMIT 1");
    $ownedRow=null;if($owned){$owned->bind_param('iiiiss',$uid,$now,$uid,$now,$expectedCat,$value);$owned->execute();$or=$owned->get_result();$ownedRow=$or?$or->fetch_assoc():null;$owned->close();}
    $has=(bool)$ownedRow;
    if(!$has && $pool==='standard'){
      $legacy=$mysqli->prepare('SELECT purchase_id FROM aps_store_purchases WHERE user_id=? AND product_id=5 LIMIT 1');
      if($legacy){$legacy->bind_param('i',$uid);$legacy->execute();$lr=$legacy->get_result();$has=$lr&&$lr->num_rows>0;$legacy->close();}
    }
    if(!$has)continue;
    $path=__DIR__.'/../files/frame/'.$pool.'/'.$name;$displayValue=$value;
    if((!is_file($path)||is_link($path)) && $pool==='vip'){
      $legacyPath=__DIR__.'/../files/frame/'.$name;
      if(is_file($legacyPath)&&!is_link($legacyPath)){ $path=$legacyPath; $displayValue=$name; }
    }
    if(!is_file($path)||is_link($path))continue;
    $info=@getimagesize($path);if(!$info||!in_array($info['mime'],array('image/png','image/webp'),true))continue;
    $locations=null;
    if($ownedRow){$stored=csStoreProductLocations((int)$ownedRow['product_id']);$serviceType=trim((string)$ownedRow['service_type']);if($serviceType==='')$serviceType=$expectedCat;$available=csStoreAvailableLocations($serviceType);$locations=array();foreach($available as $key=>$label)$locations[$key]=$stored?(!empty($stored[$key])):true;}
    $out[$uid]=$ownedRow?array('frame'=>$displayValue,'locations'=>$locations):$displayValue;

  }else{
    $name=basename($value);
    if(!preg_match('/\A[a-zA-Z0-9_-]{1,80}\.(?:png|webp)\z/i',$name))continue;
    $path=__DIR__.'/../files/frame/'.$name;
    if(!is_file($path)||is_link($path))continue;
    $info=@getimagesize($path);if(!$info||!in_array($info['mime'],array('image/png','image/webp'),true))continue;
    $out[$uid]=$name;
  }
}
$stmt->close(); echo json_encode($out);
?>
