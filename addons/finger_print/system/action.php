<?php
$load_addons = 'finger_print';
require_once('../../../system/config_addons.php');
require_once(__DIR__ . '/runtime.php');

function fpActionFail($message = '0') { echo $message; exit; }
function fpSafeText($value, $max = 500) {
    $value = trim(strip_tags((string) $value));
    if (function_exists('mb_substr')) { return mb_substr($value, 0, $max, 'UTF-8'); }
    return substr($value, 0, $max);
}
function fpDurationExpiryFromRequest(&$durationLabel = '') {
    $now = time();
    if (!empty($_POST['duration_permanent'])) {
        $durationLabel = 'دائمة';
        return 0;
    }

    // Keep older clients working: duration was previously sent as minutes, with 0 meaning permanent.
    if (isset($_POST['duration_value'])) {
        $value = filter_var($_POST['duration_value'], FILTER_VALIDATE_INT);
        $unit = isset($_POST['duration_unit']) ? (string) $_POST['duration_unit'] : 'minutes';
    } elseif (isset($_POST['duration'])) {
        $value = filter_var($_POST['duration'], FILTER_VALIDATE_INT);
        $unit = 'minutes';
        if ($value === 0) { $durationLabel = 'دائمة'; return 0; }
    } else {
        return null;
    }

    if ($value === false || $value < 1 || $value > 36500) { return null; }
    $units = array(
        'minutes' => array(60, 'دقيقة'),
        'hours' => array(3600, 'ساعة'),
        'days' => array(86400, 'يوم'),
        'weeks' => array(604800, 'أسبوع'),
        'months' => array(2592000, 'شهر'),
    );
    if (!isset($units[$unit])) { return null; }
    $seconds = (int) $value * (int) $units[$unit][0];
    // Cap at 100 years to avoid integer overflow and accidental extreme sanctions.
    if ($seconds < 1 || $seconds > 3153600000) { return null; }
    $durationLabel = (int) $value . ' ' . $units[$unit][1];
    return $now + $seconds;
}

if (isset($_POST['fp_clear_history'])) {
    if (!boomAllow(100)) { die('0'); }
    $ok = $mysqli->query('DELETE FROM boom_fp_history');
    die($ok ? '1' : '0');
}
if (isset($_POST['fp_clear_cemetery'])) {
    if (!boomAllow(100)) { die('0'); }
    // Preserve browser fingerprints stored on member accounts. This operation
    // removes active cemetery blocks only; clearing event history is separate.
    $legacyUsers = array();
    $legacy = $mysqli->query("SELECT DISTINCT ban_user FROM boom_permabanned WHERE ban_date = 0 AND ban_user > 0");
    if ($legacy) { while ($row = $legacy->fetch_assoc()) { $legacyUsers[] = (int)$row['ban_user']; } }
    if (!$mysqli->begin_transaction()) { die('0'); }
    $ok = $mysqli->query('DELETE FROM boom_permabanned');
    if (!$ok || !$mysqli->commit()) { $mysqli->rollback(); die('0'); }
    // Restore only legacy native bans, matching the individual unban behavior.
    foreach (array_unique($legacyUsers) as $legacyUser) {
        $legacyData = userDetails($legacyUser);
        if (!empty($legacyData) && function_exists('systemUnban')) {
            systemUnban($legacyData);
        } else {
            $safeId = (int)$legacyUser;
            $mysqli->query("UPDATE boom_users SET user_banned = 0, ban_msg = '', user_action = user_action + 1 WHERE user_id = '$safeId'");
            $mysqli->query("DELETE FROM boom_banned WHERE ban_user = '$safeId'");
            if (function_exists('redisUpdateUser')) { redisUpdateUser($safeId); }
        }
    }
    die('1');
}
if (isset($_POST['fp_clear_vpn_log'])) {
    if (!boomAllow(100)) { die('0'); }
    $ok = $mysqli->query('DELETE FROM boom_fp_vpn_log');
    die($ok ? '1' : '0');
}
if (isset($_POST['fp_save_settings'])) {
    if (!boomAllow(100)) { fpActionFail(); }
    $vpnMonitor = !empty($_POST['fp_vpn_monitor']) ? 1 : 0;
    $vpnLog = !empty($_POST['fp_vpn_log']) ? 1 : 0;
    $stmt = $mysqli->prepare("UPDATE boom_fp_settings SET vpn_monitor = ?, vpn_log = ? WHERE id = 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('ii', $vpnMonitor, $vpnLog);
    $ok = $stmt->execute();
    $stmt->close();
    if (function_exists('redisUpdateAddons')) { redisUpdateAddons('finger_print'); }
    echo $ok ? '1' : '0';
    exit;
}


if (isset($_POST['fp_save_rank_permissions'])) {
    if (!boomAllow(100)) { fpActionFail(); }
    $input = isset($_POST['fp_rank_permissions']) ? json_decode((string)$_POST['fp_rank_permissions'], true) : array();
    if (!is_array($input)) { fpActionFail(); }
    $validRanks = array_values(array_unique(array_map('intval', rankList())));
    if (!in_array(99, $validRanks, true)) { $validRanks[] = 99; }
    if (!in_array(100, $validRanks, true)) { $validRanks[] = 100; }
    sort($validRanks, SORT_NUMERIC);
    $actions = fpAdminActionKeys();
    $clean = array();
    foreach ($validRanks as $rank) {
        $rank = (int)$rank;
        if ($rank < 70 || $rank >= 999 || $rank === 100) { continue; }
        $clean[(string)$rank] = array();
        foreach ($actions as $action) {
            $clean[(string)$rank][$action] = !empty($input[(string)$rank][$action]) ? 1 : 0;
        }
    }
    $encoded = json_encode($clean);
    if ($encoded === false) { fpActionFail(); }
    $stmt = $mysqli->prepare("UPDATE boom_fp_settings SET rank_permissions = ? WHERE id = 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('s', $encoded);
    $ok = $stmt->execute();
    $stmt->close();
    echo $ok ? '1' : '0';
    exit;
}

if (isset($_POST['fp_save_restrictions'])) {
    if (!boomAllow(100)) { fpActionFail(); }
    $allowedKeys = array_keys(fpDefaultRestrictionRules());
    $requested = isset($_POST['fp_restrictions']) ? json_decode((string)$_POST['fp_restrictions'], true) : array();
    if (!is_array($requested)) { fpActionFail(); }
    $rules = array();
    foreach ($allowedKeys as $key) { $rules[$key] = in_array($key, $requested, true) ? 1 : 0; }
    $rankInput = isset($_POST['fp_admin_ranks']) ? json_decode((string)$_POST['fp_admin_ranks'], true) : array(100);
    if (!is_array($rankInput)) { fpActionFail(); }
    $ranks = array();
    foreach ($rankInput as $rank) {
        $rank = (int)$rank;
        if ($rank >= 70 && $rank < 999 && !in_array($rank, $ranks, true)) { $ranks[] = $rank; }
    }
    sort($ranks, SORT_NUMERIC);
    $rulesJson = json_encode($rules);
    $rankString = implode(',', $ranks);
    $showMembers = !empty($_POST['fp_show_members']) ? 1 : 0;
    $showChat = !empty($_POST['fp_show_chat']) ? 1 : 0;
    $stmt = $mysqli->prepare("UPDATE boom_fp_settings SET jail_restrictions = ?, jail_allowed_admin_ranks = ?, jail_show_members = ?, jail_show_chat = ? WHERE id = 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('ssii', $rulesJson, $rankString, $showMembers, $showChat);
    $ok = $stmt->execute();
    $stmt->close();
    echo $ok ? '1' : '0';
    exit;
}

if (!isset($_POST['fp_ban_user']) && isset($_POST['target_fing_user'])) {
    $_POST['fp_ban_user'] = $_POST['target_fing_user'];
}
if (isset($_POST['fp_ban_user'])) {
    $targetId = (int) $_POST['fp_ban_user'];
    $user = userDetails($targetId);
    if (!fpCanManageTarget($user, 'cemetery_ban')) { fpActionFail(); }
    $fingerprint = fpPrimaryUserFingerprint($user);
    if ($fingerprint === '') { fpActionFail('100'); }
    $reason = fpSafeText(isset($_POST['reason']) ? $_POST['reason'] : '', 500);
    if ($reason === '') { fpActionFail('103'); }
    $durationLabel = '';
    $expiresAt = fpDurationExpiryFromRequest($durationLabel);
    if ($expiresAt === null) { fpActionFail('102'); }
    $now = time();
    $existingStmt = $mysqli->prepare("SELECT id FROM boom_permabanned WHERE parmakizleri = ? AND (expires_at = 0 OR expires_at > ?) LIMIT 1");
    if (!$existingStmt) { fpActionFail(); }
    $existingStmt->bind_param('si', $fingerprint, $now);
    $existingStmt->execute();
    $existingResult = $existingStmt->get_result();
    $alreadyActive = ($existingResult && $existingResult->num_rows > 0);
    $existingStmt->close();
    if ($alreadyActive) { fpActionFail('2'); }

    $stmt = $mysqli->prepare("INSERT INTO boom_permabanned (user_name,ip,ban_user,ban_hunter,parmakizleri,reason,ban_date,expires_at) VALUES (?,?,?,?,?,?,?,?)");
    if (!$stmt) { fpActionFail(); }
    $targetName = $user['user_name'];
    $ip = $user['user_ip'];
    $hunter = $data['user_name'];
    $actorId = (int) $data['user_id'];
    $date = time();
    $stmt->bind_param('ssisssii', $targetName, $ip, $targetId, $hunter, $fingerprint, $reason, $date, $expiresAt);
    $ok = $stmt->execute();
    $stmt->close();
    if (!$ok) { fpActionFail(); }
    // A new cemetery decision overrides any older account-specific exceptions for this hash.
    $clearExceptions = $mysqli->prepare("DELETE FROM boom_fp_exceptions WHERE fingerprint = ?");
    if ($clearExceptions) { $clearExceptions->bind_param('s', $fingerprint); $clearExceptions->execute(); $clearExceptions->close(); }
    fpHistory('cemetery_add', $fingerprint, $targetId, $targetName, $actorId, $hunter, $ip, $reason . ' | المدة: ' . $durationLabel);
    fpWriteSystemConsoleLog('إرسال البصمة إلى المقبرة', $targetId, $targetName, $reason . ' | المدة: ' . $durationLabel);
    echo '1';
    exit;
}

// Backwards-compatible request names from the original add-on.
if (isset($_POST['fp_unban'], $_POST['finger_id'])) {
    if (!fpCanManageAction('cemetery_unban')) { fpActionFail(); }
    $fingerId = (int) $_POST['finger_id'];
    $stmt = $mysqli->prepare("SELECT * FROM boom_permabanned WHERE id = ? LIMIT 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('i', $fingerId); $stmt->execute(); $res = $stmt->get_result();
    $record = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : array(); $stmt->close();
    if (empty($record)) { fpActionFail(); }

    // One fingerprint is one sanction: remove duplicate legacy rows together.
    $fingerprint = $record['parmakizleri'];
    $allStmt = $mysqli->prepare("SELECT ban_user, ban_date FROM boom_permabanned WHERE parmakizleri = ?");
    if (!$allStmt) { fpActionFail(); }
    $allStmt->bind_param('s', $fingerprint); $allStmt->execute(); $allRows = $allStmt->get_result();
    $legacyUsers = array();
    while ($allRows && ($legacy = $allRows->fetch_assoc())) {
        if ((int) $legacy['ban_date'] === 0 && (int) $legacy['ban_user'] > 0) { $legacyUsers[] = (int) $legacy['ban_user']; }
    }
    $allStmt->close();

    $deleteStmt = $mysqli->prepare("DELETE FROM boom_permabanned WHERE parmakizleri = ?");
    if (!$deleteStmt) { fpActionFail(); }
    $deleteStmt->bind_param('s', $fingerprint); $ok = $deleteStmt->execute(); $deleteStmt->close();
    if (!$ok) { fpActionFail(); }
    // Restore CodyChat's own ban state only for records produced by the legacy add-on.
    foreach (array_unique($legacyUsers) as $legacyUser) {
        $legacyData = userDetails($legacyUser);
        if (!empty($legacyData) && function_exists('systemUnban')) {
            systemUnban($legacyData);
        } else {
            $mysqli->query("UPDATE boom_users SET user_banned = 0, ban_msg = '', user_action = user_action + 1 WHERE user_id = '$legacyUser'");
            $mysqli->query("DELETE FROM boom_banned WHERE ban_user = '$legacyUser'");
            if (function_exists('redisUpdateUser')) { redisUpdateUser($legacyUser); }
        }
    }
    fpHistory('cemetery_remove', $fingerprint, (int) $record['ban_user'], $record['user_name'], (int) $data['user_id'], $data['user_name'], $record['ip'], 'فك حجب المقبرة وحذف جميع سجلات البصمة');
    fpWriteSystemConsoleLog('فك حجب المقبرة', (int) $record['ban_user'], $record['user_name'], 'تم فك حجب البصمة من المقبرة. السبب الأصلي: ' . (string) $record['reason']);
    echo '1'; exit;
}

if (isset($_POST['fp_add_exception'])) {
    $targetId = (int) $_POST['fp_add_exception'];
    $user = userDetails($targetId);
    if (!fpCanManageTarget($user, 'exception_manage')) { fpActionFail(); }
    $fingerprint = fpPrimaryUserFingerprint($user);
    if ($fingerprint === '') { fpActionFail('100'); }
    $reason = fpSafeText(isset($_POST['reason']) ? $_POST['reason'] : '', 500);
    $actorId = (int) $data['user_id'];
    $actorName = $data['user_name'];
    $createdAt = time();
    $stmt = $mysqli->prepare("INSERT INTO boom_fp_exceptions (user_id,user_name,fingerprint,reason,created_by,created_by_name,created_at,active) VALUES (?,?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE user_name=VALUES(user_name), reason=VALUES(reason), created_by=VALUES(created_by), created_by_name=VALUES(created_by_name), created_at=VALUES(created_at), active=1");
    if (!$stmt) { fpActionFail(); }
    $targetName = $user['user_name'];
    $stmt->bind_param('isssisi', $targetId, $targetName, $fingerprint, $reason, $actorId, $actorName, $createdAt);
    $ok = $stmt->execute(); $stmt->close();
    if (!$ok) { fpActionFail(); }
    fpHistory('cemetery_exception_add', $fingerprint, $targetId, $targetName, $actorId, $actorName, $user['user_ip'], $reason);
    fpWriteSystemConsoleLog('استثناء العضو من المقبرة', $targetId, $targetName, $reason !== '' ? $reason : 'تم استثناء الحساب من المقبرة');
    echo '1'; exit;
}

if (isset($_POST['fp_remove_exception'], $_POST['exception_id'])) {
    if (!fpCanManageAction('exception_manage')) { fpActionFail(); }
    $exceptionId = (int) $_POST['exception_id'];
    $stmt = $mysqli->prepare("SELECT * FROM boom_fp_exceptions WHERE id = ? LIMIT 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('i', $exceptionId); $stmt->execute(); $res = $stmt->get_result();
    $exception = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : array(); $stmt->close();
    if (empty($exception)) { fpActionFail(); }
    $stmt = $mysqli->prepare("DELETE FROM boom_fp_exceptions WHERE id = ?");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('i', $exceptionId); $ok = $stmt->execute(); $stmt->close();
    if ($ok) {
        fpHistory('cemetery_exception_remove', $exception['fingerprint'], (int) $exception['user_id'], $exception['user_name'], (int) $data['user_id'], $data['user_name'], '', 'تم إلغاء استثناء الحساب من المقبرة');
        fpWriteSystemConsoleLog('إلغاء استثناء العضو من المقبرة', (int) $exception['user_id'], $exception['user_name'], 'تم إلغاء استثناء الحساب من المقبرة');
    }
    echo $ok ? '1' : '0'; exit;
}

if (isset($_POST['fp_jail_user'])) {
    $targetId = (int) $_POST['fp_jail_user'];
    $user = userDetails($targetId);
    if (!fpCanManageTarget($user, 'jail')) { fpActionFail(); }
    $fingerprint = fpPrimaryUserFingerprint($user);
    if ($fingerprint === '') { fpActionFail('100'); }
    $fpSafe = $mysqli->real_escape_string($fingerprint);
    $cemeteryNow = time();
    $userFingerprints = fpUserFingerprintKeys($user);
    $isCemeteryBlocked = false;
    foreach ($userFingerprints as $userFingerprint) {
        $cemeteryStmt = $mysqli->prepare("SELECT id FROM boom_permabanned WHERE parmakizleri = ? AND (expires_at = 0 OR expires_at > ?) LIMIT 1");
        if (!$cemeteryStmt) { fpActionFail(); }
        $cemeteryStmt->bind_param('si', $userFingerprint, $cemeteryNow);
        $cemeteryStmt->execute();
        $cemetery = $cemeteryStmt->get_result();
        $cemeteryStmt->close();
        if ($cemetery && $cemetery->num_rows > 0 && !fpHasCemeteryException($targetId, $userFingerprint)) { $isCemeteryBlocked = true; break; }
    }
    if ($isCemeteryBlocked) { fpActionFail('101'); }
    $durationLabel = '';
    $expires = fpDurationExpiryFromRequest($durationLabel);
    if ($expires === null) { fpActionFail('102'); }
    $reason = fpSafeText(isset($_POST['reason']) ? $_POST['reason'] : '', 500);
    if ($reason === '') { fpActionFail('103'); }
    $roomId = fpEnsureJailRoom();
    if ($roomId < 1) { fpActionFail(); }
    $now = time();
    $mysqli->query("UPDATE boom_fp_jail SET active = 0, released_at = '$now', release_reason = 'استبدلت بعقوبة أحدث' WHERE fingerprint = '$fpSafe' AND active = 1");
    $stmt = $mysqli->prepare("INSERT INTO boom_fp_jail (fingerprint,target_user,target_name,reason,created_by,created_by_name,created_at,expires_at,active) VALUES (?,?,?,?,?,?,?,?,1)");
    if (!$stmt) { fpActionFail(); }
    $actorId = (int) $data['user_id']; $actorName = $data['user_name']; $targetName = $user['user_name'];
    $stmt->bind_param('sissisii', $fingerprint, $targetId, $targetName, $reason, $actorId, $actorName, $now, $expires);
    $ok = $stmt->execute(); $stmt->close();
    if (!$ok) { fpActionFail(); }
    fpMoveFingerprintAccounts($fingerprint, $roomId);
    fpHistory('jail_add', $fingerprint, $targetId, $targetName, $actorId, $actorName, $user['user_ip'], $reason . ' | المدة: ' . $durationLabel);
    fpWriteSystemConsoleLog('إرسال العضو إلى السجن', $targetId, $targetName, $reason . ' | المدة: ' . $durationLabel);
    echo '1'; exit;
}

if (isset($_POST['fp_release_jail'], $_POST['jail_id'])) {
    if (!fpCanManageAction('jail_release')) { fpActionFail(); }
    $jailId = (int) $_POST['jail_id'];
    $stmt = $mysqli->prepare("SELECT * FROM boom_fp_jail WHERE id = ? AND active = 1 LIMIT 1");
    if (!$stmt) { fpActionFail(); }
    $stmt->bind_param('i', $jailId); $stmt->execute(); $res = $stmt->get_result();
    $record = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : array(); $stmt->close();
    if (empty($record)) { fpActionFail(); }
    $now = time(); $actorId = (int) $data['user_id']; $actorName = $data['user_name'];
    $stmt = $mysqli->prepare("UPDATE boom_fp_jail SET active = 0, released_by = ?, released_by_name = ?, released_at = ?, release_reason = 'فك يدوي بواسطة الإدارة' WHERE fingerprint = ? AND active = 1");
    if (!$stmt) { fpActionFail(); }
    $fingerprint = $record['fingerprint'];
    $stmt->bind_param('isis', $actorId, $actorName, $now, $fingerprint); $ok = $stmt->execute(); $stmt->close();
    if (!$ok) { fpActionFail(); }
    fpReleaseFingerprintAccounts($record['fingerprint'], fpEnsureJailRoom());
    fpHistory('jail_release', $record['fingerprint'], (int) $record['target_user'], $record['target_name'], $actorId, $actorName, '', 'تم فك السجن يدوياً');
    fpWriteSystemConsoleLog('فك سجن العضو', (int)$record['target_user'], $record['target_name'], 'تم فك السجن يدوياً');
    echo $ok ? '1' : '0'; exit;
}

fpActionFail();
?>
