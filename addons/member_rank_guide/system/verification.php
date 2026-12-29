<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';
if (!rmgIsInstalled()) { die(); }
rmgEnsureSeeded();
$snapshot = rmgGetPublishedSnapshot();
$vp = isset($snapshot['settings']['verification_page']) ? $snapshot['settings']['verification_page'] : array();
if (empty($vp['enabled']) || !rmgRankAllowed($vp['allowed_ranks'] ?? '')) { die(); }
$allowedThemes = array();
foreach (array('blue','gold') as $themeKey) { if (rmgRankAllowed($vp[$themeKey]['allowed_ranks'] ?? '')) $allowedThemes[] = $themeKey; }
if (!$allowedThemes) { http_response_code(403); die(); }
$vp['_allowed_themes'] = $allowedThemes;
require_once __DIR__ . '/../files/verification-render.php';
$html = rmgRenderVerificationPage($vp);
echo batch(batchContent('warp_show_chat', $html), batchAction('rmgPageOpened'));
?>
