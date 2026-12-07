<?php
require(__DIR__ . '/../config_session.php');
require(BOOM_PATH . '/system/language/' . $data['user_language'] . '/console.php');

function loadConsole() {
    global $mysqli, $data, $lang;
    if (!canManageConsole()) {
        die();
    }
    $console = '';
    $get_console = $mysqli->query("SELECT *,
        (SELECT user_name FROM boom_users WHERE user_id = hunter) AS chunter,
        (SELECT user_name FROM boom_users WHERE user_id = target) AS ctarget,
        (SELECT room_name FROM boom_rooms WHERE room_id = room) AS croom
        FROM boom_console ORDER BY id DESC LIMIT 100");
    if ($get_console->num_rows > 0) {
        while ($row = $get_console->fetch_assoc()) {
            $console .= boomTemplate('element/console_log', $row);
        }
    } else {
        $console = emptyZone($lang['empty']);
    }
    echo batch(batchContent('console_results', $console));
    die();
}

function searchConsole() {
    global $mysqli, $data, $lang;
    if (!canManageConsole()) {
        die();
    }
    if (!setPost('aca_sconsole')) {
        die();
    }
    $search = escape($_POST['aca_sconsole']);
    $console = '';
    $get_console = $mysqli->query("SELECT * FROM (
        SELECT *,
        (SELECT user_name FROM boom_users WHERE user_id = hunter) AS chunter,
        (SELECT user_name FROM boom_users WHERE user_id = target) AS ctarget,
        (SELECT room_name FROM boom_rooms WHERE room_id = room) AS croom
        FROM boom_console
    ) t WHERE ctext LIKE '%$search%' OR chunter LIKE '%$search%' OR ctarget LIKE '%$search%' ORDER BY id DESC LIMIT 100");
    if ($get_console->num_rows > 0) {
        while ($row = $get_console->fetch_assoc()) {
            $console .= boomTemplate('element/console_log', $row);
        }
    } else {
        $console = emptyZone($lang['empty']);
    }
    echo batch(batchContent('console_results', $console));
    die();
}

function clearConsole() {
    global $mysqli, $data, $lang;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    $mysqli->query("TRUNCATE boom_console");
    boomConsole('clear_console');
    $console = '';
    $get_console = $mysqli->query("SELECT *,
        (SELECT user_name FROM boom_users WHERE user_id = hunter) AS chunter,
        (SELECT user_name FROM boom_users WHERE user_id = target) AS ctarget,
        (SELECT room_name FROM boom_rooms WHERE room_id = room) AS croom
        FROM boom_console ORDER BY id DESC LIMIT 100");
    if ($get_console->num_rows > 0) {
        while ($row = $get_console->fetch_assoc()) {
            $console .= boomTemplate('element/console_log', $row);
        }
    } else {
        $console = emptyZone($lang['empty']);
    }
    echo batch(
        batchHideModal(),
        batchContent('console_results', $console),
        batchSuccess('action_complete')
    );
    die();
}

if (isset($_POST['aca_lconsole'])) {
    loadConsole();
    die();
}
if (isset($_POST['aca_sconsole'])) {
    searchConsole();
    die();
}
if (isset($_POST['aca_cconsole'])) {
    clearConsole();
    die();
}
die();
