<?php
if (!defined('BOOM')) { die(); }
require_once dirname(__DIR__) . '/system/functions.php';
if (!rmgIsInstalled()) { return; }
rmgEnsureSeeded();
$rmgSnapshot = rmgGetPublishedSnapshot();
$rmgMenu = isset($rmgSnapshot['settings']['menu']) ? $rmgSnapshot['settings']['menu'] : array();
$rmgVerificationMenu = isset($rmgSnapshot['settings']['verification_menu']) ? $rmgSnapshot['settings']['verification_menu'] : array();
$rmgPageSettings = isset($rmgSnapshot['settings']['page']) ? $rmgSnapshot['settings']['page'] : array();
$rmgVerificationPage = isset($rmgSnapshot['settings']['verification_page']) ? $rmgSnapshot['settings']['verification_page'] : array();
$rmgPrivacyModule = isset($rmgSnapshot['settings']['privacy_module']) ? $rmgSnapshot['settings']['privacy_module'] : array();
$rmgPrivacyMenus = isset($rmgSnapshot['settings']['privacy_menus']) ? $rmgSnapshot['settings']['privacy_menus'] : array();
$clientPrivacyMenus = array();
$clientPrivacyTopicButtons = array();
foreach (array('privacy','contact','child','delete') as $privacyKey) {
    $m = isset($rmgPrivacyMenus[$privacyKey]) ? $rmgPrivacyMenus[$privacyKey] : array();
    $p = isset($rmgPrivacyModule['pages'][$privacyKey]) ? $rmgPrivacyModule['pages'][$privacyKey] : array();
    $ok = !empty($rmgPrivacyModule['enabled']) && !empty($m['enabled']) && !empty($p['enabled']) && rmgRankAllowed($m['visible_ranks'] ?? '') && rmgRankAllowed($p['allowed_ranks'] ?? '');
    $m['enabled'] = $ok ? 1 : 0; $m['route'] = $privacyKey;
    $clientPrivacyMenus[] = $m;
    if (in_array($privacyKey, array('privacy','child','delete'), true)
        && !empty($rmgPrivacyModule['enabled']) && !empty($p['enabled'])
        && !empty($m['topic_enabled']) && rmgRankAllowed($m['topic_ranks'] ?? '')
        && rmgRankAllowed($p['allowed_ranks'] ?? '')) {
        $clientPrivacyTopicButtons[] = array(
            'route'=>$privacyKey,
            'label'=>(string)($m['short_label'] ?? $m['label'] ?? $privacyKey),
            'icon'=>(string)($m['icon'] ?? 'fa-shield-halved'),
            'color'=>(string)($m['icon_color'] ?? '#6d28d9')
        );
    }
}
$rmgRankMenuVisible = !empty($rmgMenu['enabled']) && (!empty($rmgMenu['desktop']) || !empty($rmgMenu['mobile']))
    && !empty($rmgPageSettings['enabled']) && rmgRankAllowed($rmgMenu['visible_ranks'] ?? '')
    && rmgRankAllowed($rmgPageSettings['allowed_ranks'] ?? '');
$rmgVerificationHasTheme = rmgRankAllowed($rmgVerificationPage['blue']['allowed_ranks'] ?? '') || rmgRankAllowed($rmgVerificationPage['gold']['allowed_ranks'] ?? '');
$rmgVerificationMenuVisible = !empty($rmgVerificationMenu['enabled']) && (!empty($rmgVerificationMenu['desktop']) || !empty($rmgVerificationMenu['mobile']))
    && !empty($rmgVerificationPage['enabled']) && rmgRankAllowed($rmgVerificationPage['allowed_ranks'] ?? '')
    && $rmgVerificationHasTheme && rmgRankAllowed($rmgVerificationMenu['visible_ranks'] ?? '');
if (!$rmgRankMenuVisible && !$rmgVerificationMenuVisible && !array_filter($clientPrivacyMenus, function($m){ return !empty($m['enabled']); }) && !$clientPrivacyTopicButtons) { return; }
// Pass only the independently authorized menu states to the browser. The JS menu
// builder must never infer role access from raw, unrestricted configuration.
$clientRankMenu = $rmgMenu;
$clientVerificationMenu = $rmgVerificationMenu;
$clientRankMenu['enabled'] = $rmgRankMenuVisible ? 1 : 0;
$clientVerificationMenu['enabled'] = $rmgVerificationMenuVisible ? 1 : 0;
$rankMenuJson = json_encode($clientRankMenu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$verificationMenuJson = json_encode($clientVerificationMenu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$privacyMenuJson = json_encode($clientPrivacyMenus, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$privacyTopicJson = json_encode($clientPrivacyTopicButtons, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
echo '<script>window.RMG_MENU_CONFIG=' . $rankMenuJson . ';window.RMG_VERIFICATION_MENU_CONFIG=' . $verificationMenuJson . ';window.RMG_PRIVACY_MENU_CONFIG=' . $privacyMenuJson . ';window.RMG_PRIVACY_TOPIC_CONFIG=' . $privacyTopicJson . ';</script>';
echo '<script data-cfasync="false" src="addons/member_rank_guide/files/rmg-front.js?v=12"></script>';
?>
