<?php
if(!defined('BOOM')){ die(); }

/**
 * Comprehensive purchase store for CodyChat 10.
 * The v2 tables are intentionally separate from the legacy purchase_store
 * tables so older balances, package data and order history are not modified.
 */
function ps2EnsureSchema(){
    global $mysqli;
    static $ready = null;
    if($ready !== null){ return $ready; }

    $tables = array();
    $tables[] = "CREATE TABLE IF NOT EXISTS boom_ps2_store_settings (
        id TINYINT UNSIGNED NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        page_title VARCHAR(100) NOT NULL DEFAULT 'خدمة الشراء',
        membership_label VARCHAR(60) NOT NULL DEFAULT 'العضويات',
        gold_label VARCHAR(60) NOT NULL DEFAULT 'النقود',
        flames_label VARCHAR(60) NOT NULL DEFAULT 'الشعلات',
        levels_label VARCHAR(60) NOT NULL DEFAULT 'المستويات',
        likes_label VARCHAR(60) NOT NULL DEFAULT 'الإعجابات',
        currency_label VARCHAR(30) NOT NULL DEFAULT 'ر.س',
        usd_rate DECIMAL(12,4) NOT NULL DEFAULT 3.7500,
        daily_gift_level_limit INT UNSIGNED NOT NULL DEFAULT 5,
        whatsapp_enabled TINYINT(1) NOT NULL DEFAULT 0,
        whatsapp_number VARCHAR(32) NOT NULL DEFAULT '',
        paypal_enabled TINYINT(1) NOT NULL DEFAULT 0,
        paypal_url VARCHAR(255) NOT NULL DEFAULT '',
        usdt_enabled TINYINT(1) NOT NULL DEFAULT 0,
        usdt_address VARCHAR(255) NOT NULL DEFAULT '',
        usdt_network VARCHAR(40) NOT NULL DEFAULT 'TRC20',
        bank_enabled TINYINT(1) NOT NULL DEFAULT 0,
        bank_details VARCHAR(600) NOT NULL DEFAULT '',
        custom_enabled TINYINT(1) NOT NULL DEFAULT 0,
        custom_name VARCHAR(60) NOT NULL DEFAULT '',
        custom_details VARCHAR(600) NOT NULL DEFAULT '',
        payment_note VARCHAR(600) NOT NULL DEFAULT '',
        flames_enabled TINYINT(1) NOT NULL DEFAULT 1,
        internal_levels_enabled TINYINT(1) NOT NULL DEFAULT 1,
        updated_by INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $tables[] = "CREATE TABLE IF NOT EXISTS boom_ps2_store_products (
        product_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        category VARCHAR(20) NOT NULL,
        payment_type VARCHAR(12) NOT NULL DEFAULT 'external',
        membership_type VARCHAR(12) NOT NULL DEFAULT '',
        rank_value SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        room_id INT UNSIGNED NOT NULL DEFAULT 0,
        title VARCHAR(120) NOT NULL,
        description VARCHAR(500) NOT NULL DEFAULT '',
        quantity BIGINT UNSIGNED NOT NULL DEFAULT 0,
        price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        wallet_price BIGINT UNSIGNED NOT NULL DEFAULT 0,
        wallet_ruby_price BIGINT UNSIGNED NOT NULL DEFAULT 0,
        discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        popular TINYINT(1) NOT NULL DEFAULT 0,
        min_rank SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        allow_self TINYINT(1) NOT NULL DEFAULT 1,
        allow_gift TINYINT(1) NOT NULL DEFAULT 0,
        enabled TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        icon_path VARCHAR(255) NOT NULL DEFAULT '',
        created_at INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (product_id),
        KEY category_type_enabled (category,payment_type,enabled,sort_order),
        KEY min_rank (min_rank)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $tables[] = "CREATE TABLE IF NOT EXISTS boom_ps2_store_gift_daily (
        user_id INT UNSIGNED NOT NULL,
        day_key INT UNSIGNED NOT NULL,
        gifted_levels INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (user_id,day_key),
        KEY day_key (day_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    $tables[] = "CREATE TABLE IF NOT EXISTS boom_ps2_store_orders (
        order_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        order_code VARCHAR(32) NOT NULL,
        request_key CHAR(64) NOT NULL,
        buyer_id INT UNSIGNED NOT NULL,
        recipient_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL DEFAULT 0,
        product_title VARCHAR(120) NOT NULL,
        category VARCHAR(20) NOT NULL,
        membership_type VARCHAR(12) NOT NULL DEFAULT '',
        rank_value SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        room_id INT UNSIGNED NOT NULL DEFAULT 0,
        quantity BIGINT UNSIGNED NOT NULL DEFAULT 0,
        price DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        currency_label VARCHAR(30) NOT NULL DEFAULT '',
        payment_method VARCHAR(16) NOT NULL DEFAULT '',
        status VARCHAR(16) NOT NULL DEFAULT 'pending',
        payment_reference VARCHAR(160) NOT NULL DEFAULT '',
        admin_note VARCHAR(500) NOT NULL DEFAULT '',
        created_at INT UNSIGNED NOT NULL DEFAULT 0,
        updated_at INT UNSIGNED NOT NULL DEFAULT 0,
        approved_by INT UNSIGNED NOT NULL DEFAULT 0,
        approved_at INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (order_id),
        UNIQUE KEY order_code (order_code),
        UNIQUE KEY request_key (request_key),
        KEY buyer_status (buyer_id,status),
        KEY status_created (status,created_at),
        KEY recipient_id (recipient_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    foreach($tables as $sql){
        if(!$mysqli->query($sql)){
            $ready = false;
            return false;
        }
    }
    // Additive migrations keep existing v2 installations upgrade-safe.
    $productColumns = array(
        'wallet_ruby_price' => "ALTER TABLE boom_ps2_store_products ADD wallet_ruby_price BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER wallet_price"
    );
    foreach($productColumns as $column=>$alterSql){
        $columnCheck=$mysqli->query("SHOW COLUMNS FROM boom_ps2_store_products WHERE Field='".$mysqli->real_escape_string($column)."'");
        if(!$columnCheck){ $ready=false; return false; }
        if($columnCheck->num_rows===0 && !$mysqli->query($alterSql)){ $ready=false; return false; }
    }
    // Use CodyChat's existing profile-like bonus ledger; no parallel like counter is created.
    if(!$mysqli->query("CREATE TABLE IF NOT EXISTS boom_purchase_store_likes (user_id INT UNSIGNED NOT NULL, bonus_likes BIGINT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci")){ $ready=false; return false; }

    $settingColumns = array(
        'membership_label' => "ALTER TABLE boom_ps2_store_settings ADD membership_label VARCHAR(60) NOT NULL DEFAULT 'العضويات'",
        'gold_label' => "ALTER TABLE boom_ps2_store_settings ADD gold_label VARCHAR(60) NOT NULL DEFAULT 'النقود'",
        'flames_label' => "ALTER TABLE boom_ps2_store_settings ADD flames_label VARCHAR(60) NOT NULL DEFAULT 'الشعلات'",
        'levels_label' => "ALTER TABLE boom_ps2_store_settings ADD levels_label VARCHAR(60) NOT NULL DEFAULT 'المستويات'",
        'likes_label' => "ALTER TABLE boom_ps2_store_settings ADD likes_label VARCHAR(60) NOT NULL DEFAULT 'الإعجابات'",
        'usd_rate' => "ALTER TABLE boom_ps2_store_settings ADD usd_rate DECIMAL(12,4) NOT NULL DEFAULT 3.7500",
        'daily_gift_level_limit' => "ALTER TABLE boom_ps2_store_settings ADD daily_gift_level_limit INT UNSIGNED NOT NULL DEFAULT 5"
    );
    foreach($settingColumns as $column=>$alterSql){
        $columnCheck=$mysqli->query("SHOW COLUMNS FROM boom_ps2_store_settings WHERE Field='".$mysqli->real_escape_string($column)."'");
        if(!$columnCheck){ $ready=false; return false; }
        if($columnCheck->num_rows===0 && !$mysqli->query($alterSql)){ $ready=false; return false; }
    }
    $paymentColumns=array(
        'whatsapp_enabled'=>"ALTER TABLE boom_ps2_store_settings ADD whatsapp_enabled TINYINT(1) NOT NULL DEFAULT 0",
        'paypal_enabled'=>"ALTER TABLE boom_ps2_store_settings ADD paypal_enabled TINYINT(1) NOT NULL DEFAULT 0",
        'usdt_enabled'=>"ALTER TABLE boom_ps2_store_settings ADD usdt_enabled TINYINT(1) NOT NULL DEFAULT 0",
        'bank_enabled'=>"ALTER TABLE boom_ps2_store_settings ADD bank_enabled TINYINT(1) NOT NULL DEFAULT 0",
        'bank_details'=>"ALTER TABLE boom_ps2_store_settings ADD bank_details VARCHAR(600) NOT NULL DEFAULT ''",
        'custom_enabled'=>"ALTER TABLE boom_ps2_store_settings ADD custom_enabled TINYINT(1) NOT NULL DEFAULT 0",
        'custom_name'=>"ALTER TABLE boom_ps2_store_settings ADD custom_name VARCHAR(60) NOT NULL DEFAULT ''",
        'custom_details'=>"ALTER TABLE boom_ps2_store_settings ADD custom_details VARCHAR(600) NOT NULL DEFAULT ''"
    );
    foreach($paymentColumns as $column=>$alterSql){
        $columnCheck=$mysqli->query("SHOW COLUMNS FROM boom_ps2_store_settings WHERE Field='".$mysqli->real_escape_string($column)."'");
        if(!$columnCheck){ $ready=false; return false; }
        if($columnCheck->num_rows===0){
            if(!$mysqli->query($alterSql)){ $ready=false; return false; }
            // On first upgrade only, retain previously configured payment methods as enabled.
            $legacyEnable=array(
                'whatsapp_enabled'=>"UPDATE boom_ps2_store_settings SET whatsapp_enabled=1 WHERE id=1 AND whatsapp_number<>''",
                'paypal_enabled'=>"UPDATE boom_ps2_store_settings SET paypal_enabled=1 WHERE id=1 AND paypal_url<>''",
                'usdt_enabled'=>"UPDATE boom_ps2_store_settings SET usdt_enabled=1 WHERE id=1 AND usdt_address<>''"
            );
            if(isset($legacyEnable[$column]) && !$mysqli->query($legacyEnable[$column])){ $ready=false; return false; }
        }
    }
    // Preserve the existing menu ID; only rename its default visible title.
    $mysqli->query("UPDATE boom_ps2_store_settings SET page_title='خدمة الشراء' WHERE id=1 AND page_title='المتجر'");
    $default = "INSERT IGNORE INTO boom_ps2_store_settings (id,enabled,page_title,currency_label,usd_rate,daily_gift_level_limit,usdt_network,flames_enabled,internal_levels_enabled) VALUES (1,1,'خدمة الشراء','ر.س',3.7500,5,'TRC20',1,1)";
    if(!$mysqli->query($default)){
        $ready = false;
        return false;
    }
    if(!ps2SeedDefaults()){
        $ready = false;
        return false;
    }
    $ready = true;
    return true;
}


function ps2SeedDefaults(){
    // Package catalog is intentionally empty on fresh installs.
    // Administrators create only the packages they want from the store panel.
    // Existing products are preserved on upgrades; no rows are deleted.
    return true;
}

function ps2LevelSystemEnabled(){
    global $setting;
    return isset($setting['use_level']) && (int)$setting['use_level']===1;
}

function ps2Settings(){
    global $mysqli;
    $defaults = array(
        'enabled'=>1, 'page_title'=>'خدمة الشراء', 'membership_label'=>'العضويات', 'gold_label'=>'النقود', 'flames_label'=>'الشعلات', 'levels_label'=>'المستويات', 'likes_label'=>'الإعجابات', 'currency_label'=>'ر.س',
        'usd_rate'=>3.7500, 'daily_gift_level_limit'=>5,
        'whatsapp_enabled'=>0, 'whatsapp_number'=>'', 'paypal_enabled'=>0, 'paypal_url'=>'', 'usdt_enabled'=>0, 'usdt_address'=>'',
        'usdt_network'=>'TRC20', 'bank_enabled'=>0, 'bank_details'=>'', 'custom_enabled'=>0, 'custom_name'=>'', 'custom_details'=>'', 'payment_note'=>'', 'flames_enabled'=>1,
        'internal_levels_enabled'=>1
    );
    if(!ps2EnsureSchema()){ return $defaults; }
    $q = $mysqli->query('SELECT * FROM boom_ps2_store_settings WHERE id=1 LIMIT 1');
    if($q && ($row=$q->fetch_assoc())){ return array_merge($defaults,$row); }
    return $defaults;
}

function ps2Categories($settings=array()){
    $labels=array(
        'membership'=>'العضويات',
        'gold'=>'النقود',
        'flames'=>'الشعلات',
        'levels'=>'المستويات',
        'likes'=>'الإعجابات'
    );
    foreach($labels as $key=>$fallback){
        $value=trim((string)($settings[$key.'_label']??''));
        if($value!==''){ $labels[$key]=$value; }
    }
    return $labels;
}

function ps2CategoryGroups(){
    return array(
        'global'=>'رتب الإدارة',
        'room'=>'رتب الغرف',
        'vip'=>'رتب التميز'
    );
}

function ps2AllProducts($category = '', $paymentType = 'external', $memberRank = null){
    global $mysqli;
    $out = array();
    if(!ps2EnsureSchema()){ return $out; }
    $sql = 'SELECT * FROM boom_ps2_store_products WHERE enabled=1';
    if($category !== ''){
        $allowed = array_keys(ps2Categories());
        if(!in_array($category,$allowed,true)){ return $out; }
        $sql .= " AND category='".$mysqli->real_escape_string($category)."'";
    }
    if($paymentType !== ''){
        if(!in_array($paymentType,array('external','wallet'),true)){ return $out; }
        $sql .= " AND payment_type='".$mysqli->real_escape_string($paymentType)."'";
    }
    if($memberRank !== null){ $sql .= ' AND min_rank <= '.(int)$memberRank; }
    $sql .= " ORDER BY sort_order ASC, product_id ASC";
    $q = $mysqli->query($sql);
    if($q){ while($row=$q->fetch_assoc()){ $out[]=$row; } }
    return $out;
}

function ps2AllAdminProducts(){
    global $mysqli;
    $out = array();
    if(!ps2EnsureSchema()){ return $out; }
    $q=$mysqli->query("SELECT * FROM boom_ps2_store_products ORDER BY FIELD(category,'membership','gold','flames','levels','likes'), payment_type ASC, sort_order ASC, product_id ASC");
    if($q){ while($row=$q->fetch_assoc()){ $out[]=$row; } }
    return $out;
}

function ps2FlameBalance($userId){
    // In this CodyChat installation, the store's flame currency is the native ruby wallet.
    // Read the actual user balance so purchased flames appear in chat immediately.
    global $mysqli;
    $userId=(int)$userId;
    $stmt=$mysqli->prepare('SELECT user_ruby FROM boom_users WHERE user_id=? LIMIT 1');
    if(!$stmt){ return 0; }
    $stmt->bind_param('i',$userId);
    $stmt->execute();
    $res=$stmt->get_result();
    $row=$res?$res->fetch_assoc():null;
    $stmt->close();
    return empty($row)?0:(int)$row['user_ruby'];
}

function ps2AddPurchasedLikes($userId,$quantity){
    global $mysqli;
    $userId=(int)$userId;$quantity=(int)$quantity;
    if($userId<1||$quantity<1||$quantity>2147483647){ return false; }
    $seed=$mysqli->prepare('INSERT IGNORE INTO boom_purchase_store_likes (user_id,bonus_likes) VALUES (?,0)');
    if(!$seed){ return false; }
    $seed->bind_param('i',$userId);$seedOk=$seed->execute();$seed->close();
    if(!$seedOk){ return false; }
    $lock=$mysqli->prepare('SELECT bonus_likes FROM boom_purchase_store_likes WHERE user_id=? LIMIT 1 FOR UPDATE');
    if(!$lock){ return false; }
    $lock->bind_param('i',$userId);$lock->execute();$res=$lock->get_result();$row=$res?$res->fetch_assoc():null;$lock->close();
    if(!$row || (float)$row['bonus_likes'] > PHP_INT_MAX-$quantity){ return false; }
    $update=$mysqli->prepare('UPDATE boom_purchase_store_likes SET bonus_likes=bonus_likes+? WHERE user_id=?');
    if(!$update){ return false; }
    $update->bind_param('ii',$quantity,$userId);$ok=$update->execute()&&$update->affected_rows===1;$update->close();
    return $ok;
}

function ps2DailyGiftStatus($userId,$limit=5){
    global $mysqli;
    $userId=(int)$userId;$limit=max(0,(int)$limit);$day=(int)date('Ymd');$used=0;
    $stmt=$mysqli->prepare('SELECT gifted_levels FROM boom_ps2_store_gift_daily WHERE user_id=? AND day_key=? LIMIT 1');
    if($stmt){
        $stmt->bind_param('ii',$userId,$day);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();
        if($row){ $used=(int)$row['gifted_levels']; }
    }
    return array('limit'=>$limit,'used'=>$used,'remaining'=>$limit>0?max(0,$limit-$used):0,'unlimited'=>$limit===0,'day_key'=>$day);
}

function ps2FormatUsd($amount,$rate){
    $rate=(float)$rate;
    if($rate<=0){ return ''; }
    return '$'.number_format(((float)$amount)/$rate,2,'.',',');
}

function ps2MinRankChoices(){
    $out=array();
    foreach(array(1,50,70,80,90,100) as $rank){
        $out[$rank]=function_exists('rankTitle')?rankTitle($rank):('رتبة '.$rank);
    }
    return $out;
}

function ps2RankChoices($type='global'){
    $out=array();
    if($type==='room'){
        foreach(array(4,5,6) as $rank){
            $out[$rank]=function_exists('roomRankTitle')?roomRankTitle($rank):('رتبة غرفة '.$rank);
        }
        return $out;
    }
    $ranks=($type==='vip')?array(50):array(70,80,90);
    foreach($ranks as $rank){
        $out[$rank]=function_exists('rankTitle')?rankTitle($rank):('رتبة '.$rank);
    }
    return $out;
}

function ps2ValidRank($rank,$type='global'){
    $rank=(int)$rank;
    if($type==='room'){ return in_array($rank,array(4,5,6),true); }
    return in_array($rank,array(50,70,80,90),true) && function_exists('validRank') && validRank($rank);
}

function ps2MembershipAlreadyCovered($userId,$userRank,$product){
    global $mysqli;
    if(($product['category']??'')!=='membership'){ return false; }
    $type=(string)($product['membership_type']??'');$rank=(int)($product['rank_value']??0);
    if($type==='global'){ return (int)$userRank >= $rank; }
    if($type==='vip'){ return (int)$userRank > 50; }
    if($type==='room'){
        $room=(int)($product['room_id']??0);
        if($room<1){ return true; }
        $stmt=$mysqli->prepare('SELECT room_rank FROM boom_room_staff WHERE room_id=? AND room_staff=? LIMIT 1');
        if(!$stmt){ return true; }
        $uid=(int)$userId;$stmt->bind_param('ii',$room,$uid);$stmt->execute();$res=$stmt->get_result();$row=$res?$res->fetch_assoc():null;$stmt->close();
        return $row && (int)$row['room_rank'] >= $rank;
    }
    return true;
}

function ps2ProductIcon($product){
    $path=trim((string)($product['icon_path']??''));
    if($path!=='' && strpos($path,'addons/chat_store/modules/purchase_store/files/product_icons/')===0){ return $path; }
    $cat=(string)($product['category']??'');
    if($cat==='membership'){
        if((string)($product['membership_type']??'')==='room'){
            $icon=function_exists('roomRankIcon')?roomRankIcon((int)$product['rank_value']):'room_mod.svg';
            return 'default_images/rank/'.basename((string)$icon);
        }
        $icon=function_exists('rankIcon')?rankIcon((int)$product['rank_value']):'user.svg';
        return 'default_images/rank/'.basename((string)$icon);
    }
    if($cat==='gold'){ return function_exists('goldIcon')?goldIcon():'default_images/icons/gold.svg'; }
    if($cat==='levels'){ return function_exists('levelIcon')?levelIcon():'default_images/icons/level.svg'; }
    if($cat==='likes'){ return 'default_images/prolike/proliked.svg'; }
    return 'addons/chat_store/modules/purchase_store/files/flame.svg';
}

function ps2FormatMoney($value){
    return rtrim(rtrim(number_format((float)$value,2,'.',','),'0'),'.');
}

function ps2OrderStatusLabel($status){
    $labels=array('pending'=>'بانتظار الدفع والتحقق','paid'=>'تم الدفع والتسليم','rejected'=>'مرفوض','completed'=>'مكتمل');
    return $labels[$status]??$status;
}

function ps2PaymentMethodLabel($method,$settings=array()){
    $labels=array('whatsapp'=>'واتساب','paypal'=>'PayPal','usdt'=>'USDT','bank'=>'تحويل بنكي','custom'=>trim((string)($settings['custom_name']??'')),'internal_gold'=>'ذهب من محفظة الشات','internal_ruby'=>'ياقوت من محفظة الشات');
    return $labels[$method]??$method;
}

function ps2PaymentOptions($settings){
    $options=array();
    $digits=preg_replace('/[^0-9]/','',(string)$settings['whatsapp_number']);
    if(!empty($settings['whatsapp_enabled']) && strlen($digits)>=8 && strlen($digits)<=15){ $options['whatsapp']='واتساب'; }
    $paypalCheck=str_replace(array('{amount}','{order}'),array('1.00','PS00000000'),(string)$settings['paypal_url']);
    if(!empty($settings['paypal_enabled']) && filter_var($paypalCheck,FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i',$paypalCheck)){ $options['paypal']='PayPal'; }
    if(!empty($settings['usdt_enabled']) && trim((string)$settings['usdt_address'])!==''){ $options['usdt']='USDT · '.trim((string)$settings['usdt_network']); }
    if(!empty($settings['bank_enabled']) && trim((string)$settings['bank_details'])!==''){ $options['bank']='تحويل بنكي'; }
    if(!empty($settings['custom_enabled']) && trim((string)$settings['custom_name'])!=='' && trim((string)$settings['custom_details'])!==''){ $options['custom']=trim((string)$settings['custom_name']); }
    return $options;
}
?>
