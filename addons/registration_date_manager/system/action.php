<?php
$load_addons = 'registration_date_manager';
require_once __DIR__ . '/../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');
function rdmReply($ok,$message,$extra=array()){ echo json_encode(array_merge(array('ok'=>(bool)$ok,'message'=>(string)$message),$extra),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if(!canManageAddons() || (int)$data['user_rank'] < 90){ rdmReply(false,'هذه الوظيفة متاحة للإدارة العليا فقط.'); }
$action=(string)($_POST['action']??'');
if($action==='search'){
    $q=trim((string)($_POST['q']??''));
    if($q==='' || strlen($q)>190) rdmReply(false,'أدخل قيمة بحث صحيحة.');
    if(ctype_digit($q)){
        $stmt=$mysqli->prepare('SELECT user_id,user_name,user_email,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 10');
        if(!$stmt) rdmReply(false,'تعذر تجهيز البحث.');
        $id=(int)$q; $stmt->bind_param('i',$id);
    }else{
        $like='%'.$q.'%';
        $stmt=$mysqli->prepare('SELECT user_id,user_name,user_email,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE (user_email LIKE ? OR user_name LIKE ?) AND user_bot=0 ORDER BY user_id DESC LIMIT 10');
        if(!$stmt) rdmReply(false,'تعذر تجهيز البحث.');
        $stmt->bind_param('ss',$like,$like);
    }
    if(!$stmt || !$stmt->execute()) rdmReply(false,'تعذر البحث في الأعضاء.');
    $res=$stmt->get_result();$users=array();
    while($u=$res->fetch_assoc()){
        if((int)$u['user_rank']<=0 || (int)$u['user_bot']>0 || (int)$u['user_delete']>0 || !canEditUser($u,70)) continue;
        $users[]=array('id'=>(int)$u['user_id'],'name'=>(string)$u['user_name'],'email'=>(string)$u['user_email'],'join_text'=>date('Y-m-d H:i',(int)$u['user_join']));
    }
    $stmt->close();
    if(!$users) rdmReply(false,'لم يتم العثور على حساب عضو صالح.');
    rdmReply(true,'تم العثور على العضو.',array('users'=>$users));
}
if($action==='get'){
    $id=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);
    if(!$id || $id<=0) rdmReply(false,'معرف العضو غير صالح.');
    $stmt=$mysqli->prepare('SELECT user_id,user_name,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 1');
    if(!$stmt) rdmReply(false,'تعذر تجهيز الطلب.');$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$u=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$u || (int)$u['user_rank']<=0 || (int)$u['user_bot']>0 || (int)$u['user_delete']>0 || !canEditUser($u,70)) rdmReply(false,'الحساب غير موجود أو لا تملك صلاحية تعديله.');
    rdmReply(true,'تم تحميل الحساب.',array('user'=>array('id'=>(int)$u['user_id'],'name'=>$u['user_name'],'join_local'=>date('Y-m-d\TH:i',(int)$u['user_join']))));
}
if($action==='save'){
    $id=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT);$date=(string)($_POST['join_date']??'');$reason=trim((string)($_POST['reason']??''));
    if(!$id || $id<=0 || (function_exists('mb_strlen') ? mb_strlen($reason,'UTF-8') : strlen($reason))>255) rdmReply(false,'البيانات المدخلة غير صحيحة.');
    try { $tz = new DateTimeZone(!empty($data['user_timezone']) ? (string)$data['user_timezone'] : 'UTC'); } catch (Throwable $e) { $tz = new DateTimeZone('UTC'); }
    $dt=DateTime::createFromFormat('Y-m-d\TH:i',$date,$tz);
    $errors=DateTime::getLastErrors();
    if(!$dt || ($errors && ($errors['warning_count']>0 || $errors['error_count']>0)) || $dt->format('Y-m-d\TH:i')!==$date) rdmReply(false,'أدخل تاريخاً ووقتاً صحيحين.');
    $newJoin=$dt->getTimestamp();
    $stmt=$mysqli->prepare('SELECT user_id,user_name,user_join,user_rank,user_bot,user_delete FROM boom_users WHERE user_id=? LIMIT 1');
    if(!$stmt) rdmReply(false,'تعذر تجهيز قراءة العضو.');$stmt->bind_param('i',$id);$stmt->execute();$res=$stmt->get_result();$u=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$u || (int)$u['user_rank']<=0 || (int)$u['user_bot']>0 || (int)$u['user_delete']>0 || !canEditUser($u,70)) rdmReply(false,'الحساب غير موجود أو لا تملك صلاحية تعديله.');
    $oldJoin=(int)$u['user_join'];if($oldJoin===$newJoin) rdmReply(true,'التاريخ مطابق للقيمة الحالية؛ لم يتغير شيء.');
    if(!$mysqli->begin_transaction()) rdmReply(false,'تعذر بدء معاملة حفظ التاريخ.');
    try{
        $upd=$mysqli->prepare('UPDATE boom_users SET user_join=? WHERE user_id=? LIMIT 1');
        if(!$upd) throw new Exception('تعذر تجهيز حفظ التاريخ.');$upd->bind_param('ii',$newJoin,$id);if(!$upd->execute())throw new Exception('تعذر تحديث تاريخ التسجيل.');$upd->close();
        $admin=(int)$data['user_id'];$now=time();
        $log=$mysqli->prepare('INSERT INTO boom_registration_date_audit(admin_id,target_id,old_join,new_join,reason,created_at) VALUES(?,?,?,?,?,?)');
        if(!$log)throw new Exception('تعذر إنشاء سجل التعديل.');
        $log->bind_param('iiiisi',$admin,$id,$oldJoin,$newJoin,$reason,$now);
        if(!$log->execute())throw new Exception('تعذر حفظ سجل التعديل.');
        $log->close();
        if(!$mysqli->commit())throw new Exception('تعذر اعتماد التعديلات.');
    }catch(Throwable $e){$mysqli->rollback();rdmReply(false,$e->getMessage());}
    if(function_exists('redisUpdateUser'))redisUpdateUser($id);if(function_exists('redisUpdateChatUser'))redisUpdateChatUser($id);
    rdmReply(true,'تم تغيير تاريخ تسجيل العضو وحفظه في قاعدة البيانات.');
}
if($action==='audit'){
    $rows=array();$q=$mysqli->query('SELECT l.*,t.user_name AS target_name,a.user_name AS admin_name FROM boom_registration_date_audit l LEFT JOIN boom_users t ON t.user_id=l.target_id LEFT JOIN boom_users a ON a.user_id=l.admin_id ORDER BY l.audit_id DESC LIMIT 100');
    if($q){while($r=$q->fetch_assoc())$rows[]=array('target_id'=>(int)$r['target_id'],'target_name'=>$r['target_name']?:'عضو محذوف','admin_name'=>$r['admin_name']?:'حساب إداري محذوف','old_text'=>date('Y-m-d H:i',(int)$r['old_join']),'new_text'=>date('Y-m-d H:i',(int)$r['new_join']),'reason'=>(string)$r['reason']);}
    rdmReply(true,'',array('rows'=>$rows));
}
if($action==='clear_audit'){
    if(!$mysqli->query('DELETE FROM boom_registration_date_audit'))rdmReply(false,'تعذر مسح السجل.');
    rdmReply(true,'تم مسح سجل التعديلات.');
}
rdmReply(false,'طلب غير معروف.');
?>
