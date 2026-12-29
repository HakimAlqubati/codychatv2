<?php
$load_addons = 'store';
require(__DIR__ . '/../../../system/config_addons.php');

function storeActionAdminData(){
    global $mysqli, $setting, $data;
    if (!storeAdminCan('view')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية مشاهدة إدارة المتجر'),403);

    $access = array(
        'dashboard'=>storeAdminCan('view'),
        'store'=>storeAdminCan('settings'),
        'categories'=>storeAdminCan('categories'),
        'packages'=>storeAdminCan('packages'),
        'reorder'=>storeAdminCan('categories') || storeAdminCan('packages'),
        'design'=>storeAdminCan('design'),
        'payments'=>storeAdminCan('payments'),
        'gifts'=>storeAdminCan('gifts'),
        'permissions'=>storeAdminCan('permissions'),
        'orders'=>storeAdminCan('orders'),
        'integrations'=>storeAdminCan('integrations'),
        'logs'=>storeAdminCan('logs'),
        'admins'=>storeAdminCan('admins')
    );

    $allSettings = storeSettings(true);
    $settings = array();
    if ($access['store']) {
        foreach (array('store_enabled','menu_enabled','menu_label','page_title','page_description','my_purchases_enabled','my_purchases_cash_enabled','my_purchases_wallet_enabled','menu_icon','menu_icon_color','menu_position','menu_visible_ranks','page_access_ranks','default_currency','show_currency_pair','currency_pair_rate') as $key) {
            if (array_key_exists($key,$allSettings)) $settings[$key] = $allSettings[$key];
        }
    }
    if ($access['design']) {
        $settings['store_appearance'] = storeNormalizeAppearance(isset($allSettings['store_appearance']) ? $allSettings['store_appearance'] : 'basic');
        $settings['font_family'] = isset($allSettings['font_family']) ? $allSettings['font_family'] : 'Almarai, Tahoma, Arial, sans-serif';
        $settings['design'] = isset($allSettings['design']) && is_array($allSettings['design']) ? $allSettings['design'] : array();
    }
    if ($access['gifts']) {
        foreach (array('gift_enabled','gift_daily_limit','gift_monthly_limit','gift_wait_minutes','prevent_self_gift','gift_allow_nonfriend') as $key) {
            if (array_key_exists($key,$allSettings)) $settings[$key] = $allSettings[$key];
        }
    }
    if ($access['permissions']) $settings['show_tabs'] = isset($allSettings['show_tabs']) && is_array($allSettings['show_tabs']) ? $allSettings['show_tabs'] : array();
    if ($access['admins']) $settings['admin_permissions'] = isset($allSettings['admin_permissions']) && is_array($allSettings['admin_permissions']) ? $allSettings['admin_permissions'] : array();

    $categories = array();
    $packages = array();
    $methods = array();
    $orders = array();
    $logs = array();
    $recordStats = array();

    $needCategories = $access['categories'] || $access['packages'] || $access['reorder'];
    $needPackages = $access['packages'] || $access['reorder'];
    if ($needCategories) {
        $q = $mysqli->query("SELECT * FROM boom_store_categories WHERE deleted=0 ORDER BY sort_order ASC,id ASC");
        if ($q) while ($r = $q->fetch_assoc()) {
            $r['config'] = storeJsonDecode($r['config_json'],array());
            unset($r['config_json']);
            $categories[] = $r;
        }
    }
    if ($needPackages) {
        $q = $mysqli->query("SELECT * FROM boom_store_packages ORDER BY category_slug ASC,sort_order ASC,id ASC");
        if ($q) while ($r = $q->fetch_assoc()) {
            $r['config'] = storeJsonDecode($r['config_json'],array());
            unset($r['config_json']);
            $packages[] = $r;
        }
    }
    if ($access['payments']) $methods = storeMethodRows();
    if ($access['orders']) {
        $q = $mysqli->query("SELECT o.*,u.user_name AS buyer_name,ru.user_name AS recipient_name,p.name AS package_name FROM boom_store_orders o LEFT JOIN boom_users u ON u.user_id=o.user_id LEFT JOIN boom_users ru ON ru.user_id=o.recipient_id LEFT JOIN boom_store_packages p ON p.id=o.package_id ORDER BY o.id DESC LIMIT 300");
        if ($q) while ($r = $q->fetch_assoc()) {
            $r['snapshot'] = storeJsonDecode($r['package_snapshot'],array());
            unset($r['package_snapshot']);
            $orders[] = $r;
        }
    }
    if ($access['logs']) {
        $q = $mysqli->query("SELECT l.*,u.user_name AS admin_name FROM boom_store_logs l LEFT JOIN boom_users u ON u.user_id=l.admin_id ORDER BY l.id DESC LIMIT 200");
        if ($q) while ($r = $q->fetch_assoc()) {
            $r['before'] = storeJsonDecode($r['before_json'],array());
            $r['after'] = storeJsonDecode($r['after_json'],array());
            unset($r['before_json'],$r['after_json']);
            $logs[] = $r;
        }
        foreach (array('orders'=>'boom_store_orders','logs'=>'boom_store_logs','outbox'=>'boom_store_outbox') as $key=>$table) {
            $count = $mysqli->query("SELECT COUNT(*) AS c FROM $table");
            $recordStats[$key] = $count ? (int)$count->fetch_assoc()['c'] : 0;
        }
        $pending = $mysqli->query("SELECT COUNT(*) AS c FROM boom_store_outbox WHERE delivered=0");
        $recordStats['outbox_pending'] = $pending ? (int)$pending->fetch_assoc()['c'] : 0;
        $recordStats['outbox_delivered'] = max(0,$recordStats['outbox']-$recordStats['outbox_pending']);
        $walletLog = $mysqli->query("SELECT COUNT(*) AS c FROM boom_console WHERE ctype='custom' AND ctext LIKE 'عملية متجر CodyChat:%'");
        $recordStats['wallet_console'] = $walletLog ? (int)$walletLog->fetch_assoc()['c'] : 0;
        $cash = $mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE payment_method='cash'");
        $recordStats['cash_orders'] = $cash ? (int)$cash->fetch_assoc()['c'] : 0;
        $wallet = $mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE payment_method IN ('gold','ruby')");
        $recordStats['wallet_orders'] = $wallet ? (int)$wallet->fetch_assoc()['c'] : 0;
    }

    $summary = array('categories'=>0,'packages'=>0,'enabled_packages'=>0,'hidden_packages'=>0,'disabled_packages'=>0);
    $catCount = $mysqli->query("SELECT COUNT(*) AS c FROM boom_store_categories WHERE deleted=0");
    $pkgCount = $mysqli->query("SELECT COUNT(*) AS c FROM boom_store_packages");
    $summary['categories'] = $catCount ? (int)$catCount->fetch_assoc()['c'] : 0;
    $summary['packages'] = $pkgCount ? (int)$pkgCount->fetch_assoc()['c'] : 0;
    $pkgState = $mysqli->query("SELECT SUM(visible=1 AND enabled=1) AS enabled_count,SUM(visible=0) AS hidden_count,SUM(visible=1 AND enabled=0) AS disabled_count FROM boom_store_packages");
    if ($pkgState) {
        $ps = $pkgState->fetch_assoc();
        $summary['enabled_packages'] = (int)$ps['enabled_count'];
        $summary['hidden_packages'] = (int)$ps['hidden_count'];
        $summary['disabled_packages'] = (int)$ps['disabled_count'];
    }
    $sales = $mysqli->query("SELECT COUNT(*) AS total, SUM(payment_status='pending') AS pending, SUM(payment_status='paid' AND execution_status='completed') AS completed, SUM(is_gift=1 AND execution_status='completed') AS gifts, SUM(payment_status='pending' OR execution_status='failed') AS open_orders, SUM(payment_status='paid' AND payment_method='cash') AS cash_count, SUM(payment_status='paid' AND payment_method='gold') AS gold_count, SUM(payment_status='paid' AND payment_method='ruby') AS ruby_count, SUM(CASE WHEN payment_status='paid' AND payment_method='cash' AND currency='USD' THEN price_amount ELSE 0 END) AS usd_sales, SUM(CASE WHEN payment_status='paid' AND payment_method='cash' AND currency='SAR' THEN price_amount ELSE 0 END) AS sar_sales, SUM(CASE WHEN payment_status='paid' AND payment_method='cash' THEN price_amount ELSE 0 END) AS sales FROM boom_store_orders");
    if ($sales && $sales->num_rows) $summary = array_merge($summary,$sales->fetch_assoc());

    $rankOptions = array();
    $roomRankOptions = array();
    $needRanks = $access['store'] || $access['categories'] || $access['packages'] || $access['payments'] || $access['gifts'] || $access['permissions'] || $access['admins'] || $access['integrations'];
    if ($needRanks) {
        foreach (rankList() as $rank) {
            if ($rank === 69 || $rank === 999) continue;
            $rankOptions[] = array('value'=>(int)$rank,'label'=>rankTitle($rank));
        }
        foreach (roomRankList() as $rank) {
            if ($rank === 0 || $rank === 9) continue;
            $roomRankOptions[] = array('value'=>(int)$rank,'label'=>roomRankTitle($rank));
        }
    }

    $assignableRanks = array();
    $assignablePermissions = array();
    if ($access['admins']) {
        $isAddonManager = function_exists('canManageAddons') && canManageAddons();
        $actorRank = (int)$data['user_rank'];
        foreach (rankList() as $rank) {
            if ($rank <= 0 || $rank === 69 || $rank === 999 || $rank >= $actorRank) continue;
            $assignableRanks[] = array('value'=>(int)$rank,'label'=>rankTitle($rank));
        }
        $permissionKeys = array('view','settings','categories','packages','design','payments','gifts','permissions','integrations','orders','logs','admins','manage_all');
        if ($isAddonManager) {
            $assignablePermissions = $permissionKeys;
        } else {
            $currentMap = isset($allSettings['admin_permissions'][(string)$actorRank]) && is_array($allSettings['admin_permissions'][(string)$actorRank]) ? $allSettings['admin_permissions'][(string)$actorRank] : array();
            foreach ($permissionKeys as $key) {
                if ($key === 'manage_all' || $key === 'admins') continue;
                if (!empty($currentMap[$key])) $assignablePermissions[] = $key;
            }
        }
    }

    $icons = ($access['categories'] || $access['packages'] || $access['payments'] || $access['design']) ? storeIconFiles() : array();
    $fonts = $access['design'] ? storeFontFiles() : array();
    storeJsonResponse(array(
        'ok'=>1,
        'access'=>$access,
        'settings'=>$settings,
        'categories'=>$categories,
        'packages'=>$packages,
        'methods'=>$methods,
        'orders'=>$orders,
        'logs'=>$logs,
        'summary'=>$summary,
        'record_stats'=>$recordStats,
        'rank_options'=>$rankOptions,
        'room_rank_options'=>$roomRankOptions,
        'assignable_ranks'=>$assignableRanks,
        'assignable_permissions'=>$assignablePermissions,
        'icons'=>$icons,
        'fonts'=>$fonts,
        'admin_rank'=>(int)$data['user_rank'],
        'is_addon_manager'=>function_exists('canManageAddons') && canManageAddons() ? 1 : 0,
        'system_level_enabled'=>isset($setting['use_level'])?(int)$setting['use_level']:0
    ));
}

function storeActionSearchOrders($payload){
    global $mysqli;
    if (!storeAdminCan('orders')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية البحث في الطلبات'),403);
    $term=trim((string)(isset($payload['query'])?$payload['query']:''));
    if($term==='') storeJsonResponse(array('ok'=>1,'orders'=>array(),'message'=>'أدخل رقم الطلب أو اسم العضو أو معرّفه'));
    if(mb_strlen($term,'UTF-8')>120) $term=mb_substr($term,0,120,'UTF-8');
    $like='%'.$term.'%';
    $sql="SELECT o.*,u.user_name AS buyer_name,ru.user_name AS recipient_name,p.name AS package_name
          FROM boom_store_orders o
          LEFT JOIN boom_users u ON u.user_id=o.user_id
          LEFT JOIN boom_users ru ON ru.user_id=o.recipient_id
          LEFT JOIN boom_store_packages p ON p.id=o.package_id
          WHERE o.order_no LIKE ? OR u.user_name LIKE ? OR ru.user_name LIKE ?
             OR CAST(o.user_id AS CHAR) LIKE ? OR CAST(o.recipient_id AS CHAR) LIKE ?
             OR p.name LIKE ? OR o.payment_reference LIKE ?
          ORDER BY o.id DESC LIMIT 500";
    $st=$mysqli->prepare($sql);
    if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز البحث عن الطلبات'),500);
    $st->bind_param('sssssss',$like,$like,$like,$like,$like,$like,$like);
    if(!$st->execute()){ $st->close(); storeJsonResponse(array('ok'=>0,'message'=>'تعذر تنفيذ البحث عن الطلبات'),500); }
    $rs=$st->get_result(); $rows=array();
    if($rs) while($r=$rs->fetch_assoc()){
        $r['snapshot']=storeJsonDecode($r['package_snapshot'],array());
        unset($r['package_snapshot']);
        $rows[]=$r;
    }
    $st->close();
    storeJsonResponse(array('ok'=>1,'orders'=>$rows,'count'=>count($rows)));
}

function storeCleanRanks($value){
    if(!is_array($value)) return array();
    $out=array(); foreach($value as $v){ if(is_numeric($v)) $out[]=(int)$v; }
    return array_values(array_unique($out));
}
function storeAdminSaveSettings($payload){
    global $mysqli, $data;
    $generalKeys = array('store_enabled','menu_enabled','menu_label','page_title','page_description','my_purchases_enabled','my_purchases_cash_enabled','my_purchases_wallet_enabled','menu_icon','menu_icon_color','menu_position','default_currency','show_currency_pair','currency_pair_rate','menu_visible_ranks','page_access_ranks');
    $giftKeys = array('gift_enabled','gift_daily_limit','gift_monthly_limit','gift_wait_minutes','prevent_self_gift','gift_allow_nonfriend');
    $hasGeneral = (bool)array_intersect($generalKeys,array_keys($payload));
    $hasGifts = (bool)array_intersect($giftKeys,array_keys($payload));
    $hasTabs = array_key_exists('show_tabs',$payload);
    $hasDesign = array_key_exists('design',$payload) || array_key_exists('font_family',$payload) || array_key_exists('store_appearance',$payload) || !empty($payload['reset_design']);
    $hasAdmins = array_key_exists('admin_permissions',$payload) || array_key_exists('admin_ranks',$payload);

    if ($hasGeneral && !storeAdminCan('settings')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إعدادات صفحة المتجر والقائمة'),403);
    if ($hasGifts && !storeAdminCan('gifts')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إعدادات الإهداء'),403);
    if ($hasTabs && !storeAdminCan('permissions')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية التحكم في ظهور التبويبات'),403);
    if ($hasDesign && !storeAdminCan('design')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية تعديل التصميم'),403);
    if ($hasAdmins && !storeAdminCan('admins')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إدارة مسؤولي المتجر'),403);
    if (!$hasGeneral && !$hasGifts && !$hasTabs && !$hasDesign && !$hasAdmins) storeJsonResponse(array('ok'=>0,'message'=>'لا توجد إعدادات مسموح بحفظها'),400);

    $old = storeSettings(true);
    $settings = $old;
    foreach (array_merge($generalKeys,$giftKeys) as $key) {
        if (array_key_exists($key,$payload)) $settings[$key] = $payload[$key];
    }
    foreach (array('store_enabled','menu_enabled','show_currency_pair','gift_enabled','prevent_self_gift','gift_allow_nonfriend','my_purchases_enabled','my_purchases_cash_enabled','my_purchases_wallet_enabled') as $key) {
        if (array_key_exists($key,$settings)) $settings[$key] = !empty($settings[$key]) ? 1 : 0;
    }

    $settings['menu_label'] = trim(mb_substr((string)(isset($settings['menu_label'])?$settings['menu_label']:'المتجر'),0,60,'UTF-8'));
    if ($settings['menu_label'] === '') $settings['menu_label'] = 'المتجر';
    $settings['page_title'] = trim(mb_substr((string)(isset($settings['page_title'])?$settings['page_title']:'المتجر'),0,60,'UTF-8'));
    if ($settings['page_title'] === '') $settings['page_title'] = 'المتجر';
    $settings['page_description'] = trim(mb_substr((string)(isset($settings['page_description'])?$settings['page_description']:''),0,240,'UTF-8'));
    $settings['menu_icon'] = storeIconExists((string)(isset($settings['menu_icon'])?$settings['menu_icon']:'')) ? (string)$settings['menu_icon'] : preg_replace('/[^a-z0-9\- ]/i','',(string)$settings['menu_icon']);
    $settings['menu_icon_color'] = preg_match('/^#[0-9a-f]{6}$/i',(string)$settings['menu_icon_color']) ? $settings['menu_icon_color'] : '#7C3AED';
    $settings['menu_position'] = max(0,min(30,(int)$settings['menu_position']));
    $settings['default_currency'] = in_array($settings['default_currency'],array('SAR','USD'),true) ? $settings['default_currency'] : 'SAR';
    $settings['currency_pair_rate'] = max(0,min(1000000,(float)$settings['currency_pair_rate']));
    foreach (array('gift_daily_limit','gift_monthly_limit','gift_wait_minutes') as $key) $settings[$key] = max(0,min(100000,(int)$settings[$key]));

    if (isset($payload['page_access_ranks'])) $settings['page_access_ranks'] = storeCleanRanks($payload['page_access_ranks']);
    if (isset($payload['menu_visible_ranks'])) $settings['menu_visible_ranks'] = storeCleanRanks($payload['menu_visible_ranks']);
    if ($hasTabs) $settings['show_tabs'] = is_array($payload['show_tabs']) ? array_values(array_intersect($payload['show_tabs'],array('memberships','coins','gems','levels','likes'))) : array();

    if ($hasDesign) {
        if (array_key_exists('store_appearance',$payload)) {
            $settings['store_appearance'] = storeNormalizeAppearance($payload['store_appearance']);
        }
        if (!empty($payload['reset_design'])) {
            $settings['design'] = array();
            $settings['font_family'] = 'Almarai, Tahoma, Arial, sans-serif';
        } else {
            $design = isset($settings['design']) && is_array($settings['design']) ? $settings['design'] : array();
            $incoming = isset($payload['design']) && is_array($payload['design']) ? $payload['design'] : array();
            $colorKeys = array('page_bg','card_bg','border_color','text_color','price_color','glow_color');
            foreach ($colorKeys as $key) if (isset($incoming[$key])) $design[$key] = preg_match('/^#[0-9a-f]{6}$/i',(string)$incoming[$key]) ? strtoupper($incoming[$key]) : (isset($design[$key])?$design[$key]:'#7C3AED');
            $numberRanges = array('card_radius'=>array(8,32),'max_width'=>array(320,700),'package_name_size'=>array(9,24),'package_desc_size'=>array(8,18));
            foreach ($numberRanges as $key=>$range) {
                if (isset($incoming[$key])) {
                    $value = (float)$incoming[$key];
                    $design[$key] = max($range[0],min($range[1],$value));
                }
            }
            // Keep the exact locally bundled Almarai weights; never collapse 300/800 into 400/700.
            $supportedFontWeights = array(300,400,700,800);
            foreach (array('heading_weight','body_weight','price_weight') as $key) {
                if (isset($incoming[$key]) && is_numeric($incoming[$key])) {
                    $value = (float)$incoming[$key];
                    $weight = (int)$value;
                    if ($value === (float)$weight && in_array($weight,$supportedFontWeights,true)) {
                        $design[$key] = $weight;
                    }
                }
            }
            $settings['design'] = $design;
            if (array_key_exists('font_family',$payload)) {
                $font = trim((string)$payload['font_family']);
                $settings['font_family'] = preg_match('/^[a-zA-Z0-9 ,"\'_\-]{1,120}$/',$font) ? $font : 'Almarai, Tahoma, Arial, sans-serif';
            }
        }
    }

    if ($hasAdmins) {
        if (!array_key_exists('admin_ranks',$payload) || !is_array($payload['admin_ranks']) || !array_key_exists('admin_permissions',$payload) || !is_array($payload['admin_permissions'])) {
            storeJsonResponse(array('ok'=>0,'message'=>'يجب إرسال قائمة الرتب وصلاحياتها معاً'),400);
        }
        $isAddonManager = function_exists('canManageAddons') && canManageAddons();
        $actorRank = (int)$data['user_rank'];
        $actorMap = isset($old['admin_permissions'][(string)$actorRank]) && is_array($old['admin_permissions'][(string)$actorRank]) ? $old['admin_permissions'][(string)$actorRank] : array();
        $selectedRanks = storeCleanRanks(isset($payload['admin_ranks'])?$payload['admin_ranks']:array());
        $validTargets = array();
        foreach (rankList() as $rank) {
            if ($rank <= 0 || $rank === 69 || $rank === 999 || $rank >= $actorRank) continue;
            $validTargets[] = (int)$rank;
        }
        foreach ($selectedRanks as $rank) {
            if (!in_array($rank,$validTargets,true)) storeJsonResponse(array('ok'=>0,'message'=>'لا يمكن تعيين صلاحيات لهذه الرتبة أو أنها أعلى من رتبتك'),403);
        }
        $permissionKeys = array('view','settings','categories','packages','design','payments','gifts','permissions','integrations','orders','logs','admins','manage_all');
        $submitted = isset($payload['admin_permissions']) && is_array($payload['admin_permissions']) ? $payload['admin_permissions'] : array();
        $nextPermissions = isset($old['admin_permissions']) && is_array($old['admin_permissions']) ? $old['admin_permissions'] : array();
        foreach ($validTargets as $rank) unset($nextPermissions[(string)$rank]);
        foreach ($selectedRanks as $rank) {
            $requested = isset($submitted[(string)$rank]) && is_array($submitted[(string)$rank]) ? $submitted[(string)$rank] : array();
            $clean = array();
            foreach ($permissionKeys as $permission) {
                if (empty($requested[$permission])) continue;
                if (!$isAddonManager && ($permission==='manage_all' || $permission==='admins' || empty($actorMap[$permission]))) {
                    storeJsonResponse(array('ok'=>0,'message'=>'لا يمكنك منح صلاحية لا تمتلكها أو تفويض إدارة المسؤولين/كل الصلاحيات'),403);
                }
                $clean[$permission] = 1;
            }
            if (!empty($clean)) $nextPermissions[(string)$rank] = $clean;
        }
        $settings['admin_permissions'] = $nextPermissions;
    }

    $json = json_encode($settings,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    $now = time();
    $stmt = $mysqli->prepare("INSERT INTO boom_store_settings (id,settings_json,updated_at) VALUES (1,?,?) ON DUPLICATE KEY UPDATE settings_json=VALUES(settings_json),updated_at=VALUES(updated_at)");
    if (!$stmt) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز حفظ الإعدادات'),500);
    $stmt->bind_param('si',$json,$now);
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ الإعدادات'),500);
    storeAudit('save_settings','settings',1,$old,$settings);
    $responseSettings = array();
    if (storeAdminCan('settings')) {
        foreach (array('store_enabled','menu_enabled','menu_label','page_title','page_description','my_purchases_enabled','my_purchases_cash_enabled','my_purchases_wallet_enabled','menu_icon','menu_icon_color','menu_position','default_currency','show_currency_pair','currency_pair_rate','menu_visible_ranks','page_access_ranks') as $key) {
            if (array_key_exists($key,$settings)) $responseSettings[$key] = $settings[$key];
        }
    }
    if (storeAdminCan('design')) $responseSettings['store_appearance'] = storeNormalizeAppearance(isset($settings['store_appearance']) ? $settings['store_appearance'] : 'basic');
    if (storeAdminCan('permissions')) $responseSettings['show_tabs'] = isset($settings['show_tabs'])?$settings['show_tabs']:array();
    if (storeAdminCan('admins')) $responseSettings['admin_permissions'] = isset($settings['admin_permissions'])?$settings['admin_permissions']:array();
    storeJsonResponse(array('ok'=>1,'message'=>'تم حفظ الإعدادات','settings'=>$responseSettings));
}

function storeAdminSaveCategory($p){
    global $mysqli;
    if(!storeAdminCan('categories')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إدارة التصنيفات'),403);
    $id=isset($p['id'])?(int)$p['id']:0; $slug=preg_replace('/[^a-z0-9_-]/i','',isset($p['slug'])?$p['slug']:'');
    $name=trim((string)(isset($p['name'])?$p['name']:'')); if($slug==='' || $name==='') storeJsonResponse(array('ok'=>0,'message'=>'اسم التصنيف ومعرفه مطلوبان'),400);
    $description=trim((string)(isset($p['description'])?$p['description']:'')); $icon=isset($p['icon_path'])?(string)$p['icon_path']:'';
    if(!storeIconExists($icon)) storeJsonResponse(array('ok'=>0,'message'=>'ملف الأيقونة غير موجود ضمن ملفات الإضافة'),400);
    $color=preg_match('/^#[0-9a-f]{6}$/i',(string)$p['color'])?$p['color']:'#7C3AED';
    $rgb=storeHexToRgb($color);
    $enabled=!empty($p['enabled'])?1:0; $visible=!empty($p['visible'])?1:0; $sort=max(0,(int)(isset($p['sort_order'])?$p['sort_order']:0));
    $cfg=array('visible_ranks'=>storeCleanRanks(isset($p['visible_ranks'])?$p['visible_ranks']:array()),'buy_ranks'=>storeCleanRanks(isset($p['buy_ranks'])?$p['buy_ranks']:array()));
    $json=json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); $now=time();
    if($id>0){
        $before=array(); $oldq=$mysqli->query("SELECT * FROM boom_store_categories WHERE id='$id' AND deleted=0 LIMIT 1");
        if($oldq && $oldq->num_rows){ $before=storeCategoryConfig($oldq->fetch_assoc()); }
        if(empty($before)) storeJsonResponse(array('ok'=>0,'message'=>'التصنيف المطلوب تعديله غير موجود'),404);
        $oldSlug=(string)$before['slug'];
        $st=$mysqli->prepare("UPDATE boom_store_categories SET slug=?,name=?,description=?,icon_path=?,color=?,glow_rgb=?,enabled=?,visible=?,sort_order=?,config_json=?,updated_at=? WHERE id=? AND deleted=0");
        if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز الحفظ'),500);
        $st->bind_param('ssssssiiisii',$slug,$name,$description,$icon,$color,$rgb,$enabled,$visible,$sort,$json,$now,$id); $ok=$st->execute(); $st->close();
        if($ok && $oldSlug!==$slug){ $up=$mysqli->prepare("UPDATE boom_store_packages SET category_slug=?,updated_at=? WHERE category_slug=?"); if($up){ $up->bind_param('sis',$slug,$now,$oldSlug); $up->execute(); $up->close(); } }
    } else {
        $st=$mysqli->prepare("INSERT INTO boom_store_categories (slug,name,description,icon_path,color,glow_rgb,enabled,visible,sort_order,config_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز التصنيف'),500);
        $st->bind_param('ssssssiiisii',$slug,$name,$description,$icon,$color,$rgb,$enabled,$visible,$sort,$json,$now,$now); $ok=$st->execute(); $id=(int)$mysqli->insert_id; $st->close(); $before=array();
    }
    if(!$ok) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ التصنيف؛ تحقق من عدم تكرار المعرف'),500);
    storeAudit('save_category','category',$id,$before,array('slug'=>$slug,'name'=>$name,'enabled'=>$enabled,'visible'=>$visible));
    storeJsonResponse(array('ok'=>1,'message'=>'تم حفظ التصنيف'));
}
function storeAdminSavePackage($p){
    global $mysqli;
    if(!storeAdminCan('packages')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إدارة الباقات'),403);
    $id=isset($p['id'])?(int)$p['id']:0; $key=trim((string)(isset($p['package_key'])?$p['package_key']:''));
    if($id===0 && $key==='') $key='P'.strtoupper(substr(storeCreateRequestKey(),0,12));
    if(!preg_match('/^[A-Za-z0-9_-]{2,80}$/',$key)) storeJsonResponse(array('ok'=>0,'message'=>'معرف الباقة غير صالح'),400);
    $cat=preg_replace('/[^a-z0-9_-]/i','',isset($p['category_slug'])?$p['category_slug']:'');
    if(!storeGetCategory($cat)) storeJsonResponse(array('ok'=>0,'message'=>'التصنيف المختار غير موجود'),400);
    $name=trim((string)(isset($p['name'])?$p['name']:'')); if($name==='') storeJsonResponse(array('ok'=>0,'message'=>'اسم الباقة مطلوب'),400);
    $desc=trim((string)(isset($p['description'])?$p['description']:'')); $section=trim((string)(isset($p['section_name'])?$p['section_name']:''));
    $kind=isset($p['product_type'])?$p['product_type']:'gold'; if(!in_array($kind,array('gold','ruby','levels','likes','rank'),true)) storeJsonResponse(array('ok'=>0,'message'=>'نوع المنتج غير صالح'),400);
    $amount=max(0,min(1000000000,(int)(isset($p['amount'])?$p['amount']:0))); $cash=max(0,(float)(isset($p['cash_price'])?$p['cash_price']:0));
    $currency=isset($p['currency']) && $p['currency']==='USD'?'USD':((isset($p['currency']) && $p['currency']==='DEF')?'DEF':'SAR'); $goldOn=!empty($p['gold_enabled'])?1:0; $rubyOn=!empty($p['ruby_enabled'])?1:0; $cashOn=!empty($p['cash_enabled'])?1:0;
    $goldCost=max(0,min(1000000000,(int)(isset($p['gold_cost'])?$p['gold_cost']:0))); $rubyCost=max(0,min(1000000000,(int)(isset($p['ruby_cost'])?$p['ruby_cost']:0)));
    if($goldCost===0) $goldOn=0; if($rubyCost===0) $rubyOn=0; if($cash<=0) $cashOn=0;
    $grantType=isset($p['grant_type'])?$p['grant_type']:'none'; if(!in_array($grantType,array('none','system_rank','room_rank'),true)) $grantType='none';
    $grantValue=(int)(isset($p['grant_value'])?$p['grant_value']:0);
    if($kind==='rank' && $grantType==='system_rank' && ($grantValue<1 || $grantValue>998 || $grantValue===69 || $grantValue===999 || !in_array($grantValue,rankList(),true))) storeJsonResponse(array('ok'=>0,'message'=>'قوة رتبة CodyChat يجب أن تكون من 1 إلى 998، باستثناء رتبة البوت 69'),400);
    if($kind==='rank' && $grantType==='room_rank' && (!in_array($grantValue,roomRankList(),true) || $grantValue<=0 || $grantValue===9)) storeJsonResponse(array('ok'=>0,'message'=>'قيمة رتبة الغرفة غير صالحة'),400);
    if($kind!=='rank'){ $grantType='none'; $grantValue=0; }
    $enabled=!empty($p['enabled'])?1:0; $visible=!empty($p['visible'])?1:0; $popular=!empty($p['popular'])?1:0;
    $badge=trim((string)(isset($p['badge_text'])?$p['badge_text']:'')); $discount=trim((string)(isset($p['discount_text'])?$p['discount_text']:''));
    $icon=isset($p['icon_path'])?(string)$p['icon_path']:''; if(!storeIconExists($icon)) storeJsonResponse(array('ok'=>0,'message'=>'ملف الأيقونة غير موجود'),400);
    $rawRgb=isset($p['rgb'])?(string)$p['rgb']:''; $rgb=preg_match('/^#[0-9a-f]{6}$/i',$rawRgb)?storeHexToRgb($rawRgb):(preg_match('/^\d{1,3},\s*\d{1,3},\s*\d{1,3}$/',$rawRgb)?$rawRgb:'124, 58, 237');
    $sort=max(0,(int)(isset($p['sort_order'])?$p['sort_order']:0));
    $cfg=array('visible_ranks'=>storeCleanRanks(isset($p['visible_ranks'])?$p['visible_ranks']:array()),'buy_ranks'=>storeCleanRanks(isset($p['buy_ranks'])?$p['buy_ranks']:array()),
      'gift_enabled'=>!empty($p['gift_enabled'])?1:0,'gift_daily_limit'=>max(0,(int)(isset($p['gift_daily_limit'])?$p['gift_daily_limit']:0)),
      'gift_monthly_limit'=>max(0,(int)(isset($p['gift_monthly_limit'])?$p['gift_monthly_limit']:0)),'gift_wait_minutes'=>max(0,(int)(isset($p['gift_wait_minutes'])?$p['gift_wait_minutes']:0)),
      'allow_multiple'=>!empty($p['allow_multiple'])?1:0,'min_quantity'=>max(1,min(1000,(int)(isset($p['min_quantity'])?$p['min_quantity']:1))),
      'max_quantity'=>max(1,min(1000,(int)(isset($p['max_quantity'])?$p['max_quantity']:1))),
      'gift_min_quantity'=>max(1,min(1000,(int)(isset($p['gift_min_quantity'])?$p['gift_min_quantity']:1))),
      'gift_max_quantity'=>max(1,min(1000,(int)(isset($p['gift_max_quantity'])?$p['gift_max_quantity']:1))),
      'terms'=>trim((string)(isset($p['terms'])?$p['terms']:'')));
    $json=json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); $now=time();
    if($id>0){
      $before=storeGetPackage($id);
      $st=$mysqli->prepare("UPDATE boom_store_packages SET package_key=?,category_slug=?,section_name=?,name=?,description=?,product_type=?,amount=?,cash_price=?,currency=?,gold_enabled=?,gold_cost=?,ruby_enabled=?,ruby_cost=?,cash_enabled=?,grant_type=?,grant_value=?,enabled=?,visible=?,popular=?,badge_text=?,discount_text=?,icon_path=?,rgb=?,sort_order=?,config_json=?,updated_at=? WHERE id=?");
      if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز حفظ الباقة'),500);
      $st->bind_param('ssssssidsiiiiisiiiissssisii',$key,$cat,$section,$name,$desc,$kind,$amount,$cash,$currency,$goldOn,$goldCost,$rubyOn,$rubyCost,$cashOn,$grantType,$grantValue,$enabled,$visible,$popular,$badge,$discount,$icon,$rgb,$sort,$json,$now,$id);
      $ok=$st->execute(); $st->close();
    } else {
      $st=$mysqli->prepare("INSERT INTO boom_store_packages (package_key,category_slug,section_name,name,description,product_type,amount,cash_price,currency,gold_enabled,gold_cost,ruby_enabled,ruby_cost,cash_enabled,grant_type,grant_value,enabled,visible,popular,badge_text,discount_text,icon_path,rgb,sort_order,config_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
      if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز إضافة الباقة'),500);
      $st->bind_param('ssssssidsiiiiisiiiissssisii',$key,$cat,$section,$name,$desc,$kind,$amount,$cash,$currency,$goldOn,$goldCost,$rubyOn,$rubyCost,$cashOn,$grantType,$grantValue,$enabled,$visible,$popular,$badge,$discount,$icon,$rgb,$sort,$json,$now,$now);
      $ok=$st->execute(); $id=(int)$mysqli->insert_id; $st->close(); $before=array();
    }
    if(!$ok) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ الباقة؛ تحقق من المعرف أو القيم المدخلة'),500);
    storeAudit('save_package','package',$id,$before,array('package_key'=>$key,'name'=>$name,'category'=>$cat,'type'=>$kind,'enabled'=>$enabled));
    storeJsonResponse(array('ok'=>1,'message'=>'تم حفظ الباقة'));
}
function storeAdminSaveMethod($p){
    global $mysqli;
    if(!storeAdminCan('payments')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية إدارة وسائل الدفع'),403);
    $id=isset($p['id'])?(int)$p['id']:0; $key=strtolower(preg_replace('/[^a-z0-9_-]/i','',isset($p['method_key'])?$p['method_key']:''));
    if($id===0 && $key==='') $key='pay_'.strtolower(substr(storeCreateRequestKey(),0,8));
    if($key==='' || strlen($key)>80) storeJsonResponse(array('ok'=>0,'message'=>'معرف وسيلة الدفع غير صالح'),400);
    $name=trim((string)(isset($p['name'])?$p['name']:'')); if($name==='') storeJsonResponse(array('ok'=>0,'message'=>'اسم وسيلة الدفع مطلوب'),400);
    $desc=trim((string)(isset($p['description'])?$p['description']:'')); $icon=isset($p['icon_path'])?(string)$p['icon_path']:'';
    if(!storeIconExists($icon)) storeJsonResponse(array('ok'=>0,'message'=>'أيقونة وسيلة الدفع غير موجودة'),400);
    $color=preg_match('/^#[0-9a-f]{6}$/i',(string)$p['color'])?$p['color']:'#64748B'; $enabled=!empty($p['enabled'])?1:0; $sort=max(0,(int)(isset($p['sort_order'])?$p['sort_order']:0));
    $cfg=isset($p['config'])&&is_array($p['config'])?$p['config']:array();
    $cfg['allowed_ranks']=storeCleanRanks(isset($cfg['allowed_ranks'])?$cfg['allowed_ranks']:array());
    if(isset($cfg['currencies']) && is_array($cfg['currencies'])) $cfg['currencies']=array_values(array_intersect($cfg['currencies'],array('SAR','USD')));
    $json=json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); $now=time();
    if($id>0){
        $oldq=$mysqli->query("SELECT * FROM boom_store_methods WHERE id='$id'"); $before=$oldq?$oldq->fetch_assoc():array();
        $st=$mysqli->prepare("UPDATE boom_store_methods SET method_key=?,name=?,description=?,icon_path=?,color=?,enabled=?,sort_order=?,config_json=?,updated_at=? WHERE id=?");
        if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز وسيلة الدفع'),500);
        $st->bind_param('sssssiisii',$key,$name,$desc,$icon,$color,$enabled,$sort,$json,$now,$id);
    } else {
        $before=array(); $st=$mysqli->prepare("INSERT INTO boom_store_methods (method_key,name,description,icon_path,color,enabled,sort_order,config_json,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)");
        if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز وسيلة الدفع'),500);
        $st->bind_param('sssssiisii',$key,$name,$desc,$icon,$color,$enabled,$sort,$json,$now,$now);
    }
    if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز وسيلة الدفع'),500);
    $ok=$st->execute(); if($id===0) $id=(int)$mysqli->insert_id; $st->close();
    if(!$ok) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ وسيلة الدفع؛ تحقق من المعرف'),500);
    storeAudit('save_method','payment_method',$id,$before,array('key'=>$key,'name'=>$name,'enabled'=>$enabled));
    storeJsonResponse(array('ok'=>1,'message'=>'تم حفظ وسيلة الدفع'));
}
function storeAdminReorder($p){
    global $mysqli;
    if(!storeAdminCan('packages') && !storeAdminCan('categories')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية الترتيب'),403);
    $type=isset($p['type'])?$p['type']:''; $ids=isset($p['ids'])&&is_array($p['ids'])?$p['ids']:array();
    if(!in_array($type,array('categories','packages'),true) || count($ids)>500) storeJsonResponse(array('ok'=>0,'message'=>'بيانات الترتيب غير صالحة'),400);
    if(($type==='categories' && !storeAdminCan('categories')) || ($type==='packages' && !storeAdminCan('packages'))) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية ترتيب هذا النوع'),403);
    $table=$type==='categories'?'boom_store_categories':'boom_store_packages'; $sort=1;
    $st=$mysqli->prepare("UPDATE $table SET sort_order=? WHERE id=?"); if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ الترتيب'),500);
    foreach($ids as $id){ $id=(int)$id; $st->bind_param('ii',$sort,$id); $st->execute(); $sort++; }
    $st->close(); storeAudit('reorder',$type,0,array(),$ids);
    storeJsonResponse(array('ok'=>1,'message'=>'تم حفظ الترتيب'));
}
function storeAdminDelete($p){
    global $mysqli;
    $type=isset($p['type'])?$p['type']:''; $id=(int)(isset($p['id'])?$p['id']:0);
    if($id<=0) storeJsonResponse(array('ok'=>0,'message'=>'المعرف غير صالح'),400);
    if($type==='category'){
        if(!storeAdminCan('categories')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية حذف التصنيفات'),403);
        $mysqli->query("UPDATE boom_store_categories SET deleted=1,visible=0,enabled=0,updated_at='".time()."' WHERE id='$id'");
        storeAudit('soft_delete','category',$id);
    } elseif($type==='package'){
        if(!storeAdminCan('packages')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية حذف الباقات'),403);
        $mysqli->query("UPDATE boom_store_packages SET visible=0,enabled=0,updated_at='".time()."' WHERE id='$id'");
        storeAudit('soft_delete','package',$id);
    } elseif($type==='method'){
        if(!storeAdminCan('payments')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية تعديل وسائل الدفع'),403);
        $mysqli->query("UPDATE boom_store_methods SET enabled=0,updated_at='".time()."' WHERE id='$id'");
        storeAudit('disable','payment_method',$id);
    } else storeJsonResponse(array('ok'=>0,'message'=>'نوع الحذف غير معروف'),400);
    storeJsonResponse(array('ok'=>1,'message'=>'تم إخفاء العنصر وتعطيله مع الحفاظ على سجلات الطلبات'));
}
function storeAdminCleanRecords($p){
    global $mysqli;
    $type=isset($p['type'])?(string)$p['type']:'';
    $allowed=array('logs','outbox_delivered','wallet_console','cash_orders','wallet_orders','orders_completed','orders_failed','orders_pending','all_closed');
    if(!in_array($type,$allowed,true)) storeJsonResponse(array('ok'=>0,'message'=>'نوع التنظيف غير صالح'),400);
    if ($type==='logs') { if (!storeAdminCan('logs')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية حذف سجل التعديلات'),403); }
    elseif(!storeAdminCan('orders') && !storeAdminCan('manage_all')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية تنظيف سجلات الطلبات'),403);
    if($type==='logs'){
        $ok=$mysqli->query("DELETE FROM boom_store_logs"); $msg='تم تنظيف سجل تعديلات المتجر';
    } elseif($type==='outbox_delivered'){
        $ok=$mysqli->query("DELETE FROM boom_store_outbox WHERE delivered=1"); $msg='تم تنظيف إشعارات المتجر التي سبق تسليمها؛ الإشعارات المعلقة محفوظة';
    } elseif($type==='wallet_console'){
        $ok=$mysqli->query("DELETE FROM boom_console WHERE ctype='custom' AND ctext LIKE 'عملية متجر CodyChat:%'"); $msg='تم حذف سجلات مشتريات الذهب والياقوت الخاصة بالإضافة فقط من سجل نظام الشات؛ بقية سجلات CodyChat محفوظة';
    } elseif($type==='cash_orders'){
        $active=$mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE payment_method='cash' AND payment_status='paid' AND execution_status<>'completed'");
        if($active && (int)$active->fetch_assoc()['c']>0) storeJsonResponse(array('ok'=>0,'message'=>'توجد طلبات نقدية مدفوعة لم يكتمل تنفيذها؛ أعد تنفيذها أو عالجها أولاً حتى لا تضيع حقوق أصحابها'),409);
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE payment_method='cash'"); $msg='تم حذف جميع الطلبات النقدية التي لا تنتظر تنفيذ دفعة مؤكدة';
    } elseif($type==='wallet_orders'){
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE payment_method IN ('gold','ruby')"); $msg='تم حذف جميع عمليات محفظة الشات من سجل المتجر ومشتريات الأعضاء';
    } elseif($type==='orders_completed'){
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE execution_status='completed'"); $msg='تم حذف الطلبات المكتملة من سجل المتجر وسجل مشتريات الأعضاء';
    } elseif($type==='orders_failed'){
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE payment_status='rejected' OR (execution_status='failed' AND payment_status<>'paid')"); $msg='تم حذف الطلبات المرفوضة والفاشلة غير المدفوعة؛ الطلبات المدفوعة التي تحتاج إعادة تنفيذ محفوظة';
    } elseif($type==='orders_pending'){
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE payment_status='pending' AND execution_status<>'completed'"); $msg='تم حذف الطلبات النقدية المعلقة؛ لن تعود ظاهرة في سجل مشتريات أصحابها';
    } else {
        $active=$mysqli->query("SELECT COUNT(*) AS c FROM boom_store_orders WHERE (payment_status='pending' AND execution_status<>'completed') OR (payment_status='paid' AND execution_status<>'completed')");
        if($active && (int)$active->fetch_assoc()['c']>0) storeJsonResponse(array('ok'=>0,'message'=>'لا يمكن تنظيف الكل مع وجود طلبات قيد الدفع أو التنفيذ؛ عالج الطلبات النشطة أولاً'),409);
        $mysqli->begin_transaction();
        $ok=$mysqli->query("DELETE FROM boom_store_orders WHERE execution_status='completed' OR (execution_status='failed' AND payment_status<>'paid') OR payment_status='rejected'");
        if($ok) $ok=$mysqli->query("DELETE FROM boom_store_outbox WHERE delivered=1");
        if($ok) $ok=$mysqli->query("DELETE FROM boom_store_logs");
        if($ok) $ok=$mysqli->query("DELETE FROM boom_console WHERE ctype='custom' AND ctext LIKE 'عملية متجر CodyChat:%'");
        if($ok) $mysqli->commit(); else $mysqli->rollback();
        $msg='تم تنظيف سجلات المتجر المغلقة وسجلات الإدارة وصندوق الإشعارات المسلمة وسجلات محفظة المتجر وحدها من سجل الشات';
    }
    if(!$ok) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تنظيف السجلات'),500);
    storeJsonResponse(array('ok'=>1,'message'=>$msg));
}

function storeAdminOrderUpdate($p){
    global $mysqli,$data;
    if(!storeAdminCan('orders')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية مراجعة الطلبات'),403);
    $id=(int)(isset($p['id'])?$p['id']:0); $decision=isset($p['decision'])?$p['decision']:'';
    $q=$mysqli->query("SELECT * FROM boom_store_orders WHERE id='$id' LIMIT 1"); if(!$q || !$q->num_rows) storeJsonResponse(array('ok'=>0,'message'=>'الطلب غير موجود'),404); $o=$q->fetch_assoc();
    if($decision==='reject'){
        if($o['payment_status']!=='pending') storeJsonResponse(array('ok'=>0,'message'=>'لا يمكن رفض طلب تم تأكيده سابقا'),400);
        $now=time(); $admin=(int)$data['user_id']; $mysqli->query("UPDATE boom_store_orders SET payment_status='rejected',status='rejected',reviewed_by='$admin',reviewed_at='$now' WHERE id='$id'");
        storeAudit('reject_order','order',$id,array('status'=>$o['status']),array('status'=>'rejected'));
        storeJsonResponse(array('ok'=>1,'message'=>'تم رفض الطلب'));
    }
    if($decision==='approve'){
        if($o['payment_status']==='rejected') storeJsonResponse(array('ok'=>0,'message'=>'الطلب مرفوض ولا يمكن تنفيذه'),400);
        if($o['payment_status']==='pending'){
            $now=time(); $admin=(int)$data['user_id'];
            $mysqli->query("UPDATE boom_store_orders SET payment_status='paid',status='paid',paid_at='$now',reviewed_by='$admin',reviewed_at='$now' WHERE id='$id'");
        }
        $res=storeCompleteCashOrder($id);
        storeAudit('approve_order','order',$id,array('payment_status'=>$o['payment_status']),array('result'=>$res[0]?'completed':'failed','message'=>$res[1]));
        storeJsonResponse(array('ok'=>$res[0]?1:0,'message'=>$res[1]));
    }
    if($decision==='retry'){
        if($o['payment_status']!=='paid') storeJsonResponse(array('ok'=>0,'message'=>'يجب تأكيد الدفع أولا'),400);
        $res=storeCompleteCashOrder($id);
        storeAudit('retry_order','order',$id,array('execution_status'=>$o['execution_status']),array('result'=>$res[0]?'completed':'failed','message'=>$res[1]));
        storeJsonResponse(array('ok'=>$res[0]?1:0,'message'=>$res[1]));
    }
    if($decision==='reference'){
        $ref=trim((string)(isset($p['reference'])?$p['reference']:'')); $ref=mb_substr($ref,0,250,'UTF-8');
        $st=$mysqli->prepare("UPDATE boom_store_orders SET payment_reference=?,status=IF(payment_status='pending','pending_review',status) WHERE id=?");
        $st->bind_param('si',$ref,$id); $ok=$st->execute(); $st->close();
        storeJsonResponse(array('ok'=>$ok?1:0,'message'=>$ok?'تم حفظ مرجع التحويل':'تعذر حفظ المرجع'));
    }
    storeJsonResponse(array('ok'=>0,'message'=>'إجراء الطلب غير صالح'),400);
}

function storeUserOrders(){
    global $mysqli,$data;
    $settings=storeSettings();
    if(empty($settings['my_purchases_enabled'])) storeJsonResponse(array('ok'=>0,'message'=>'تبويب مشترياتي متوقف حالياً'),403);
    $uid=(int)$data['user_id']; $rows=array();
    $st=$mysqli->prepare("SELECT o.id,o.order_no,o.package_id,o.package_snapshot,o.quantity,o.payment_method,o.payment_channel,o.currency,o.price_amount,o.is_gift,o.payment_status,o.execution_status,o.status,o.payment_reference,o.execution_error,o.balance_after,o.created_at,o.paid_at,o.executed_at,o.reviewed_at,ru.user_name AS recipient_name,m.name AS payment_method_name FROM boom_store_orders o LEFT JOIN boom_users ru ON ru.user_id=o.recipient_id LEFT JOIN boom_store_methods m ON m.method_key=o.payment_channel WHERE o.user_id=? ORDER BY o.id DESC LIMIT 250");
    if(!$st) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تحميل مشترياتك'),500);
    $st->bind_param('i',$uid); $st->execute(); $rs=$st->get_result();
    if($rs) while($r=$rs->fetch_assoc()){
        $r['snapshot']=storeJsonDecode($r['package_snapshot'],array()); unset($r['package_snapshot']);
        if($r['payment_method']==='cash' && empty($settings['my_purchases_cash_enabled'])) continue;
        if(in_array($r['payment_method'],array('gold','ruby'),true) && empty($settings['my_purchases_wallet_enabled'])) continue;
        $rows[]=$r;
    }
    $st->close();
    storeJsonResponse(array('ok'=>1,'orders'=>$rows,'options'=>array('cash'=>!empty($settings['my_purchases_cash_enabled']),'wallet'=>!empty($settings['my_purchases_wallet_enabled']))));
}

if (!boomAllow((int)$addons['addons_access'])) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية استعمال المتجر'),403);
$action=isset($_POST['action'])?(string)$_POST['action']:'';
if($action==='init'){
    if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
    storeDeliverOutbox(); storeJsonResponse(array('ok'=>1,'balances'=>storeUserBalances((int)$data['user_id'])));
}
if($action==='search_members'){
    if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
    storeJsonResponse(array('ok'=>1,'members'=>storeFindMembers(isset($_POST['term'])?$_POST['term']:'',12)));
}
if($action==='cash_create'){
    if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
    $r=storeCreateCashRequest((int)$_POST['package_id'],isset($_POST['method_key'])?$_POST['method_key']:'',(int)(isset($_POST['recipient_id'])?$_POST['recipient_id']:$data['user_id']),isset($_POST['request_key'])?$_POST['request_key']:storeCreateRequestKey(),(int)(isset($_POST['quantity'])?$_POST['quantity']:1));
    storeJsonResponse(array('ok'=>$r[0]?1:0,'data'=>$r[0]?$r[1]:null,'message'=>$r[0]?'تم إنشاء الطلب وبانتظار تأكيد الدفع':$r[1]));
}
if($action==='internal_buy'){
    if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
    $r=storeInternalPurchase((int)$_POST['package_id'],isset($_POST['method'])?$_POST['method']:'',(int)(isset($_POST['recipient_id'])?$_POST['recipient_id']:$data['user_id']),isset($_POST['request_key'])?$_POST['request_key']:storeCreateRequestKey(),(int)(isset($_POST['quantity'])?$_POST['quantity']:1));
    if($r[0]) storeJsonResponse(array('ok'=>1,'data'=>$r[1],'balances'=>storeUserBalances((int)$data['user_id']),'message'=>isset($r[1]['message'])?$r[1]['message']:$r[1]));
    storeJsonResponse(array('ok'=>0,'message'=>$r[1]));
}
if($action==='submit_reference'){
    if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
    $orderNo=isset($_POST['order_no'])?$mysqli->real_escape_string($_POST['order_no']):''; $ref=trim((string)(isset($_POST['reference'])?$_POST['reference']:''));
    if($ref==='' || strlen($ref)>250) storeJsonResponse(array('ok'=>0,'message'=>'أدخل رقم التحويل أو مرجعه'),400);
    $q=$mysqli->query("SELECT id FROM boom_store_orders WHERE order_no='$orderNo' AND user_id='".(int)$data['user_id']."' AND payment_status='pending' LIMIT 1");
    if(!$q || !$q->num_rows) storeJsonResponse(array('ok'=>0,'message'=>'الطلب غير موجود أو لم يعد بانتظار الدفع'),404);
    $id=(int)$q->fetch_assoc()['id']; $ref=$mysqli->real_escape_string($ref); $mysqli->query("UPDATE boom_store_orders SET payment_reference='$ref',status='pending_review' WHERE id='$id'");
    storeJsonResponse(array('ok'=>1,'message'=>'تم إرسال مرجع التحويل للمراجعة'));
}
if($action==='my_orders'){ if(!storeCanOpen($data)) storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403); storeUserOrders(); }
if($action==='admin_data'){ storeActionAdminData(); }
if($action==='search_orders'){ storeActionSearchOrders(storePostJson()); }
if($action==='upload_icon'){
    if(!storeAdminCan('packages') && !storeAdminCan('categories') && !storeAdminCan('payments') && !storeAdminCan('design')) storeJsonResponse(array('ok'=>0,'message'=>'لا تملك صلاحية رفع الأيقونات'),403);
    if(!isset($_FILES['asset']) || !is_uploaded_file($_FILES['asset']['tmp_name'])) storeJsonResponse(array('ok'=>0,'message'=>'اختر ملف أيقونة صالحاً'),400);
    $f=$_FILES['asset']; if((int)$f['error']!==UPLOAD_ERR_OK || (int)$f['size']>3145728) storeJsonResponse(array('ok'=>0,'message'=>'حجم الملف غير صالح (الحد 3MB)'),400);
    $name=basename((string)$f['name']); $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
    if(!preg_match('/^[\pL\pN _.-]+$/u',$name) || !in_array($ext,array('svg','png','jpg','jpeg','webp'),true)) storeJsonResponse(array('ok'=>0,'message'=>'الامتداد أو اسم الملف غير مسموح'),400);
    if($ext==='svg'){
        $raw=file_get_contents($f['tmp_name']);
        if($raw===false || preg_match('/<\s*script|on[a-z]+\s*=|javascript:|<\s*foreignObject|(?:href|src)\s*=\s*(?:"|\x27)https?:|url\(\s*(?:"|\x27)?https?:/i',$raw)) storeJsonResponse(array('ok'=>0,'message'=>'ملف SVG يحتوي على محتوى غير آمن'),400);
    } else {
        $info=@getimagesize($f['tmp_name']); if(!$info) storeJsonResponse(array('ok'=>0,'message'=>'الملف ليس صورة صالحة'),400);
    }
    $dir=dirname(__DIR__).'/files/icons/'; if(!is_dir($dir) && !mkdir($dir,0755,true)) storeJsonResponse(array('ok'=>0,'message'=>'تعذر تجهيز مجلد الأيقونات'),500);
    $target=$dir.$name; if(file_exists($target)) storeJsonResponse(array('ok'=>0,'message'=>'يوجد ملف بالاسم نفسه؛ لم يتم استبداله حفاظاً على الأصل'),409);
    if(!move_uploaded_file($f['tmp_name'],$target)) storeJsonResponse(array('ok'=>0,'message'=>'تعذر حفظ الأيقونة على الخادم'),500);
    @chmod($target,0644); storeAudit('upload_icon','asset',0,array(),array('file'=>$name));
    storeJsonResponse(array('ok'=>1,'message'=>'تم رفع الأيقونة مع الاحتفاظ باسمها الأصلي','filename'=>$name,'icons'=>storeIconFiles()));
}
if($action==='save_settings'){ storeAdminSaveSettings(storePostJson()); }
if($action==='save_category'){ storeAdminSaveCategory(storePostJson()); }
if($action==='save_package'){ storeAdminSavePackage(storePostJson()); }
if($action==='save_method'){ storeAdminSaveMethod(storePostJson()); }
if($action==='reorder'){ storeAdminReorder(storePostJson()); }
if($action==='delete'){ storeAdminDelete(storePostJson()); }
if($action==='order_update'){ storeAdminOrderUpdate(storePostJson()); }
if($action==='clean_records'){ storeAdminCleanRecords(storePostJson()); }
storeJsonResponse(array('ok'=>0,'message'=>'الإجراء غير معروف'),400);
?>
