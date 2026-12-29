<?php
require dirname(__DIR__, 2) . '/system/config.php';
if (!isset($chat_install) || $chat_install !== 1 || empty($data) || !validSession() || isKicked($data) || isBanned($data) || isBot($data)) {
    http_response_code(403); exit('غير مصرح بالوصول.');
}
define('BOOM_ADDONS', 'confession_chair');
require_once __DIR__ . '/system/addons_function.php';
$addons = addonsDetails('confession_chair');
if (empty($addons)) { http_response_code(404); exit('الإضافة غير مثبتة.'); }
$ccSettings = ccChairSettings();
if (!ccChairCanPage($data, $ccSettings)) { http_response_code(403); exit('ليس لديك صلاحية فتح كرسي الاعتراف.'); }
ccChairMarkNoticesSeen((int)$data['user_id']);
$CC_CHAIR_TOKEN = setToken();
$CC_CHAIR_USER_ID = (int)$data['user_id'];
$CC_CHAIR_SESSION_HINT = isset($_GET['session']) ? (int)$_GET['session'] : 0;
$CC_CHAIR_QUESTION_HINT = isset($_GET['question']) ? (int)$_GET['question'] : 0;
$CC_CHAIR_KIND_HINT = isset($_GET['kind']) && $_GET['kind'] === 'reply' ? 'reply' : 'question';
include __DIR__ . '/files/view.php';
?>
