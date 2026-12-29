<?php
require(__DIR__ . '/../config_session.php');

function installAddon() {
    global $mysqli, $data;
    if (!canManageAddons()) {
        echo boomError('error');
        die();
    }
    if (!setPost('addons')) {
        die();
    }
    $addon = escape($_POST['addons']);
    $path = BOOM_PATH . '/addons/' . $addon . '/system/install.php';
    if (!file_exists($path)) {
        echo boomError('error');
        die();
    }
    require($path);
    if (!isset($ad) || !isset($ad['name'])) {
        echo boomError('error');
        die();
    }
    $check = $mysqli->query("SELECT * FROM boom_addons WHERE addons = '$addon'");
    if ($check->num_rows > 0) {
        echo boomError('error');
        die();
    }
    $access = isset($ad['access']) ? (int)$ad['access'] : 0;
    $custom1 = isset($ad['custom1']) ? $ad['custom1'] : '';
    $custom2 = isset($ad['custom2']) ? $ad['custom2'] : '';
    $custom3 = isset($ad['custom3']) ? $ad['custom3'] : '';
    $custom4 = isset($ad['custom4']) ? $ad['custom4'] : '';
    $custom5 = isset($ad['custom5']) ? $ad['custom5'] : '';
    $custom6 = isset($ad['custom6']) ? $ad['custom6'] : '';
    $custom7 = isset($ad['custom7']) ? $ad['custom7'] : '';
    $custom8 = isset($ad['custom8']) ? $ad['custom8'] : '';
    $custom9 = isset($ad['custom9']) ? $ad['custom9'] : '';
    $custom10 = isset($ad['custom10']) ? $ad['custom10'] : '';
    $bot_name = isset($ad['bot_name']) ? $ad['bot_name'] : '';
    $key = isset($ad['key']) ? $ad['key'] : '';
    $mysqli->query("INSERT INTO boom_addons (addons, addons_access, custom1, custom2, custom3, custom4, custom5, custom6, custom7, custom8, custom9, custom10, bot_name, addons_key) VALUES ('$addon', '$access', '$custom1', '$custom2', '$custom3', '$custom4', '$custom5', '$custom6', '$custom7', '$custom8', '$custom9', '$custom10', '$bot_name', '$key')");
    $insert_id = $mysqli->insert_id;
    if (isset($ad['sql'])) {
        $mysqli->multi_query($ad['sql']);
        while ($mysqli->next_result()) {;}
    }
    if (!empty($ad['bot_type']) && !empty($bot_name)) {
        $bot_check = $mysqli->query("SELECT user_id FROM boom_users WHERE user_name = '$bot_name'");
        if ($bot_check->num_rows > 0) {
            $bot_row = $bot_check->fetch_assoc();
            $bot_id = $bot_row['user_id'];
        } else {
            $mysqli->query("INSERT INTO boom_users (user_name, user_ip, user_join, user_password, user_rank, user_tumb, user_bot) VALUES ('$bot_name', '0.0.0.0', '" . time() . "', '" . randomPass() . "', '" . botRank() . "', 'default_bot.png', '1')");
            $bot_id = $mysqli->insert_id;
            $mysqli->query("INSERT IGNORE INTO boom_users_data (uid) VALUES ('$bot_id')");
        }
        $mysqli->query("UPDATE boom_addons SET bot_id = '$bot_id' WHERE addons_id = '$insert_id'");
    }
    echo batch(
        batchSuccess('action_complete'),
        batchRequest('system/pages/admin/setting_addons.php')
    );
    die();
}

function uninstallAddon() {
    global $mysqli, $data;
    if (!canManageAddons()) {
        echo boomError('error');
        die();
    }
    if (!setPost('addons')) {
        die();
    }
    $addon = escape($_POST['addons']);
    $uninstallPath = BOOM_PATH . '/addons/' . $addon . '/system/uninstall.php';
    if (file_exists($uninstallPath)) {
        require($uninstallPath);
    }
    $mysqli->query("DELETE FROM boom_addons WHERE addons = '$addon'");
    echo batch(
        batchSuccess('action_complete'),
        batchRequest('system/pages/admin/setting_addons.php')
    );
    die();
}

if (isset($_POST['aca_add_addons'])) {
    installAddon();
    die();
}
if (isset($_POST['aca_del_addons'])) {
    uninstallAddon();
    die();
}
die();
