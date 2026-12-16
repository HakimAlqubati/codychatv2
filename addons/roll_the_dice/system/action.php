<?php
$load_addons = 'roll_the_dice';
require('../../../system/config_addons.php');

if (isset($_POST['save']) && canManageAddons()) {
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 0;
    $room = isset($_POST['room']) ? (int)$_POST['room'] : 0;
    $showScores = isset($_POST['show_scores']) ? (int)$_POST['show_scores'] : 0;
    if (!in_array($status, array(0,1), true) || !in_array($showScores, array(0,1), true) || $room < 0) { echo '0'; exit; }
    $stmt = $mysqli->prepare("UPDATE boom_addons SET custom1 = ?, custom2 = ?, custom3 = ? WHERE addons = 'roll_the_dice'");
    if (!$stmt) { echo '0'; exit; }
    $stmt->bind_param('iii', $room, $status, $showScores);
    $ok = $stmt->execute(); $stmt->close();
    if ($ok && function_exists('redisUpdateAddons')) redisUpdateAddons('roll_the_dice');
    echo $ok ? '5' : '0'; exit;
}
if (isset($_POST['reset_score']) && canManageAddons()) {
    $ok = $mysqli->query('DELETE FROM boom_dicegame_scores');
    echo $ok ? '1' : '0'; exit;
}
if (isset($_POST['user']) && boomAllow((int)$addons['addons_access']) && (int)$addons['custom2'] === 1 && (int)$data['user_roomid'] === (int)$addons['custom1']) {
    rollTheDice((int)$_POST['user']);
    exit;
}
echo '0';
