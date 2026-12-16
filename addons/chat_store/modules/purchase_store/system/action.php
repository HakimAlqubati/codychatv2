<?php
$load_addons='chat_store';
require_once dirname(__DIR__,5).'/system/config_addons.php';
require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php';
require_once BOOM_PATH.'/addons/chat_store/modules/purchase_store/system/addons_function.php';
csStoreEnsureSchema();
if(!csStoreModuleCan('purchase_store','buy') && !canManageAddons()) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('code'=>0,'emessage'=>'قسم الباقات موقوف أو غير متاح لرتبتك.')); exit; }

function ps2Reply($ok,$message,$extra=array()){
    if(!isset($extra['next_key'])){ $extra['next_key']=bin2hex(random_bytes(32)); }
    $payload=array_merge(array('code'=>$ok?1:0,'emessage'=>$message),$extra);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
function ps2PostInt($key,$min,$max,$default=null){
    $value=$_POST[$key]??$default;
    if(!is_scalar($value) || !preg_match('/^-?[0-9]+$/',(string)$value)){ return false; }
    $n=(int)$value;
    return ($n<$min || $n>$max)?false:$n;
}
function ps2PostText($key,$max,$default=''){
    $value=trim(strip_tags((string)($_POST[$key]??$default)));
    if(function_exists('mb_strlen')){ $len=mb_strlen($value,'UTF-8'); } else { $count=preg_match_all('/./us',$value,$chars);$len=($count===false)?strlen($value):$count; }
    return $len>$max?false:$value;
}
function ps2AdminOnly(){
    if(!canManageAddons()){ ps2Reply(false,'ليست لديك صلاحية إدارة خدمة الشراء'); }
}
function ps2OrderCode(){
    return 'PS'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
}
function ps2RequestValid($key){ return is_string($key) && preg_match('/^[a-f0-9]{64}$/',$key); }
function ps2RoomExists($roomId){
    global $mysqli;
    $stmt=$mysqli->prepare('SELECT room_id FROM boom_rooms WHERE room_id=? LIMIT 1');
    if(!$stmt){ return false; }
    $stmt->bind_param('i',$roomId);$stmt->execute();$res=$stmt->get_result();$ok=$res && $res->num_rows>0;$stmt->close();
    return $ok;
}

function ps2SaveSettings(){
    global $mysqli,$data;
    ps2AdminOnly();
    $currentSettings=ps2Settings();
    $enabled=ps2PostInt('enabled',0,1,(int)$currentSettings['enabled']);
    $title=ps2PostText('page_title',100,(string)$currentSettings['page_title']);
    $membershipLabel=ps2PostText('membership_label',60,(string)$currentSettings['membership_label']);
    $goldLabel=ps2PostText('gold_label',60,(string)$currentSettings['gold_label']);
    $flamesLabel=ps2PostText('flames_label',60,(string)$currentSettings['flames_label']);
    $levelsLabel=ps2PostText('levels_label',60,(string)$currentSettings['levels_label']);
    $likesLabel=ps2PostText('likes_label',60,(string)$currentSettings['likes_label']);
    $currency=ps2PostText('currency_label',30,(string)$currentSettings['currency_label']);
    if($title===''){ $title='خدمة الشراء'; }
    if($membershipLabel===''){ $membershipLabel='العضويات'; }
    if($goldLabel===''){ $goldLabel='النقود'; }
    if($flamesLabel===''){ $flamesLabel='الشعلات'; }
    if($levelsLabel===''){ $levelsLabel='المستويات'; }
    if($likesLabel===''){ $likesLabel='الإعجابات'; }
    if($currency===''){ $currency='ر.س'; }
    $usdRateRaw=trim((string)($_POST['usd_rate']??''));
    if($usdRateRaw===''){ $usdRateRaw=(string)$currentSettings['usd_rate']; }
    $giftRaw=trim((string)($_POST['daily_gift_level_limit']??''));
    if($giftRaw===''){ $giftRaw=(string)$currentSettings['daily_gift_level_limit']; }
    $giftLimit=$giftRaw===''?(int)$currentSettings['daily_gift_level_limit']:ps2PostInt('daily_gift_level_limit',0,1000000,(int)$currentSettings['daily_gift_level_limit']);
    $waEnabled=ps2PostInt('whatsapp_enabled',0,1,0); $phone=ps2PostText('whatsapp_number',32);
    $paypalEnabled=ps2PostInt('paypal_enabled',0,1,0); $paypal=ps2PostText('paypal_url',255);
    $usdtEnabled=ps2PostInt('usdt_enabled',0,1,0); $usdt=ps2PostText('usdt_address',255); $network=ps2PostText('usdt_network',40);
    $bankEnabled=ps2PostInt('bank_enabled',0,1,0); $bankDetails=ps2PostText('bank_details',600);
    $customEnabled=ps2PostInt('custom_enabled',0,1,0); $customName=ps2PostText('custom_name',60); $customDetails=ps2PostText('custom_details',600);
    $note=ps2PostText('payment_note',600);
    $flames=ps2PostInt('flames_enabled',0,1); $internal=ps2PostInt('internal_levels_enabled',0,1);
    if($enabled===false||$title===false||$membershipLabel===false||$goldLabel===false||$flamesLabel===false||$levelsLabel===false||$likesLabel===false||$currency===false||$giftLimit===false||!preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/',$usdRateRaw)||$waEnabled===false||$phone===false||$paypalEnabled===false||$paypal===false||$usdtEnabled===false||$usdt===false||$network===false||$bankEnabled===false||$bankDetails===false||$customEnabled===false||$customName===false||$customDetails===false||$note===false||$flames===false||$internal===false){
        ps2Reply(false,'تحقق من الحقول؛ توجد قيمة ناقصة أو غير صالحة.');
    }
    $usdRate=(float)$usdRateRaw;
    if($usdRate<=0||$usdRate>1000000){ ps2Reply(false,'سعر تحويل الدولار يجب أن يكون أكبر من صفر.'); }
    $paypalCheck=str_replace(array('{amount}','{order}'),array('1.00','PS00000000'),$paypal);
    if($paypalEnabled && (!filter_var($paypalCheck,FILTER_VALIDATE_URL)||!preg_match('/^https?:\/\//i',$paypalCheck))){ ps2Reply(false,'رابط PayPal غير صحيح أو لم يتم إدخاله.'); }
    $digits=preg_replace('/[^0-9]/','',$phone);
    if($waEnabled && (strlen($digits)<8||strlen($digits)>15)){ ps2Reply(false,'رقم واتساب يجب أن يكون دولياً من 8 إلى 15 رقماً عند تفعيل الطريقة.'); }
    if($usdtEnabled && trim($usdt)===''){ ps2Reply(false,'أدخل عنوان محفظة USDT أو أوقف الطريقة.'); }
    if($bankEnabled && trim($bankDetails)===''){ ps2Reply(false,'أدخل بيانات التحويل البنكي أو أوقف الطريقة.'); }
    if($customEnabled && (trim($customName)===''||trim($customDetails)==='')){ ps2Reply(false,'أدخل اسم وتعليمات الطريقة المخصصة أو أوقفها.'); }
    $uid=(int)$data['user_id'];$now=time();
    $stmt=$mysqli->prepare('UPDATE boom_ps2_store_settings SET enabled=?,page_title=?,membership_label=?,gold_label=?,flames_label=?,levels_label=?,likes_label=?,currency_label=?,whatsapp_enabled=?,whatsapp_number=?,paypal_enabled=?,paypal_url=?,usdt_enabled=?,usdt_address=?,usdt_network=?,bank_enabled=?,bank_details=?,custom_enabled=?,custom_name=?,custom_details=?,payment_note=?,flames_enabled=?,internal_levels_enabled=?,usd_rate=?,daily_gift_level_limit=?,updated_by=?,updated_at=? WHERE id=1');
    if(!$stmt){ ps2Reply(false,'تعذر تجهيز حفظ الإعدادات.'); }
    $stmt->bind_param('isssssssisisissisisssiidiii',$enabled,$title,$membershipLabel,$goldLabel,$flamesLabel,$levelsLabel,$likesLabel,$currency,$waEnabled,$phone,$paypalEnabled,$paypal,$usdtEnabled,$usdt,$network,$bankEnabled,$bankDetails,$customEnabled,$customName,$customDetails,$note,$flames,$internal,$usdRate,$giftLimit,$uid,$now);
    $ok=$stmt->execute();$stmt->close();
    if(!$ok){ ps2Reply(false,'تعذر حفظ إعدادات خدمة الشراء.'); }
    redisUpdateAddons('purchase_store');
    ps2Reply(true,'تم حفظ إعدادات خدمة الشراء.');
}

function ps2SaveProduct(){
    global $mysqli;
    ps2AdminOnly();
    $id=ps2PostInt('product_id',0,2147483647,0);
    $category=(string)($_POST['category']??'');
    $payment=(string)($_POST['payment_type']??'external');
    $kind=(string)($_POST['membership_type']??'');
    $title=ps2PostText('title',120);
    $description=ps2PostText('description',500,'');
    $quantity=ps2PostInt('quantity',0,2147483647,0);
    $walletPrice=ps2PostInt('wallet_price',0,2147483647,0);
    $walletRubyPrice=ps2PostInt('wallet_ruby_price',0,2147483647,0);
    $rank=ps2PostInt('rank_value',0,100,0);
    $room=ps2PostInt('room_id',0,2147483647,0);
    $sort=ps2PostInt('sort_order',-2147483647,2147483647,0);
    $discountRaw=trim((string)($_POST['discount_percent']??'0'));
    $priceRaw=trim((string)($_POST['price']??'0'));
    $popular=ps2PostInt('popular',0,1,0);
    $enabled=ps2PostInt('enabled',0,1,1);
    $allowSelf=ps2PostInt('allow_self',0,1,1);
    $allowGift=ps2PostInt('allow_gift',0,1,0);
    $minRank=ps2PostInt('min_rank',1,100,1);
    $icon=ps2PostText('icon_path',255,'');
    $allowedCategories=array_keys(ps2Categories());
    if($id===false||!in_array($category,$allowedCategories,true)||!in_array($payment,array('external','wallet'),true)||$title===false||$description===false||$quantity===false||$walletPrice===false||$walletRubyPrice===false||$rank===false||$room===false||$sort===false||$popular===false||$enabled===false||$allowSelf===false||$allowGift===false||$minRank===false||$icon===false){
        ps2Reply(false,'بيانات الباقة غير صحيحة.');
    }
    if($title===''||!array_key_exists($minRank,ps2MinRankChoices())){ ps2Reply(false,'اكتب اسم الباقة واختر رتبة صالحة.'); }
    if(!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,2})?$/',$priceRaw)||!preg_match('/^(?:0|[1-9][0-9]{0,2})(?:\.[0-9]{1,2})?$/',$discountRaw)){
        ps2Reply(false,'اكتب السعر ونسبة الخصم بصيغة رقمية صحيحة.');
    }
    $price=(float)$priceRaw;$discount=(float)$discountRaw;
    if($discount<0||$discount>99.99){ ps2Reply(false,'نسبة الخصم يجب أن تكون أقل من 100%.'); }
    $membershipType='';
    if($category==='membership'){
        if($payment!=='external'||!in_array($kind,array('global','room','vip'),true)){ ps2Reply(false,'نوع شراء العضوية غير صحيح.'); }
        if(($kind==='room' && !ps2ValidRank($rank,'room')) || ($kind==='vip' && $rank!==50) || ($kind==='global' && !in_array($rank,array(70,80,90),true))){ ps2Reply(false,'الرتبة المختارة غير موجودة في نظام الشات لهذا النوع.'); }
        if($kind==='room' && ($room<1||!ps2RoomExists($room))){ ps2Reply(false,'اختر غرفة موجودة لربط رتبة الغرفة بها.'); }
        if($kind!=='room'){ $room=0; }
        $membershipType=$kind;$quantity=1;$walletPrice=0;$walletRubyPrice=0;$allowSelf=1;$allowGift=0;
        if($price<=0){ ps2Reply(false,'سعر العضوية يجب أن يكون أكبر من صفر.'); }
    } else {
        if($kind!==''){ $kind=''; }
        $rank=0;$room=0;
        if($payment==='wallet'){
            if(!in_array($category,array('levels','likes'),true)){ ps2Reply(false,'الشراء بالمحفظة الداخلية متاح للمستويات والإعجابات فقط.'); }
            if($quantity<1||($walletPrice<1 && $walletRubyPrice<1)){ ps2Reply(false,'حدد الكمية وسعر الذهب أو الياقوت أو كليهما.'); }
            if(!$allowSelf && !$allowGift){ ps2Reply(false,'اسمح بالشراء للنفس أو الإهداء لعضو واحد على الأقل.'); }
            $price=0;$discount=0;$popular=0;
        } else {
            if($quantity<1||$price<=0){ ps2Reply(false,'الكمية والسعر يجب أن يكونا أكبر من صفر.'); }
            $walletPrice=0;$walletRubyPrice=0;
            if(in_array($category,array('levels','likes'),true)){
                if(!$allowSelf && !$allowGift){ ps2Reply(false,'اسمح بالشراء للنفس أو الإهداء لعضو واحد على الأقل.'); }
            } else {
                $allowSelf=1;
                $allowGift=0;
            }
        }
    }
    if($icon!=='' && !preg_match('@^addons/chat_store/modules/purchase_store/files/product_icons/store_[a-f0-9]{24}\.(?:png|jpg|webp)$@',$icon)){ ps2Reply(false,'مسار صورة الباقة غير صالح.'); }
    $now=time();
    if($id>0){
        $stmt=$mysqli->prepare('UPDATE boom_ps2_store_products SET category=?,payment_type=?,membership_type=?,rank_value=?,room_id=?,title=?,description=?,quantity=?,price=?,wallet_price=?,wallet_ruby_price=?,discount_percent=?,popular=?,min_rank=?,allow_self=?,allow_gift=?,enabled=?,sort_order=?,icon_path=?,updated_at=? WHERE product_id=? LIMIT 1');
        if(!$stmt){ ps2Reply(false,'تعذر تجهيز تعديل الباقة.'); }
        $stmt->bind_param('sssiissidiidiiiiiisii',$category,$payment,$membershipType,$rank,$room,$title,$description,$quantity,$price,$walletPrice,$walletRubyPrice,$discount,$popular,$minRank,$allowSelf,$allowGift,$enabled,$sort,$icon,$now,$id);
    } else {
        $stmt=$mysqli->prepare('INSERT INTO boom_ps2_store_products (category,payment_type,membership_type,rank_value,room_id,title,description,quantity,price,wallet_price,wallet_ruby_price,discount_percent,popular,min_rank,allow_self,allow_gift,enabled,sort_order,icon_path,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        if(!$stmt){ ps2Reply(false,'تعذر تجهيز إضافة الباقة.'); }
        $stmt->bind_param('sssiissidiidiiiiiisii',$category,$payment,$membershipType,$rank,$room,$title,$description,$quantity,$price,$walletPrice,$walletRubyPrice,$discount,$popular,$minRank,$allowSelf,$allowGift,$enabled,$sort,$icon,$now,$now);
    }
    $ok=$stmt->execute();$stmt->close();
    if(!$ok){ ps2Reply(false,'تعذر حفظ الباقة في قاعدة البيانات.'); }
    redisUpdateAddons('purchase_store');
    ps2Reply(true,'تم حفظ الباقة بنجاح.');
}

function ps2UploadIcon(){
    ps2AdminOnly();
    if(empty($_FILES['product_icon'])||!isset($_FILES['product_icon']['tmp_name'])||!is_uploaded_file($_FILES['product_icon']['tmp_name'])){ ps2Reply(false,'اختر صورة من جهازك أولاً.'); }
    $file=$_FILES['product_icon'];
    if((int)$file['error']!==UPLOAD_ERR_OK||(int)$file['size']<1||(int)$file['size']>2*1024*1024){ ps2Reply(false,'حجم الصورة غير صالح؛ الحد الأعلى 2 ميجابايت.'); }
    $info=@getimagesize($file['tmp_name']);
    if(!$info||empty($info['mime'])||empty($info[0])||empty($info[1])||$info[0]>2048||$info[1]>2048){ ps2Reply(false,'الملف المختار ليس صورة صالحة.'); }
    $map=array('image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp');
    if(!isset($map[$info['mime']])){ ps2Reply(false,'الصيغ المدعومة هي PNG وJPG وWEBP.'); }
    $dir=__DIR__.'/../files/product_icons';
    if(!is_dir($dir)&&!@mkdir($dir,0755,true)){ ps2Reply(false,'تعذر تجهيز مجلد الصور.'); }
    $name='store_'.bin2hex(random_bytes(12)).'.'.$map[$info['mime']];
    if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)){ ps2Reply(false,'تعذر حفظ الصورة.'); }
    ps2Reply(true,'تم رفع صورة الباقة.',array('path'=>'addons/chat_store/modules/purchase_store/files/product_icons/'.$name));
}

function ps2DeleteProduct(){
    global $mysqli;
    ps2AdminOnly();
    $id=ps2PostInt('product_id',1,2147483647);
    if($id===false){ ps2Reply(false,'رقم الباقة غير صحيح.'); }
    $stmt=$mysqli->prepare('DELETE FROM boom_ps2_store_products WHERE product_id=? LIMIT 1');
    if(!$stmt){ ps2Reply(false,'تعذر تجهيز حذف الباقة.'); }
    $stmt->bind_param('i',$id);$ok=$stmt->execute();$affected=$stmt->affected_rows;$stmt->close();
    if(!$ok||$affected<1){ ps2Reply(false,'الباقة غير موجودة أو تعذر حذفها.'); }
    redisUpdateAddons('purchase_store');
    ps2Reply(true,'تم حذف الباقة.');
}

function ps2CreateExternalOrder(){
    global $mysqli,$data;
    if(!isMember($data)){ ps2Reply(false,'يجب تسجيل الدخول للشراء.'); }
    $productId=ps2PostInt('product_id',1,2147483647);
    $method=(string)($_POST['payment_method']??'');
    $gift=ps2PostInt('gift',0,1,0);
    $targetIdPost=ps2PostInt('target_id',0,2147483647,0);
    $requestKey=strtolower(trim((string)($_POST['request_key']??'')));
    if($productId===false||$gift===false||$targetIdPost===false||!in_array($method,array('whatsapp','paypal','usdt','bank','custom'),true)||!ps2RequestValid($requestKey)){ ps2Reply(false,'بيانات الطلب غير صحيحة.'); }
    $settings=ps2Settings();
    if(empty($settings['enabled'])){ ps2Reply(false,'خدمة الشراء متوقفة حالياً.'); }
    $check=$mysqli->prepare('SELECT order_id FROM boom_ps2_store_orders WHERE request_key=? LIMIT 1');
    if(!$check){ ps2Reply(false,'تعذر التحقق من تكرار الطلب.'); }
    $check->bind_param('s',$requestKey);$check->execute();$res=$check->get_result();$duplicate=$res&&$res->num_rows>0;$check->close();
    if($duplicate){ ps2Reply(false,'سبق إرسال هذا الطلب؛ لم يتم إنشاء طلب آخر.'); }
    $stmt=$mysqli->prepare("SELECT * FROM boom_ps2_store_products WHERE product_id=? AND enabled=1 AND payment_type='external' LIMIT 1");
    if(!$stmt){ ps2Reply(false,'تعذر قراءة الباقة.'); }
    $stmt->bind_param('i',$productId);$stmt->execute();$res=$stmt->get_result();$product=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$product){ ps2Reply(false,'هذه الباقة غير متاحة حالياً.'); }
    if((int)$data['user_rank']<(int)$product['min_rank']){ ps2Reply(false,'رتبتك لا تسمح بطلب هذه الباقة.'); }
    if($product['category']==='membership' && ps2MembershipAlreadyCovered((int)$data['user_id'],(int)$data['user_rank'],$product)){
        ps2Reply(false,'رتبتك الحالية تساوي هذه الرتبة أو أعلى منها؛ لا يمكن شراء رتبة لن تضيف صلاحية جديدة.');
    }
    if($product['category']==='flames' && empty($settings['flames_enabled'])){ ps2Reply(false,'قسم الشعلات متوقف حالياً.'); }
    if(in_array($product['category'],array('gold','flames'),true) && !useWallet()){ ps2Reply(false,'نظام المحفظة الداخلية غير مفعل في الشات.'); }
    if($product['category']==='levels' && !ps2LevelSystemEnabled()){ ps2Reply(false,'نظام المستويات غير مفعل في الشات.'); }
    if($product['category']==='likes' && (!function_exists('useLike') || !useLike())){ ps2Reply(false,'خدمة إعجابات الملف الشخصي غير مفعلة في الشات.'); }
    if($product['category']==='membership' && $product['membership_type']==='room' && !ps2RoomExists((int)$product['room_id'])){ ps2Reply(false,'الغرفة المرتبطة بهذه الباقة لم تعد موجودة.'); }

    $buyer=(int)$data['user_id'];$recipient=$buyer;$recipientName=(string)$data['user_name'];
    if(in_array($product['category'],array('levels','likes'),true)){
        if($gift){
            if((int)$product['allow_gift']!==1){ ps2Reply(false,'إهداء هذه الباقة غير مسموح.'); }
            if($targetIdPost<1){ ps2Reply(false,'ابحث عن العضو واختره من النتائج أولاً.'); }
            $targetLookup=$mysqli->prepare('SELECT user_id,user_name,user_rank,user_bot,user_banned,user_delete FROM boom_users WHERE user_id=? LIMIT 1');
            if(!$targetLookup){ ps2Reply(false,'تعذر التحقق من العضو المستفيد.'); }
            $targetLookup->bind_param('i',$targetIdPost);$targetLookup->execute();$targetRes=$targetLookup->get_result();$targetRow=$targetRes?$targetRes->fetch_assoc():null;$targetLookup->close();
            if(!$targetRow||(int)$targetRow['user_rank']<1||(int)$targetRow['user_bot']>0||(int)$targetRow['user_banned']>0||(int)$targetRow['user_delete']>0){ ps2Reply(false,'حساب العضو المستفيد غير موجود أو غير متاح.'); }
            if((int)$targetRow['user_id']===$buyer){ ps2Reply(false,'هذا حسابك؛ اختر الشراء لنفسك.'); }
            $recipient=(int)$targetRow['user_id'];$recipientName=(string)$targetRow['user_name'];
        } else {
            if((int)$product['allow_self']!==1){ ps2Reply(false,'الشراء للنفس غير مسموح لهذه الباقة.'); }
            if($targetIdPost>0 && $targetIdPost!==$buyer){ ps2Reply(false,'المستفيد غير مطابق لنوع الشراء المحدد.'); }
        }
    } else {
        if($gift || ($targetIdPost>0 && $targetIdPost!==$buyer)){ ps2Reply(false,'إهداء هذا النوع من المنتجات غير متاح.'); }
    }

    $options=ps2PaymentOptions($settings);
    if(!isset($options[$method])){ ps2Reply(false,'طريقة الدفع المختارة غير مهيأة في إدارة خدمة الشراء.'); }
    $price=(float)$product['price'];
    if($price<=0){ ps2Reply(false,'سعر الباقة غير صالح.'); }
    $orderCode=ps2OrderCode();$now=time();
    $category=$product['category'];$kind=(string)$product['membership_type'];$rank=(int)$product['rank_value'];$room=(int)$product['room_id'];$quantity=(int)$product['quantity'];$title=(string)$product['title'];$currency=(string)$settings['currency_label'];
    $insert=$mysqli->prepare("INSERT INTO boom_ps2_store_orders (order_code,request_key,buyer_id,recipient_id,product_id,product_title,category,membership_type,rank_value,room_id,quantity,price,currency_label,payment_method,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'pending',?,?)");
    if(!$insert){ ps2Reply(false,'تعذر إنشاء طلب الشراء.'); }
    $insert->bind_param('ssiiisssiiidssii',$orderCode,$requestKey,$buyer,$recipient,$productId,$title,$category,$kind,$rank,$room,$quantity,$price,$currency,$method,$now,$now);
    $ok=$insert->execute();$orderId=(int)$insert->insert_id;$err=$insert->errno;$insert->close();
    if(!$ok){ ps2Reply(false,$err===1062?'تم تسجيل هذا الطلب مسبقاً.':'تعذر تسجيل طلب الشراء.'); }

    $summary="طلب شراء من خدمة الشراء\nرقم الطلب: {$orderCode}\nالعضو المشتري: {$data['user_name']}\nالمستفيد: {$recipientName}\nالباقة: {$title}\nالقسم: ".(ps2Categories($settings)[$category]??$category)."\nالسعر: ".ps2FormatMoney($price).' '.$currency;
    $extra=array('order_code'=>$orderCode,'order_id'=>$orderId,'payment_method'=>$method,'recipient_id'=>$recipient,'recipient_name'=>$recipientName,'usdt_address'=>(string)$settings['usdt_address'],'usdt_network'=>(string)$settings['usdt_network'],'bank_details'=>(string)$settings['bank_details'],'custom_name'=>(string)$settings['custom_name'],'custom_details'=>(string)$settings['custom_details'],'payment_note'=>(string)$settings['payment_note']);
    if($method==='whatsapp'){
        $digits=preg_replace('/[^0-9]/','',(string)$settings['whatsapp_number']);
        $extra['payment_url']='https://wa.me/'.$digits.'?text='.rawurlencode($summary);
    } elseif($method==='paypal'){
        $url=str_replace(array('{amount}','{order}'),array(rawurlencode(number_format($price,2,'.','')),rawurlencode($orderCode)),(string)$settings['paypal_url']);
        $extra['payment_url']=$url;
    }
    ps2Reply(true,'تم إنشاء طلبك. حالة الطلب الآن بانتظار الدفع والتحقق.', $extra);
}

function ps2SearchMembers(){
    global $mysqli,$data;
    if(!isMember($data)){ ps2Reply(false,'يجب تسجيل الدخول أولاً.'); }
    $settings=ps2Settings();
    if(empty($settings['enabled'])){ ps2Reply(false,'خدمة الشراء متوقفة حالياً.'); }
    $productId=ps2PostInt('product_id',1,2147483647);
    $paymentType=(string)($_POST['payment_type']??'wallet');
    $query=ps2PostText('query',60,'');
    if($productId===false||!in_array($paymentType,array('external','wallet'),true)||$query===false){ ps2Reply(false,'عبارة البحث أو بيانات الباقة غير صالحة.'); }
    if($paymentType==='wallet' && (!useWallet() || empty($settings['internal_levels_enabled']))){ ps2Reply(false,'شراء المستويات بالنقود الداخلية متوقف حالياً.'); }
    $product=$mysqli->prepare("SELECT product_id,category,min_rank,allow_gift FROM boom_ps2_store_products WHERE product_id=? AND category IN ('levels','likes') AND payment_type=? AND enabled=1 LIMIT 1");
    if(!$product){ ps2Reply(false,'تعذر التحقق من باقة المستويات.'); }
    $product->bind_param('is',$productId,$paymentType);$product->execute();$pr=$product->get_result();$plan=$pr?$pr->fetch_assoc():null;$product->close();
    if(!$plan || (int)$data['user_rank']<(int)$plan['min_rank'] || (int)$plan['allow_gift']!==1){ ps2Reply(false,'إهداء هذه الباقة غير متاح لحسابك.'); }
    if($plan['category']==='levels' && !ps2LevelSystemEnabled()){ ps2Reply(false,'نظام المستويات متوقف.'); }
    if($plan['category']==='likes' && (!function_exists('useLike') || !useLike())){ ps2Reply(false,'خدمة الإعجابات متوقفة.'); }
    $query=trim($query);
    $queryLength=function_exists('mb_strlen')?mb_strlen($query,'UTF-8'):(($count=preg_match_all('/./us',$query,$chars))===false?strlen($query):$count);
    if($queryLength<2){ ps2Reply(true,'اكتب حرفين على الأقل للبحث.',array('members'=>array())); }
    $like=$query.'%';$buyer=(int)$data['user_id'];
    $stmt=$mysqli->prepare("SELECT user_id,user_name,user_tumb FROM boom_users WHERE user_name LIKE ? AND user_id<>? AND user_rank>0 AND user_bot=0 AND user_banned=0 AND user_delete=0 ORDER BY user_name ASC LIMIT 8");
    if(!$stmt){ ps2Reply(false,'تعذر البحث عن الأعضاء.'); }
    $stmt->bind_param('si',$like,$buyer);$stmt->execute();$res=$stmt->get_result();$members=array();
    if($res){ while($row=$res->fetch_assoc()){ $members[]=array('user_id'=>(int)$row['user_id'],'user_name'=>(string)$row['user_name'],'avatar'=>myAvatar($row['user_tumb'])); } }
    $stmt->close();
    ps2Reply(true,'تم البحث.',array('members'=>$members));
}

function ps2WalletPurchase(){
    global $mysqli,$data;
    if(!isMember($data)||!useWallet()){ ps2Reply(false,'الشراء يتطلب تفعيل محفظة الشات.'); }
    $settings=ps2Settings();
    if(empty($settings['enabled'])||empty($settings['internal_levels_enabled'])){ ps2Reply(false,'الشراء بالمحفظة متوقف حالياً.'); }
    $productId=ps2PostInt('product_id',1,2147483647);
    $gift=ps2PostInt('gift',0,1,0);
    $targetIdPost=ps2PostInt('target_id',0,2147483647,0);
    $walletCurrency=(string)($_POST['wallet_currency']??'gold');
    $requestKey=strtolower(trim((string)($_POST['request_key']??'')));
    if($productId===false||$gift===false||$targetIdPost===false||!in_array($walletCurrency,array('gold','ruby'),true)||!ps2RequestValid($requestKey)){ ps2Reply(false,'بيانات الشراء غير صحيحة.'); }
    $check=$mysqli->prepare('SELECT order_id FROM boom_ps2_store_orders WHERE request_key=? LIMIT 1');
    if(!$check){ ps2Reply(false,'تعذر التحقق من تكرار العملية.'); }
    $check->bind_param('s',$requestKey);$check->execute();$res=$check->get_result();$duplicate=$res&&$res->num_rows>0;$check->close();
    if($duplicate){ ps2Reply(false,'سبق تنفيذ العملية؛ لم يتم خصم رصيد جديد.'); }
    $stmt=$mysqli->prepare("SELECT * FROM boom_ps2_store_products WHERE product_id=? AND category IN ('levels','likes') AND payment_type='wallet' AND enabled=1 LIMIT 1");
    if(!$stmt){ ps2Reply(false,'تعذر قراءة باقة الشراء.'); }
    $stmt->bind_param('i',$productId);$stmt->execute();$res=$stmt->get_result();$product=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$product){ ps2Reply(false,'هذه الباقة غير متاحة حالياً.'); }
    $category=(string)$product['category'];
    if($category==='levels' && !ps2LevelSystemEnabled()){ ps2Reply(false,'نظام المستويات غير مفعل في الشات.'); }
    if($category==='likes' && (!function_exists('useLike') || !useLike())){ ps2Reply(false,'إعجابات الملف الشخصي غير مفعلة في الشات.'); }
    if((int)$data['user_rank']<(int)$product['min_rank']){ ps2Reply(false,'رتبتك لا تسمح بالشراء من هذه الباقة.'); }
    if($gift && (int)$product['allow_gift']!==1){ ps2Reply(false,'إهداء هذه الباقة غير مسموح.'); }
    if(!$gift && (int)$product['allow_self']!==1){ ps2Reply(false,'الشراء للنفس غير مسموح لهذه الباقة.'); }
    $price=$walletCurrency==='ruby'?(int)$product['wallet_ruby_price']:(int)$product['wallet_price'];
    if($price<1){ ps2Reply(false,'طريقة الدفع المختارة غير متاحة لهذه الباقة.'); }
    $quantity=(int)$product['quantity'];
    if($quantity<1||$quantity>2147483647){ ps2Reply(false,'كمية الباقة غير صالحة.'); }
    $buyerId=(int)$data['user_id'];$targetId=$buyerId;$targetNameFinal=(string)$data['user_name'];
    if($gift){
        if($targetIdPost<1){ ps2Reply(false,'ابحث عن العضو واختره من النتائج أولاً.'); }
        $lookup=$mysqli->prepare('SELECT user_id,user_name,user_rank,user_bot,user_banned,user_delete FROM boom_users WHERE user_id=? LIMIT 1');
        if(!$lookup){ ps2Reply(false,'تعذر البحث عن العضو.'); }
        $lookup->bind_param('i',$targetIdPost);$lookup->execute();$res=$lookup->get_result();$target=$res?$res->fetch_assoc():null;$lookup->close();
        if(!$target||(int)$target['user_rank']<1||(int)$target['user_bot']>0||(int)$target['user_banned']>0||(int)$target['user_delete']>0){ ps2Reply(false,'لم يتم العثور على عضو صالح بهذا الاسم.'); }
        $targetId=(int)$target['user_id'];$targetNameFinal=(string)$target['user_name'];
        if($targetId===$buyerId){ ps2Reply(false,'هذا حسابك؛ اختر الشراء لنفسك.'); }
    } elseif($targetIdPost>0 && $targetIdPost!==$buyerId){
        ps2Reply(false,'المستفيد غير مطابق لنوع الشراء المحدد.');
    }
    if(!$mysqli->begin_transaction()){ ps2Reply(false,'تعذر بدء عملية الشراء.'); }
    $dailyLimit=($category==='levels')?max(0,(int)$settings['daily_gift_level_limit']):0;
    $giftDay=(int)date('Ymd');$giftUsed=0;
    if($gift && $dailyLimit>0){
        $reserve=$mysqli->prepare('INSERT INTO boom_ps2_store_gift_daily (user_id,day_key,gifted_levels,updated_at) VALUES (?,?,0,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)');
        if(!$reserve){ $mysqli->rollback();ps2Reply(false,'تعذر تجهيز حد الإهداء اليومي.'); }
        $now=time();$reserve->bind_param('iii',$buyerId,$giftDay,$now);$reserved=$reserve->execute();$reserve->close();
        if(!$reserved){ $mysqli->rollback();ps2Reply(false,'تعذر التحقق من حد الإهداء اليومي.'); }
        $quotaLock=$mysqli->prepare('SELECT gifted_levels FROM boom_ps2_store_gift_daily WHERE user_id=? AND day_key=? FOR UPDATE');
        if(!$quotaLock){ $mysqli->rollback();ps2Reply(false,'تعذر قراءة حد الإهداء اليومي.'); }
        $quotaLock->bind_param('ii',$buyerId,$giftDay);$quotaLock->execute();$quotaRes=$quotaLock->get_result();$quotaRow=$quotaRes?$quotaRes->fetch_assoc():null;$quotaLock->close();
        $giftUsed=$quotaRow?(int)$quotaRow['gifted_levels']:0;
        if($quantity>$dailyLimit-$giftUsed){ $mysqli->rollback();ps2Reply(false,'تجاوزت حد الإهداء اليومي. المتبقي لك '.max(0,$dailyLimit-$giftUsed).' مستوى اليوم.'); }
    }
    $buyerLock=$mysqli->prepare('SELECT user_id,user_gold,user_ruby,user_sgold,user_sruby,user_level,user_name,user_rank,user_bot,user_banned,user_delete FROM boom_users WHERE user_id=? FOR UPDATE');
    if(!$buyerLock){ $mysqli->rollback();ps2Reply(false,'تعذر قفل محفظتك لإتمام العملية.'); }
    $buyerLock->bind_param('i',$buyerId);$buyerLock->execute();$res=$buyerLock->get_result();$buyerRow=$res?$res->fetch_assoc():null;$buyerLock->close();
    if(!$buyerRow){ $mysqli->rollback();ps2Reply(false,'تعذر العثور على حسابك.'); }
    $balanceColumn=$walletCurrency==='ruby'?'user_ruby':'user_gold';
    $spentColumn=$walletCurrency==='ruby'?'user_sruby':'user_sgold';
    if((int)$buyerRow[$balanceColumn]<$price){ $mysqli->rollback();ps2Reply(false,'رصيدك من '.($walletCurrency==='ruby'?'الياقوت':'النقود الذهبية').' غير كافٍ.'); }
    if($targetId===$buyerId){ $targetRow=$buyerRow; }
    else {
        $targetLock=$mysqli->prepare('SELECT user_id,user_level,user_name,user_rank,user_bot,user_banned,user_delete FROM boom_users WHERE user_id=? FOR UPDATE');
        if(!$targetLock){ $mysqli->rollback();ps2Reply(false,'تعذر قفل حساب العضو المستفيد.'); }
        $targetLock->bind_param('i',$targetId);$targetLock->execute();$res=$targetLock->get_result();$targetRow=$res?$res->fetch_assoc():null;$targetLock->close();
        if(!$targetRow||(int)$targetRow['user_bot']>0||(int)$targetRow['user_banned']>0||(int)$targetRow['user_delete']>0){ $mysqli->rollback();ps2Reply(false,'حساب العضو المستفيد غير متاح.'); }
    }
    if($category==='levels' && (int)$targetRow['user_level']>2147483647-$quantity){ $mysqli->rollback();ps2Reply(false,'هذه العملية ستتجاوز الحد الأقصى للمستويات.'); }
    $wallet=$mysqli->prepare("UPDATE boom_users SET $balanceColumn=$balanceColumn-?, $spentColumn=LEAST(2147483647,$spentColumn+?) WHERE user_id=? AND $balanceColumn>=?");
    if(!$wallet){ $mysqli->rollback();ps2Reply(false,'تعذر تجهيز خصم الرصيد.'); }
    $wallet->bind_param('iiii',$price,$price,$buyerId,$price);$walletOk=$wallet->execute()&&$wallet->affected_rows===1;$wallet->close();
    if(!$walletOk){ $mysqli->rollback();ps2Reply(false,'فشل خصم الرصيد؛ لم يتم تسليم الباقة.'); }
    $applyOk=false;
    if($category==='levels'){
        $level=$mysqli->prepare('UPDATE boom_users SET user_level=user_level+? WHERE user_id=? AND user_level<=?');
        if(!$level){ $mysqli->rollback();ps2Reply(false,'تعذر تجهيز إضافة المستويات.'); }
        $maxLevel=2147483647-$quantity;$level->bind_param('iii',$quantity,$targetId,$maxLevel);$applyOk=$level->execute()&&$level->affected_rows===1;$level->close();
        if($applyOk){
            $exp=$mysqli->prepare('INSERT IGNORE INTO boom_exp (uid) VALUES (?)');
            if(!$exp){ $mysqli->rollback();ps2Reply(false,'تعذر تجهيز بيانات خبرة العضو.'); }
            $exp->bind_param('i',$targetId);$applyOk=$exp->execute();$exp->close();
        }
    } else {
        $applyOk=ps2AddPurchasedLikes($targetId,$quantity);
    }
    if(!$applyOk){ $mysqli->rollback();ps2Reply(false,'تعذر تسليم الباقة؛ تم إلغاء الخصم تلقائياً.'); }
    if($gift && $dailyLimit>0){
        $quotaUpdate=$mysqli->prepare('UPDATE boom_ps2_store_gift_daily SET gifted_levels=gifted_levels+?,updated_at=? WHERE user_id=? AND day_key=? AND gifted_levels<=?');
        if(!$quotaUpdate){ $mysqli->rollback();ps2Reply(false,'تعذر حفظ عدد المستويات المُهداة.'); }
        $now=time();$quotaRemaining=$dailyLimit-$quantity;$quotaUpdate->bind_param('iiiii',$quantity,$now,$buyerId,$giftDay,$quotaRemaining);$quotaOk=$quotaUpdate->execute()&&$quotaUpdate->affected_rows===1;$quotaUpdate->close();
        if(!$quotaOk){ $mysqli->rollback();ps2Reply(false,'تعذر تحديث حد الإهداء؛ لم يتم خصم رصيدك.'); }
    }
    $now=time();$orderCode=ps2OrderCode();$title=(string)$product['title'];$kind='';$rank=0;$room=0;$priceDecimal=(float)$price;
    $currency=$walletCurrency==='ruby'?'ياقوت':'ذهب';$method=$walletCurrency==='ruby'?'internal_ruby':'internal_gold';
    $order=$mysqli->prepare("INSERT INTO boom_ps2_store_orders (order_code,request_key,buyer_id,recipient_id,product_id,product_title,category,membership_type,rank_value,room_id,quantity,price,currency_label,payment_method,status,created_at,updated_at,approved_by,approved_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'completed',?,?,?,?)");
    if(!$order){ $mysqli->rollback();ps2Reply(false,'تعذر تسجيل العملية؛ لم يتم اعتماد الخصم.'); }
    $adminId=0;$approvedAt=$now;
    $order->bind_param('ssiiisssiiidssiiii',$orderCode,$requestKey,$buyerId,$targetId,$productId,$title,$category,$kind,$rank,$room,$quantity,$priceDecimal,$currency,$method,$now,$now,$adminId,$approvedAt);
    $orderOk=$order->execute();$orderError=$order->errno;$order->close();
    if(!$orderOk){ $mysqli->rollback();ps2Reply(false,$orderError===1062?'سبق تنفيذ العملية؛ لم يتم خصم رصيد جديد.':'تعذر تسجيل العملية؛ لم يتم اعتماد الخصم.'); }
    if(!$mysqli->commit()){ $mysqli->rollback();ps2Reply(false,'تعذر اعتماد العملية.'); }
    redisUpdateUser($buyerId);redisUpdateUser($targetId);
    $serviceName=$category==='levels'?'مستوى':($quantity===1?'إعجاب':'إعجابات');
    $message=$gift?'تم إهداء '.number_format($quantity).' '.$serviceName.' إلى '.$targetNameFinal.' بنجاح.':'تم شراء '.number_format($quantity).' '.$serviceName.' لحسابك بنجاح.';
    $newGoldBalance=max(0,(int)$buyerRow['user_gold']-($walletCurrency==='gold'?$price:0));
    $newRubyBalance=max(0,(int)$buyerRow['user_ruby']-($walletCurrency==='ruby'?$price:0));
    $newBuyerLevel=$targetId===$buyerId&&$category==='levels'?(int)$targetRow['user_level']+$quantity:(int)$buyerRow['user_level'];
    $newRecipientLevel=$category==='levels'?(int)$targetRow['user_level']+$quantity:(int)$targetRow['user_level'];
    $newLikesTotal=null;
    if($category==='likes'){
        if(function_exists('getUserLikeTotal')) $newLikesTotal=getUserLikeTotal($targetId);
        else {
            $actual=0;$bonus=0;
            $actualQ=$mysqli->prepare('SELECT COUNT(id) AS n FROM boom_pro_like WHERE target=?');
            if($actualQ){$actualQ->bind_param('i',$targetId);$actualQ->execute();$actualR=$actualQ->get_result();if($actualR){$actualRow=$actualR->fetch_assoc();$actual=(int)($actualRow['n']??0);}$actualQ->close();}
            $bonusQ=$mysqli->prepare('SELECT bonus_likes FROM boom_purchase_store_likes WHERE user_id=? LIMIT 1');
            if($bonusQ){$bonusQ->bind_param('i',$targetId);$bonusQ->execute();$bonusR=$bonusQ->get_result();if($bonusR){$bonusRow=$bonusR->fetch_assoc();$bonus=(int)($bonusRow['bonus_likes']??0);}$bonusQ->close();}
            $newLikesTotal=$actual+$bonus;
        }
    }
    $newGiftRemaining=$dailyLimit>0?max(0,$dailyLimit-($giftUsed+$quantity)):0;
    ps2Reply(true,$message,array('order_code'=>$orderCode,'quantity'=>$quantity,'recipient_id'=>$targetId,'new_gold_balance'=>$newGoldBalance,'new_ruby_balance'=>$newRubyBalance,'new_buyer_level'=>$newBuyerLevel,'new_recipient_level'=>$newRecipientLevel,'new_likes_total'=>$newLikesTotal,'new_gift_remaining'=>$newGiftRemaining,'gift_remaining'=>$newGiftRemaining,'gift_limit'=>$dailyLimit,'category'=>$category,'wallet_currency'=>$walletCurrency));
}

function ps2ProcessOrder(){
    global $mysqli,$data;
    ps2AdminOnly();
    $orderId=ps2PostInt('order_id',1,2147483647);
    $decision=(string)($_POST['decision']??'');
    $note=ps2PostText('admin_note',500,'');
    if($orderId===false||!in_array($decision,array('approve','reject'),true)||$note===false){ ps2Reply(false,'بيانات مراجعة الطلب غير صحيحة.'); }
    if(!$mysqli->begin_transaction()){ ps2Reply(false,'تعذر بدء مراجعة الطلب.'); }
    $stmt=$mysqli->prepare('SELECT * FROM boom_ps2_store_orders WHERE order_id=? FOR UPDATE');
    if(!$stmt){ $mysqli->rollback();ps2Reply(false,'تعذر قراءة الطلب.'); }
    $stmt->bind_param('i',$orderId);$stmt->execute();$res=$stmt->get_result();$order=$res?$res->fetch_assoc():null;$stmt->close();
    if(!$order){ $mysqli->rollback();ps2Reply(false,'الطلب غير موجود.'); }
    if($order['status']!=='pending'){ $mysqli->rollback();ps2Reply(false,'هذا الطلب تمت معالجته مسبقاً.'); }
    $now=time();$adminId=(int)$data['user_id'];
    if($decision==='reject'){
        $up=$mysqli->prepare("UPDATE boom_ps2_store_orders SET status='rejected',admin_note=?,updated_at=?,approved_by=?,approved_at=? WHERE order_id=? AND status='pending'");
        if(!$up){ $mysqli->rollback();ps2Reply(false,'تعذر تجهيز رفض الطلب.'); }
        $up->bind_param('siiii',$note,$now,$adminId,$now,$orderId);$ok=$up->execute()&&$up->affected_rows===1;$up->close();
        if(!$ok){ $mysqli->rollback();ps2Reply(false,'تعذر تحديث حالة الطلب.'); }
        if(!$mysqli->commit()){ $mysqli->rollback();ps2Reply(false,'تعذر حفظ القرار.'); }
        ps2Reply(true,'تم رفض الطلب.');
    }

    $recipientId=(int)$order['recipient_id'];
    $userLock=$mysqli->prepare('SELECT user_id,user_level,user_rank,user_roomid,user_bot,user_banned,user_delete FROM boom_users WHERE user_id=? FOR UPDATE');
    if(!$userLock){ $mysqli->rollback();ps2Reply(false,'تعذر قفل حساب المستفيد.'); }
    $userLock->bind_param('i',$recipientId);$userLock->execute();$res=$userLock->get_result();$recipient=$res?$res->fetch_assoc():null;$userLock->close();
    if(!$recipient||(int)$recipient['user_bot']>0||(int)$recipient['user_banned']>0||(int)$recipient['user_delete']>0){ $mysqli->rollback();ps2Reply(false,'حساب العضو المستفيد غير موجود أو غير متاح للتسليم.'); }
    $qty=(int)$order['quantity'];$applyOk=false;
    if($order['category']==='membership'){
        $rank=(int)$order['rank_value'];
        if($order['membership_type']==='room'){
            if(!ps2ValidRank($rank,'room')){ $mysqli->rollback();ps2Reply(false,'قيمة رتبة الغرفة غير صالحة؛ لم يتم التسليم.'); }
            $roomId=(int)$order['room_id'];$roomExists=ps2RoomExists($roomId);
            if(!$roomExists){ $mysqli->rollback();ps2Reply(false,'الغرفة المرتبطة بالرتبة غير موجودة؛ لم يتم التسليم.'); }
            $roomRank=(int)$rank;
            $lookup=$mysqli->prepare('SELECT room_rank FROM boom_room_staff WHERE room_id=? AND room_staff=? LIMIT 1 FOR UPDATE');
            if(!$lookup){ $mysqli->rollback();ps2Reply(false,'تعذر التحقق من رتبة الغرفة.'); }
            $lookup->bind_param('ii',$roomId,$recipientId);$lookup->execute();$res=$lookup->get_result();$existing=$res?$res->fetch_assoc():null;$lookup->close();
            if($existing && (int)$existing['room_rank'] >= $roomRank){ $mysqli->rollback();ps2Reply(false,'العضو لديه رتبة مساوية أو أعلى في هذه الغرفة؛ لم يتم التسليم.'); }
            if($existing){
                $newRank=$roomRank;
                $save=$mysqli->prepare('UPDATE boom_room_staff SET room_rank=? WHERE room_id=? AND room_staff=?');
                if($save){ $save->bind_param('iii',$newRank,$roomId,$recipientId);$applyOk=$save->execute();$save->close(); }
            } else {
                $save=$mysqli->prepare('INSERT INTO boom_room_staff (room_id,room_staff,room_rank) VALUES (?,?,?)');
                if($save){ $save->bind_param('iii',$roomId,$recipientId,$roomRank);$applyOk=$save->execute();$save->close(); }
            }
            if($applyOk && (int)$recipient['user_roomid']===$roomId){
                $role=$mysqli->prepare('UPDATE boom_users SET user_role=GREATEST(user_role,?) WHERE user_id=? AND user_roomid=?');
                if($role){ $role->bind_param('iii',$roomRank,$recipientId,$roomId);$applyOk=$role->execute();$role->close(); }
                else { $applyOk=false; }
            }
        } else {
            if(!ps2ValidRank($rank,'global')){ $mysqli->rollback();ps2Reply(false,'قيمة رتبة العضوية غير صالحة؛ لم يتم التسليم.'); }
            if($rank===50){
                if((int)$recipient['user_rank']>50){ $mysqli->rollback();ps2Reply(false,'لا يمكن منح رتبة VIP دون استبدال رتبة إدارية أعلى؛ لم يتم التسليم.'); }
                // CodyChat checks vip_end as well as user_rank when enabling VIP features.
                $save=$mysqli->prepare('UPDATE boom_users SET vip_end=2147483647, user_rank=50 WHERE user_id=?');
                if($save){ $save->bind_param('i',$recipientId);$applyOk=$save->execute();$save->close(); }
            } else {
                if((int)$recipient['user_rank'] >= $rank){ $mysqli->rollback();ps2Reply(false,'العضو لديه رتبة مساوية أو أعلى من الرتبة المطلوبة؛ لم يتم التسليم.'); }
                $save=$mysqli->prepare('UPDATE boom_users SET user_rank=? WHERE user_id=?');
                if($save){ $save->bind_param('ii',$rank,$recipientId);$applyOk=$save->execute();$save->close(); }
            }
        }
    } elseif($order['category']==='gold'){
        if(!useWallet()){ $mysqli->rollback();ps2Reply(false,'نظام النقود الداخلية متوقف؛ لم يتم تسليم الطلب.'); }
        if($qty<1||$qty>2147483647){ $mysqli->rollback();ps2Reply(false,'كمية النقود خارج النطاق المدعوم.'); }
        $save=$mysqli->prepare('UPDATE boom_users SET user_gold=user_gold+? WHERE user_id=? AND user_gold<=2147483647-?');
        if($save){ $save->bind_param('iii',$qty,$recipientId,$qty);$applyOk=$save->execute()&&$save->affected_rows===1;$save->close(); }
    } elseif($order['category']==='flames'){
        if(!useWallet()){ $mysqli->rollback();ps2Reply(false,'محفظة الروبي غير مفعلة؛ لم يتم تسليم الطلب.'); }
        if($qty<1||$qty>2147483647){ $mysqli->rollback();ps2Reply(false,'كمية الشعلات خارج النطاق المدعوم.'); }
        // Flames are the chat's existing ruby currency, not a parallel add-on balance.
        $save=$mysqli->prepare('UPDATE boom_users SET user_ruby=user_ruby+? WHERE user_id=? AND user_ruby<=2147483647-?');
        if($save){ $save->bind_param('iii',$qty,$recipientId,$qty);$applyOk=$save->execute()&&$save->affected_rows===1;$save->close(); }
    } elseif($order['category']==='levels'){
        if(!ps2LevelSystemEnabled()){ $mysqli->rollback();ps2Reply(false,'نظام المستويات متوقف؛ لم يتم تسليم الطلب.'); }
        if($qty<1||$qty>2147483647||(int)$recipient['user_level']>2147483647-$qty){ $mysqli->rollback();ps2Reply(false,'كمية المستويات تتجاوز الحد المدعوم.'); }
        $save=$mysqli->prepare('UPDATE boom_users SET user_level=user_level+? WHERE user_id=? AND user_level<=?');
        if($save){ $max=2147483647-$qty;$save->bind_param('iii',$qty,$recipientId,$max);$applyOk=$save->execute()&&$save->affected_rows===1;$save->close(); }
        if($applyOk){
            $exp=$mysqli->prepare('INSERT IGNORE INTO boom_exp (uid) VALUES (?)');
            if($exp){ $exp->bind_param('i',$recipientId);$applyOk=$exp->execute();$exp->close(); } else { $applyOk=false; }
        }
    } elseif($order['category']==='likes'){
        if(!function_exists('useLike') || !useLike()){ $mysqli->rollback();ps2Reply(false,'إعجابات الملف الشخصي متوقفة؛ لم يتم التسليم.'); }
        if($qty<1||$qty>2147483647){ $mysqli->rollback();ps2Reply(false,'كمية الإعجابات خارج النطاق المدعوم.'); }
        $applyOk=ps2AddPurchasedLikes($recipientId,$qty);
    }
    if(!$applyOk){ $mysqli->rollback();ps2Reply(false,'لم يتم تسليم المنتج؛ بقي الطلب دون اعتماد. تحقق من بيانات العضو والرتبة.'); }
    $up=$mysqli->prepare("UPDATE boom_ps2_store_orders SET status='paid',admin_note=?,updated_at=?,approved_by=?,approved_at=? WHERE order_id=? AND status='pending'");
    if(!$up){ $mysqli->rollback();ps2Reply(false,'تعذر تحديث حالة الطلب؛ لم يتم اعتماد التسليم.'); }
    $up->bind_param('siiii',$note,$now,$adminId,$now,$orderId);$ok=$up->execute()&&$up->affected_rows===1;$up->close();
    if(!$ok){ $mysqli->rollback();ps2Reply(false,'تعذر حفظ حالة الطلب؛ لم يتم اعتماد التسليم.'); }
    if(!$mysqli->commit()){ $mysqli->rollback();ps2Reply(false,'تعذر اعتماد تسليم الطلب.'); }
    redisUpdateUser($recipientId);
    ps2Reply(true,'تم تأكيد الدفع وتسليم المنتج للعضو.');
}

if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){ ps2Reply(false,'طريقة الطلب غير مسموحة.'); }
if(!ps2EnsureSchema()){ ps2Reply(false,'تعذر تجهيز جداول المتجر.'); }
$action=(string)($_POST['action']??'');
switch($action){
    case 'save_settings': ps2SaveSettings(); break;
    case 'save_product': ps2SaveProduct(); break;
    case 'delete_product': ps2DeleteProduct(); break;
    case 'upload_icon': ps2UploadIcon(); break;
    case 'create_order': ps2CreateExternalOrder(); break;
    case 'wallet_purchase': ps2WalletPurchase(); break;
    case 'search_members': ps2SearchMembers(); break;
    case 'process_order': ps2ProcessOrder(); break;
}
ps2Reply(false,'الطلب غير معروف.');
?>
