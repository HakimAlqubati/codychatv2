<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/../system/functions.php';
if (!rmgIsInstalled()) { http_response_code(404); exit; }
rmgEnsureSeeded();
$name = isset($_GET['f']) ? rmgVerificationAssetName($_GET['f']) : '';
if ($name === '') { http_response_code(404); exit; }
$draft = !empty($_GET['draft']) && function_exists('canManageAddons') && canManageAddons();
$snapshot = $draft ? rmgGetDraftSnapshot() : rmgGetPublishedSnapshot();
$module = $snapshot['settings']['privacy_module'] ?? array();
if ($draft && !canManageAddons()) { http_response_code(403); exit; }
if (!$draft && empty($module['enabled'])) { http_response_code(403); exit; }
if (!function_exists('rmgPrivacyAssetReferenceState')) {
    function rmgPrivacyAssetReferenceState($node, $assetName, $ancestorAllowed = true) {
        if (!is_array($node)) return array(false, false);
        $allowed = $ancestorAllowed;
        if (array_key_exists('enabled', $node) && empty($node['enabled'])) $allowed = false;
        if (array_key_exists('allowed_ranks', $node) && !rmgRankAllowed($node['allowed_ranks'])) $allowed = false;
        $referenced = false; $authorized = false;
        foreach ($node as $key => $value) {
            if (in_array((string)$key, array('image','image_ar','image_en','icon_image','footer_icon_image'), true) && is_string($value) && hash_equals($assetName, $value)) {
                $referenced = true;
                if ($allowed) $authorized = true;
            } elseif (is_array($value)) {
                $state = rmgPrivacyAssetReferenceState($value, $assetName, $allowed);
                $referenced = $referenced || $state[0];
                $authorized = $authorized || $state[1];
            }
        }
        return array($referenced, $authorized);
    }
}
$referenced = false; $authorized = false;
foreach (array('privacy','contact','child','delete') as $route) {
    $page = $module['pages'][$route] ?? array();
    $pageAllowed = !empty($page['enabled']) && rmgRankAllowed($page['allowed_ranks'] ?? '');
    $state = rmgPrivacyAssetReferenceState($page, $name, $pageAllowed);
    $referenced = $referenced || $state[0];
    $authorized = $authorized || $state[1];
}
if (!$referenced) { http_response_code(404); exit; }
if (!$draft && !$authorized) { http_response_code(403); exit; }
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
header('Cache-Control: private, max-age=86400');
header('ETag: "' . hash_file('sha256', $file) . '"');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
