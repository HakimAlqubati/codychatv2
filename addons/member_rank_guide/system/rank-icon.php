<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';

if (!rmgIsInstalled()) { http_response_code(404); exit; }
rmgEnsureSeeded();

$name = isset($_GET['f']) ? basename((string)$_GET['f']) : '';
if (!preg_match('/^rmg-[a-f0-9]{24}\.(png|jpg|webp|svg)$/', $name)) { http_response_code(404); exit; }

$isAdmin = function_exists('canManageAddons') && canManageAddons();
$draft = !empty($_GET['draft']) && $isAdmin;
$snapshot = $draft ? rmgGetDraftSnapshot() : rmgGetPublishedSnapshot();
$settings = isset($snapshot['settings']) && is_array($snapshot['settings']) ? $snapshot['settings'] : array();
$page = isset($settings['page']) && is_array($settings['page']) ? $settings['page'] : array();
if (!$draft && (empty($page['enabled']) || !rmgRankAllowed($page['allowed_ranks'] ?? ''))) {
    http_response_code(403);
    exit;
}

$logicalName = 'uploads/' . $name;
$referenced = false;
foreach ((array)($snapshot['cards'] ?? array()) as $card) {
    if (!is_array($card)) continue;
    if (($card['icon_type'] ?? '') === 'image'
        && hash_equals($logicalName, (string)($card['icon_value'] ?? ''))
        && ($draft || !isset($card['is_visible']) || (int)$card['is_visible'] === 1)) {
        $referenced = true;
        break;
    }
}
// An administrator may preview a newly uploaded asset before saving its card.
if (!$referenced && !$draft) { http_response_code(404); exit; }

$file = rmgIconAssetFile($logicalName, true);
if (!$file || !is_file($file) || !is_readable($file)) { http_response_code(404); exit; }
$extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$mime = array('png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp','svg'=>'image/svg+xml');
if (!isset($mime[$extension])) { http_response_code(415); exit; }

header('Content-Type: ' . $mime[$extension]);
header('Content-Disposition: inline; filename="' . $name . '"');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; script-src 'none'; object-src 'none'; base-uri 'none'; sandbox");
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
