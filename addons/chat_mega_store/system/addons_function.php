<?php
if (!defined('BOOM')) { die(); }

if (!function_exists('megaStoreHtml')) {
    function megaStoreHtml($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('megaStoreIsAdmin')) {
    function megaStoreIsAdmin() {
        return function_exists('canManageAddons') && canManageAddons();
    }
}
if (!function_exists('megaStoreCanView')) {
    function megaStoreCanView() {
        global $data;
        if (megaStoreIsAdmin()) return true;
        $settings = megaStoreSettings();
        $allowed = json_decode((string)($settings['menu_ranks'] ?? '[]'), true);
        if (!is_array($allowed) || !$allowed) return true;
        return in_array((int)($data['user_rank'] ?? 0), array_map('intval', $allowed), true);
    }
}
if (!function_exists('megaStoreLog')) {
    function megaStoreLog($action, $objectType = '', $objectId = 0, $targetUser = 0, $details = '') {
        global $mysqli, $data;
        $actor = (int)($data['user_id'] ?? 0); $targetUser = (int)$targetUser; $objectId = (int)$objectId;
        $action = substr((string)$action,0,60); $objectType = substr((string)$objectType,0,30); $details = substr((string)$details,0,700); $now = time();
        $stmt = $mysqli->prepare("INSERT INTO `boom_mega_store_logs` (`actor_id`,`target_user_id`,`object_type`,`object_id`,`action`,`details`,`created_at`) VALUES (?,?,?,?,?,?,?)");
        if ($stmt) { $stmt->bind_param('iisissi',$actor,$targetUser,$objectType,$objectId,$action,$details,$now); $stmt->execute(); $stmt->close(); }
    }
}
if (!function_exists('megaStoreEnsureCashSchema')) {
    function megaStoreEnsureCashSchema() {
        global $mysqli;
        static $done = false;
        if ($done || !isset($mysqli) || !($mysqli instanceof mysqli)) return;
        $done = true;
        $settingCols = array('section_cash' => "TINYINT(1) NOT NULL DEFAULT 1", 'menu_ranks' => "LONGTEXT NULL");
        foreach ($settingCols as $column => $definition) {
            $check = $mysqli->query("SHOW COLUMNS FROM `boom_mega_store_settings` LIKE '".$mysqli->real_escape_string($column)."'");
            if ($check && $check->num_rows === 0) $mysqli->query("ALTER TABLE `boom_mega_store_settings` ADD COLUMN `".$column."` ".$definition);
        }
        $cols = array(
            'cash_enabled' => "TINYINT(1) NOT NULL DEFAULT 0",
            'price_cash' => "DECIMAL(14,2) NOT NULL DEFAULT 0.00"
        );
        foreach ($cols as $column => $definition) {
            $check = $mysqli->query("SHOW COLUMNS FROM `boom_mega_store_products` LIKE '".$mysqli->real_escape_string($column)."'");
            if ($check && $check->num_rows === 0) $mysqli->query("ALTER TABLE `boom_mega_store_products` ADD COLUMN `".$column."` ".$definition);
        }
        $mysqli->query("CREATE TABLE IF NOT EXISTS `boom_mega_store_cash_settings` (
            `id` TINYINT UNSIGNED NOT NULL,
            `enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `whatsapp_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `paypal_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `usdt_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `bank_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `custom_enabled` TINYINT(1) NOT NULL DEFAULT 0,
            `currency_label` VARCHAR(30) NOT NULL DEFAULT 'USD',
            `whatsapp_number` VARCHAR(40) NOT NULL DEFAULT '',
            `paypal_url` VARCHAR(255) NOT NULL DEFAULT '',
            `usdt_address` VARCHAR(255) NOT NULL DEFAULT '',
            `usdt_network` VARCHAR(60) NOT NULL DEFAULT '',
            `bank_details` TEXT NOT NULL,
            `custom_name` VARCHAR(80) NOT NULL DEFAULT '',
            `custom_details` TEXT NOT NULL,
            `instructions` TEXT NOT NULL,
            `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $mysqli->query("CREATE TABLE IF NOT EXISTS `boom_mega_store_cash_orders` (
            `cash_order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `order_code` VARCHAR(40) NOT NULL,
            `request_key` CHAR(64) NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `product_id` BIGINT UNSIGNED NOT NULL,
            `product_name` VARCHAR(160) NOT NULL,
            `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
            `cash_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `currency_label` VARCHAR(30) NOT NULL DEFAULT 'USD',
            `payment_method` VARCHAR(20) NOT NULL DEFAULT '',
            `payment_reference` VARCHAR(160) NOT NULL DEFAULT '',
            `proof_path` VARCHAR(255) NOT NULL DEFAULT '',
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            `admin_note` VARCHAR(700) NOT NULL DEFAULT '',
            `snapshot_json` LONGTEXT NOT NULL,
            `main_order_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
            `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
            `reviewed_at` INT UNSIGNED NOT NULL DEFAULT 0,
            `reviewed_by` INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`cash_order_id`),
            UNIQUE KEY `order_code` (`order_code`),
            UNIQUE KEY `request_key` (`request_key`),
            KEY `user_orders` (`user_id`,`created_at`),
            KEY `pending_orders` (`status`,`created_at`),
            KEY `product_orders` (`product_id`,`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $cashCols = array('whatsapp_enabled'=>"TINYINT(1) NOT NULL DEFAULT 0",'paypal_enabled'=>"TINYINT(1) NOT NULL DEFAULT 0",'usdt_enabled'=>"TINYINT(1) NOT NULL DEFAULT 0",'bank_enabled'=>"TINYINT(1) NOT NULL DEFAULT 0",'custom_enabled'=>"TINYINT(1) NOT NULL DEFAULT 0");
        foreach ($cashCols as $column=>$definition) { $check=$mysqli->query("SHOW COLUMNS FROM `boom_mega_store_cash_settings` LIKE '".$mysqli->real_escape_string($column)."'"); if($check && $check->num_rows===0)$mysqli->query("ALTER TABLE `boom_mega_store_cash_settings` ADD COLUMN `".$column."` ".$definition); }
        $mysqli->query("INSERT IGNORE INTO `boom_mega_store_cash_settings` (`id`,`enabled`,`whatsapp_enabled`,`paypal_enabled`,`usdt_enabled`,`bank_enabled`,`custom_enabled`,`currency_label`,`whatsapp_number`,`paypal_url`,`usdt_address`,`usdt_network`,`bank_details`,`custom_name`,`custom_details`,`instructions`,`updated_at`) VALUES (1,0,0,0,0,0,0,'USD','','','','','','','','',0)");
    }
}
if (!function_exists('megaStoreSettings')) {
    function megaStoreSettings() {
        global $mysqli;
        megaStoreEnsureCashSchema();
        static $settings = null;
        if ($settings !== null) { return $settings; }
        $defaults = array('enabled'=>1,'store_name'=>'متجر الشات العملاق','store_description'=>'اكتشف خدمات ومميزات الشات','logo_path'=>'','banner_path'=>'','gold_icon_path'=>'','ruby_icon_path'=>'','primary_color'=>'#5633A6','secondary_color'=>'#E5AD2F','surface_color'=>'#F4F2F8','text_color'=>'#2D2935','section_memberships'=>1,'section_addons'=>1,'section_features'=>1,'section_purchases'=>1,'section_cash'=>1,'menu_ranks'=>'[]','max_upload_mb'=>30,'max_video_seconds'=>30,'member_upload_image'=>1,'member_upload_audio'=>1,'member_upload_video'=>1,'member_upload_font'=>0,'member_upload_archive'=>0,'last_expiry_check'=>0,'font_family'=>'inherit','font_scale'=>100,'title_scale'=>100,'allow_gold'=>1,'allow_ruby'=>1);
        global $addons;
        $version = isset($addons['custom1']) ? (string)$addons['custom1'] : '0';
        if (version_compare($version,'1.3.0','<') && version_compare($version,'1.1.0','>=')) { $v=$mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.3.0' WHERE `addons`='chat_mega_store'"); if($v){$v->execute();$v->close();} if(function_exists('redisUpdateAddons'))redisUpdateAddons('chat_mega_store'); $version='1.3.0'; }
        if (version_compare($version,'1.5.0','<') && version_compare($version,'1.1.0','>=')) { $v=$mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.5.0' WHERE `addons`='chat_mega_store'"); if($v){$v->execute();$v->close();} if(function_exists('redisUpdateAddons'))redisUpdateAddons('chat_mega_store'); $version='1.5.0'; }
        if (version_compare($version,'1.1.0','<')) {
            $cols = array(
                'section_cash'=>"TINYINT(1) NOT NULL DEFAULT 1",'section_memberships'=>"TINYINT(1) NOT NULL DEFAULT 1",'section_addons'=>"TINYINT(1) NOT NULL DEFAULT 1",'section_features'=>"TINYINT(1) NOT NULL DEFAULT 1",'section_purchases'=>"TINYINT(1) NOT NULL DEFAULT 1",
                'max_upload_mb'=>"SMALLINT UNSIGNED NOT NULL DEFAULT 30",'max_video_seconds'=>"SMALLINT UNSIGNED NOT NULL DEFAULT 30",'last_expiry_check'=>"INT UNSIGNED NOT NULL DEFAULT 0",'font_family'=>"VARCHAR(30) NOT NULL DEFAULT 'inherit'",'font_scale'=>"SMALLINT UNSIGNED NOT NULL DEFAULT 100",'title_scale'=>"SMALLINT UNSIGNED NOT NULL DEFAULT 100",'allow_gold'=>"TINYINT(1) NOT NULL DEFAULT 1",'allow_ruby'=>"TINYINT(1) NOT NULL DEFAULT 1",
                'logo_path'=>"VARCHAR(255) NOT NULL DEFAULT ''",'banner_path'=>"VARCHAR(255) NOT NULL DEFAULT ''",'primary_color'=>"CHAR(7) NOT NULL DEFAULT '#5633A6'",'secondary_color'=>"CHAR(7) NOT NULL DEFAULT '#E5AD2F'",'surface_color'=>"CHAR(7) NOT NULL DEFAULT '#F4F2F8'",'text_color'=>"CHAR(7) NOT NULL DEFAULT '#2D2935'"
            );
            foreach ($cols as $column=>$definition) {
                $check = $mysqli->query("SHOW COLUMNS FROM `boom_mega_store_settings` LIKE '".$mysqli->real_escape_string($column)."'");
                if ($check && $check->num_rows===0) { $mysqli->query("ALTER TABLE `boom_mega_store_settings` ADD COLUMN `".$column."` ".$definition); }
            }
            $v = $mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.1.0' WHERE `addons`='chat_mega_store'");
            if ($v) { $v->execute(); $v->close(); }
            if (function_exists('redisUpdateAddons')) { redisUpdateAddons('chat_mega_store'); }
        }
        if(version_compare($version,'1.4.0','<') && version_compare($version,'1.1.0','>=')){
            $v=$mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.4.0' WHERE `addons`='chat_mega_store'");
            if($v){$v->execute();$v->close();}
            if(function_exists('redisUpdateAddons'))redisUpdateAddons('chat_mega_store');
        }
        if (version_compare($version,'1.6.0','<')) {
            $created = $mysqli->query("CREATE TABLE IF NOT EXISTS `boom_mega_store_private_access` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            if ($created) {
                $mysqli->query("UPDATE `boom_mega_store_products` SET `is_enabled`=1,`delivery_mode`='automatic',`allow_upload`=0,`allow_library`=0 WHERE `service_type` IN ('profile_lock','private_message_request')");
                $v=$mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.6.0' WHERE `addons`='chat_mega_store'");
                if($v){$v->execute();$v->close();}
                if(function_exists('redisUpdateAddons'))redisUpdateAddons('chat_mega_store');
                $version='1.6.0';
            }
        }
        if (version_compare($version,'1.6.1','<')) {
            $check=$mysqli->query("SHOW COLUMNS FROM `boom_mega_store_settings` LIKE 'menu_ranks'");
            if ($check && $check->num_rows===0) $mysqli->query("ALTER TABLE `boom_mega_store_settings` ADD COLUMN `menu_ranks` LONGTEXT NULL");
            $v=$mysqli->prepare("UPDATE `boom_addons` SET `custom1`='1.6.1' WHERE `addons`='chat_mega_store'");
            if($v){$v->execute();$v->close();}
            if(function_exists('redisUpdateAddons'))redisUpdateAddons('chat_mega_store');
            $version='1.6.1';
        }
        $upgradeColumns=array(
            'gold_icon_path'=>"VARCHAR(255) NOT NULL DEFAULT ''",
            'ruby_icon_path'=>"VARCHAR(255) NOT NULL DEFAULT ''",
            'member_upload_image'=>"TINYINT(1) NOT NULL DEFAULT 1",
            'member_upload_audio'=>"TINYINT(1) NOT NULL DEFAULT 1",
            'member_upload_video'=>"TINYINT(1) NOT NULL DEFAULT 1",
            'member_upload_font'=>"TINYINT(1) NOT NULL DEFAULT 0",
            'member_upload_archive'=>"TINYINT(1) NOT NULL DEFAULT 0"
        );
        foreach($upgradeColumns as $column=>$definition){
            $check=$mysqli->query("SHOW COLUMNS FROM `boom_mega_store_settings` LIKE '".$mysqli->real_escape_string($column)."'");
            if($check && $check->num_rows===0){$mysqli->query("ALTER TABLE `boom_mega_store_settings` ADD COLUMN `".$column."` ".$definition);}
        }
        $q = $mysqli->query("SELECT * FROM `boom_mega_store_settings` WHERE `id`=1 LIMIT 1");
        $settings = ($q && $q->num_rows) ? array_merge($defaults,$q->fetch_assoc()) : $defaults;
        return $settings;
    }
}
if (!function_exists('megaStoreCashSettings')) {
    function megaStoreCashSettings() {
        global $mysqli;
        megaStoreEnsureCashSchema();
        $defaults = array('enabled'=>0,'whatsapp_enabled'=>0,'paypal_enabled'=>0,'usdt_enabled'=>0,'bank_enabled'=>0,'custom_enabled'=>0,'currency_label'=>'USD','whatsapp_number'=>'','paypal_url'=>'','usdt_address'=>'','usdt_network'=>'','bank_details'=>'','custom_name'=>'','custom_details'=>'','instructions'=>'');
        $q = $mysqli->query("SELECT * FROM `boom_mega_store_cash_settings` WHERE `id`=1 LIMIT 1");
        return ($q && $q->num_rows) ? array_merge($defaults,$q->fetch_assoc()) : $defaults;
    }
}
if (!function_exists('megaStoreSafePath')) {
    function megaStoreSafePath($path) {
        $path = (string)$path;
        if (strpos($path,'addons/chat_mega_store/files/uploads/') !== 0) { return ''; }
        $base = basename($path);
        if (!preg_match('/\A[a-f0-9]{32}\.(?:png|jpe?g|gif|webp|avif|svg|mp3|m4a|aac|ogg|opus|wav|flac|mp4|webm|mov|m4v|woff2?|ttf|otf|zip)\z/i',$base)) { return ''; }
        $full = BOOM_PATH.'/'.$path;
        return is_file($full) && !is_link($full) ? $path : '';
    }
}
if (!function_exists('megaStoreProduct')) {
    function megaStoreProduct($id, $enabledOnly = false) {
        global $mysqli;
        $sql = "SELECT p.*,c.category_name,c.section_key,c.is_enabled AS category_enabled FROM `boom_mega_store_products` p LEFT JOIN `boom_mega_store_categories` c ON c.category_id=p.category_id WHERE p.product_id=?".($enabledOnly ? " AND p.is_enabled=1 AND c.is_enabled=1" : "")." LIMIT 1";
        $stmt=$mysqli->prepare($sql); if(!$stmt) return array(); $id=(int)$id; $stmt->bind_param('i',$id); $stmt->execute(); $res=$stmt->get_result(); $row=$res?$res->fetch_assoc():array(); $stmt->close(); return $row?:array();
    }
}
if (!function_exists('megaStoreAsset')) {
    function megaStoreAsset($id, $owner = null) {
        global $mysqli;
        $sql="SELECT * FROM `boom_mega_store_assets` WHERE `asset_id`=? AND `asset_status`='active'";
        if ($owner !== null) { $sql.=" AND (`asset_scope`='library' OR `owner_id`=?)"; }
        $sql.=" LIMIT 1"; $stmt=$mysqli->prepare($sql); if(!$stmt) return array(); $id=(int)$id;
        if($owner!==null){$owner=(int)$owner;$stmt->bind_param('ii',$id,$owner);}else{$stmt->bind_param('i',$id);}
        $stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():array();$stmt->close();
        if(!$row || megaStoreSafePath($row['file_path'])==='') return array();
        return $row;
    }
}
if (!function_exists('megaStoreHasActiveEntitlement')) {
    function megaStoreHasActiveEntitlement($userId, $productId) {
        global $mysqli;
        $stmt=$mysqli->prepare("SELECT `entitlement_id` FROM `boom_mega_store_entitlements` WHERE `user_id`=? AND `product_id`=? AND `status`='active' AND (`expires_at`=0 OR `expires_at`>?) LIMIT 1");
        if(!$stmt)return false;$userId=(int)$userId;$productId=(int)$productId;$now=time();$stmt->bind_param('iii',$userId,$productId,$now);$stmt->execute();$stmt->store_result();$ok=$stmt->num_rows>0;$stmt->close();return $ok;
    }
}
if (!function_exists('megaStorePublicProfileData')) {
    function megaStorePublicProfileData($userId) {
        global $mysqli;
        $userId=(int)$userId; if($userId<1)return array();
        if(function_exists('megaStoreProfileLocked') && megaStoreProfileLocked($userId)) return array('user_id'=>$userId,'locked'=>true,'services'=>array());
        if(function_exists('userProfileDetails') && !userProfileDetails($userId))return array();
        $stmt=$mysqli->prepare("SELECT `user_id`,`user_name`,`user_level`,`user_delete`,`user_bot` FROM `boom_users` WHERE `user_id`=? AND `user_delete`=0 LIMIT 1");
        if(!$stmt)return array();$stmt->bind_param('i',$userId);$stmt->execute();$r=$stmt->get_result();$u=$r?$r->fetch_assoc():array();$stmt->close();
        if(!$u || (int)$u['user_bot']===1)return array();
        $out=array('user_id'=>$userId,'name'=>$u['user_name'],'user_level'=>(int)($u['user_level']??0),'services'=>array());
        $q=$mysqli->prepare("SELECT e.`entitlement_id`,e.`service_type`,e.`service_data`,e.`expires_at`,p.`product_name` FROM `boom_mega_store_entitlements` e LEFT JOIN `boom_mega_store_products` p ON p.product_id=e.product_id WHERE e.`user_id`=? AND e.`status`='active' AND (e.`expires_at`=0 OR e.`expires_at`>?) ORDER BY e.`created_at` DESC");
        if($q){$now=time();$q->bind_param('ii',$userId,$now);$q->execute();$rs=$q->get_result();if($rs){while($row=$rs->fetch_assoc()){$serviceData=json_decode((string)$row['service_data'],true);if(!is_array($serviceData))$serviceData=array();if(!isset($out['services'][$row['service_type']]))$out['services'][$row['service_type']]=array_merge($serviceData,array('entitlement_id'=>(int)$row['entitlement_id'],'product_name'=>$row['product_name'],'expires_at'=>(int)$row['expires_at']));}}$q->close();}
        foreach($out['services'] as $key=>$item){if(isset($item['asset_id'])){$asset=megaStoreAsset((int)$item['asset_id'],$userId);if($asset){$out['services'][$key]['asset_url']=$asset['file_path'];$out['services'][$key]['mime_type']=$asset['mime_type'];$out['services'][$key]['asset_type']=$asset['asset_type'];}else{unset($out['services'][$key]['asset_url']);}}}
        return $out;
    }
}
if (!function_exists('megaStoreProcessExpiry')) {
    function megaStoreProcessExpiry($limit = 20) {
        global $mysqli;
        $limit=max(1,min(50,(int)$limit));$now=time();
        $checkpoint=$mysqli->prepare("UPDATE `boom_mega_store_settings` SET `last_expiry_check`=? WHERE `id`=1 AND (`last_expiry_check`=0 OR `last_expiry_check`<=?)");if(!$checkpoint)return;$cutoff=$now-15;$checkpoint->bind_param('ii',$now,$cutoff);$checkpoint->execute();$claimed=$checkpoint->affected_rows;$checkpoint->close();if($claimed<1)return;
        if(!$mysqli->begin_transaction())return;
        $q=$mysqli->query("SELECT * FROM `boom_mega_store_entitlements` WHERE `status`='active' AND `expires_at`>0 AND `expires_at`<={$now} ORDER BY `expires_at` ASC LIMIT {$limit} FOR UPDATE");
        if(!$q){$mysqli->rollback();return;}
        $changedUsers=array();
        while($e=$q->fetch_assoc()){
            $data=json_decode((string)$e['service_data'],true);if(!is_array($data))$data=array();
            $uid=(int)$e['user_id'];
            if($e['service_type']==='rank' && isset($data['applied_rank'],$data['previous_rank'])){
                $applied=(int)$data['applied_rank'];$previous=(int)$data['previous_rank'];
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_rank`=? WHERE `user_id`=? AND `user_rank`=? LIMIT 1");
                if($stmt){$stmt->bind_param('iii',$previous,$uid,$applied);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif($e['service_type']==='level' && !empty($data['level_delta'])) {
                $delta=max(0,(int)$data['level_delta']);
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_level`=GREATEST(1,`user_level`-?) WHERE `user_id`=? LIMIT 1");
                if($stmt){$stmt->bind_param('ii',$delta,$uid);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif($e['service_type']==='name_change' && isset($data['previous_name'],$data['applied_name'])) {
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_name`=? WHERE `user_id`=? AND `user_name`=? LIMIT 1");
                if($stmt){$stmt->bind_param('sis',$data['previous_name'],$uid,$data['applied_name']);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif(in_array($e['service_type'],array('name_color','name_gradient','name_neon'),true) && isset($data['previous_value'],$data['applied_value'])) {
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_color`=? WHERE `user_id`=? AND `user_color`=? LIMIT 1");
                if($stmt){$stmt->bind_param('sis',$data['previous_value'],$uid,$data['applied_value']);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif($e['service_type']==='name_font' && isset($data['previous_value'],$data['applied_value'])) {
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_font`=? WHERE `user_id`=? AND `user_font`=? LIMIT 1");
                if($stmt){$stmt->bind_param('sis',$data['previous_value'],$uid,$data['applied_value']);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif($e['service_type']==='message_style' && isset($data['previous_color'],$data['applied_color'])) {
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `bccolor`=?,`bcbold`=?,`bcfont`=? WHERE `user_id`=? AND `bccolor`=? AND `bcbold`=? AND `bcfont`=? LIMIT 1");
                if($stmt){$stmt->bind_param('sssisss',$data['previous_color'],$data['previous_bold'],$data['previous_font'],$uid,$data['applied_color'],$data['applied_bold'],$data['applied_font']);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            } elseif($e['service_type']==='theme' && isset($data['previous_theme'],$data['applied_theme'])) {
                $stmt=$mysqli->prepare("UPDATE `boom_users` SET `user_theme`=? WHERE `user_id`=? AND `user_theme`=? LIMIT 1");
                if($stmt){$stmt->bind_param('sis',$data['previous_theme'],$uid,$data['applied_theme']);$stmt->execute();$stmt->close();$changedUsers[$uid]=true;}
            }
            $id=(int)$e['entitlement_id'];
            $stmt=$mysqli->prepare("UPDATE `boom_mega_store_entitlements` SET `status`='expired' WHERE `entitlement_id`=? AND `status`='active'");
            if($stmt){$stmt->bind_param('i',$id);$stmt->execute();$stmt->close();}
            megaStoreLog('entitlement_expired','entitlement',$id,$uid,'انتهت مدة الخدمة.');
        }
        $q->free();$mysqli->commit();
        if(function_exists('redisUpdateUser')){foreach(array_keys($changedUsers) as $uid){redisUpdateUser((int)$uid);}}
    }
}
if (!function_exists('megaStoreDeleteUnusedUserAsset')) {
    function megaStoreDeleteUnusedUserAsset($assetId,$userId) {
        global $mysqli;
        $assetId=(int)$assetId;$userId=(int)$userId;if($assetId<1||$userId<1)return false;
        $stmt=$mysqli->prepare("SELECT file_path FROM boom_mega_store_assets WHERE asset_id=? AND owner_id=? AND asset_scope='user' AND asset_status='active' LIMIT 1");
        if(!$stmt)return false;$stmt->bind_param('ii',$assetId,$userId);$stmt->execute();$res=$stmt->get_result();$asset=$res?$res->fetch_assoc():array();$stmt->close();if(!$asset)return false;
        $check=$mysqli->prepare("SELECT entitlement_id FROM boom_mega_store_entitlements WHERE user_id=? AND status IN ('active','pending') AND JSON_VALID(service_data)=1 AND CAST(JSON_UNQUOTE(JSON_EXTRACT(service_data,'$.asset_id')) AS UNSIGNED)=? LIMIT 1");
        if(!$check)return false;$check->bind_param('ii',$userId,$assetId);$check->execute();$check->store_result();$used=$check->num_rows>0;$check->close();if($used)return false;
        $up=$mysqli->prepare("UPDATE boom_mega_store_assets SET asset_status='deleted' WHERE asset_id=? AND owner_id=? AND asset_scope='user'");
        if(!$up)return false;$up->bind_param('ii',$assetId,$userId);$up->execute();$changed=$up->affected_rows;$up->close();
        if($changed>0 && ($safe=megaStoreSafePath($asset['file_path']))!=='')@unlink(BOOM_PATH.'/'.$safe);
        return $changed>0;
    }
}

if (!function_exists('megaStoreGetCategories')) {
    function megaStoreGetCategories($section = '') {
        global $mysqli;
        $out=array();$sql="SELECT c.*, (SELECT COUNT(*) FROM boom_mega_store_products p WHERE p.category_id=c.category_id AND p.is_enabled=1) AS product_count FROM boom_mega_store_categories c WHERE c.is_enabled=1";
        if($section!==''){$section=$mysqli->real_escape_string($section);$sql.=" AND c.section_key='".$section."'";}
        $sql.=" ORDER BY c.sort_order ASC,c.category_id ASC";$q=$mysqli->query($sql);if($q){while($r=$q->fetch_assoc())$out[]=$r;}return $out;
    }
}
if (!function_exists('megaStoreCanUseWallet')) {
    function megaStoreCanUseWallet($type) {
        if (!function_exists('useWallet') || !useWallet()) { return false; }
        return ((int)$type===1 || (int)$type===2);
    }
}
?>
