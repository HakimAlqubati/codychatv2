<?php
/*
 * Unified Chat Store services engine for CodyChat 11.
 * Four legacy service templates are embedded as first-party store categories;
 * their existing purchase, delivery, and data functions remain local and intact.
 * Shared customization features use the native catalog and effects engine.
 */
if (!function_exists('csStoreEnsureSchema')) {
function csStoreEnsureColumn($table, $column, $definition){
    global $mysqli;
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    if ($table === '' || $column === '') return false;
    $q = $mysqli->query("SHOW COLUMNS FROM `{$table}` WHERE Field='{$column}'");
    if (!$q) return false;
    if ($q->num_rows > 0) return true;
    return (bool)$mysqli->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
}
function csStoreEnsureSchema(){
    global $mysqli;
    static $schemaReady = null;
    if ($schemaReady === true) return true;
    if (!isset($mysqli) || !($mysqli instanceof mysqli)) return false;
    $sql = array();
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_categories (
        category_id varchar(48) NOT NULL,
        category_name varchar(120) NOT NULL,
        category_icon varchar(80) NOT NULL DEFAULT 'fa-magic',
        category_desc varchar(255) NOT NULL DEFAULT '',
        is_enabled tinyint(1) NOT NULL DEFAULT 1,
        view_ranks varchar(255) NOT NULL DEFAULT '',
        buy_ranks varchar(255) NOT NULL DEFAULT '',
        sort_order int(11) NOT NULL DEFAULT 0,
        home_order int(11) NOT NULL DEFAULT 0,
        home_pinned tinyint(1) NOT NULL DEFAULT 0,
        home_icon varchar(64) NOT NULL DEFAULT 'fa-magic',
        home_style varchar(24) NOT NULL DEFAULT 'neutral',
        home_layout varchar(24) NOT NULL DEFAULT 'classic',
        product_card_color varchar(7) NOT NULL DEFAULT '#808080',
        product_card_transparency tinyint(3) unsigned NOT NULL DEFAULT 95,
        PRIMARY KEY (category_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_products (
        product_id int(11) NOT NULL AUTO_INCREMENT,
        seed_code varchar(90) NOT NULL DEFAULT '',
        category_id varchar(48) NOT NULL,
        product_name varchar(140) NOT NULL,
        product_desc varchar(500) NOT NULL DEFAULT '',
        effect_value varchar(2000) NOT NULL DEFAULT '',
        effect_slot varchar(48) NOT NULL DEFAULT '',
        product_image varchar(190) NOT NULL DEFAULT '',
        price int(11) unsigned NOT NULL DEFAULT 0,
        currency tinyint(1) NOT NULL DEFAULT 1,
        is_free tinyint(1) NOT NULL DEFAULT 1,
        is_active tinyint(1) NOT NULL DEFAULT 1,
        min_rank int(11) NOT NULL DEFAULT 1,
        view_ranks varchar(255) NOT NULL DEFAULT '',
        buy_ranks varchar(255) NOT NULL DEFAULT '',
        free_ranks varchar(255) NOT NULL DEFAULT '',
        free_users varchar(500) NOT NULL DEFAULT '',
        duration_days int(11) NOT NULL DEFAULT 0,
        sort_order int(11) NOT NULL DEFAULT 0,
        created_at int(11) NOT NULL DEFAULT 0,
        updated_at int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (product_id), UNIQUE KEY cs_seed_code (seed_code), KEY cs_category_active (category_id,is_active,sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_orders (
        order_id int(11) NOT NULL AUTO_INCREMENT,
        product_id int(11) NOT NULL,
        user_id int(11) NOT NULL,
        category_id varchar(48) NOT NULL,
        price_paid int(11) unsigned NOT NULL DEFAULT 0,
        currency tinyint(1) NOT NULL DEFAULT 1,
        order_status tinyint(1) NOT NULL DEFAULT 1,
        bought_at int(11) NOT NULL DEFAULT 0,
        expires_at int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (order_id), UNIQUE KEY cs_user_product (user_id,product_id), KEY cs_order_category (user_id,category_id,order_status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_effects (
        user_id int(11) NOT NULL,
        effect_key varchar(48) NOT NULL,
        product_id int(11) NOT NULL DEFAULT 0,
        expires_at int(11) NOT NULL DEFAULT 0,
        category_id varchar(48) NOT NULL,
        effect_value varchar(2000) NOT NULL DEFAULT '',
        effect_meta longtext NOT NULL,
        updated_at int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (user_id,effect_key), KEY cs_effect_product (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_room_effects (
        room_id int(11) NOT NULL,
        owner_id int(11) NOT NULL DEFAULT 0,
        expires_at int(11) NOT NULL DEFAULT 0,
        effect_key varchar(48) NOT NULL DEFAULT 'room_appearance',
        product_id int(11) NOT NULL DEFAULT 0,
        category_id varchar(48) NOT NULL,
        effect_value varchar(2000) NOT NULL DEFAULT '',
        effect_meta longtext NOT NULL,
        updated_at int(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (room_id,effect_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $sql[] = "CREATE TABLE IF NOT EXISTS cs_store_meta (
        meta_key varchar(80) NOT NULL,
        meta_value longtext NOT NULL,
        PRIMARY KEY (meta_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    foreach ($sql as $query) { if (!$mysqli->query($query)) return false; }

    // Complete additive column migration before honoring the schema-version marker.
    // Existing rows remain in place; only missing columns are added.
    $requiredColumns = array(
      'cs_store_categories' => array(
        'category_name'=>"varchar(120) NOT NULL DEFAULT ''", 'category_icon'=>"varchar(80) NOT NULL DEFAULT 'fa-magic'",
        'category_desc'=>"varchar(255) NOT NULL DEFAULT ''", 'is_enabled'=>"tinyint(1) NOT NULL DEFAULT 1",
        'view_ranks'=>"varchar(255) NOT NULL DEFAULT ''", 'buy_ranks'=>"varchar(255) NOT NULL DEFAULT ''", 'sort_order'=>"int(11) NOT NULL DEFAULT 0",
        'home_order'=>"int(11) NOT NULL DEFAULT 0", 'home_pinned'=>"tinyint(1) NOT NULL DEFAULT 0",
        'home_icon'=>"varchar(64) NOT NULL DEFAULT 'fa-magic'", 'home_style'=>"varchar(24) NOT NULL DEFAULT 'neutral'",
        'home_layout'=>"varchar(24) NOT NULL DEFAULT 'classic'",
        'product_card_color'=>"varchar(7) NOT NULL DEFAULT '#808080'",
        'product_card_transparency'=>"tinyint(3) unsigned NOT NULL DEFAULT 95"
      ),
      'cs_store_products' => array(
        'seed_code'=>"varchar(90) NOT NULL DEFAULT ''", 'category_id'=>"varchar(48) NOT NULL DEFAULT ''",
        'product_name'=>"varchar(140) NOT NULL DEFAULT ''", 'product_desc'=>"varchar(500) NOT NULL DEFAULT ''",
        'effect_value'=>"varchar(2000) NOT NULL DEFAULT ''", 'effect_slot'=>"varchar(48) NOT NULL DEFAULT ''",
        'product_image'=>"varchar(190) NOT NULL DEFAULT ''", 'price'=>"int(11) unsigned NOT NULL DEFAULT 0",
        'currency'=>"tinyint(1) NOT NULL DEFAULT 1", 'is_free'=>"tinyint(1) NOT NULL DEFAULT 1",
        'is_active'=>"tinyint(1) NOT NULL DEFAULT 1", 'min_rank'=>"int(11) NOT NULL DEFAULT 1",
        'view_ranks'=>"varchar(255) NOT NULL DEFAULT ''", 'buy_ranks'=>"varchar(255) NOT NULL DEFAULT ''",
        'free_ranks'=>"varchar(255) NOT NULL DEFAULT ''", 'free_users'=>"varchar(500) NOT NULL DEFAULT ''",
        'duration_days'=>"int(11) NOT NULL DEFAULT 0", 'sort_order'=>"int(11) NOT NULL DEFAULT 0",
        'created_at'=>"int(11) NOT NULL DEFAULT 0", 'updated_at'=>"int(11) NOT NULL DEFAULT 0"
      ),
      'cs_store_orders' => array(
        'product_id'=>"int(11) NOT NULL DEFAULT 0", 'user_id'=>"int(11) NOT NULL DEFAULT 0",
        'category_id'=>"varchar(48) NOT NULL DEFAULT ''", 'price_paid'=>"int(11) unsigned NOT NULL DEFAULT 0",
        'currency'=>"tinyint(1) NOT NULL DEFAULT 1", 'order_status'=>"tinyint(1) NOT NULL DEFAULT 1",
        'bought_at'=>"int(11) NOT NULL DEFAULT 0", 'expires_at'=>"int(11) NOT NULL DEFAULT 0"
      ),
      'cs_store_effects' => array(
        'product_id'=>"int(11) NOT NULL DEFAULT 0", 'expires_at'=>"int(11) NOT NULL DEFAULT 0",
        'category_id'=>"varchar(48) NOT NULL DEFAULT ''", 'effect_value'=>"varchar(2000) NOT NULL DEFAULT ''",
        'effect_meta'=>"longtext NULL", 'updated_at'=>"int(11) NOT NULL DEFAULT 0"
      ),
      'cs_store_room_effects' => array(
        'owner_id'=>"int(11) NOT NULL DEFAULT 0", 'expires_at'=>"int(11) NOT NULL DEFAULT 0",
        'effect_key'=>"varchar(48) NOT NULL DEFAULT 'room_appearance'", 'product_id'=>"int(11) NOT NULL DEFAULT 0",
        'category_id'=>"varchar(48) NOT NULL DEFAULT ''", 'effect_value'=>"varchar(2000) NOT NULL DEFAULT ''",
        'effect_meta'=>"longtext NULL", 'updated_at'=>"int(11) NOT NULL DEFAULT 0"
      ),
      'cs_store_meta' => array('meta_value'=>"longtext NULL"),
      'boom_users' => array('photo_frame'=>"varchar(255) NOT NULL DEFAULT ''")
    );
    foreach ($requiredColumns as $tableName=>$columns) {
      foreach ($columns as $columnName=>$definition) {
        if (!csStoreEnsureColumn($tableName, $columnName, $definition)) return false;
      }
    }
    // Initialize the independent category-card layout once without changing the internal section order.
    $homeLayoutQuery = $mysqli->query("SELECT meta_value FROM cs_store_meta WHERE meta_key='store_home_layout_v1' LIMIT 1");
    if (!$homeLayoutQuery || $homeLayoutQuery->num_rows === 0) {
      $homeIcons = array(
        'name_colors'=>'fa-paint-brush','userlist_glow'=>'fa-sun-o','fancy_name'=>'fa-magic','nick_styles'=>'fa-font',
        'text_colors'=>'fa-commenting','chat_colors'=>'fa-tint','ANO_chat_colors'=>'fa-adjust','mood_color'=>'fa-smile-o',
        'AA_room_style'=>'fa-home','ex_room_style'=>'fa-film','private_bg'=>'fa-file-image-o','private_box_color'=>'fa-comments',
        'vip_frames'=>'fa-trophy','standard_frames'=>'fa-picture-o','purchase_store'=>'fa-shopping-bag',
        'service_purchase'=>'fa-headphones','vip_membership'=>'fa-diamond','aps_profile'=>'fa-user'
      );
      $homeStyles = array(
        'name_colors'=>'neutral','userlist_glow'=>'neutral','fancy_name'=>'neutral','nick_styles'=>'neutral','text_colors'=>'neutral',
        'chat_colors'=>'neutral','ANO_chat_colors'=>'neutral','mood_color'=>'neutral','AA_room_style'=>'neutral','ex_room_style'=>'neutral',
        'private_bg'=>'neutral','private_box_color'=>'neutral','vip_frames'=>'neutral','standard_frames'=>'neutral',
        'purchase_store'=>'neutral','service_purchase'=>'neutral','vip_membership'=>'neutral','aps_profile'=>'neutral'
      );
      foreach ($homeIcons as $catId=>$iconName) {
        $styleName = $homeStyles[$catId] ?? 'auto';
        $upHome = $mysqli->prepare("UPDATE cs_store_categories SET home_order=sort_order,home_icon=?,home_style=? WHERE category_id=?");
        if ($upHome) { $upHome->bind_param('sss',$iconName,$styleName,$catId); $upHome->execute(); $upHome->close(); }
      }
      $mysqli->query("INSERT INTO cs_store_meta(meta_key,meta_value) VALUES('store_home_layout_v1','1') ON DUPLICATE KEY UPDATE meta_value='1'");
    }
    $categories = array(
      array('name_colors','ألوان الأسماء','fa-paint-brush','ألوان مباشرة للاسم في الدردشة وقائمة الأعضاء.',10),
      array('userlist_glow','توهج قائمة الأعضاء','fa-sun-o','توهج وحدود حول بطاقة العضو وقائمة المتصلين.',20),
      array('fancy_name','زخرفة الاسم','fa-magic','تدرجات وتأثيرات زخرفية للاسم.',30),
      array('nick_styles','أنماط الأسماء','fa-font','خلفيات وأنماط الاسم؛ يستبدل النمط السابق عند التفعيل.',40),
      array('text_colors','ألوان النصوص','fa-commenting','لون وخط ووزن نص رسائل العضو.',50),
      array('chat_colors','ألوان الشات','fa-tint','لون واجهة الشات الشخصية.',60),
      array('ANO_chat_colors','تدرجات ألوان الشات','fa-adjust','تدرجات واجهة الشات؛ تشترك مع ألوان الشات في تأثير واحد.',70),
      array('mood_color','ألوان الحالة والمزاج','fa-smile-o','لون ونص الحالة الظاهرة في قائمة الأعضاء.',80),
      array('AA_room_style','تنسيقات الغرف','fa-home','قوالب تنسيق الغرفة من المجموعة الأولى.',90),
      array('ex_room_style','تنسيقات الغرف الإضافية','fa-picture-o','قوالب تنسيق الغرفة من المجموعة الثانية.',100),
      array('private_bg','خلفيات المحادثة الخاصة','fa-picture-o','خلفية خاصة يختارها العضو أو يرفعها بعد امتلاك المنتج.',110),
      array('private_box_color','ألوان صندوق الخاص','fa-comments','12 إعداداً مستقلاً لألوان أجزاء نافذة المحادثة الخاصة.',120),
      array('vip_frames','إطارات VIP','fa-picture-o','إطارات مميزة من متجر الشات الرئيسي؛ تحل محل أي إطار عادي عند التفعيل.',130),
      array('standard_frames','الإطارات العادية','fa-picture-o','إطارات عادية مستقلة عن إطارات VIP؛ الإطار المختار يحل محل الإطار السابق.',140),
      array('purchase_store','الباقات والشراء','fa-shopping-bag','باقات المستويات والإعجابات والعملات والعضويات والطلبات؛ الخصم والتسليم عبر نظام الشراء الأصلي المضمّن.',150),
      array('service_purchase','طلبات الخدمات عبر واتساب','fa-whatsapp','عروض الخدمات التي يطلبها العضو عبر واتساب؛ لا تخصم المحفظة تلقائياً لأن التسليم خارجي.',160),
      array('vip_membership','عضويات VIP','fa-trophy','شراء عضويات VIP من الذهب أو الياقوت أو إرسال طلب دفع خارجي وفق إعدادات العرض.',170),
      array('aps_profile','خدمات الملف الشخصي','fa-user-circle','الموسيقى والخلفية والظل والألوان والإطار والشارة؛ من الكتالوج الأصلي المدمج داخل المتجر الموحد.',180)
    );
    $stmt = $mysqli->prepare("INSERT IGNORE INTO cs_store_categories(category_id,category_name,category_icon,category_desc,is_enabled,sort_order) VALUES(?,?,?,?,1,?)");
    if ($stmt) {
      foreach ($categories as $c) { $stmt->bind_param('ssssi',$c[0],$c[1],$c[2],$c[3],$c[4]); $stmt->execute(); }
      $stmt->close();
    }

    // Move the previous installation's automatically seeded color tones to the requested calm white default.
    // Non-default customized tones remain untouched; no table or product rows are created.
    $neutralDefaultMarker = $mysqli->query("SELECT meta_value FROM cs_store_meta WHERE meta_key='store_home_neutral_default_v1' LIMIT 1");
    if (!$neutralDefaultMarker || $neutralDefaultMarker->num_rows === 0) {
      $previousSeedTones = array(
        'name_colors'=>'violet','userlist_glow'=>'cyan','fancy_name'=>'pink','nick_styles'=>'pink','text_colors'=>'indigo',
        'chat_colors'=>'blue','ANO_chat_colors'=>'blue','mood_color'=>'green','AA_room_style'=>'teal','ex_room_style'=>'teal',
        'private_bg'=>'slate','private_box_color'=>'slate','vip_frames'=>'gold','standard_frames'=>'silver',
        'purchase_store'=>'orange','service_purchase'=>'green','vip_membership'=>'violet','aps_profile'=>'rose'
      );
      $neutralMigrationOk = true;
      $neutralUpdate = $mysqli->prepare("UPDATE cs_store_categories SET home_style='neutral' WHERE category_id=? AND home_style=?");
      if (!$neutralUpdate) {
        $neutralMigrationOk = false;
      } else {
        foreach ($previousSeedTones as $neutralCategory=>$previousTone) {
          $neutralUpdate->bind_param('ss',$neutralCategory,$previousTone);
          if (!$neutralUpdate->execute()) $neutralMigrationOk = false;
        }
        $neutralUpdate->close();
      }
      if ($neutralMigrationOk) {
        $neutralMarker = $mysqli->prepare("INSERT INTO cs_store_meta(meta_key,meta_value) VALUES('store_home_neutral_default_v1','1') ON DUPLICATE KEY UPDATE meta_value='1'");
        if ($neutralMarker) { $neutralMarker->execute(); $neutralMarker->close(); }
      }
    }

    // A prior installation marker must never prevent missing category rows from being restored.
    $versionQuery = $mysqli->query("SELECT meta_value FROM cs_store_meta WHERE meta_key='integrated_store_engine_v8' LIMIT 1");
    if ($versionQuery && $versionQuery->num_rows > 0) { $schemaReady = true; return true; }

    // Apply type-based home-card defaults after category rows exist; preserve any custom icon or tone already saved.
    $homePresentationVersion = $mysqli->query("SELECT meta_value FROM cs_store_meta WHERE meta_key='store_home_presentation_v2' LIMIT 1");
    if (!$homePresentationVersion || $homePresentationVersion->num_rows === 0) {
      $homeCardDefaults = array(
        'name_colors'=>array('fa-paint-brush','neutral'),'userlist_glow'=>array('fa-sun-o','neutral'),
        'fancy_name'=>array('fa-magic','neutral'),'nick_styles'=>array('fa-font','neutral'),
        'text_colors'=>array('fa-commenting','neutral'),'chat_colors'=>array('fa-tint','neutral'),
        'ANO_chat_colors'=>array('fa-adjust','neutral'),'mood_color'=>array('fa-smile-o','neutral'),
        'AA_room_style'=>array('fa-home','neutral'),'ex_room_style'=>array('fa-film','neutral'),
        'private_bg'=>array('fa-file-image-o','neutral'),'private_box_color'=>array('fa-comments','neutral'),
        'vip_frames'=>array('fa-trophy','neutral'),'standard_frames'=>array('fa-picture-o','neutral'),
        'purchase_store'=>array('fa-shopping-bag','neutral'),'service_purchase'=>array('fa-headphones','neutral'),
        'vip_membership'=>array('fa-diamond','neutral'),'aps_profile'=>array('fa-user','neutral')
      );
      foreach ($homeCardDefaults as $categoryKey=>$presentation) {
        $homeIconValue=$presentation[0];$homeStyleValue=$presentation[1];
        $updateHomeCard=$mysqli->prepare("UPDATE cs_store_categories SET home_icon=IF(home_icon='' OR home_icon='fa-magic',?,home_icon),home_style=IF(home_style='' OR home_style='auto',?,home_style) WHERE category_id=?");
        if ($updateHomeCard) { $updateHomeCard->bind_param('sss',$homeIconValue,$homeStyleValue,$categoryKey); $updateHomeCard->execute(); $updateHomeCard->close(); }
      }
      $mysqli->query("INSERT INTO cs_store_meta(meta_key,meta_value) VALUES('store_home_presentation_v2','1') ON DUPLICATE KEY UPDATE meta_value='1'");
    }

    // Defaults are native store products. The owner can set prices, visibility and permissions.
    $seed = array();
    $colors = array('#e53935','#fb8c00','#fdd835','#43a047','#00acc1','#1e88e5','#5e35b1','#d81b60');
    foreach ($colors as $i=>$v) $seed[] = array('name_colors','لون اسم '.($i+1),$v,'لون مباشر للاسم.','');
    $nameCssFiles=array(__DIR__.'/../files/integrated_assets/text_colors/text_colors.css',__DIR__.'/../files/integrated_assets/nick_colors/custom.css');
    foreach($nameCssFiles as $nickCss){
      if(!is_file($nickCss) || is_link($nickCss)) continue;
      $nickSource=(string)file_get_contents($nickCss);
      preg_match_all('/\.((?:ncolor|n2color|n3color|bcolor|bgcolor|bg2color|bgradd|bgif)[0-9]+|bgif_[a-f0-9]{8,24})\s*[{,]/i',$nickSource,$nickClasses);
      foreach(array_unique($nickClasses[1]??array()) as $class)$seed[] = array('name_colors','تأثير اسم '.$class,$class,'تأثير اسم محفوظ في مكتبة المتجر.','');
    }
    foreach ($colors as $i=>$v) $seed[] = array('userlist_glow','توهج '.($i+1),$v,'توهج حول بطاقة العضو.','');
    $grads = array('linear-gradient(120deg,#f093fb,#f5576c)','linear-gradient(120deg,#4facfe,#00f2fe)','linear-gradient(120deg,#43e97b,#38f9d7)','linear-gradient(120deg,#fa709a,#fee140)','linear-gradient(120deg,#30cfd0,#330867)','linear-gradient(120deg,#a18cd1,#fbc2eb)','linear-gradient(120deg,#f6d365,#fda085)','linear-gradient(120deg,#667eea,#764ba2)');
    foreach ($grads as $i=>$v) $seed[] = array('fancy_name','زخرفة متدرجة '.($i+1),$v,'تدرج زخرفي للاسم.','');
    for($i=1;$i<=80;$i++) $seed[] = array('fancy_name','خلفية اسم متدرجة '.$i,'prograd'.$i,'تأثير خلفية الاسم من مكتبة التدرجات.','');
    foreach ($grads as $i=>$v) $seed[] = array('nick_styles','نمط اسم متدرج '.($i+1),$v,'نمط زخرفي بخلفية متدرجة.','');
    $gifDir=__DIR__.'/../files/integrated_assets/Nick_Styles/images';
    $gifFiles=is_dir($gifDir)?glob($gifDir.'/*.gif'):array();
    foreach($gifFiles as $gif){
      $base=basename($gif);
      if(is_link($gif) || !preg_match('/^([0-9]{1,3})\.gif$/i',$base,$gm)) continue;
      $gifNo=(int)$gm[1];
      $seed[] = array('nick_styles','تأثير صورة متحركة للنص '.$gifNo,'nbgif'.$gifNo,'صورة متحركة داخل حروف الاسم.','');
      $seed[] = array('nick_styles','خلفية متحركة للاسم '.$gifNo,'nbackgif'.$gifNo,'خلفية GIF متحركة للاسم.','');
    }
    foreach ($colors as $i=>$v) $seed[] = array('text_colors','لون نص '.($i+1),$v,'لون نص الرسائل مع اختيار الخط والوزن.','');
    $textCss=__DIR__.'/../files/integrated_assets/text_colors/text_colors.css';
    if(is_file($textCss) && !is_link($textCss)){
      $textSource=(string)file_get_contents($textCss);preg_match_all('/\.((?:ncolor|n2color|n3color|bcolor|bgradd|bgcolor|bg2color|bgif)[0-9]+)\s*[{,]/',$textSource,$textClasses);
      foreach(array_unique($textClasses[1]??array()) as $class)$seed[] = array('text_colors','تأثير رسالة '.$class,$class,'تأثير نصي محفوظ في مكتبة المتجر.','');
    }
    foreach ($colors as $i=>$v) $seed[] = array('chat_colors','لون واجهة '.($i+1),$v,'لون واجهة الشات الشخصية.','');
    foreach ($grads as $i=>$v) $seed[] = array('ANO_chat_colors','تدرج واجهة '.($i+1),$v,'تدرج واجهة الشات الشخصية.','');
    foreach ($colors as $i=>$v) $seed[] = array('mood_color','لون حالة '.($i+1),$v,'لون الحالة التي تظهر في قائمة الأعضاء.','');
    for($i=1;$i<=15;$i++) $seed[] = array('AA_room_style','قالب غرفة '.$i,'a_custom'.$i,'قالب غرفة من المجموعة الأولى.','');
    for($i=1;$i<=15;$i++) $seed[] = array('ex_room_style','قالب غرفة إضافي '.$i,'b_custom'.$i,'قالب غرفة من المجموعة الثانية.','');
    $seed[] = array('private_bg','خلفية خاصة مخصصة','upload','امتلك هذا المنتج ثم ارفع الخلفية التي تريدها.','');
    $privateSlots = array(
      'top_bg'=>'خلفية شريط الخاص','input_bg'=>'خلفية حقل الكتابة','incoming_bg'=>'خلفية الرسائل الواردة','incoming_text'=>'لون الرسائل الواردة',
      'outgoing_bg'=>'خلفية الرسائل المرسلة','outgoing_text'=>'لون الرسائل المرسلة','composer_bg'=>'خلفية صندوق الكتابة','composer_text'=>'لون نص صندوق الكتابة',
      'actions'=>'لون أيقونات وأزرار الخاص','dates'=>'لون تواريخ الرسائل','content_bg'=>'خلفية مساحة المحادثة','top_text'=>'لون نص شريط الخاص'
    );
    foreach($privateSlots as $slot=>$label) $seed[] = array('private_box_color',$label,'#1e88e5','لون مستقل لهذا الجزء من نافذة الخاص.',$slot);

    // Frame products use one CodyChat field (boom_users.photo_frame); the last purchase replaces the previous pool selection.
    $frameMimeAllow=array('image/png','image/jpeg','image/webp','image/gif');
    $vipDirs=array(__DIR__.'/../files/frame',__DIR__.'/../files/frame/vip');
    foreach($vipDirs as $vipDir){
      foreach(glob($vipDir.'/*')?:array() as $framePath){
        if(!is_file($framePath)||is_link($framePath))continue;$base=basename($framePath);
        if(!preg_match('/^[a-zA-Z0-9_-]{1,80}\.(?:png|jpe?g|webp|gif)$/i',$base))continue;
        $frameInfo=@getimagesize($framePath);if(!$frameInfo||!in_array($frameInfo['mime'],$frameMimeAllow,true))continue;
        $seed[] = array('vip_frames','إطار VIP '.$base,'vip:'.$base,'إطار VIP من مكتبة المتجر.','');
      }
    }
    $standardDir=__DIR__.'/../files/frame/standard';
    foreach(glob($standardDir.'/*')?:array() as $framePath){
      if(!is_file($framePath)||is_link($framePath))continue;$base=basename($framePath);
      if(!preg_match('/^[a-zA-Z0-9_-]{1,80}\.(?:png|jpe?g|webp|gif)$/i',$base))continue;
      $frameInfo=@getimagesize($framePath);if(!$frameInfo||!in_array($frameInfo['mime'],$frameMimeAllow,true))continue;
      $seed[] = array('standard_frames','إطار عادي '.$base,'standard:'.$base,'إطار عادي مستقل عن مجموعة VIP.','');
    }
    foreach($seed as $idx=>$s){
      $seedCode=($s[0]==='vip_frames'||$s[0]==='standard_frames')?$s[0].'_'.substr(sha1($s[2]),0,24):$s[0].'_'.substr(sha1($s[1].$s[2].$s[4]),0,16);
      $category=$s[0];$title=$s[1];$desc=$s[3];$value=$s[2];$slot=$s[4];$order=$idx+1;$now=time();
      $st=$mysqli->prepare("INSERT IGNORE INTO cs_store_products(seed_code,category_id,product_name,product_desc,effect_value,effect_slot,price,currency,is_free,is_active,min_rank,view_ranks,buy_ranks,free_ranks,free_users,duration_days,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,0,1,1,1,1,'','','','',0,?,?,?)");
      if($st){$st->bind_param('ssssssiii',$seedCode,$category,$title,$desc,$value,$slot,$order,$now,$now);$st->execute();$st->close();}
    }
    if (!$mysqli->query("INSERT INTO cs_store_meta(meta_key,meta_value) VALUES('integrated_store_engine_v8','1') ON DUPLICATE KEY UPDATE meta_value='1'")) return false;
    $schemaReady = true;
    return true;
}
function csStoreIsAdmin(){
    // Store settings are private to the add-on management screen, not ordinary staff ranks.
    return function_exists('canManageAddons') && canManageAddons();
}
function csStoreH($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function csStoreGetMeta($key,$default=''){
    global $mysqli;
    $key=(string)$key;
    if(!preg_match('/^[a-zA-Z0-9_]{1,80}$/',$key)) return $default;
    $st=$mysqli->prepare('SELECT meta_value FROM cs_store_meta WHERE meta_key=? LIMIT 1');
    if(!$st) return $default;
    $st->bind_param('s',$key);$st->execute();$q=$st->get_result();$row=$q?$q->fetch_assoc():null;$st->close();
    return $row && array_key_exists('meta_value',$row)?(string)$row['meta_value']:$default;
}
function csStoreSetMeta($key,$value){
    global $mysqli;
    $key=(string)$key;$value=(string)$value;
    if(!preg_match('/^[a-zA-Z0-9_]{1,80}$/',$key)) return false;
    $st=$mysqli->prepare('INSERT INTO cs_store_meta(meta_key,meta_value) VALUES(?,?) ON DUPLICATE KEY UPDATE meta_value=VALUES(meta_value)');
    if(!$st) return false;
    $st->bind_param('ss',$key,$value);$ok=$st->execute();$st->close();return $ok;
}

function csStoreEffectKey($category,$product=null){
    if(function_exists('csStoreServiceType')) $category=csStoreServiceType($category);
    if($category==='private_box_color' && is_array($product)){
      $slot=isset($product['effect_slot'])?(string)$product['effect_slot']:'';
      if(preg_match('/^(top_bg|input_bg|incoming_bg|incoming_text|outgoing_bg|outgoing_text|composer_bg|composer_text|actions|dates|content_bg|top_text)$/',$slot)) return 'private_box_'.$slot;
      return '';
    }
    $map=array(
      'name_colors'=>'name_appearance','fancy_name'=>'name_appearance','nick_styles'=>'name_appearance','name_banner'=>'name_appearance',
      'message_banner'=>'message_appearance',
      'userlist_glow'=>'userlist_glow','text_colors'=>'message_appearance',
      'chat_colors'=>'chat_theme','ANO_chat_colors'=>'chat_theme','mood_color'=>'mood',
      'AA_room_style'=>'room_appearance','ex_room_style'=>'room_appearance','private_bg'=>'private_background',
      'vip_frames'=>'photo_frame','standard_frames'=>'photo_frame'
    );
    return isset($map[$category])?$map[$category]:'';
}
function csStoreFrameParts($value){
    $value=trim((string)$value);
    if(!preg_match('/^(vip|standard):([a-zA-Z0-9_-]{1,80}\.(?:png|jpe?g|webp|gif))$/i',$value,$m))return false;
    $pool=strtolower($m[1]);$name=$m[2];
    $path=__DIR__.'/../files/frame/'.$pool.'/'.$name;
    $legacy=false;
    if((!is_file($path) || is_link($path)) && $pool==='vip'){
        $candidate=__DIR__.'/../files/frame/'.$name;
        if(is_file($candidate) && !is_link($candidate)){ $path=$candidate; $legacy=true; }
    }
    if(!is_file($path) || is_link($path))return false;
    $info=@getimagesize($path);
    $allowed=array('image/png','image/jpeg','image/webp','image/gif');
    if(!$info || !in_array($info['mime'],$allowed,true))return false;
    return array('pool'=>$pool,'name'=>$name,'path'=>$path,'legacy'=>$legacy);
}
function csStoreFrameUrl($value){
    $parts=csStoreFrameParts($value);if(!$parts)return '';
    $poolPath=!empty($parts['legacy'])?'':'/'.rawurlencode($parts['pool']);
    return 'addons/chat_store/files/frame'.$poolPath.'/'.rawurlencode($parts['name']);
}
function csStoreValidCssValue($value){
    $value=trim((string)$value);
    if (preg_match('/^#[0-9a-f]{3,8}$/i',$value)) return $value;
    if (preg_match('/^rgba?\(\s*[0-9.]+\s*,\s*[0-9.]+\s*,\s*[0-9.]+(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/i',$value)) return $value;
    if (preg_match('/^linear-gradient\((?:(?:to (?:top|right|bottom|left|top right|top left|bottom right|bottom left)|[0-9.]+deg),\s*)?(?:#[0-9a-f]{3,8}(?:\s+[0-9.]+%)?\s*,\s*){1,5}#[0-9a-f]{3,8}(?:\s+[0-9.]+%)?\)$/i',$value)) return $value;
    return false;
}
function csStoreAssetClassExists($category,$class){
    $files=array(
      'name_colors'=>array(__DIR__.'/../files/integrated_assets/text_colors/text_colors.css',__DIR__.'/../files/integrated_assets/nick_colors/custom.css'),
      'fancy_name'=>array(__DIR__.'/../files/integrated_assets/Nick_Styles/Nick_Styles.css',__DIR__.'/../files/integrated_assets/AA_fancy_name/fancy.css'),
      'text_colors'=>array(__DIR__.'/../files/integrated_assets/text_colors/text_colors.css'),
      'nick_styles'=>array(__DIR__.'/../files/integrated_assets/Nick_Styles/Nick_Styles.css')
    );
    if(!isset($files[$category]) || !preg_match('/^[a-z][a-z0-9_-]{0,48}$/i',(string)$class)) return false;
    foreach($files[$category] as $file){
      if(!is_file($file) || is_link($file)) continue;
      $css=(string)@file_get_contents($file);
      if($css!=='' && preg_match('/\.'.preg_quote($class,'/').'(?=[\s,{])/',$css)===1) return true;
    }
    return false;
}
function csStoreRankAllowed($csv,$rank){
    $csv=trim((string)$csv); if($csv==='') return true;
    foreach(preg_split('/[,;\s]+/',$csv) as $v){ if($v==='*' || (ctype_digit($v) && (int)$v===(int)$rank)) return true; }
    return false;
}
function csStoreUserListed($csv,$uid){
    $csv=trim((string)$csv); if($csv==='') return false;
    foreach(preg_split('/[,;\s]+/',$csv) as $v){ if(ctype_digit($v) && (int)$v===(int)$uid) return true; }
    return false;
}
function csStoreCanViewCategory($category,$user){
    $rank=isset($user['user_rank'])?(int)$user['user_rank']:0;
    return isset($category['is_enabled']) && (int)$category['is_enabled']===1 && (int)($category['is_deleted']??0)===0 && csStoreRankAllowed($category['view_ranks']??'', $rank);
}
function csStoreCanBuyCategory($category,$user){
    $rank=isset($user['user_rank'])?(int)$user['user_rank']:0;
    return isset($category['is_enabled']) && (int)$category['is_enabled']===1 && (int)($category['is_deleted']??0)===0 && csStoreRankAllowed($category['buy_ranks']??'', $rank);
}
function csStoreCanViewProduct($product,$user){
    $rank=isset($user['user_rank'])?(int)$user['user_rank']:0;
    if(isset($product['category_view_ranks']) && !csStoreRankAllowed($product['category_view_ranks'],$rank)) return false;
    return csStoreRankAllowed($product['view_ranks']??'', $rank);
}
function csStoreCanBuyProduct($product,$user){
    $rank=isset($user['user_rank'])?(int)$user['user_rank']:0;
    if(isset($product['category_buy_ranks']) && !csStoreRankAllowed($product['category_buy_ranks'],$rank)) return false;
    if($rank<(int)$product['min_rank']) return false;
    return csStoreRankAllowed($product['buy_ranks']??'', $rank);
}
function csStoreProductIsFree($product,$user){
    $rank=isset($user['user_rank'])?(int)$user['user_rank']:0;$uid=isset($user['user_id'])?(int)$user['user_id']:0;
    if((int)$product['is_free']===1 || (int)$product['price']===0) return true;
    if(csStoreUserListed($product['free_users'],$uid)) return true;
    if(trim((string)$product['free_ranks'])!=='' && csStoreRankAllowed($product['free_ranks'],$rank)) return true;
    return false;
}
function csStoreApplyProduct($product,$value='',$customText='',$font='',$weight=''){
    global $mysqli,$data;
    $categoryId=(string)$product['category_id'];
    $cat=function_exists('csStoreServiceType')?csStoreServiceType($categoryId):$categoryId;
    $uid=(int)$data['user_id']; $room=(int)$data['user_roomid'];
    $key=csStoreEffectKey($categoryId,$product); if($key==='') return false;
    $value=trim((string)$value); if($value==='') $value=(string)$product['effect_value'];
    $meta=array();
    if($cat==='name_banner' || $cat==='message_banner'){
        $img=basename((string)($product['product_image']??''));
        $base=__DIR__.'/../files/products/'.$img;
        if($img==='' || !is_file($base) || is_link($base) || !@getimagesize($base)) return false;
        if($cat==='name_banner'){
          $height=30;$maxWidth=240;$offset=0;
          $bannerSettings=$mysqli->prepare('SELECT height_px,max_width_px,name_offset_y FROM cs_store_name_banners WHERE product_id=? AND is_enabled=1 LIMIT 1');
          if($bannerSettings){$bannerPid=(int)$product['product_id'];$bannerSettings->bind_param('i',$bannerPid);$bannerSettings->execute();$bannerQ=$bannerSettings->get_result();$bannerRow=$bannerQ?$bannerQ->fetch_assoc():null;$bannerSettings->close();if($bannerRow){$height=max(16,min(80,(int)$bannerRow['height_px']));$maxWidth=max(80,min(400,(int)$bannerRow['max_width_px']));$offset=max(-30,min(30,(int)$bannerRow['name_offset_y']));}}
          $meta=array('banner'=>'addons/chat_store/files/products/'.$img,'mode'=>'banner','banner_height'=>$height,'banner_max_width'=>$maxWidth,'banner_offset_y'=>$offset);
        }else{$meta=array('message_banner'=>'addons/chat_store/files/products/'.$img);}
    }
    if($key==='photo_frame'){
        if(!in_array($cat,array('vip_frames','standard_frames'),true))return false;
        $parts=csStoreFrameParts($value);if(!$parts || $parts['pool']!==($cat==='vip_frames'?'vip':'standard'))return false;
        $stored=$parts['pool'].':'.$parts['name'];
        $frameSave=$mysqli->prepare("UPDATE boom_users SET photo_frame=? WHERE user_id=? LIMIT 1");if(!$frameSave)return false;$frameSave->bind_param('si',$stored,$uid);$frameOK=$frameSave->execute();$frameSave->close();if(!$frameOK)return false;
        $pid=(int)$product['product_id'];$now=time();$expiry=0;
        $order=$mysqli->prepare("SELECT expires_at FROM cs_store_orders WHERE user_id=? AND product_id=? AND order_status=1 LIMIT 1");if($order){$order->bind_param('ii',$uid,$pid);$order->execute();$oq=$order->get_result();$orow=$oq?$oq->fetch_assoc():null;if($orow)$expiry=(int)$orow['expires_at'];$order->close();}
        $frameMeta=array('pool'=>$parts['pool'],'name'=>$parts['name']);
        $frameLocations=csStoreProductLocations($pid);
        if($frameLocations){$allowedLocations=csStoreAvailableLocations($cat);$normalized=array();foreach($allowedLocations as $locationKey=>$locationLabel)$normalized[$locationKey]=!empty($frameLocations[$locationKey]);$frameMeta['locations']=$normalized;}
        $metaJson=json_encode($frameMeta,JSON_UNESCAPED_SLASHES);
        $effect=$mysqli->prepare("INSERT INTO cs_store_effects(user_id,effect_key,product_id,expires_at,category_id,effect_value,effect_meta,updated_at) VALUES(?,'photo_frame',?,?,?,?,?,?) ON DUPLICATE KEY UPDATE product_id=VALUES(product_id),expires_at=VALUES(expires_at),category_id=VALUES(category_id),effect_value=VALUES(effect_value),effect_meta=VALUES(effect_meta),updated_at=VALUES(updated_at)");
        if(!$effect)return false;$effect->bind_param('iiisssi',$uid,$pid,$expiry,$categoryId,$stored,$metaJson,$now);$effectOK=$effect->execute();$effect->close();return $effectOK;
    }
    if(in_array($cat,array('userlist_glow','chat_colors','mood_color','private_box_color'),true)){
        $css=csStoreValidCssValue($value); if($css===false) return false; $value=$css;
    }
    if($cat==='name_colors'){
        $css=csStoreValidCssValue($value);
        if($css!==false)$value=$css;
        elseif(csStoreAssetClassExists('name_colors',$value))$meta['class']=$value;
        else return false;
    }
    if($cat==='text_colors'){
        $css=csStoreValidCssValue($value);
        if($css!==false){$value=$css;}
        else if(preg_match('/^(?:ncolor|n2color|n3color|bcolor|bgradd|bgcolor|bg2color|bgif)[1-9][0-9]?$/',$value)){
          if(!csStoreAssetClassExists('text_colors',$value))return false;
        }else{return false;}
    }
    if($cat==='fancy_name'){
        if(csStoreAssetClassExists('fancy_name',$value)) $meta['class']=$value;
        else {$css=csStoreValidCssValue($value);if($css===false)return false;$value=$css;}
    }
    if($cat==='ANO_chat_colors'){
        $css=csStoreValidCssValue($value); if($css===false) return false; $value=$css;
    }
    if($cat==='nick_styles' && !preg_match('/^(nbgif|nbackgif)([0-9]{1,3})$/',$value)){
        $css=csStoreValidCssValue($value);if($css===false)return false;$value=$css;
    }
    $nameFont='';
    if(preg_match('/^bnfont(?:[1-9]|1[0-9]|20)$/',$font)) $nameFont=$font;
    if($cat==='name_colors'){if(isset($meta['class']))$meta=array('class'=>$meta['class'],'mode'=>'class','font'=>$nameFont);else $meta=array('color'=>$value,'mode'=>'color','font'=>$nameFont);}
    if($cat==='fancy_name'){
        if(strlen($customText)>80) return false;
        if(csStoreAssetClassExists('fancy_name',$value)) $meta=array('class'=>$value,'mode'=>'class','text'=>$customText,'font'=>$nameFont);
        else $meta=array('background'=>$value,'mode'=>'gradient','text'=>$customText,'font'=>$nameFont);
    }
    if($cat==='nick_styles'){
        if(preg_match('/^(nbgif|nbackgif)([0-9]{1,3})$/',$value,$m)){
          $gif=__DIR__.'/../files/integrated_assets/Nick_Styles/images/'.$m[2].'.gif';
          if(!is_file($gif) || is_link($gif) || !csStoreAssetClassExists('nick_styles',$value)) return false;
          $meta=array('mode'=>$m[1]==='nbgif'?'gif_text':'gif_bg','class'=>$value,'font'=>$nameFont);
        }else{
          $css=csStoreValidCssValue($value);if($css===false)return false;
          $meta=array('background'=>$value,'mode'=>'style','font'=>$nameFont);
        }
    }
    if($cat==='userlist_glow') $meta=array('color'=>$value);
    if($cat==='text_colors'){
        if(!is_string(csStoreValidCssValue($value))){if(!csStoreAssetClassExists('text_colors',$value))return false;$meta['class']=$value;$value='';}
        $allowedFonts=array('','bfont1','bfont2','bfont3','bfont4','bfont5','bfont6','bfont7','bfont8','bfont9','bfont10','bfont11','bfont12','bfont13','bfont14','bfont15','bfont16','bfont17','bfont18','bfont19','bfont20');
        $allowedWeights=array('','ital','bold','boldital','heavybold','heavyital');
        if(!in_array($font,$allowedFonts,true)) $font='';
        if(!in_array($weight,$allowedWeights,true)) $weight='';
        $meta['color']=$value;$meta['font']=$font;$meta['weight']=$weight;
    }
    if($cat==='chat_colors' || $cat==='ANO_chat_colors') $meta=array('background'=>$value);
    if($cat==='mood_color'){
        if(strlen($customText)>80) return false;
        $meta=array('color'=>$value);if($customText!=='')$meta['text']=$customText;
    }
    if($cat==='AA_room_style' || $cat==='ex_room_style'){
        if(!preg_match('/^[ab]_custom(?:[1-9]|1[0-5])$/',$value)) return false;
        $group=$cat==='AA_room_style'?'AA_room_style':'ex_room_style';
        $cssName=substr($value,2).'.css';
        $full=__DIR__.'/../files/integrated_assets/'.$group.'/'.$cssName;
        if(!is_file($full) || is_link($full)) return false;
        $meta=array('css'=>'addons/chat_store/files/integrated_assets/'.$group.'/'.$cssName,'group'=>$group,'file'=>$cssName);
    }
    if($cat==='private_bg'){
        if(!empty($product['product_image'])) $meta=array('image'=>'addons/chat_store/files/products/'.basename($product['product_image']));
        else if($value==='upload') return true; // purchase unlocks the member's own upload field.
        else return false;
    }
    if($cat==='private_box_color') $meta=array('color'=>$value,'slot'=>(string)$product['effect_slot']);
    $pid=(int)$product['product_id']; $now=time();
    $expiry=0;$ord=$mysqli->prepare("SELECT expires_at FROM cs_store_orders WHERE user_id=? AND product_id=? AND order_status=1 LIMIT 1");
    if($ord){$ord->bind_param('ii',$uid,$pid);$ord->execute();$orq=$ord->get_result();$orr=$orq?$orq->fetch_assoc():null;if($orr)$expiry=(int)$orr['expires_at'];$ord->close();}
    $locations=function_exists('csStoreProductLocations')?csStoreProductLocations($pid):array();
    if($locations){$availableLocations=function_exists('csStoreAvailableLocations')?csStoreAvailableLocations($cat):array();$normalizedLocations=array();foreach($availableLocations as $locationKey=>$locationLabel)$normalizedLocations[$locationKey]=!empty($locations[$locationKey]);$meta['locations']=$normalizedLocations;}
    $metaJson=json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if($key==='room_appearance'){
        $st=$mysqli->prepare("INSERT INTO cs_store_room_effects(room_id,owner_id,expires_at,effect_key,product_id,category_id,effect_value,effect_meta,updated_at) VALUES(?,?,?,'room_appearance',?,?,?,?,?) ON DUPLICATE KEY UPDATE owner_id=VALUES(owner_id),expires_at=VALUES(expires_at),product_id=VALUES(product_id),category_id=VALUES(category_id),effect_value=VALUES(effect_value),effect_meta=VALUES(effect_meta),updated_at=VALUES(updated_at)");
        if(!$st) return false; $st->bind_param('iiiisssi',$room,$uid,$expiry,$pid,$categoryId,$value,$metaJson,$now); $ok=$st->execute(); $st->close();
        if($ok) $mysqli->query("UPDATE boom_users SET user_action=user_action+1 WHERE user_roomid='".(int)$room."'");
        return $ok;
    }
    $st=$mysqli->prepare("INSERT INTO cs_store_effects(user_id,effect_key,product_id,expires_at,category_id,effect_value,effect_meta,updated_at) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE product_id=VALUES(product_id),expires_at=VALUES(expires_at),category_id=VALUES(category_id),effect_value=VALUES(effect_value),effect_meta=VALUES(effect_meta),updated_at=VALUES(updated_at)");
    if(!$st) return false; $st->bind_param('isiisssi',$uid,$key,$pid,$expiry,$categoryId,$value,$metaJson,$now); $ok=$st->execute(); $st->close();
    return $ok;
}
function csStoreEmbeddedSections(){
    // Single source of truth for the four original service systems embedded in the store.
    return array(
      'purchase_store'=>array('slug'=>'purchase_store','label'=>'إدارة الباقات والشراء','path'=>'addons/chat_store/modules/purchase_store/system/config.php'),
      'service_purchase'=>array('slug'=>'service_purchase','label'=>'إدارة عروض الخدمات وواتساب','path'=>'addons/chat_store/modules/service_purchase/system/config.php'),
      'vip_membership'=>array('slug'=>'vip','label'=>'إدارة عروض وعضويات VIP','path'=>'addons/chat_store/modules/vip/system/config.php'),
      'aps_profile'=>array('slug'=>'aps_store_gold','label'=>'إدارة خدمات الملف الشخصي','path'=>'addons/chat_store/modules/aps_store_gold/system/config.php')
    );
}

function csStoreCategories(){
    global $mysqli; $out=array(); $q=$mysqli->query("SELECT * FROM cs_store_categories WHERE is_deleted=0 ORDER BY sort_order,category_id");
    if($q){while($r=$q->fetch_assoc())$out[]=$r;} return $out;
}

function csStoreEffectIsActive($uid,$product,$roomId=0){
    global $mysqli;
    $key=csStoreEffectKey($product['category_id'],$product);
    if($key==='')return false;
    if($key==='room_appearance'){
      $roomId=(int)$roomId;if($roomId<1)return false;
      $now=time();$st=$mysqli->prepare("SELECT product_id FROM cs_store_room_effects WHERE room_id=? AND effect_key='room_appearance' AND (expires_at=0 OR expires_at>?) LIMIT 1");
      if(!$st)return false;$st->bind_param('ii',$roomId,$now);$st->execute();$r=$st->get_result();$row=$r?$r->fetch_assoc():null;$st->close();
      return $row && (int)$row['product_id']===(int)$product['product_id'];
    }
    $now=time();$st=$mysqli->prepare("SELECT product_id FROM cs_store_effects WHERE user_id=? AND effect_key=? AND (expires_at=0 OR expires_at>?) LIMIT 1");
    if(!$st)return false;$uid=(int)$uid;$st->bind_param('isi',$uid,$key,$now);$st->execute();$r=$st->get_result();$row=$r?$r->fetch_assoc():null;$st->close();
    return $row && (int)$row['product_id']===(int)$product['product_id'];
}

function csStoreUserOwns($uid,$pid){
    global $mysqli;
    $uid=(int)$uid;$pid=(int)$pid;$now=time();
    $q=$mysqli->query("SELECT order_id FROM cs_store_orders WHERE user_id='$uid' AND product_id='$pid' AND order_status=1 AND (expires_at=0 OR expires_at>'$now') LIMIT 1");
    if($q && $q->num_rows>0)return true;
    $cat=csStoreProductCategory($pid);
    return $cat!=='' && function_exists('csStoreSubscriptionAllows') && csStoreSubscriptionAllows($uid,$pid,$cat);
}
function csStoreProductCategory($pid){ global $mysqli; $pid=(int)$pid; $q=$mysqli->query("SELECT category_id FROM cs_store_products WHERE product_id='{$pid}' LIMIT 1"); if($q && $q->num_rows){$r=$q->fetch_assoc();return (string)$r['category_id'];}return ''; }
}
require_once __DIR__.'/subscription_engine.php';
?>
