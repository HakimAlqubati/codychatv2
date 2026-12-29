<?php
if (!defined('BOOM')) { die(); }
$sql = array();
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_settings (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 settings_json LONGTEXT NOT NULL,
 updated_at INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_categories (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 slug VARCHAR(60) NOT NULL,
 name VARCHAR(120) NOT NULL DEFAULT '',
 description VARCHAR(500) NOT NULL DEFAULT '',
 icon_path VARCHAR(255) NOT NULL DEFAULT '',
 color VARCHAR(20) NOT NULL DEFAULT '#7C3AED',
 glow_rgb VARCHAR(30) NOT NULL DEFAULT '124, 58, 237',
 enabled TINYINT NOT NULL DEFAULT 1,
 visible TINYINT NOT NULL DEFAULT 1,
 sort_order INT NOT NULL DEFAULT 0,
 config_json LONGTEXT NOT NULL,
 deleted TINYINT NOT NULL DEFAULT 0,
 created_at INT NOT NULL DEFAULT 0,
 updated_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_store_category_slug (slug), KEY ix_store_category_order (sort_order, enabled, visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_packages (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 package_key VARCHAR(80) NOT NULL,
 category_slug VARCHAR(60) NOT NULL,
 section_name VARCHAR(120) NOT NULL DEFAULT '',
 name VARCHAR(160) NOT NULL DEFAULT '',
 description VARCHAR(500) NOT NULL DEFAULT '',
 product_type VARCHAR(30) NOT NULL DEFAULT 'gold',
 amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
 cash_price DECIMAL(14,2) NOT NULL DEFAULT 0,
 currency CHAR(3) NOT NULL DEFAULT 'SAR',
 gold_enabled TINYINT NOT NULL DEFAULT 0,
 gold_cost BIGINT UNSIGNED NOT NULL DEFAULT 0,
 ruby_enabled TINYINT NOT NULL DEFAULT 0,
 ruby_cost BIGINT UNSIGNED NOT NULL DEFAULT 0,
 cash_enabled TINYINT NOT NULL DEFAULT 1,
 grant_type VARCHAR(30) NOT NULL DEFAULT 'none',
 grant_value INT NOT NULL DEFAULT 0,
 enabled TINYINT NOT NULL DEFAULT 1,
 visible TINYINT NOT NULL DEFAULT 1,
 popular TINYINT NOT NULL DEFAULT 0,
 badge_text VARCHAR(80) NOT NULL DEFAULT '',
 discount_text VARCHAR(80) NOT NULL DEFAULT '',
 icon_path VARCHAR(255) NOT NULL DEFAULT '',
 rgb VARCHAR(30) NOT NULL DEFAULT '124, 58, 237',
 sort_order INT NOT NULL DEFAULT 0,
 config_json LONGTEXT NOT NULL,
 created_at INT NOT NULL DEFAULT 0,
 updated_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_store_package_key (package_key), KEY ix_store_package_category (category_slug, sort_order, enabled, visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_methods (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 method_key VARCHAR(80) NOT NULL,
 name VARCHAR(120) NOT NULL DEFAULT '',
 description VARCHAR(500) NOT NULL DEFAULT '',
 icon_path VARCHAR(255) NOT NULL DEFAULT '',
 color VARCHAR(20) NOT NULL DEFAULT '#64748B',
 enabled TINYINT NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 0,
 config_json LONGTEXT NOT NULL,
 created_at INT NOT NULL DEFAULT 0,
 updated_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_store_method_key (method_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_orders (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_no VARCHAR(80) NOT NULL,
 request_key VARCHAR(100) NOT NULL,
 user_id INT NOT NULL DEFAULT 0,
 recipient_id INT NOT NULL DEFAULT 0,
 package_id INT NOT NULL DEFAULT 0,
 package_snapshot LONGTEXT NOT NULL,
 quantity BIGINT UNSIGNED NOT NULL DEFAULT 0,
 payment_method VARCHAR(30) NOT NULL DEFAULT '',
 payment_channel VARCHAR(80) NOT NULL DEFAULT '',
 currency VARCHAR(12) NOT NULL DEFAULT '',
 price_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
 is_gift TINYINT NOT NULL DEFAULT 0,
 payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
 execution_status VARCHAR(30) NOT NULL DEFAULT 'pending',
 status VARCHAR(40) NOT NULL DEFAULT 'new',
 payment_reference VARCHAR(255) NOT NULL DEFAULT '',
 payment_proof VARCHAR(500) NOT NULL DEFAULT '',
 execution_error VARCHAR(1000) NOT NULL DEFAULT '',
 balance_after BIGINT NOT NULL DEFAULT 0,
 created_at INT NOT NULL DEFAULT 0,
 paid_at INT NOT NULL DEFAULT 0,
 executed_at INT NOT NULL DEFAULT 0,
 reviewed_by INT NOT NULL DEFAULT 0,
 reviewed_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_store_order_no (order_no), UNIQUE KEY uq_store_request_key (request_key),
 KEY ix_store_orders_user (user_id, created_at), KEY ix_store_orders_status (payment_status, execution_status, status),
 KEY ix_store_orders_package (package_id), KEY ix_store_orders_recipient (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_outbox (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 recipient_id INT NOT NULL DEFAULT 0,
 actor_id INT NOT NULL DEFAULT 0,
 message_text VARCHAR(1900) NOT NULL DEFAULT '',
 notice_kind VARCHAR(30) NOT NULL DEFAULT 'purchase',
 delivered TINYINT NOT NULL DEFAULT 0,
 created_at INT NOT NULL DEFAULT 0,
 delivered_at INT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_store_outbox (order_id, recipient_id, notice_kind), KEY ix_store_outbox_deliver (delivered, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$sql[] = "CREATE TABLE IF NOT EXISTS boom_store_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 admin_id INT NOT NULL DEFAULT 0,
 action_name VARCHAR(80) NOT NULL DEFAULT '',
 entity_name VARCHAR(80) NOT NULL DEFAULT '',
 entity_id BIGINT NOT NULL DEFAULT 0,
 before_json LONGTEXT NOT NULL,
 after_json LONGTEXT NOT NULL,
 created_at INT NOT NULL DEFAULT 0,
 KEY ix_store_logs_date (created_at), KEY ix_store_logs_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
require_once(__DIR__ . '/addons_function.php');
$defaults = json_encode(storeDefaultSettings(), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
$defaultsSql = "INSERT IGNORE INTO boom_store_settings (id,settings_json,updated_at) VALUES (1,'" . addslashes($defaults) . "'," . time() . ")";
$sql[] = $defaultsSql;
$categories = array(
 array('memberships','العضويات','رتب الإدارة والغرف والتميز','#F59E0B','245, 158, 11',1),
 array('coins','النقود','باقات النقود المرتبطة برصيد الذهب الأصلي','#F59E0B','245, 158, 11',2),
 array('gems','الجواهر','باقات الجواهر المرتبطة برصيد الياقوت الأصلي','#DC2626','220, 38, 38',3),
 array('levels','المستويات','شراء المستويات نقديا أو بنقود الشات','#6366F1','99, 102, 241',4),
 array('likes','الإعجابات','شراء إعجابات الملف الشخصي نقديا أو بنقود الشات','#EC4899','236, 72, 153',5)
);
foreach($categories as $c){
 $cfg='{}'; $sql[]="INSERT IGNORE INTO boom_store_categories (slug,name,description,color,glow_rgb,enabled,visible,sort_order,config_json,created_at,updated_at) VALUES ('".$c[0]."','".$c[1]."','".$c[2]."','".$c[3]."','".$c[4]."',1,1,".$c[5].",'".$cfg."',".time().",".time().")";
}
$packages = array();
$members = array(
 array('R1','إدارة عليا','أعلى صلاحيات الإدارة في الشات',900,'إدارة عليا.svg','245, 158, 11','رتب الإدارة'),
 array('R2','مشرف عام','الإشراف على جميع الغرف',650,'مشرف.svg','100, 116, 139','رتب الإدارة'),
 array('R3','مالك غرفة','ملكية غرفة بكامل صلاحياتها',500,'مالك غرفة.svg','220, 38, 38','رتب الغرف'),
 array('R4','مدير غرفة','إدارة غرفة وطاقمها',180,'مدير غرفة.svg','217, 119, 6','رتب الغرف'),
 array('R5','مشرف غرفة','الإشراف داخل غرفة',100,'مشرف غرفة.svg','6, 182, 212','رتب الغرف'),
 array('R6','ملوك الشات','هيبة الذهب والأسود الفاخر',80,'ملوك الشات.svg','212, 175, 55','رتب التميّز'),
 array('R7','عظماء الشات','طابع أسود ملكي مميز',65,'عظماء الشات.svg','24, 24, 27','رتب التميّز'),
 array('R8','أساطير الشات','تدرج الأحمر الداكن والفاتح',50,'اساطير الشات.svg','153, 27, 27','رتب التميّز'),
 array('R9','نخبة الشات','أناقة البنفسجي الفاتح والغامق',35,'نخبة الشات.svg','124, 58, 237','رتب التميّز'),
 array('R10','نجوم الشات','لمعان نجمة الشات الزرقاء',20,'نجوم الشات.svg','37, 99, 235','رتب التميّز')
);
foreach($members as $i=>$x) $packages[]=array($x[0],'memberships',$x[6],$x[1],$x[2],'rank',1,$x[3],'SAR',0,0,0,0,1,'none',0,1,1,0,'','',''.$x[4],$x[5],$i+1,'{}');
$coinAmounts=array(100000,150000,200000,300000,500000,1000000,1500000,2000000,2500000);
$coinPrices=array(40,60,80,120,198,390,575,760,940);
$coinDescs=array('الباقة الأساسية','الباقة الأساسية','الباقة الأساسية','الباقة الأساسية','وفر 1%','وفر 3%','وفر 4%','وفر 5%','وفر 6%');
foreach($coinAmounts as $i=>$a) $packages[]=array('G'.($i+1),'coins','',$a.' نقود',$coinDescs[$i],'gold',$a,$coinPrices[$i],'SAR',0,0,0,0,1,'none',0,1,1,$i===4?1:0,$i===4?'الأكثر طلباً':'',$coinDescs[$i]==='الباقة الأساسية'?'':$coinDescs[$i],'gold.svg','245, 158, 11',$i+1,'{}');
$gemAmounts=array(500,1000,1500,2000,2500,3000,3500,4000,4500,5000);
$gemPrices=array(15,25,35,45,55,65,75,85,95,100);
$gemDescs=array('الباقة الأساسية','وفر 17%','وفر 22%','وفر 25%','وفر 27%','وفر 28%','وفر 29%','وفر 29%','وفر 30%','وفر 33%');
foreach($gemAmounts as $i=>$a) $packages[]=array('GM'.($i+1),'gems','',$a.' جوهرة',$gemDescs[$i],'ruby',$a,$gemPrices[$i],'SAR',0,0,0,0,1,'none',0,1,1,$i===3?1:0,$i===3?'الأكثر طلباً':'',$gemDescs[$i]==='الباقة الأساسية'?'':$gemDescs[$i],'ruby.svg','220, 38, 38',$i+1,'{}');
$levelAmounts=array(50,100,150,250,300,350,400,450,500,1000); $levelPrices=array(40,75,105,165,195,220,245,270,295,550); $levelSave=array('الباقة الأساسية','وفر 6%','وفر 13%','وفر 18%','وفر 19%','وفر 21%','وفر 23%','وفر 25%','وفر 26%','وفر 31%');
foreach($levelAmounts as $i=>$a) $packages[]=array('L'.($i+1),'levels','شراء نقدي',$a.' مستوى',$levelSave[$i],'levels',$a,$levelPrices[$i],'SAR',0,0,0,0,1,'none',0,1,1,$i===3?1:0,$i===3?'الأكثر طلباً':'',$levelSave[$i]==='الباقة الأساسية'?'':$levelSave[$i],'level.svg','99, 102, 241',$i+1,'{}');
$levelGoldAmounts=array(1,5,10,50,100); $levelGoldCosts=array(30000,140000,270000,1250000,2400000); $levelGoldSave=array('','وفر 7%','وفر 10%','وفر 17%','وفر 20%');
foreach($levelGoldAmounts as $i=>$a) $packages[]=array('LC'.($i+1),'levels','شراء بنقود الشات',$a.($a===1?' مستوى':' مستويات'),$levelGoldSave[$i],'levels',$a,0,'SAR',1,$levelGoldCosts[$i],0,0,0,'none',0,1,1,0,'',$levelGoldSave[$i],'level.svg','99, 102, 241',20+$i,'{}');
$likeAmounts=array(500,1000,2500,5000,10000); $likePrices=array(20,35,75,135,240); $likeSave=array('الباقة الأساسية','وفر 13%','وفر 25%','وفر 33%','وفر 40%');
foreach($likeAmounts as $i=>$a) $packages[]=array('LK'.($i+1),'likes','شراء نقدي',number_format($a).' إعجاب',$likeSave[$i],'likes',$a,$likePrices[$i],'SAR',0,0,0,0,1,'none',0,1,1,$i===2?1:0,$i===2?'الأكثر طلباً':'',$likeSave[$i]==='الباقة الأساسية'?'':$likeSave[$i],'like.svg','236, 72, 153',$i+1,'{}');
$likeGoldAmounts=array(100,500,1000,2500,5000); $likeGoldCosts=array(15000,70000,130000,300000,550000); $likeGoldSave=array('','وفر 7%','وفر 13%','وفر 20%','وفر 27%');
foreach($likeGoldAmounts as $i=>$a) $packages[]=array('LKC'.($i+1),'likes','شراء بنقود الشات',number_format($a).' إعجاب',$likeGoldSave[$i],'likes',$a,0,'SAR',1,$likeGoldCosts[$i],0,0,0,'none',0,1,1,0,'',$likeGoldSave[$i],'like.svg','236, 72, 153',20+$i,'{}');
foreach($packages as $p){
 $cols=array('package_key','category_slug','section_name','name','description','product_type','amount','cash_price','currency','gold_enabled','gold_cost','ruby_enabled','ruby_cost','cash_enabled','grant_type','grant_value','enabled','visible','popular','badge_text','discount_text','icon_path','rgb','sort_order','config_json');
 $vals=array(); foreach($p as $v){ if(is_int($v)||is_float($v)) $vals[]=(string)$v; else $vals[]="'".addslashes((string)$v)."'"; }
 $sql[]="INSERT IGNORE INTO boom_store_packages (".implode(',',$cols).",created_at,updated_at) VALUES (".implode(',',$vals).",".time().",".time().")";
}
$methodDefaults=array(
 array('whatsapp','واتساب','تواصل معنا لإتمام التحويل','واتساب.png','#16A34A',1,'{"currencies":["SAR","USD"],"actions":["open_whatsapp","copy_number"],"whatsapp_number":"","whatsapp_text":"مرحباً، أريد تأكيد الطلب {order_no} للباقة {package} بمبلغ {amount} {currency}.","instructions":""}'),
 array('paypal','PayPal','الدفع عبر PayPal وإرسال مرجع العملية','باي بال.png','#2563EB',2,'{"currencies":["USD","SAR"],"actions":["open_url","copy_account"],"paypal_url":"","paypal_email":"","beneficiary":"","instructions":""}'),
 array('usdt','USDT TRC20','تحويل USDT عبر شبكة TRC20','USDT.png','#0F9D8A',3,'{"currencies":["USD"],"actions":["copy_wallet","show_qr"],"wallet_address":"","network":"TRC20","qr_path":"","instructions":""}')
);
foreach($methodDefaults as $m){ $sql[]="INSERT IGNORE INTO boom_store_methods (method_key,name,description,icon_path,color,enabled,sort_order,config_json,created_at,updated_at) VALUES ('".$m[0]."','".$m[1]."','".$m[2]."','".$m[3]."','".$m[4]."',".$m[5].",".$m[5].",'".addslashes($m[6])."',".time().",".time().")"; }
$ad = array('name'=>'store','access'=>1,'custom1'=>'','custom2'=>'','custom3'=>'','sql'=>implode(";\n",$sql));
?>
