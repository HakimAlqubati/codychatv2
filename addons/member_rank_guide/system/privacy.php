<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__) . '/files/privacy-render.php';
if (!rmgIsInstalled()) { http_response_code(404); exit; }
rmgEnsureSeeded();
$snapshot = rmgGetPublishedSnapshot();
$module = $snapshot['settings']['privacy_module'] ?? array();
$view = isset($_GET['view']) ? preg_replace('/[^a-z]/', '', (string)$_GET['view']) : 'privacy';
if (!in_array($view, array('privacy','contact','child','delete'), true)) $view = 'privacy';
if (empty($module['enabled']) || empty($module['pages'][$view]['enabled']) || !rmgRankAllowed($module['pages'][$view]['allowed_ranks'] ?? '')) { http_response_code(403); exit; }
$profile = array('name'=>'','email'=>'','nonce'=>'','can_delete'=>0,'is_deleted'=>0,'delete_date'=>0);
if (!empty($data['user_id']) && function_exists('boomAllow')) $profile['can_delete'] = boomAllow(1) ? 1 : 0;
if (session_status() === PHP_SESSION_ACTIVE) {
    if (empty($_SESSION['rmg_privacy_contact_nonce'])) $_SESSION['rmg_privacy_contact_nonce'] = bin2hex(random_bytes(32));
    $profile['nonce'] = (string)$_SESSION['rmg_privacy_contact_nonce'];
}
if (!empty($data['user_id'])) {
    $profile['name'] = (string)($data['user_name'] ?? '');
    $profile['email'] = (string)($data['user_email'] ?? '');
    {
        $stmt = $mysqli->prepare('SELECT user_name, user_email, user_deleted, user_delete_date FROM boom_users WHERE user_id = ? LIMIT 1');
        if ($stmt) {
            $uid = (int)$data['user_id']; $stmt->bind_param('i', $uid); $stmt->execute();
            $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null;
            if ($row) { if ($profile['name'] === '') $profile['name'] = (string)$row['user_name']; if ($profile['email'] === '') $profile['email'] = (string)$row['user_email']; $profile['is_deleted'] = !empty($row['user_deleted']) ? 1 : 0; $profile['delete_date'] = (int)($row['user_delete_date'] ?? 0); }
            $stmt->close();
        }
    }
}
$html = rmgRenderPrivacyPage($module, $view, $profile);
echo batch(batchContent('warp_show_chat', $html), batchAction('rmgPrivacyPageOpened'));
?>
