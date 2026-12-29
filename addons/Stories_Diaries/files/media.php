<?php
$load_addons = 'Stories_Diaries';
// Media tags use GET; bridge the per-session CSRF token into CodyChat's standard addon guard.
if (isset($_GET['token']) && !isset($_POST['token'])) { $_POST['token'] = (string)$_GET['token']; }
require_once dirname(__DIR__, 3) . '/system/config_addons.php';
require_once dirname(__DIR__) . '/system/addons_function.php';
$mediaId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$media = sd_get_media($mediaId);
if (!$media) { http_response_code(404); exit; }
$allowed = false;
if ((int)$media['status'] === 0) {
    $allowed = (int)$media['user_id'] === (int)$data['user_id'] || sd_is_admin();
} elseif ((int)$media['story_id'] > 0) {
    $story = sd_find_story((int)$media['story_id']);
    $allowed = sd_is_enabled('story') && $story && sd_can_view($story, 'story');
} elseif ((int)$media['diary_id'] > 0) {
    $diary = sd_find_diary((int)$media['diary_id']);
    $allowed = sd_is_enabled('diary') && $diary && sd_can_view($diary, 'diary');
}
if (!$allowed) { http_response_code(403); exit; }
$path = sd_media_path((string)$media['file_name']);
if (!$path) { http_response_code(404); exit; }
$size = filesize($path);
$modified = (int)@filemtime($path);
$etag = 'W/"' . hash('sha256', (string)$media['file_name'] . ':' . $size . ':' . $modified) . '"';
$mime = (string)$media['mime_type'];
$start = 0; $end = $size - 1; $status = 200;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] !== '') $start = (int)$m[1];
    if ($m[2] !== '') $end = min($end, (int)$m[2]);
    if ($start > $end || $start >= $size) { header('Content-Range: bytes */'.$size); http_response_code(416); exit; }
    $status = 206;
}
http_response_code($status);
header('Content-Type: '.$mime);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: private, no-store, max-age=0');
header('ETag: '.$etag);
if($modified>0)header('Last-Modified: '.gmdate('D, d M Y H:i:s',$modified).' GMT');
if(!isset($_SERVER['HTTP_RANGE']) && isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH'])===$etag){http_response_code(304);exit;}
header('Accept-Ranges: bytes');
header('Content-Length: '.($end-$start+1));
if ($status === 206) header("Content-Range: bytes {$start}-{$end}/{$size}");
if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
$fp = fopen($path, 'rb');
if (!$fp) { http_response_code(404); exit; }
fseek($fp, $start);
$remaining = $end - $start + 1;
while ($remaining > 0 && !feof($fp)) {
    $chunk = fread($fp, min(8192, $remaining));
    if ($chunk === false || $chunk === '') break;
    echo $chunk;
    $remaining -= strlen($chunk);
    if (connection_aborted()) break;
}
fclose($fp);
exit;
?>
