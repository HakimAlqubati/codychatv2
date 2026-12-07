<?php
require(__DIR__ . '/../config_session.php');

function addonIdIsValid($addon) {
    return is_string($addon) && preg_match('/\A[A-Za-z0-9_-]{1,64}\z/D', $addon) === 1;
}
function addonInstallError() {
    echo boomError('error');
    die();
}
function addonSystemPath($addon, $file) {
    if (!addonIdIsValid($addon)) return false;
    $base = realpath(BOOM_PATH . '/addons');
    $candidate = realpath(BOOM_PATH . '/addons/' . $addon . '/system/' . $file);
    if (!$base || !$candidate || !is_file($candidate)) return false;
    $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strpos($candidate, $prefix) !== 0) return false;
    return $candidate;
}
function installAddon() {
    global $mysqli;
    if (!boomAllow(100) || !setPost('addons')) addonInstallError();
    $addon = trim((string)$_POST['addons']);
    $path = addonSystemPath($addon, 'install.php');
    if (!$path) addonInstallError();

    $check = $mysqli->prepare('SELECT addons_id FROM boom_addons WHERE addons = ? LIMIT 1');
    if (!$check) addonInstallError();
    $check->bind_param('s', $addon);
    $check->execute();
    $check->store_result();
    $alreadyInstalled = $check->num_rows > 0;
    $check->close();
    if ($alreadyInstalled) addonInstallError();

    require $path;
    if (!isset($ad) || !is_array($ad) || !isset($ad['name']) || (string)$ad['name'] !== $addon) addonInstallError();

    $access = isset($ad['access']) ? (int)$ad['access'] : 0;
    $values = array($addon, $access);
    $types = 'si';
    for ($i = 1; $i <= 10; $i++) {
        $keyName = 'custom' . $i;
        $value = isset($ad[$keyName]) && is_scalar($ad[$keyName]) ? (string)$ad[$keyName] : '';
        $values[] = $value;
        $types .= 's';
    }
    $botName = isset($ad['bot_name']) && is_scalar($ad['bot_name']) ? trim((string)$ad['bot_name']) : '';
    if ($botName !== '') {
        $existingName = $mysqli->prepare('SELECT user_id, user_bot FROM boom_users WHERE user_name = ? LIMIT 1');
        if (!$existingName) addonInstallError();
        $existingName->bind_param('s', $botName);
        $existingName->execute();
        $existingName->bind_result($existingNameId, $existingNameIsBot);
        $nameFound = $existingName->fetch();
        $existingName->close();
        if ($nameFound && (int)$existingNameIsBot !== 1) addonInstallError();
    }
    $addonKey = isset($ad['key']) && is_scalar($ad['key']) ? (string)$ad['key'] : '';
    $values[] = $botName;
    $values[] = $addonKey;
    $types .= 'ss';

    $stmt = $mysqli->prepare('INSERT INTO boom_addons (addons, addons_access, custom1, custom2, custom3, custom4, custom5, custom6, custom7, custom8, custom9, custom10, bot_name, addons_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) addonInstallError();
    $bindArgs = array($types);
    foreach ($values as $index => &$value) { $bindArgs[] = &$value; }
    $bound = call_user_func_array(array($stmt, 'bind_param'), $bindArgs);
    unset($value);
    if (!$bound) { $stmt->close(); addonInstallError(); }
    $saved = $stmt->execute();
    $insertId = (int)$stmt->insert_id;
    $stmt->close();
    if (!$saved || $insertId < 1) addonInstallError();
    if (function_exists('redisUpdateAddons')) redisUpdateAddons($addon);

    if (isset($ad['sql']) && is_string($ad['sql']) && trim($ad['sql']) !== '') {
        if (!$mysqli->multi_query($ad['sql'])) {
            $del = $mysqli->prepare('DELETE FROM boom_addons WHERE addons_id = ? LIMIT 1');
            if ($del) { $del->bind_param('i', $insertId); $del->execute(); $del->close(); }
            addonInstallError();
        }
        do { if ($res = $mysqli->store_result()) $res->free(); } while ($mysqli->more_results() && $mysqli->next_result());
        if ($mysqli->errno) {
            $del = $mysqli->prepare('DELETE FROM boom_addons WHERE addons_id = ? LIMIT 1');
            if ($del) { $del->bind_param('i', $insertId); $del->execute(); $del->close(); }
            addonInstallError();
        }
    }

    if (!empty($ad['bot_type']) && $botName !== '') {
        $botId = 0;
        $botCheck = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_name = ? LIMIT 1');
        if ($botCheck) {
            $botCheck->bind_param('s', $botName);
            $botCheck->execute();
            $botCheck->bind_result($existingBotId);
            if ($botCheck->fetch()) $botId = (int)$existingBotId;
            $botCheck->close();
        }
        if ($botId < 1) {
            $botIp = '0.0.0.0';
            $botJoin = time();
            $botPass = randomPass();
            $botRankValue = (int)botRank();
            $botTumb = 'default_bot.png';
            $botFlag = 1;
            $botInsert = $mysqli->prepare('INSERT INTO boom_users (user_name, user_ip, user_join, user_password, user_rank, user_tumb, user_bot) VALUES (?, ?, ?, ?, ?, ?, ?)');
            if ($botInsert) {
                $botInsert->bind_param('ssisisi', $botName, $botIp, $botJoin, $botPass, $botRankValue, $botTumb, $botFlag);
                if ($botInsert->execute()) $botId = (int)$botInsert->insert_id;
                $botInsert->close();
            }
            if ($botId > 0) {
                $userDataInsert = $mysqli->prepare('INSERT IGNORE INTO boom_users_data (uid) VALUES (?)');
                if ($userDataInsert) { $userDataInsert->bind_param('i', $botId); $userDataInsert->execute(); $userDataInsert->close(); }
            }
        }
        if ($botId < 1) {
            $rollback = $mysqli->prepare('DELETE FROM boom_addons WHERE addons_id = ? LIMIT 1');
            if ($rollback) { $rollback->bind_param('i', $insertId); $rollback->execute(); $rollback->close(); }
            if (function_exists('redisUpdateAddons')) redisUpdateAddons($addon);
            addonInstallError();
        }
        $update = $mysqli->prepare('UPDATE boom_addons SET bot_id = ? WHERE addons_id = ? LIMIT 1');
        if (!$update) {
            $rollback = $mysqli->prepare('DELETE FROM boom_addons WHERE addons_id = ? LIMIT 1');
            if ($rollback) { $rollback->bind_param('i', $insertId); $rollback->execute(); $rollback->close(); }
            if (function_exists('redisUpdateAddons')) redisUpdateAddons($addon);
            addonInstallError();
        }
        $update->bind_param('ii', $botId, $insertId);
        $linked = $update->execute();
        $update->close();
        if (!$linked) {
            $rollback = $mysqli->prepare('DELETE FROM boom_addons WHERE addons_id = ? LIMIT 1');
            if ($rollback) { $rollback->bind_param('i', $insertId); $rollback->execute(); $rollback->close(); }
            if (function_exists('redisUpdateAddons')) redisUpdateAddons($addon);
            addonInstallError();
        }
    }
    echo batch(batchSuccess('action_complete'), batchRequest('system/pages/admin/setting_addons.php'));
    die();
}
function uninstallAddon() {
    global $mysqli;
    if (!boomAllow(100) || !setPost('addons')) addonInstallError();
    $addon = trim((string)$_POST['addons']);
    if (!addonIdIsValid($addon)) addonInstallError();
    $check = $mysqli->prepare('SELECT addons_id FROM boom_addons WHERE addons = ? LIMIT 1');
    if (!$check) addonInstallError();
    $check->bind_param('s', $addon);
    $check->execute();
    $check->store_result();
    $installed = $check->num_rows > 0;
    $check->close();
    if (!$installed) addonInstallError();

    // The gold store uses the unified photo-frame tables. Keep the frame engine while the store is active.
    if ($addon === 'AA_photo_frame') {
        $dependency = $mysqli->prepare('SELECT addons_id FROM boom_addons WHERE addons = ? LIMIT 1');
        if (!$dependency) addonInstallError();
        $requiredAddon = 'aps_store_gold';
        $dependency->bind_param('s', $requiredAddon);
        $dependency->execute();
        $dependency->store_result();
        $inUse = $dependency->num_rows > 0;
        $dependency->close();
        if ($inUse) addonInstallError();
    }

    $uninstallPath = addonSystemPath($addon, 'uninstall.php');
    if ($uninstallPath) require $uninstallPath;
    $delete = $mysqli->prepare('DELETE FROM boom_addons WHERE addons = ? LIMIT 1');
    if (!$delete) addonInstallError();
    $delete->bind_param('s', $addon);
    $ok = $delete->execute();
    $delete->close();
    if (!$ok) addonInstallError();
    $labelDelete = $mysqli->prepare('DELETE FROM boom_addon_menu_labels WHERE addon_key = ?');
    if ($labelDelete) { $labelDelete->bind_param('s', $addon); $labelDelete->execute(); $labelDelete->close(); }
    if (function_exists('redisUpdateAddons')) redisUpdateAddons($addon);
    echo batch(batchSuccess('action_complete'), batchRequest('system/pages/admin/setting_addons.php'));
    die();
}
if (isset($_POST['aca_add_addons'])) { installAddon(); die(); }
if (isset($_POST['aca_del_addons'])) { uninstallAddon(); die(); }
die();
?>
