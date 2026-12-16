<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once BOOM_PATH.'/addons/chat_store/modules/service_purchase/system/functions.php';
csStoreEnsureSchema();
if(!csStoreModuleCan('service_purchase','buy') && !canManageAddons()) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('code'=>0,'message'=>'قسم طلب الخدمات موقوف أو غير متاح لرتبتك.'), JSON_UNESCAPED_UNICODE); exit; }
header('Content-Type: application/json; charset=utf-8');

function spReply($ok,$message,$extra=array()){
    echo json_encode(array_merge(array('code'=>$ok?1:0,'message'=>(string)$message),$extra),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function spAdminOnly(){
    if(!function_exists('canManageAddons') || !canManageAddons()) spReply(false,'ليست لديك صلاحية إدارة خدمة الشراء.');
}
function spPostInt($key,$min,$max,$default=null){
    $v=$_POST[$key]??$default;
    if(!is_scalar($v) || !preg_match('/^-?[0-9]+$/',(string)$v)) return false;
    $n=(int)$v;
    return ($n<$min || $n>$max)?false:$n;
}
function spCleanText($key,$max,$default=''){
    $v=trim(strip_tags((string)($_POST[$key]??$default)));
    $len=function_exists('mb_strlen')?mb_strlen($v,'UTF-8'):strlen($v);
    if($len>$max) return false;
    return $v;
}

if(($_SERVER['REQUEST_METHOD']??'')!=='POST') spReply(false,'طريقة الطلب غير مسموحة.');
if(!spEnsureSchema()) spReply(false,'تعذر تجهيز قاعدة بيانات خدمة الشراء.');
$action=(string)($_POST['action']??'');

if($action==='save_settings'){
    spAdminOnly();
    $enabled=spPostInt('enabled',0,1);
    $phone=spCleanText('whatsapp_number',32);
    $currency=spCleanText('currency_label',30);
    $pageTitle=spCleanText('page_title',120);
    $button=spCleanText('button_label',80);
    $footerTitle=spCleanText('footer_title',120);
    $footerNote=spCleanText('footer_note',500);
    $message=trim((string)($_POST['message_template']??''));
    $messageLen=function_exists('mb_strlen')?mb_strlen($message,'UTF-8'):strlen($message);
    $digits=spNormalizeWhatsApp($phone);
    if($enabled===false || $phone===false || $currency===false || $pageTitle===false || $button===false || $footerTitle===false || $footerNote===false || $messageLen>2000){
        spReply(false,'تحقق من الحقول؛ يوجد نص طويل أو قيمة غير صالحة.');
    }
    if($enabled===1 && (strlen($digits)<8 || strlen($digits)>15)){
        spReply(false,'أدخل رقم واتساب دولياً مع رمز الدولة، من 8 إلى 15 رقماً.');
    }
    if($currency==='' || $pageTitle==='' || $button==='') spReply(false,'اسم العملة واسم الإضافة ونص زر التواصل حقول مطلوبة.');
    $uid=(int)$data['user_id'];$now=time();
    $stmt=$mysqli->prepare("UPDATE boom_service_purchase_settings SET enabled=?,whatsapp_number=?,currency_label=?,page_title=?,button_label=?,footer_title=?,footer_note=?,message_template=?,updated_by=?,updated_at=? WHERE id=1");
    if(!$stmt) spReply(false,'تعذر تجهيز حفظ الإعدادات.');
    $stmt->bind_param('isssssssii',$enabled,$phone,$currency,$pageTitle,$button,$footerTitle,$footerNote,$message,$uid,$now);
    $ok=$stmt->execute();$stmt->close();
    if(!$ok) spReply(false,'فشل حفظ إعدادات خدمة الشراء.');
    if(function_exists('redisUpdateAddons')) redisUpdateAddons('service_purchase');
    spReply(true,'تم حفظ إعدادات خدمة الشراء.');
}

if($action==='save_plan'){
    spAdminOnly();
    $id=spPostInt('plan_id',0,2147483647,0);
    $category=(string)($_POST['category']??'');
    $title=spCleanText('title',120);
    $description=spCleanText('description',500,'');
    $quantity=spPostInt('quantity',0,2147483647,0);
    $rankValue=spPostInt('rank_value',0,100,0);
    $anchorRank=spPostInt('anchor_rank',0,999,0);
    $placement=(string)($_POST['placement']??'after');
    $minRank=spPostInt('min_rank',1,100,1);
    $sort=spPostInt('sort_order',-2147483647,2147483647,0);
    $enabled=spPostInt('enabled',0,1,1);
    $priceRaw=trim((string)($_POST['price']??''));
    if(!spValidCategory($category) || $id===false || $title===false || $description===false || $quantity===false || $rankValue===false || $anchorRank===false || $minRank===false || $sort===false || $enabled===false || !in_array($placement,array('above','below','before','after'),true)){
        spReply(false,'بيانات الباقة غير صحيحة.');
    }
    if($title==='' || !preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/',$priceRaw)) spReply(false,'اكتب اسم الباقة وسعراً صحيحاً حتى منزلتين عشريتين.');
    $price=(float)$priceRaw;
    if($price<0 || $price>999999999999.99) spReply(false,'سعر الباقة خارج النطاق المسموح.');
    $isRank=in_array($category,array('supervisory','room_rank'),true);
    if($isRank){
        $choices=spRankChoices($category==='room_rank');
        if(!isset($choices[$rankValue]) || !isset($choices[$anchorRank]) || $rankValue===$anchorRank) spReply(false,'اختر رتبة وقوة مختلفة عن رتبة الارتكاز.');
        if(($placement==='above' && $rankValue<=$anchorRank) || ($placement==='below' && $rankValue>=$anchorRank)) spReply(false,'رتبة أعلى تحتاج قوة أكبر من رتبة الارتكاز، ورتبة أسفل تحتاج قوة أقل.');
        $quantity=0;
    } else {
        if($quantity<1) spReply(false,'حدد كمية الباقة أكبر من صفر.');
        $rankValue=0;$anchorRank=0;$placement='after';
    }
    $memberRanks=function_exists('rankList')?array_map('intval',rankList()):array(1,50,70,80,90,100);
    if(!in_array($minRank,$memberRanks,true) || $minRank<1 || $minRank>100 || $minRank===69) spReply(false,'رتبة الحد الأدنى للشراء غير صالحة.');
    $now=time();
    if($id>0){
        $stmt=$mysqli->prepare("UPDATE boom_service_purchase_plans SET category=?,title=?,description=?,quantity=?,price=?,rank_value=?,anchor_rank=?,placement=?,min_rank=?,sort_order=?,enabled=?,updated_at=? WHERE plan_id=? LIMIT 1");
        if(!$stmt) spReply(false,'تعذر تجهيز تعديل الباقة.');
        $stmt->bind_param('sssidiisiiiii',$category,$title,$description,$quantity,$price,$rankValue,$anchorRank,$placement,$minRank,$sort,$enabled,$now,$id);
    } else {
        $stmt=$mysqli->prepare("INSERT INTO boom_service_purchase_plans (category,title,description,quantity,price,rank_value,anchor_rank,placement,min_rank,sort_order,enabled,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        if(!$stmt) spReply(false,'تعذر تجهيز إضافة الباقة.');
        $stmt->bind_param('sssidiisiiiii',$category,$title,$description,$quantity,$price,$rankValue,$anchorRank,$placement,$minRank,$sort,$enabled,$now,$now);
    }
    $ok=$stmt->execute();$newId=$id>0?$id:(int)$stmt->insert_id;$stmt->close();
    if(!$ok) spReply(false,'تعذر حفظ الباقة في قاعدة البيانات.');
    spReply(true,'تم حفظ الباقة بنجاح.',array('plan_id'=>$newId));
}

if($action==='delete_plan'){
    spAdminOnly();
    $id=spPostInt('plan_id',1,2147483647);
    if($id===false) spReply(false,'رقم الباقة غير صحيح.');
    $stmt=$mysqli->prepare('DELETE FROM boom_service_purchase_plans WHERE plan_id=? LIMIT 1');
    if(!$stmt) spReply(false,'تعذر تجهيز حذف الباقة.');
    $stmt->bind_param('i',$id);$ok=$stmt->execute();$affected=$stmt->affected_rows;$stmt->close();
    if(!$ok || $affected<1) spReply(false,'لم يتم العثور على الباقة أو تعذر حذفها.');
    spReply(true,'تم حذف الباقة.');
}

spReply(false,'الطلب غير معروف.');
?>
