<?php
if (!defined('BOOM') || empty($addons) || !boomAllow((int)$addons['addons_access'])) { return; }
require_once(dirname(__DIR__) . '/system/addons_function.php');
if (!storeCanOpen($data)) { return; }
$storeSettings = storeSettings();
$storeBoot = array(
 'label'=>isset($storeSettings['menu_label'])?$storeSettings['menu_label']:'المتجر',
 'icon'=>isset($storeSettings['menu_icon'])?$storeSettings['menu_icon']:'fa-solid fa-store',
 'iconColor'=>isset($storeSettings['menu_icon_color'])?$storeSettings['menu_icon_color']:'#7C3AED',
 'position'=>isset($storeSettings['menu_position'])?(int)$storeSettings['menu_position']:2,
 'menuEnabled'=>storeCanSeeMenu($data)?1:0,
 'appearance'=>storeNormalizeAppearance(isset($storeSettings['store_appearance'])?$storeSettings['store_appearance']:'basic')
);
?>
<link rel="stylesheet" type="text/css" href="addons/store/files/store.css?v=1.9.2" />
<script data-cfasync="false" src="addons/store/files/theme.js?v=1.9.2"></script>
<script data-cfasync="false">window.CodyStoreBootstrap = <?php echo json_encode($storeBoot, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?>;</script>
<script data-cfasync="false" src="addons/store/files/store.js?v=1.9.2"></script>
