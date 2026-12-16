<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once BOOM_PATH.'/addons/chat_store/modules/service_purchase/system/functions.php';
csStoreEnsureSchema();
if(!csStoreModuleCan('service_purchase','buy')) { http_response_code(403); exit('هذا القسم غير متاح.'); }
require_once __DIR__.'/functions.php';
if(!isMember($data)) die('يجب تسجيل الدخول أولاً.');
$s=spSettings();
if(empty($s['enabled'])) die('خدمة الشراء متوقفة حالياً.');
$number=spNormalizeWhatsApp($s['whatsapp_number']);
if(strlen($number)<8 || strlen($number)>15) die('لم يتم ضبط رقم التواصل في الإدارة.');
$planId=isset($_POST['plan_id'])?(int)$_POST['plan_id']:0;
$plan=null;
if($planId>0){
    $stmt=$mysqli->prepare('SELECT * FROM boom_service_purchase_plans WHERE plan_id=? AND enabled=1 AND min_rank<=? LIMIT 1');
    if(!$stmt) die('تعذر قراءة الباقة.');
    $memberRank=(int)$data['user_rank'];$stmt->bind_param('ii',$planId,$memberRank);$stmt->execute();$result=$stmt->get_result();$plan=$result?$result->fetch_assoc():null;$stmt->close();
    if(!$plan) die('الباقة غير متاحة لحسابك حالياً.');
}
$category=$plan?(spCategories()[$plan['category']]??$plan['category']):'استفسار عام';
$details=$plan?spPlanDetails($plan):'استفسار عن خدمات الشراء';
$price=$plan?spMoneyText($plan['price']):'';
$values=array(
    '{plan}'=>$plan?(string)$plan['title']:'استفسار عن الباقات',
    '{category}'=>$category,
    '{price}'=>$price,
    '{currency}'=>$plan?(string)$s['currency_label']:(string)$s['currency_label'],
    '{details}'=>$details,
    '{member}'=>trim((string)$data['user_name']),
    '{id}'=>(string)(int)$data['user_id']
);
$template=trim((string)$s['message_template']);
if($template==='') $template="السلام عليكم، أرغب بشراء الباقة التالية:\nالباقة: {plan}\nالقسم: {category}\nالسعر: {price} {currency}\nالتفاصيل: {details}\nالعضو: {member} (#{id})";
$message=strtr($template,$values);
$message=trim($message);
if($message==='') $message='السلام عليكم، أريد الاستفسار عن خدمة الشراء.';
$message=function_exists('mb_substr')?mb_substr($message,0,1800,'UTF-8'):substr($message,0,1800);
$wa='https://wa.me/'.$number.'?text='.rawurlencode($message);
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Location: '.$wa,true,302);
exit;
?>
