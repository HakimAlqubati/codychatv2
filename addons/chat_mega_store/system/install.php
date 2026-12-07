<?php
if (!defined('BOOM')) { die(); }
require_once __DIR__ . '/addons_function.php';
if (!isset($mysqli) || !($mysqli instanceof mysqli)) { die('Mega Store database is unavailable.'); }

$megaStoreTables = array();
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_settings` (
 `id` TINYINT UNSIGNED NOT NULL,
 `enabled` TINYINT(1) NOT NULL DEFAULT 1,
 `store_name` VARCHAR(120) NOT NULL DEFAULT 'متجر الشات العملاق',
 `store_description` VARCHAR(500) NOT NULL DEFAULT 'اكتشف خدمات ومميزات الشات',
 `logo_path` VARCHAR(255) NOT NULL DEFAULT '',
 `banner_path` VARCHAR(255) NOT NULL DEFAULT '',
 `gold_icon_path` VARCHAR(255) NOT NULL DEFAULT '',
 `ruby_icon_path` VARCHAR(255) NOT NULL DEFAULT '',
 `primary_color` CHAR(7) NOT NULL DEFAULT '#5633A6',
 `secondary_color` CHAR(7) NOT NULL DEFAULT '#E5AD2F',
 `surface_color` CHAR(7) NOT NULL DEFAULT '#F4F2F8',
 `text_color` CHAR(7) NOT NULL DEFAULT '#2D2935',
 `section_memberships` TINYINT(1) NOT NULL DEFAULT 1,
 `section_addons` TINYINT(1) NOT NULL DEFAULT 1,
 `section_features` TINYINT(1) NOT NULL DEFAULT 1,
 `section_purchases` TINYINT(1) NOT NULL DEFAULT 1,
 `menu_ranks` LONGTEXT NULL,
 `max_upload_mb` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 `max_video_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
 `member_upload_image` TINYINT(1) NOT NULL DEFAULT 1,
 `member_upload_audio` TINYINT(1) NOT NULL DEFAULT 1,
 `member_upload_video` TINYINT(1) NOT NULL DEFAULT 1,
 `member_upload_font` TINYINT(1) NOT NULL DEFAULT 0,
 `member_upload_archive` TINYINT(1) NOT NULL DEFAULT 0,
 `last_expiry_check` INT UNSIGNED NOT NULL DEFAULT 0,
 `font_family` VARCHAR(30) NOT NULL DEFAULT 'inherit', `font_scale` SMALLINT UNSIGNED NOT NULL DEFAULT 100, `title_scale` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
 `allow_gold` TINYINT(1) NOT NULL DEFAULT 1,
 `allow_ruby` TINYINT(1) NOT NULL DEFAULT 1,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_categories` (
 `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
 `section_key` VARCHAR(30) NOT NULL DEFAULT 'features',
 `category_key` VARCHAR(80) NOT NULL,
 `category_name` VARCHAR(120) NOT NULL,
 `description` VARCHAR(400) NOT NULL DEFAULT '',
 `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-box',
 `sort_order` INT NOT NULL DEFAULT 0,
 `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`category_id`), UNIQUE KEY `category_key` (`category_key`), KEY `section_order` (`section_key`,`is_enabled`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_products` (
 `product_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `category_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `product_key` VARCHAR(100) NOT NULL,
 `product_name` VARCHAR(160) NOT NULL,
 `description` VARCHAR(600) NOT NULL DEFAULT '',
 `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-star',
 `image_path` VARCHAR(255) NOT NULL DEFAULT '',
 `service_type` VARCHAR(60) NOT NULL DEFAULT 'manual',
 `service_config` LONGTEXT NOT NULL,
 `currency_mode` TINYINT UNSIGNED NOT NULL DEFAULT 1,
 `price_gold` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `price_ruby` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `stock_limit` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `stock_remaining` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `max_per_user` INT UNSIGNED NOT NULL DEFAULT 0,
 `duration_seconds` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `delivery_mode` VARCHAR(20) NOT NULL DEFAULT 'automatic',
 `allow_upload` TINYINT(1) NOT NULL DEFAULT 0,
 `allow_library` TINYINT(1) NOT NULL DEFAULT 1,
 `allow_renew` TINYINT(1) NOT NULL DEFAULT 0,
 `is_enabled` TINYINT(1) NOT NULL DEFAULT 0,
 `sort_order` INT NOT NULL DEFAULT 0,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`product_id`), UNIQUE KEY `product_key` (`product_key`), KEY `category_enabled` (`category_id`,`is_enabled`,`sort_order`), KEY `service_type` (`service_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_orders` (
 `order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `order_code` VARCHAR(40) NOT NULL,
 `user_id` INT UNSIGNED NOT NULL,
 `product_id` BIGINT UNSIGNED NOT NULL,
 `product_name` VARCHAR(160) NOT NULL,
 `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
 `currency_type` TINYINT UNSIGNED NOT NULL DEFAULT 1,
 `unit_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `total_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `status` VARCHAR(20) NOT NULL DEFAULT 'completed',
 `snapshot_json` LONGTEXT NOT NULL,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `cancelled_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`order_id`), UNIQUE KEY `order_code` (`order_code`), KEY `user_orders` (`user_id`,`created_at`), KEY `product_orders` (`product_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_entitlements` (
 `entitlement_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `order_id` BIGINT UNSIGNED NOT NULL,
 `user_id` INT UNSIGNED NOT NULL,
 `product_id` BIGINT UNSIGNED NOT NULL,
 `service_type` VARCHAR(60) NOT NULL DEFAULT 'manual',
 `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
 `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
 `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `expires_at` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `service_data` LONGTEXT NOT NULL,
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `cancelled_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`entitlement_id`), KEY `user_service_state` (`user_id`,`service_type`,`status`), KEY `user_product` (`user_id`,`product_id`), KEY `expiry_state` (`status`,`expires_at`), KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_assets` (
 `asset_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `owner_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `product_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `entitlement_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `asset_scope` VARCHAR(20) NOT NULL DEFAULT 'library',
 `asset_type` VARCHAR(20) NOT NULL DEFAULT 'image',
 `file_path` VARCHAR(255) NOT NULL,
 `original_name` VARCHAR(255) NOT NULL DEFAULT '',
 `mime_type` VARCHAR(120) NOT NULL DEFAULT '',
 `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `asset_status` VARCHAR(20) NOT NULL DEFAULT 'active',
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`asset_id`), KEY `scope_type` (`asset_scope`,`asset_type`,`asset_status`), KEY `owner_asset` (`owner_id`,`created_at`), KEY `product_asset` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_logs` (
 `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `actor_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `target_user_id` INT UNSIGNED NOT NULL DEFAULT 0,
 `object_type` VARCHAR(30) NOT NULL DEFAULT '',
 `object_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
 `action` VARCHAR(60) NOT NULL DEFAULT '',
 `details` VARCHAR(700) NOT NULL DEFAULT '',
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`log_id`), KEY `created_at` (`created_at`), KEY `target_user` (`target_user_id`), KEY `object_idx` (`object_type`,`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$megaStoreTables[] = "CREATE TABLE IF NOT EXISTS `boom_mega_store_private_access` (
 `request_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 `owner_id` INT UNSIGNED NOT NULL,
 `requester_id` INT UNSIGNED NOT NULL,
 `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
 `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
 `decided_at` INT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (`request_id`),
 UNIQUE KEY `owner_requester` (`owner_id`,`requester_id`),
 KEY `owner_status` (`owner_id`,`status`,`created_at`),
 KEY `requester_status` (`requester_id`,`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

foreach ($megaStoreTables as $megaStoreSql) {
    if (!$mysqli->query($megaStoreSql)) { die('Mega Store database setup failed.'); }
}
$now = time();
$storeName = 'متجر الشات العملاق';
$storeDescription = 'اكتشف خدمات ومميزات الشات';
$stmt = $mysqli->prepare("INSERT IGNORE INTO `boom_mega_store_settings` (`id`,`store_name`,`store_description`,`created_at`,`updated_at`) VALUES (1,?,?,?,?)");
if (!$stmt) { die('Mega Store settings setup failed.'); }
$stmt->bind_param('ssii', $storeName, $storeDescription, $now, $now);
$stmt->execute();
$stmt->close();
megaStoreEnsureCashSchema();

$categories = array(
 array('memberships','memberships','شراء العضويات','العضويات والرتب ومدد الاشتراك','fa-crown',10),
 array('addons','appearance_chat','مظهرك في الدردشة','الإطارات والمرافق ومظهر قائمة المتصلين','fa-wand-magic-sparkles',10),
 array('addons','your_chat','دردشتك أنت','خلفيات الدردشة والتأثيرات العامة والخاصة','fa-comments',20),
 array('addons','privacy','الخصوصية','خيارات الخصوصية والتحكم بالملف والمراسلة','fa-shield-halved',30),
 array('addons','other_addons','مميزات أخرى','خدمات إضافية قابلة للتوسع','fa-puzzle-piece',40),
 array('features','name_features','اسمك','الألوان والتدرجات والخطوط والتأثيرات','fa-palette',10),
 array('features','message_features','رسائلك','الرسالة المميزة وتصميم النصوص','fa-message',20),
 array('features','profile_features','الملف الشخصي','الموسيقى والخلفيات والفيديو والمظهر','fa-user-astronaut',30),
 array('features','online_status','حالتك في قائمة المتصلين','النص واللون والخلفية والإطار','fa-face-smile',40),
 array('features','other_features','أخرى','مميزات إضافية يضيفها المالك','fa-sparkles',50)
);
$catStmt = $mysqli->prepare("INSERT IGNORE INTO `boom_mega_store_categories` (`section_key`,`category_key`,`category_name`,`description`,`icon`,`sort_order`,`created_at`,`updated_at`) VALUES (?,?,?,?,?,?,?,?)");
if (!$catStmt) { die('Mega Store categories setup failed.'); }
foreach ($categories as $c) {
    $catStmt->bind_param('ssssiiii', $c[0],$c[1],$c[2],$c[3],$c[4],$c[5],$now,$now);
    $catStmt->execute();
}
$catStmt->close();

$products = array(
 // key, category_key, name, description, icon, service type, currency mode, gold, ruby, duration seconds, delivery, upload, library, config json
 array('rank-membership','memberships','عضوية مميزة','ترقية إلى رتبة يحددها المالك مع مدة اختيارية.','fa-crown','rank',3,1000,100,2592000,'automatic',0,0,'{"rank":50}'),
 array('avatar-frame','appearance_chat','إطار الصورة','إطار ثابت أو متحرك لصورة العضو.','fa-image','avatar_frame',3,1000,100,2592000,'library',1,1,'{"asset_type":"image","position":"avatar"}'),
 array('companion','appearance_chat','المرافق','مرافق يظهر بجانب اسمك وفق تصميم الخدمة.','fa-paw','companion',3,1000,100,2592000,'library',1,1,'{"asset_type":"image"}'),
 array('online-list-background','appearance_chat','خلفية في قائمة المتصلين','خلفية ثابتة أو متحركة تميز اسمك في القائمة.','fa-list','online_status_background',3,1000,100,2592000,'library',1,1,'{"asset_type":"image"}'),
 array('public-chat-background','your_chat','خلفية الدردشة العامة','خلفية خاصة بك للدردشة العامة.','fa-image','chat_background_public',3,1000,100,2592000,'library',1,1,'{"asset_type":"image"}'),
 array('chat-effects','your_chat','تأثيرات الدردشة','تأثيرات مثل الثلج والمطر والقلوب والنجوم والفقاعات.','fa-snowflake','chat_effect',3,1000,100,2592000,'customize',0,0,'{"effects":["snow","rain","hearts","stars","bubbles","confetti"]}'),
 array('private-message-request','privacy','المراسلة بطلب فقط','تقييد استقبال المراسلات إلى الطلبات المقبولة.','fa-envelope','private_message_request',3,1000,100,2592000,'automatic',0,0,'{"enabled":true}'),
 array('private-chat-background','privacy','خلفية المحادثات الخاصة','خلفية خاصة بمساحة المحادثات الخاصة.','fa-images','chat_background_private',3,1000,100,2592000,'library',1,1,'{"asset_type":"image"}'),
 array('profile-lock','privacy','قفل الملف الشخصي','إخفاء معلومات الملف وفق إعدادات الخصوصية.','fa-lock','profile_lock',3,1000,100,2592000,'automatic',0,0,'{"enabled":true}'),
 array('featured-message','other_addons','الرسالة المميزة','رسالة بتصميم خاص ومعاينة قبل الإرسال.','fa-message','featured_message',3,1000,100,0,'customize',0,1,'{"max_length":300}'),
 array('buy-level','other_addons','شراء المستوى','شراء عدد من المستويات.','fa-chart-line','level',3,1000,100,0,'automatic',0,0,'{"levels":1}'),
 array('change-name','name_features','تغيير اسم المستخدم','تغيير اسم المستخدم مع فحص التوفر.','fa-pen','name_change',3,1000,100,0,'customize',0,0,'{"max_length":60}'),
 array('name-color','name_features','لون الاسم','اختيار لون لاسم المستخدم.','fa-palette','name_color',3,1000,100,2592000,'customize',0,0,'{"palette":"solid"}'),
 array('name-gradient','name_features','اسم متدرج','اختيار تدرج لوني للاسم.','fa-font','name_gradient',3,1000,100,2592000,'customize',0,0,'{"palette":"gradient"}'),
 array('name-neon','name_features','اسم نيون','لون متوهج للاسم.','fa-lightbulb','name_neon',3,1000,100,2592000,'customize',0,0,'{"palette":"neon"}'),
 array('name-flash','name_features','اسم فلاشي متحرك','حركة لونية للاسم.','fa-bolt','name_flash',3,1000,100,2592000,'customize',0,0,'{"animation":"flash"}'),
 array('name-glow','name_features','اسم لامع','تأثير بريق حول الاسم.','fa-sparkles','name_glow',3,1000,100,2592000,'customize',0,0,'{"animation":"glow"}'),
 array('name-background','name_features','اسم بخلفية','خلفية ملونة أو متدرجة للاسم.','fa-square','name_background',3,1000,100,2592000,'customize',0,0,'{"palette":"background"}'),
 array('name-font','name_features','خط الاسم','اختيار خط من الخطوط المتاحة في الشات.','fa-font','name_font',3,1000,100,2592000,'customize',0,0,'{"font_count":16}'),
 array('message-gradient','message_features','نص متدرج','عرض الرسالة بتدرج لوني مميز.','fa-text-height','message_style',3,1000,100,0,'customize',0,0,'{"style":"gradient","max_length":300}'),
 array('profile-icon-color','profile_features','لون أيقونات الملف','تخصيص لون أيقونات الملف الشخصي.','fa-icons','profile_icon_color',3,1000,100,2592000,'customize',0,0,'{"palette":"solid"}'),
 array('profile-music','profile_features','أغنية الملف الشخصي','رفع ملف صوتي أو الاختيار من مكتبة المتجر.','fa-music','profile_music',3,1000,100,2592000,'upload',1,1,'{"asset_type":"audio","max_mb":20}'),
 array('profile-background','profile_features','خلفية الملف الشخصي','خلفية تغطي الملف من أعلاه إلى أسفله.','fa-image','profile_background',3,1000,100,2592000,'upload',1,1,'{"asset_type":"image","opacity":80}'),
 array('profile-video-background','profile_features','فيديو خلفية الملف','فيديو قصير يعمل خلف الملف الشخصي.','fa-video','profile_video_background',3,1000,100,2592000,'upload',1,1,'{"asset_type":"video","max_seconds":30,"muted":true}'),
 array('profile-video-audio','profile_features','صوت فيديو الخلفية','ملف صوتي منفصل لتشغيل صوت خلفية الملف بإرادة الزائر.','fa-volume-high','profile_video_audio',3,1000,100,2592000,'upload',1,1,'{"asset_type":"audio","max_mb":20}'),
 array('profile-shadow','profile_features','ظل الملف الشخصي','تأثير ظل على بطاقة الملف الشخصي.','fa-moon','profile_shadow',3,1000,100,2592000,'customize',0,0,'{"palette":"shadow"}'),
 array('online-status-text','online_status','الحالة','كتابة حالة قصيرة تظهر أسفل الاسم.','fa-face-smile','online_status_text',3,1000,100,2592000,'customize',0,0,'{"max_length":40}'),
 array('online-status-color','online_status','لون الحالة','اختيار لون نص الحالة.','fa-palette','online_status_color',3,1000,100,2592000,'customize',0,0,'{"palette":"solid"}'),
 array('online-status-frame','online_status','إطار الحالة','إطار حول حالة العضو في القائمة.','fa-square','online_status_frame',3,1000,100,2592000,'library',1,1,'{"asset_type":"image"}'),
 array('theme','other_features','المظهر','اختيار مظهر متوافق مع الثيمات المتاحة.','fa-display','theme',3,1000,100,2592000,'customize',0,1,'{"theme":"default"}')
);
$categoryLookup = $mysqli->prepare("SELECT `category_id` FROM `boom_mega_store_categories` WHERE `category_key`=? LIMIT 1");
$productStmt = $mysqli->prepare("INSERT IGNORE INTO `boom_mega_store_products` (`category_id`,`product_key`,`product_name`,`description`,`icon`,`service_type`,`service_config`,`currency_mode`,`price_gold`,`price_ruby`,`stock_limit`,`stock_remaining`,`max_per_user`,`duration_seconds`,`delivery_mode`,`allow_upload`,`allow_library`,`allow_renew`,`is_enabled`,`sort_order`,`created_at`,`updated_at`) VALUES (?,?,?,?,?,?,?,?,?,?,0,0,0,?,?,?, ?,1,?,?,?,?)");
if (!$productStmt || !$categoryLookup) { die('Mega Store products setup failed.'); }
foreach ($products as $index => $p) {
    $categoryKey=$p[1]; $key=$p[0]; $name=$p[2]; $desc=$p[3]; $icon=$p[4]; $service=$p[5]; $currency=$p[6]; $gold=$p[7]; $ruby=$p[8]; $duration=$p[9]; $delivery=$p[10]; $upload=$p[11]; $library=$p[12]; $config=$p[13]; $sort=($index+1)*10;
    $categoryLookup->bind_param('s',$categoryKey);$categoryLookup->execute();$catResult=$categoryLookup->get_result();$catRow=$catResult?$catResult->fetch_assoc():array();$categoryId=(int)($catRow['category_id']??0);
    if($categoryId<1)continue;
    $enabled = 1;
    $productStmt->bind_param('issssssiiiisiiiiii',$categoryId,$key,$name,$desc,$icon,$service,$config,$currency,$gold,$ruby,$duration,$delivery,$upload,$library,$enabled,$sort,$now,$now);
    if (!$productStmt->execute()) { $productStmt->close();$categoryLookup->close();die('Mega Store product seed failed.'); }
}
$productStmt->close();
$categoryLookup->close();

$ad = array(
 'name' => 'chat_mega_store',
 'access' => 0,
 'custom1' => '1.6.1',
 'custom2' => '', 'custom3' => '', 'custom4' => '', 'custom5' => '',
 'custom6' => '', 'custom7' => '', 'custom8' => '', 'custom9' => '', 'custom10' => ''
);
?>
