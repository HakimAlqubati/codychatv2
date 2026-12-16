<?php
$load_addons = 'voice_record';
require(__DIR__ . '/../../../system/config_addons.php');

function saveVoiceRecord(){
    global $mysqli;
    if (!canManageAddons()) return 0;

    $access = isset($_POST['set_voice_access']) ? (int)$_POST['set_voice_access'] : -1;
    $main = isset($_POST['set_voice_main']) ? (int)$_POST['set_voice_main'] : -1;
    $mainTime = isset($_POST['set_voice_main_time']) ? (int)$_POST['set_voice_main_time'] : 0;
    $private = isset($_POST['set_voice_private']) ? (int)$_POST['set_voice_private'] : -1;
    $privateTime = isset($_POST['set_voice_private_time']) ? (int)$_POST['set_voice_private_time'] : 0;

    if ($access < 1 || $access > 100 || !function_exists('validRank') || !validRank($access)) return 0;
    if (!in_array($main, array(0, 1), true) || !in_array($private, array(0, 1), true)) return 0;
    if ($mainTime < 5 || $mainTime > 120 || $mainTime % 5 !== 0 || $privateTime < 5 || $privateTime > 120 || $privateTime % 5 !== 0) return 0;

    $stmt = $mysqli->prepare("UPDATE boom_addons SET addons_access = ?, custom2 = ?, custom3 = ?, custom4 = ?, custom5 = ? WHERE addons = 'voice_record'");
    if (!$stmt) return 0;
    $stmt->bind_param('iiiii', $access, $main, $private, $mainTime, $privateTime);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('voice_record');
    return $ok ? 5 : 0;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_voice_access'], $_POST['set_voice_main'], $_POST['set_voice_main_time'], $_POST['set_voice_private'], $_POST['set_voice_private_time']) && canManageAddons()){
    echo saveVoiceRecord();
    die();
}
else {
    die();
}

?>