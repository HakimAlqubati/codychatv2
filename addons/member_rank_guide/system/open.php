<?php
require(__DIR__ . '/../../../system/config_session.php');
require_once __DIR__ . '/functions.php';
if (!rmgIsInstalled()) { die(); }
rmgEnsureSeeded();
$snapshot = rmgGetPublishedSnapshot();
$pageSettings = isset($snapshot['settings']['page']) ? $snapshot['settings']['page'] : array();
if (empty($pageSettings['enabled'])) { http_response_code(404); die(); }
if (!rmgRankAllowed($pageSettings['allowed_ranks'] ?? '')) { http_response_code(403); die(); }
$html = rmgRenderPage($snapshot);
echo batch(
    batchContent('warp_show_chat', $html),
    batchAction('rmgPageOpened')
);
?>
