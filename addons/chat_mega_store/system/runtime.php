<?php
if (!defined('BOOM')) { die(); }
require_once __DIR__ . '/addons_function.php';
if (!function_exists('megaStoreRuntimeTable')) {
    function megaStoreRuntimeTable($name) {
        global $mysqli;
        static $cache = array();
        if (isset($cache[$name])) return $cache[$name];
        if (!preg_match('/\\Aboom_mega_store_[a-z_]+\\z/', (string)$name)) return false;
        $q = $mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($name) . "'");
        $cache[$name] = ($q && $q->num_rows > 0);
        return $cache[$name];
    }
}
if (!function_exists('megaStoreRuntimeActive')) {
    function megaStoreRuntimeActive($userId, $service) {
        global $mysqli;
        $userId=(int)$userId; $service=(string)$service;
        if ($userId<1 || !megaStoreRuntimeTable('boom_mega_store_entitlements')) return false;
        $now=time();
        $q=$mysqli->prepare("SELECT entitlement_id FROM boom_mega_store_entitlements WHERE user_id=? AND service_type=? AND status='active' AND (expires_at=0 OR expires_at>?) LIMIT 1");
        if(!$q)return false;
        $q->bind_param('isi',$userId,$service,$now); $q->execute(); $q->store_result();
        $found=$q->num_rows>0; $q->close(); return $found;
    }
}
if (!function_exists('megaStoreProfileLocked')) {
    function megaStoreProfileLocked($targetId) {
        global $data;
        $targetId=(int)$targetId; $viewer=(int)($data['user_id']??0);
        return $targetId>0 && $viewer!==$targetId && megaStoreRuntimeActive($targetId,'profile_lock');
    }
}
if (!function_exists('megaStorePrivatePairStatus')) {
    function megaStorePrivatePairStatus($ownerId,$requesterId) {
        global $mysqli;
        $ownerId=(int)$ownerId; $requesterId=(int)$requesterId;
        if($ownerId<1 || $requesterId<1 || !megaStoreRuntimeTable('boom_mega_store_private_access')) return 'none';
        $q=$mysqli->prepare("SELECT status FROM boom_mega_store_private_access WHERE owner_id=? AND requester_id=? LIMIT 1");
        if(!$q)return 'none'; $q->bind_param('ii',$ownerId,$requesterId); $q->execute(); $r=$q->get_result();
        $row=$r?$r->fetch_assoc():array(); $q->close(); return isset($row['status'])?(string)$row['status']:'none';
    }
}
if (!function_exists('megaStorePrivateNeedsApproval')) {
    function megaStorePrivateNeedsApproval($ownerId,$requesterId) {
        $ownerId=(int)$ownerId; $requesterId=(int)$requesterId;
        if($ownerId<1 || $requesterId<1 || $ownerId===$requesterId) return false;
        if(!megaStoreRuntimeActive($ownerId,'private_message_request')) return false;
        if(function_exists('megaStorePrivateApprovalForPair') && megaStorePrivateApprovalForPair($ownerId,$requesterId)) return false;
        return megaStorePrivatePairStatus($ownerId,$requesterId)!=='approved';
    }
}
if (!function_exists('megaStorePrivateRequestState')) {
    function megaStorePrivateRequestState($ownerId,$requesterId) {
        $status=megaStorePrivatePairStatus($ownerId,$requesterId);
        return in_array($status,array('pending','approved','rejected'),true)?$status:'new';
    }
}
if (!function_exists('megaStorePrivateApprovalForPair')) {
    function megaStorePrivateApprovalForPair($userA,$userB) {
        global $mysqli;
        $a=(int)$userA; $b=(int)$userB;
        if($a<1||$b<1||$a===$b||!megaStoreRuntimeTable('boom_mega_store_private_access'))return false;
        $q=$mysqli->prepare("SELECT owner_id FROM boom_mega_store_private_access WHERE status='approved' AND ((owner_id=? AND requester_id=?) OR (owner_id=? AND requester_id=?)) LIMIT 1");
        if(!$q)return false;$q->bind_param('iiii',$a,$b,$b,$a);$q->execute();$r=$q->get_result();$row=$r?$r->fetch_assoc():array();$q->close();
        return $row && megaStoreRuntimeActive((int)$row['owner_id'],'private_message_request');
    }
}
if (!function_exists('megaStoreCanRequestPrivate')) {
    function megaStoreCanRequestPrivate($ownerId,$requesterId) {
        $ownerId=(int)$ownerId; $requesterId=(int)$requesterId;
        if($ownerId<1||$requesterId<1||$ownerId===$requesterId) return false;
        if(!megaStoreRuntimeActive($ownerId,'private_message_request')) return false;
        if(function_exists('canPrivate') && !canPrivate()) return false;
        $owner=function_exists('userRelationDetails')?userRelationDetails($ownerId):array();
        if(!$owner || !empty($owner['user_bot'])) return false;
        if(function_exists('userCanPrivate') && !userCanPrivate($owner)) return false;
        if(!empty($owner['ignored']) || !empty($owner['ignoring'])) return false;
        if(function_exists('isPrivateMuted') && isPrivateMuted($owner)) return false;
        return true;
    }
}
if (!function_exists('megaStoreCreatePrivateRequest')) {
    function megaStoreCreatePrivateRequest($ownerId,$requesterId) {
        global $mysqli;
        $ownerId=(int)$ownerId; $requesterId=(int)$requesterId;
        if(!megaStoreCanRequestPrivate($ownerId,$requesterId)) return array(false,'لا يمكن إرسال طلب المراسلة لهذا العضو.');
        $status=megaStorePrivatePairStatus($ownerId,$requesterId);
        if($status==='approved') return array(true,'تمت الموافقة مسبقاً.','approved');
        if($status==='pending') return array(true,'طلبك قيد انتظار موافقة العضو.','pending');
        $now=time();
        $q=$mysqli->prepare("INSERT INTO boom_mega_store_private_access (owner_id,requester_id,status,created_at,updated_at,decided_at) VALUES (?,?,'pending',?,?,0) ON DUPLICATE KEY UPDATE status='pending',created_at=VALUES(created_at),updated_at=VALUES(updated_at),decided_at=0");
        if(!$q)return array(false,'تعذر تسجيل طلب المراسلة.');$q->bind_param('iiii',$ownerId,$requesterId,$now,$now);$ok=$q->execute();$q->close();if(!$ok)return array(false,'تعذر تسجيل طلب المراسلة.');
        $id=0;$find=$mysqli->prepare("SELECT request_id FROM boom_mega_store_private_access WHERE owner_id=? AND requester_id=? LIMIT 1");if($find){$find->bind_param('ii',$ownerId,$requesterId);$find->execute();$r=$find->get_result();$row=$r?$r->fetch_assoc():array();$find->close();$id=(int)($row['request_id']??0);}
        if($id>0 && function_exists('boomNotify')) boomNotify('mega_private_request',array('hunter'=>$requesterId,'target'=>$ownerId,'source'=>'mega_store','sourceid'=>$id,'icon'=>'mail','class'=>'mega-store-notify-request','data'=>(string)$id));
        if(function_exists('megaStoreLog'))megaStoreLog('private_request_created','private_request',$id,$ownerId,'طلب مراسلة من العضو '.$requesterId);
        return array(true,'تم إرسال طلب المراسلة.','pending');
    }
}
if (!function_exists('megaStoreDecidePrivateRequest')) {
    function megaStoreDecidePrivateRequest($requestId,$ownerId,$decision) {
        global $mysqli;
        $requestId=(int)$requestId;$ownerId=(int)$ownerId;$decision=(string)$decision;
        if($requestId<1 || $ownerId<1 || !in_array($decision,array('approve','reject'),true)) return array(false,'طلب غير صالح.');
        if(!megaStoreRuntimeActive($ownerId,'private_message_request'))return array(false,'ميزة طلب المراسلة غير نشطة في هذا الحساب.');
        if(!$mysqli->begin_transaction())return array(false,'تعذر معالجة الطلب.');
        $q=$mysqli->prepare("SELECT requester_id,status FROM boom_mega_store_private_access WHERE request_id=? AND owner_id=? LIMIT 1 FOR UPDATE");
        if(!$q){$mysqli->rollback();return array(false,'تعذر قراءة الطلب.');}$q->bind_param('ii',$requestId,$ownerId);$q->execute();$r=$q->get_result();$row=$r?$r->fetch_assoc():array();$q->close();
        if(!$row || $row['status']!=='pending'){$mysqli->rollback();return array(false,'هذا الطلب لم يعد بانتظار الموافقة.');}
        $requesterId=(int)$row['requester_id'];$status=$decision==='approve'?'approved':'rejected';$now=time();
        $up=$mysqli->prepare("UPDATE boom_mega_store_private_access SET status=?,updated_at=?,decided_at=? WHERE request_id=? AND owner_id=? AND status='pending'");
        if(!$up){$mysqli->rollback();return array(false,'تعذر حفظ القرار.');}$up->bind_param('siiii',$status,$now,$now,$requestId,$ownerId);$ok=$up->execute() && $up->affected_rows===1;$up->close();
        if(!$ok){$mysqli->rollback();return array(false,'تعذر حفظ القرار.');}$mysqli->commit();
        $owner=function_exists('userDetails')?userDetails($ownerId):array();
        if(function_exists('boomNotify')) boomNotify($decision==='approve'?'mega_private_accepted':'mega_private_rejected',array('hunter'=>$ownerId,'target'=>$requesterId,'source'=>'mega_store','sourceid'=>$requestId,'icon'=>'mail','class'=>$decision==='approve'?'mega-store-notify-accepted':'mega-store-notify-rejected','data'=>(string)$ownerId));
        if(function_exists('megaStoreLog'))megaStoreLog('private_request_'.$status,'private_request',$requestId,$requesterId,'قرار مالك الملف.');
        if(function_exists('redisUpdateUser')){redisUpdateUser($ownerId);redisUpdateUser($requesterId);}
        return array(true,$decision==='approve'?'تم قبول طلب المراسلة.':'تم رفض طلب المراسلة.',array('requester_id'=>$requesterId,'owner_id'=>$ownerId));
    }
}
?>