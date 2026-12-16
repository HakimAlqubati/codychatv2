<?php
require_once BOOM_PATH . '/addons/royal_throne/system/addons_function.php';
$rtSettings = rt_settings();
if (!empty($rtSettings) && !empty($rtSettings['enabled'])) {
    $rtAssetUrl = 'addons/royal_throne/files/';
    $rtCanView = rt_can_view_page((int)$data['user_id'], isset($data['user_rank']) ? (int)$data['user_rank'] : null);
    $rtDisplayRoles = rt_frontend_role_state();
    $rtConfig = array(
        'api' => 'addons/royal_throne/system/api.php',
        'assetBase' => $rtAssetUrl,
        'sideEnabled' => ($rtCanView && ((int)$rtSettings['sidebar_enabled'] || rt_is_rank100_manager((int)$data['user_id']))) ? 1 : 0,
        'sidePosition' => (string)$rtSettings['sidebar_position'],
        'isAdmin' => rt_is_admin() ? 1 : 0,
        'canViewPage' => $rtCanView ? 1 : 0,
        'visualCustom' => (((int)$rtSettings['page_style'] > 0 || (int)$rtSettings['card_style'] > 0) ? 1 : 0),
        'initialRoles' => $rtDisplayRoles,
        'userId' => (int)$data['user_id'],
        'userName' => (string)$data['user_name'],
        'token' => setToken()
    );
    ?>
    <link rel="stylesheet" href="addons/royal_throne/files/royal_throne.css?v=1.3.0" />
    <script>window.RoyalThroneConfig = <?php echo json_encode($rtConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;</script>
    <script src="addons/royal_throne/files/royal_throne.js?v=1.3.0" defer></script>
    <?php
}
?>
