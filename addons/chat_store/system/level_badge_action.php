<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
if (!canManageAddons() || !isset($_POST['save_settings'])) { http_response_code(403); exit('0'); }
$settings = array(
 'size' => max(16, min(38, (int)($_POST['size'] ?? 22))),
 'font_size' => max(9, min(19, (int)($_POST['font_size'] ?? 11))),
 'x' => max(-28, min(28, (int)($_POST['x'] ?? -7))),
 'y' => max(-28, min(28, (int)($_POST['y'] ?? 0)))
);
$file = __DIR__ . '/../files/level_badge_settings.json';
if (is_link($file)) { http_response_code(500); exit('0'); }
echo file_put_contents($file, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false ? '1' : '0';
?>
