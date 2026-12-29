<?php
$root = dirname(__DIR__, 3);
require_once $root . '/system/config.php';
require_once __DIR__ . '/helpers.php';
if ($chat_install != 1) { http_response_code(503); exit; }
$settings = cnf_settings();
if (empty($settings['enabled']) || empty($settings['page_enabled'])) { http_response_code(404); exit; }
$type = isset($_GET['type']) ? (string)$_GET['type'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1 || !in_array($type, array('announcement', 'private'), true)) { http_response_code(404); exit; }
$path = '';
$now = cnf_now();
if ($type === 'announcement') {
    $stmt = $mysqli->prepare("SELECT * FROM boom_chatnotif_announcements WHERE id = ? AND status = 'active' AND is_deleted = 0 AND (expires_at = 0 OR expires_at > ?) LIMIT 1");
    if (!$stmt) { http_response_code(500); exit; }
    $stmt->bind_param('ii', $id, $now);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if (!$row || !cnf_user_can_view_announcement($row)) { http_response_code(404); exit; }
    $path = (string)$row['image_path'];
} else {
    if (empty($settings['private_enabled']) || !cnf_is_logged()) { http_response_code(404); exit; }
    $uid = (int)$data['user_id'];
    $stmt = $mysqli->prepare("SELECT p.image_path FROM boom_chatnotif_private p INNER JOIN boom_chatnotif_private_recipient pr ON pr.notification_id = p.id AND pr.user_id = ? WHERE p.id = ? AND p.status = 'active' AND p.is_deleted = 0 AND (p.expires_at = 0 OR p.expires_at > ?) LIMIT 1");
    if (!$stmt) { http_response_code(500); exit; }
    $stmt->bind_param('iii', $uid, $id, $now);
    $stmt->execute();
    $stmt->bind_result($path);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found) { http_response_code(404); exit; }
}
$expected = 'addons/chat_notifications/upload/';
if (strpos($path, $expected) !== 0) { http_response_code(404); exit; }
$name = basename($path);
$folder = realpath(dirname(__DIR__) . '/upload');
$file = $folder ? realpath($folder . DIRECTORY_SEPARATOR . $name) : false;
if (!$folder || !$file || strpos($file, rtrim($folder, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) { http_response_code(404); exit; }
$info = @getimagesize($file);
$allowed = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
if (!$info || empty($info['mime']) || !in_array($info['mime'], $allowed, true)) { http_response_code(404); exit; }
header('Content-Type: ' . $info['mime']);
header('Content-Length: ' . filesize($file));
header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '', $name) . '"');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
