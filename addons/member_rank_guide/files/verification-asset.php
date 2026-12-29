<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/../system/functions.php';
if (!rmgIsInstalled()) { http_response_code(404); exit; }
rmgEnsureSeeded();
$name = isset($_GET['f']) ? rmgVerificationAssetName($_GET['f']) : '';
if ($name === '') { http_response_code(404); exit; }
$draft = !empty($_GET['draft']) && function_exists('canManageAddons') && canManageAddons();
$snapshot = $draft ? rmgGetDraftSnapshot() : rmgGetPublishedSnapshot();
$settings = isset($snapshot['settings']['verification_page']) ? $snapshot['settings']['verification_page'] : array();
if ($draft && !canManageAddons()) { http_response_code(403); exit; }
if (!$draft && (empty($settings['enabled']) || !rmgRankAllowed($settings['allowed_ranks'] ?? ''))) { http_response_code(403); exit; }

// Only expose images actually referenced by the selected snapshot. Re-apply the
// same rank gates used by the page route so hidden blue/gold artwork cannot be
// fetched just by copying its image endpoint URL.
$commonJson = json_encode(array(
    'requirements' => $settings['requirements'] ?? array(),
    'footer_icon_image' => $settings['footer_icon_image'] ?? ''
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$referencedCommon = strpos((string)$commonJson, $name) !== false;
$referencedInTheme = false;
$themeAllowed = false;
foreach (array('blue','gold') as $themeKey) {
    $theme = isset($settings[$themeKey]) && is_array($settings[$themeKey]) ? $settings[$themeKey] : array();
    $themeJson = json_encode($theme, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (strpos((string)$themeJson, $name) !== false) {
        $referencedInTheme = true;
        if ($draft || rmgRankAllowed($theme['allowed_ranks'] ?? '')) $themeAllowed = true;
    }
}
if (!$draft && !$referencedCommon && !$referencedInTheme) { http_response_code(404); exit; }
if (!$draft && !$referencedCommon && !$themeAllowed) { http_response_code(403); exit; }
$privateDir = rmgVerificationPrivateDir(false);
if (!$privateDir) { http_response_code(404); exit; }
$file = $privateDir . DIRECTORY_SEPARATOR . $name;
if (!is_file($file)) { http_response_code(404); exit; }
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$mime = array('png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp','svg'=>'image/svg+xml');
if (!isset($mime[$ext])) { http_response_code(415); exit; }
header('Content-Type: ' . $mime[$ext]);
header('Content-Disposition: inline; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; script-src 'none'; object-src 'none'; base-uri 'none'; sandbox");
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
