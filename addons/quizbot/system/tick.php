<?php
$load_addons = 'quizbot';
require_once __DIR__ . '/../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/quiz_tick_engine.php';
$result=quizbot_tick(false);
echo json_encode(array('code'=>!empty($result['ok'])?1:0,'message'=>(string)($result['message']??'')),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
?>