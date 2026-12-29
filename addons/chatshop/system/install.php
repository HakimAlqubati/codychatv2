<?php
if(!defined('BOOM')){ die(); }
$ad = array(
    'name' => 'chatshop',
    'access' => 0,
    'custom1' => '1',
    'sql' => "
CREATE TABLE IF NOT EXISTS boom_chatshop_settings (
  setting_key VARCHAR(100) NOT NULL,
  setting_value LONGTEXT NULL,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_products (
  product_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_key VARCHAR(100) NOT NULL,
  product_type VARCHAR(24) NOT NULL DEFAULT 'feature',
  category_key VARCHAR(40) NOT NULL DEFAULT 'features',
  product_name VARCHAR(160) NOT NULL,
  product_desc VARCHAR(500) NOT NULL DEFAULT '',
  product_icon VARCHAR(80) NOT NULL DEFAULT 'fa-bag-shopping',
  product_color VARCHAR(30) NOT NULL DEFAULT '#6d28d9',
  sort_order INT NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  visible TINYINT(1) NOT NULL DEFAULT 0,
  view_roles LONGTEXT NULL,
  price_roles LONGTEXT NULL,
  buy_roles LONGTEXT NULL,
  free_roles LONGTEXT NULL,
  duration_json LONGTEXT NULL,
  prices_json LONGTEXT NULL,
  settings_json LONGTEXT NULL,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (product_id),
  UNIQUE KEY uq_chatshop_product_key (product_key),
  KEY idx_chatshop_category (category_key, sort_order),
  KEY idx_chatshop_enabled (enabled, visible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_options (
  option_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  option_key VARCHAR(100) NOT NULL,
  option_label VARCHAR(160) NOT NULL,
  option_data LONGTEXT NULL,
  price_override LONGTEXT NULL,
  asset_path VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (option_id),
  UNIQUE KEY uq_chatshop_option (product_id, option_key),
  KEY idx_chatshop_option_order (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_purchases (
  purchase_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_key CHAR(64) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  option_id INT UNSIGNED NOT NULL DEFAULT 0,
  product_key VARCHAR(100) NOT NULL,
  product_name_snapshot VARCHAR(160) NOT NULL,
  option_snapshot VARCHAR(160) NOT NULL DEFAULT '',
  price BIGINT UNSIGNED NOT NULL DEFAULT 0,
  currency VARCHAR(12) NOT NULL DEFAULT 'gold',
  duration_key VARCHAR(16) NOT NULL,
  bought_at INT UNSIGNED NOT NULL,
  starts_at INT UNSIGNED NOT NULL,
  ends_at INT UNSIGNED NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  source VARCHAR(24) NOT NULL DEFAULT 'shop',
  meta_json LONGTEXT NULL,
  revoked_by INT UNSIGNED NOT NULL DEFAULT 0,
  revoked_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (purchase_id),
  UNIQUE KEY uq_chatshop_request (request_key),
  KEY idx_chatshop_user_status (user_id, status, ends_at),
  KEY idx_chatshop_product (product_id),
  KEY idx_chatshop_key (product_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_entitlements (
  entitlement_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_key VARCHAR(100) NOT NULL,
  purchase_id BIGINT UNSIGNED NOT NULL,
  option_key VARCHAR(100) NOT NULL DEFAULT '',
  choice_json LONGTEXT NULL,
  starts_at INT UNSIGNED NOT NULL,
  ends_at INT UNSIGNED NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (entitlement_id),
  KEY idx_chatshop_ent_user (user_id, product_key, status, ends_at),
  KEY idx_chatshop_ent_purchase (purchase_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_user_settings (
  setting_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  product_key VARCHAR(100) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  setting_json LONGTEXT NULL,
  updated_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (setting_id),
  UNIQUE KEY uq_chatshop_user_setting (user_id, product_key),
  KEY idx_chatshop_setting_product (product_key, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_uploads (
  upload_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  product_key VARCHAR(100) NOT NULL DEFAULT '',
  file_path VARCHAR(255) NOT NULL,
  file_name VARCHAR(180) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (upload_id),
  KEY idx_chatshop_upload_owner (user_id, product_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_dm_requests (
  request_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  requester_id INT UNSIGNED NOT NULL,
  recipient_id INT UNSIGNED NOT NULL,
  request_status VARCHAR(16) NOT NULL DEFAULT 'pending',
  created_at INT UNSIGNED NOT NULL,
  updated_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (request_id),
  UNIQUE KEY uq_chatshop_dm_pair (requester_id, recipient_id),
  KEY idx_chatshop_dm_recipient (recipient_id, request_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_dm_approvals (
  approval_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  requester_id INT UNSIGNED NOT NULL,
  recipient_id INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  revoked_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (approval_id),
  UNIQUE KEY uq_chatshop_dm_approval_pair (requester_id, recipient_id),
  KEY idx_chatshop_dm_approval_recipient (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS boom_chatshop_audit (
  audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_id INT UNSIGNED NOT NULL DEFAULT 0,
  target_user_id INT UNSIGNED NOT NULL DEFAULT 0,
  action_key VARCHAR(60) NOT NULL,
  object_key VARCHAR(120) NOT NULL DEFAULT '',
  detail_json LONGTEXT NULL,
  created_at INT UNSIGNED NOT NULL,
  PRIMARY KEY (audit_id),
  KEY idx_chatshop_audit_date (created_at),
  KEY idx_chatshop_audit_target (target_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO boom_chatshop_settings (setting_key,setting_value,updated_at) VALUES ('store_config','{\"title\":\"متجر الدردشة\",\"description\":\"متجر إضافات وميزات CodyChat\",\"banner\":\"\",\"sections\":{\"memberships\":true,\"addons\":true,\"features\":true,\"purchases\":true}}',UNIX_TIMESTAMP());
UPDATE boom_chatshop_products SET enabled=0,visible=0,updated_at=UNIX_TIMESTAMP() WHERE product_key IN ('rank.special','rank.worthy','rank.kings','rank.vip','rank.legends','rank.greats','feature.create-room','addon.music');
UPDATE boom_chatshop_purchases SET status='revoked',revoked_at=UNIX_TIMESTAMP() WHERE product_key IN ('feature.create-room','addon.music') AND status='active';
UPDATE boom_chatshop_entitlements SET status='revoked',updated_at=UNIX_TIMESTAMP() WHERE product_key IN ('feature.create-room','addon.music') AND status='active';
"
);

$chatshopSeeds = [];
$chatshopAddSeed = function($key,$type,$cat,$name,$desc,$icon,$color,$sort,$viewKey='') use (&$chatshopSeeds){
    $settings = json_encode(['view_key'=>$viewKey], JSON_UNESCAPED_UNICODE);
    $duration = '{\"week\":false,\"month\":false,\"permanent\":false}';
    $prices = '{}';
    $buyRoles = '[]';
    $chatshopSeeds[] = "('{$key}','{$type}','{$cat}','{$name}','{$desc}','{$icon}','{$color}',{$sort},0,0,'[]','[]','{$buyRoles}','[]','{$duration}','{$prices}','" . addslashes($settings) . "',UNIX_TIMESTAMP(),UNIX_TIMESTAMP())";
};
// Memberships are created by the administrator and must reference a real CodyChat rank.
$addons = [
 ['frame','إطار الصورة','fa-sun','#f59e0b'],['vip-frame','إيطارات VIP','fa-gem','#991b1b'],['companion','المرافق','fa-paw','#22c55e'],['online-bg','خلفيات المتصلين','fa-bars-staggered','#9333ea'],['public-bg','خلفية الدردشة العامة','fa-image','#00a884'],['chat-effects','تأثيرات الدردشة','fa-snowflake','#0284c7'],['request-dm','المراسلة بطلب فقط','fa-envelope','#2563eb'],['private-bg','خلفية المحادثات الخاصة','fa-comments','#0d9488'],['profile-lock','قفل الملف الشخصي','fa-lock','#4f46e5'],['special-msg','الرسالة المميزة','fa-comment-dots','#f59e0b']
];
foreach($addons as $i=>$a){ $chatshopAddSeed('addon.'.$a[0],'addon','addons',$a[1],'خدمة قابلة للإدارة والتسعير والصلاحيات',''.$a[2],$a[3],$i,'addon-'.$a[0]); }
$features = [
 ['change-username','تغيير اسم المستخدم','fa-pen'],['name-color','لون الاسم','fa-palette'],['gradient-name','الاسم المتدرج','fa-a'],['neon-name','اسم النيون','fa-lightbulb'],['flash-name','الاسم الفلاشي','fa-bolt'],['glitter-name','الاسم اللامع','fa-wand-magic-sparkles'],['name-placard','لافتة الاسم','fa-image'],['banner-name','اسم البنر','fa-minus'],['name-font','خط الاسم','fa-font'],
 ['text-color','لون النص','fa-i-cursor'],['text-gradient','النص المتدرج','fa-a'],['text-glow','توهج النص','fa-sparkles'],['text-font','خط النص','fa-font'],
 ['profile-color','لون الملف الشخصي','fa-palette'],['profile-bg','خلفية الملف الشخصي','fa-image'],['profile-video','فيديو خلفية الملف','fa-video'],['profile-video-sound','صوت فيديو الخلفية','fa-volume-high'],['profile-shadow','ظل الملف الشخصي','fa-wand-magic-sparkles'],['profile-icons-color','لون أيقونات الملف','fa-icons'],['profile-song','أغنية الملف الشخصي','fa-music'],
 ['status-text','نص الحالة','fa-comment'],['status-color','لون الحالة','fa-palette'],['status-bg','خلفية الحالة','fa-square'],['status-frame','إطار الحالة','fa-border-all'],['status-glow','توهج الحالة','fa-sun'],['theme','مظهر الشات','fa-display']
];
$featureCategories=['name','messages','profile','status','other'];
$featureSort=0;
foreach($features as $f){
 $cat=$featureSort<9?'name':($featureSort<13?'messages':($featureSort<20?'profile':($featureSort<25?'status':'other')));
 $chatshopAddSeed('feature.'.$f[0],'feature',$cat,$f[1],'ميزة قابلة للتسعير وإدارة المكتبة والصلاحيات',''.$f[2],'#6d28d9',$featureSort,'feature-'.$f[0]);
 $featureSort++;
}
$ad['sql'] .= "INSERT IGNORE INTO boom_chatshop_products (product_key,product_type,category_key,product_name,product_desc,product_icon,product_color,sort_order,enabled,visible,view_roles,price_roles,buy_roles,free_roles,duration_json,prices_json,settings_json,created_at,updated_at) VALUES " . implode(',', $chatshopSeeds) . ";\n";
// Initial media are administrator-only drafts: hidden, unpriced and disabled until explicitly published.
$chatshopOptionSeeds = [
 ['addon.frame','default-gold-frame','إطار ذهبي متحرك','{"show_public_chat":true,"frame_width_pct":128,"frame_height_pct":128,"frame_offset_x":0,"frame_offset_y":0}', 'ASSET_FRAME',0,0],
 ['addon.vip-frame','vip-frame-001','إطار VIP المتحرك','{"show_public_chat":true,"frame_width_pct":158,"frame_height_pct":158,"frame_offset_x":0,"frame_offset_y":0}', 'ASSET_VIP_FRAME',0,1],
 ['addon.companion','default-bird-companion','مرافق الطائر المتحرك','{"show_public_chat":true,"show_online_list":true,"companion_size":20,"companion_offset_x":0,"companion_offset_y":0}', 'ASSET_COMPANION',0,0],
 ['addon.online-bg','default-online-bg','خلفية متدرجة للمتصلين','{"background_size":"cover","background_position":"center"}', 'ASSET_ONLINE_BG',0,0],
 ['feature.name-placard','placard-flame','لافتة اللهب','{"height_em":1.58,"padding_x_em":0.52,"position":"center"}', 'ASSET_PLACARD_1',0,1],
 ['feature.name-placard','placard-wings','لافتة الأجنحة','{"height_em":1.62,"padding_x_em":0.58,"position":"center"}', 'ASSET_PLACARD_2',1,1],
 ['feature.name-placard','placard-purple','لافتة بنفسجية','{"height_em":1.58,"padding_x_em":0.54,"position":"center"}', 'ASSET_PLACARD_3',2,1],
 ['feature.theme','theme-dark','داكن','{"theme_id":"dark"}','',0,1],
 ['feature.theme','theme-light','فاتح','{"theme_id":"light"}','',1,1],
 ['feature.theme','theme-dark-violet','داكن بنفسجي','{"theme_id":"dark-violet"}','',2,1],
 ['feature.theme','theme-turquoise','فيروزي','{"theme_id":"turquoise"}','',3,1],
 ['feature.theme','theme-dark-blue','داكن أزرق','{"theme_id":"dark-blue"}','',4,1]
];
foreach($chatshopOptionSeeds as $o){
 $productKey = addslashes($o[0]);
 $optionKey = addslashes($o[1]);
 $label = addslashes($o[2]);
 $json = addslashes($o[3]);
 $asset = $o[4];
 if($asset==='ASSET_FRAME'){$asset='addons/chatshop/upload/0/5536b3dd0b5abc53523fa17ef712bffff5d170d4.gif';}
 elseif($asset==='ASSET_VIP_FRAME'){$asset='addons/chatshop/upload/0/0bb690cc2382424e955cd83588619fc1ad637502.webp';}
 elseif($asset==='ASSET_COMPANION'){$asset='addons/chatshop/upload/0/55d89a81f2fc5a468ad2dd3c6dc42a846787dd8f.gif';}
 elseif($asset==='ASSET_ONLINE_BG'){$asset='addons/chatshop/upload/0/88588e5441324234ef603deba2cb2a3d77805f41.webp';}
 elseif($asset==='ASSET_PLACARD_1'){$asset='addons/chatshop/upload/0/69c9a1c8527423d3494eb846ac41401a6213d486.gif';}
 elseif($asset==='ASSET_PLACARD_2'){$asset='addons/chatshop/upload/0/5d6f44cba733705237eecf1e240b53e40504ddec.gif';}
 elseif($asset==='ASSET_PLACARD_3'){$asset='addons/chatshop/upload/0/a3af60c172025b2fab860fc6b59416d26294b6b4.gif';}
 $assetEsc = addslashes($asset);
 $sort = (int)$o[5]; $enabled=(int)$o[6];
 $ad['sql'] .= "INSERT IGNORE INTO boom_chatshop_options (product_id,option_key,option_label,option_data,price_override,asset_path,sort_order,enabled) SELECT product_id,'{$optionKey}','{$label}','{$json}','{}','{$assetEsc}',{$sort},{$enabled} FROM boom_chatshop_products WHERE product_key='{$productKey}' LIMIT 1;\n";
}
$ad['sql'] .= "UPDATE boom_chatshop_products SET enabled=0,visible=0,updated_at=UNIX_TIMESTAMP() WHERE product_key='addon.custom';\n";
// A permanent admin deletion is remembered across add-on reinstall/upgrade; never resurrect the placard product.
$ad['sql'] .= "DELETE o FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id INNER JOIN boom_chatshop_settings s ON s.setting_key='feature.name-placard-deleted' AND s.setting_value='1' WHERE p.product_key='feature.name-placard';\nDELETE FROM boom_chatshop_products WHERE product_key='feature.name-placard' AND EXISTS (SELECT 1 FROM boom_chatshop_settings WHERE setting_key='feature.name-placard-deleted' AND setting_value='1');\n";

$ad['sql'] .= "DELETE o FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id INNER JOIN boom_chatshop_settings s ON s.setting_key='addon.vip-frame-deleted' AND s.setting_value='1' WHERE p.product_key='addon.vip-frame';\nDELETE FROM boom_chatshop_products WHERE product_key='addon.vip-frame' AND EXISTS (SELECT 1 FROM boom_chatshop_settings WHERE setting_key='addon.vip-frame-deleted' AND setting_value='1');\n";
$ad['sql'] .= "DELETE o FROM boom_chatshop_options o INNER JOIN boom_chatshop_products p ON p.product_id=o.product_id INNER JOIN boom_chatshop_settings s ON s.setting_key='addon.vip-frame-option-deleted-vip-frame-001' AND s.setting_value='1' WHERE p.product_key='addon.vip-frame' AND o.option_key='vip-frame-001';\n";
?>
