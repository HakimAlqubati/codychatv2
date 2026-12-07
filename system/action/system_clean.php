<?php
require(__DIR__ . '/../config_session.php');

function cleanSystemData() {
    global $mysqli, $data;
    if (!boomAllow(70)) {
        return;
    }
    $mysqli->query("DELETE FROM boom_session WHERE session_time < " . (time() - 86400));
    $mysqli->query("DELETE FROM boom_console WHERE cdate < " . (time() - 604800));
    $mysqli->query("DELETE FROM boom_notification WHERE notify_date < " . (time() - 604800));
    $mysqli->query("UPDATE boom_users SET user_kick = 0 WHERE user_kick > 0 AND user_kick < " . time());
    $mysqli->query("UPDATE boom_users SET user_mute = 0 WHERE user_mute > 0 AND user_mute < " . time());
    $mysqli->query("UPDATE boom_users SET user_action = 0 WHERE user_action > 0 AND user_action < " . time());
    $mysqli->query("DELETE FROM boom_room_action WHERE action_blocked < " . time() . " AND action_blocked > 0");
    $mysqli->query("DELETE FROM boom_room_action WHERE action_muted < " . time() . " AND action_muted > 0");
    return boomCode(1);
}

if (isset($_POST['clean_data'])) {
    echo cleanSystemData();
    die();
}
die();
