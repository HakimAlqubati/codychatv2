<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(!canManageAddons()) { echo json_encode(array('ok'=>0,'message'=>'غير مصرح.')); exit; }
if(isset($_POST['upgrade']) && (int)$_POST['upgrade']===1){$ok=rwsEnsureSchema();echo json_encode(array('ok'=>$ok?1:0,'message'=>$ok?'اكتمل تحديث بنية البيانات مع الحفاظ على المحتوى القديم.':'تعذر تحديث بنية البيانات، راجع صلاحيات قاعدة البيانات.'));exit;}
$json = isset($_POST['settings_json']) ? (string)$_POST['settings_json'] : '';
$settings = json_decode($json, true);
if(!is_array($settings)) { echo json_encode(array('ok'=>0,'message'=>'بيانات الإعدادات غير صحيحة.')); exit; }
$ok = rwsSaveSettings($settings);
echo json_encode(array('ok'=>$ok?1:0,'message'=>$ok?'تم حفظ الإعدادات.':'تعذر حفظ الإعدادات أو تجاوز حجمها المسموح.'), JSON_UNESCAPED_UNICODE);
?>
