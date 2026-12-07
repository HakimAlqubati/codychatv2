<?php
require_once BOOM_PATH . '/addons/royal_throne/system/addons_function.php';
$rtSettings = rt_settings();
if (!empty($rtSettings) && !empty($rtSettings['enabled']) && rt_can_view_page((int)$data['user_id'], isset($data['user_rank']) ? (int)$data['user_rank'] : null)) {
    $rtAssetUrl = 'addons/royal_throne/files/';
    $rtConfig = array(
        'api' => 'addons/royal_throne/system/api.php',
        'assetBase' => $rtAssetUrl,
        'sideEnabled' => ((int)$rtSettings['sidebar_enabled'] || rt_is_rank100_manager((int)$data['user_id'])) ? 1 : 0,
        'sidePosition' => (string)$rtSettings['sidebar_position'],
        'isAdmin' => rt_is_admin() ? 1 : 0,
        'userId' => (int)$data['user_id'],
        'userName' => (string)$data['user_name'],
        'token' => setToken()
    );
    ?>
    <link rel="stylesheet" href="addons/royal_throne/files/royal_throne.css?v=1.2.0" />
    <script>window.RoyalThroneConfig = <?php echo json_encode($rtConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;</script>
    <script src="addons/royal_throne/files/royal_throne.js?v=1.2.0" defer></script>
    <?php
}
