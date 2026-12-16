<?php
// All embedded sections authenticate through the one native Chat Store add-on.
if (!defined('BOOM')) { die(); }
if (!defined('CS_STORE_MODULE_BOOTSTRAPPED')) {
    $load_addons = 'chat_store';
    require_once dirname(__DIR__, 3) . '/system/config_addons.php';
    require_once BOOM_PATH . '/addons/chat_store/system/integrated_lib.php';
    csStoreEnsureSchema();
    csStoreEnsureExtensionSchema();
    define('CS_STORE_MODULE_BOOTSTRAPPED', true);
}
if (!function_exists('csStoreModuleCategory')) {
    function csStoreModuleCategory($key) {
        global $mysqli;
        $key = preg_replace('/[^a-z0-9_]/i', '', (string)$key);
        $st = $mysqli->prepare('SELECT * FROM cs_store_categories WHERE category_id=? LIMIT 1');
        if (!$st) return null;
        $st->bind_param('s', $key); $st->execute();
        $rs = $st->get_result(); $row = $rs ? $rs->fetch_assoc() : null; $st->close();
        return $row ?: null;
    }
    function csStoreModuleCan($key, $mode='view') {
        global $data;
        $category = csStoreModuleCategory($key);
        if (!$category) return false;
        if (function_exists('canManageAddons') && canManageAddons()) return true;
        if (function_exists('csStoreGetMeta') && csStoreGetMeta('store_enabled', '1') !== '1') return false;
        if (!csStoreCanViewCategory($category, $data)) return false;
        if ($mode === 'buy' && !csStoreCanBuyCategory($category, $data)) return false;
        return true;
    }
    function csStoreModuleDeny($json=false) {
        if ($json) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('code'=>0,'success'=>false,'message'=>'هذا القسم غير متاح لرتبتك أو تم إيقافه.'), JSON_UNESCAPED_UNICODE); }
        else { http_response_code(403); echo 'هذا القسم غير متاح.'; }
        exit;
    }
}
?>