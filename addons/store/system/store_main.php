<?php
$load_addons = 'store';
require(__DIR__ . '/../../../system/config_addons.php');

if (!boomAllow((int)$addons['addons_access']) || !storeCanOpen($data)) {
    storeJsonResponse(array('ok'=>0,'message'=>'ليس لديك صلاحية فتح المتجر'),403);
}
storeDeliverOutbox();
$action = isset($_POST['action']) ? (string)$_POST['action'] : 'init';
if ($action === 'search_members') {
    $term = isset($_POST['term']) ? $_POST['term'] : '';
    storeJsonResponse(array('ok'=>1,'members'=>storeFindMembers($term,12)));
}
if ($action !== 'init') storeJsonResponse(array('ok'=>0,'message'=>'طلب غير معروف'),400);
$settings = storeSettings();
$showTabs = isset($settings['show_tabs']) && is_array($settings['show_tabs']) ? $settings['show_tabs'] : array('memberships','coins','gems','levels','likes');
$categories = array();
$q = $mysqli->query("SELECT * FROM boom_store_categories WHERE deleted = 0 AND visible = 1 ORDER BY sort_order ASC, id ASC");
if ($q) {
    while ($cat = $q->fetch_assoc()) {
        if (in_array($cat['slug'],array('memberships','coins','gems','levels','likes'),true) && !in_array($cat['slug'],$showTabs,true)) continue;
        $cat = storeCategoryConfig($cat);
        if (!storeRankAllowed(isset($cat['config']['visible_ranks'])?$cat['config']['visible_ranks']:array(),(int)$data['user_rank'])) continue;
        $cat['packages'] = array();
        $ps = $mysqli->prepare("SELECT * FROM boom_store_packages WHERE category_slug = ? AND visible = 1 ORDER BY sort_order ASC, id ASC");
        if ($ps) {
            $ps->bind_param('s',$cat['slug']); $ps->execute(); $pr=$ps->get_result();
            if ($pr) while($pkg=$pr->fetch_assoc()) {
                $pkg=storePackageConfig($pkg);
                if (!storeCanSeePackage($pkg,(int)$data['user_rank'])) continue;
                $pkg['category_enabled']=(int)$cat['enabled'];
                $pkg['category_config']=$cat['config'];
                $cat['packages'][]=storePublicPackage($pkg,(int)$data['user_rank']);
            }
            $ps->close();
        }
        unset($cat['config_json']);
        $categories[] = array(
            'id'=>(int)$cat['id'],'slug'=>$cat['slug'],'name'=>$cat['name'],'description'=>$cat['description'],
            'icon'=>$cat['icon_path'],'color'=>$cat['color'],'glow_rgb'=>$cat['glow_rgb'],
            'enabled'=>(int)$cat['enabled'],'visible'=>(int)$cat['visible'],'packages'=>$cat['packages']
        );
    }
}
$methods = array();
foreach (storeMethodRows() as $m) {
    if (empty($m['enabled'])) continue;
    $methods[] = array('key'=>$m['method_key'],'name'=>$m['name'],'description'=>$m['description'],'icon'=>$m['icon_path'],
        'icon_url'=>storeIconUrl($m['icon_path']),'color'=>$m['color'],'config'=>$m['config']);
}
$balance = storeUserBalances((int)$data['user_id']);
storeJsonResponse(array(
    'ok'=>1,
    'user'=>array('id'=>(int)$data['user_id'],'name'=>$data['user_name'],'rank'=>(int)$data['user_rank'],'avatar'=>myAvatar($data['user_tumb'])),
    'balances'=>$balance,
    'categories'=>$categories,
    'methods'=>$methods,
    'settings'=>array('currency'=>$settings['default_currency'],'show_currency_pair'=>(int)$settings['show_currency_pair'],
        'currency_pair_rate'=>(float)$settings['currency_pair_rate'],'gift_enabled'=>(int)$settings['gift_enabled'],
        'gift_allow_nonfriend'=>(int)$settings['gift_allow_nonfriend'],'prevent_self_gift'=>(int)$settings['prevent_self_gift'],
        'store_appearance'=>storeNormalizeAppearance(isset($settings['store_appearance']) ? $settings['store_appearance'] : 'basic'),
        'font_family'=>$settings['font_family'],'design'=>(isset($settings['design'])&&is_array($settings['design']))?$settings['design']:array(),'page_title'=>$settings['page_title'],'page_description'=>$settings['page_description'],'my_purchases_enabled'=>(int)$settings['my_purchases_enabled'],'my_purchases_cash_enabled'=>(int)$settings['my_purchases_cash_enabled'],'my_purchases_wallet_enabled'=>(int)$settings['my_purchases_wallet_enabled'])
));
?>
