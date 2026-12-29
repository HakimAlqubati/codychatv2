<?php
// Read-only authenticated icon delivery. This endpoint deliberately does not
// require the POST CSRF token because browsers request <img> resources with GET.
require(__DIR__ . '/../../../system/session.php');
require(__DIR__ . '/../../../system/database.php');
require(__DIR__ . '/../../../system/controller.php');
require(__DIR__ . '/../../../system/function.php');
require(__DIR__ . '/../../../system/function_all.php');
require(__DIR__ . '/../../../system/function_bus.php');
require(__DIR__ . '/../../../system/function_sranking.php');
require(__DIR__ . '/../../../system/settings.php');
require(__DIR__ . '/../../../system/function_redis.php');
if (checkRateLimit()) { http_response_code(429); exit; }
mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli(BOOM_DHOST, BOOM_DUSER, BOOM_DPASS, BOOM_DNAME);
if (mysqli_connect_errno()) { http_response_code(503); exit; }
$pass = escape(isset($_COOKIE[BOOM_PREFIX . 'utk']) ? $_COOKIE[BOOM_PREFIX . 'utk'] : '');
$ident = escape(isset($_COOKIE[BOOM_PREFIX . 'userid']) ? $_COOKIE[BOOM_PREFIX . 'userid'] : '', true);
$data = getUserSession($ident, $pass);
if (empty($data) || !validSession()) { http_response_code(403); exit; }
define('BOOM_LANG', $data['user_language']);
require(__DIR__ . '/../../../system/language/' . BOOM_LANG . '/language.php');
require(__DIR__ . '/../../../system/language/' . BOOM_LANG . '/response.php');
date_default_timezone_set($data['user_timezone']);
$load_addons = 'store';
define('BOOM_ADDONS', $load_addons);
$addons = addonsDetails($load_addons);
if (empty($addons)) { http_response_code(404); exit; }
require(__DIR__ . '/addons_function.php');
require(addonsLang($load_addons));
if (isKicked($data) || isBanned($data) || isBot($data)) { http_response_code(403); exit; }
if (!boomAllow((int)$addons['addons_access']) || (!storeCanOpen($data) && !storeAdminCan('view'))) { http_response_code(403); exit; }
$name = isset($_GET['f']) ? basename((string)$_GET['f']) : '';
if ($name === '' || !storeIconExists($name)) { http_response_code(404); exit; }
$path = dirname(__DIR__) . '/files/icons/' . $name;
if (!is_file($path) || !is_readable($path)) { http_response_code(404); exit; }
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$types = array('svg'=>'image/svg+xml', 'png'=>'image/png', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'webp'=>'image/webp');
if (!isset($types[$ext])) { http_response_code(415); exit; }
header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
readfile($path);
exit;
