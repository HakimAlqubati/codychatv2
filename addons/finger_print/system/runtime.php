<?php
/**
 * Runtime bridge for the Fingerprint Security add-on.
 * Included by CodyChat session entry points only when the add-on is installed.
 */
if (!function_exists('fpAddonIsActive')) {
    function fpAddonIsActive() {
        global $mysqli;
        static $active = null;
        if ($active !== null) { return $active; }
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) { $active = false; return false; }
        $res = $mysqli->query("SELECT addons_id FROM boom_addons WHERE addons = 'finger_print' LIMIT 1");
        $active = ($res && $res->num_rows > 0);
        return $active;
    }
}

if (!function_exists('fpSettings')) {
    function fpSettings() {
        global $mysqli;
        static $settings = null;
        if ($settings !== null) { return $settings; }
        $settings = array('jail_room_id' => 0, 'vpn_monitor' => 1, 'vpn_log' => 1);
        if (isset($mysqli) && $mysqli instanceof mysqli) {
            $res = $mysqli->query("SELECT * FROM boom_fp_settings WHERE id = 1 LIMIT 1");
            if ($res && $res->num_rows > 0) {
                $settings = array_merge($settings, $res->fetch_assoc());
            }
        }
        return $settings;
    }
}

if (!function_exists('fpAdminActionKeys')) {
    function fpAdminActionKeys() {
        return array('cemetery_ban', 'cemetery_unban', 'exception_manage', 'jail', 'jail_release');
    }
}

if (!function_exists('fpRankPermissions')) {
    function fpRankPermissions() {
        $settings = fpSettings();
        $raw = isset($settings['rank_permissions']) ? trim((string)$settings['rank_permissions']) : '';
        if ($raw === '') { return null; }
        $stored = json_decode($raw, true);
        return is_array($stored) ? $stored : array();
    }
}

if (!function_exists('fpCanManageAction')) {
    function fpCanManageAction($action) {
        global $data;
        if (!in_array((string)$action, fpAdminActionKeys(), true)) { return false; }
        $rank = isset($data['user_rank']) ? (int)$data['user_rank'] : 0;
        if ($rank === 100) { return true; }
        if ($rank < 70 || $rank >= 999) { return false; }
        $permissions = fpRankPermissions();
        if (!is_array($permissions)) { return false; }
        return !empty($permissions[(string)$rank][$action]);
    }
}

if (!function_exists('fpCanManageTarget')) {
    function fpCanManageTarget($user, $action) {
        global $data;
        if (empty($user) || !isset($user['user_id']) || !fpCanManageAction($action)) { return false; }
        if ((int)$user['user_id'] === (int)$data['user_id'] || (int)$user['user_rank'] === 100) { return false; }
        return isGreater($user['user_rank']);
    }
}

if (!function_exists('fpCurrentUserIsOwner')) {
    function fpCurrentUserIsOwner() {
        global $data;
        return isset($data['user_rank']) && (int)$data['user_rank'] === 100;
    }
}

if (!function_exists('fpIsProtectedJailRoom')) {
    function fpIsProtectedJailRoom($roomId) {
        global $mysqli;
        $roomId = (int)$roomId;
        if ($roomId < 1 || !isset($mysqli) || !($mysqli instanceof mysqli)) { return false; }
        $settings = fpSettings();
        if (isset($settings['jail_room_id']) && (int)$settings['jail_room_id'] === $roomId) { return true; }
        $stmt = $mysqli->prepare("SELECT room_name, description, room_system FROM boom_rooms WHERE room_id = ? LIMIT 1");
        if (!$stmt) { return false; }
        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        $result = $stmt->get_result();
        $room = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : array();
        $stmt->close();
        if (empty($room) || (int)$room['room_system'] !== 1) { return false; }
        return ((string)$room['room_name'] === 'سجن البصمة' || (string)$room['description'] === 'غرفة مخصصة لتنفيذ عقوبات السجن بالبصمة');
    }
}

if (!function_exists('fpIsCemeteryContactRequest')) {
    function fpIsCemeteryContactRequest() {
        $file = basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
        return $file === 'cemetery_contact.php' && isset($_POST['fp_cemetery_contact']);
    }
}

if (!function_exists('fpIsFingerprintIdentifyRequest')) {
    function fpIsFingerprintIdentifyRequest() {
        $file = basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
        return $file === 'identify.php';
    }
}

if (!function_exists('fpCemeteryBlockedPage')) {
    function fpCemeteryBlockedPage() {
        global $data;
        $name = isset($data['user_name']) ? htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8') : '';
        $id = isset($data['user_id']) ? (int)$data['user_id'] : 0;
        $token = function_exists('setToken') ? setToken() : '';
        return '<div id="fp_cemetery_blocked_page" dir="rtl" style="max-width:560px;margin:45px auto;padding:24px 18px;text-align:center;font-family:Arial,sans-serif;line-height:1.9;border-radius:14px;background:#202327;color:#fff;box-sizing:border-box">'
            . '<div style="font-size:42px;color:#ff6868;margin-bottom:6px"><i class="fa fa-ban"></i></div>'
            . '<h2 style="margin:0 0 8px;color:#ff7777">تم حجب البصمة من المقبرة</h2>'
            . '<p style="margin:0 0 8px">هذا المتصفح مرتبط ببصمة محجوبة، ولذلك تم منع الدخول إلى الشات.</p>'
            . ($name !== '' ? '<p style="margin:0 0 12px;opacity:.8">العضو: ' . $name . ($id > 0 ? ' (#' . $id . ')' : '') . '</p>' : '')
            . '<p style="margin:0 0 16px;opacity:.8">عند وجود خطأ أو رغبتك في توضيح سبب الحجب، يمكنك مراسلة إدارة الشات.</p>'
            . '<button type="button" onclick="fpOpenCemeteryContact()" aria-label="اتصل بإدارة الشات" style="position:fixed;left:50%;bottom:25vh;transform:translateX(-50%);z-index:99998;min-width:172px;max-width:calc(100vw - 32px);box-sizing:border-box;border:0;border-radius:10px;padding:13px 25px;background:#3988d6;color:#fff;font-size:16px;font-weight:700;box-shadow:0 5px 22px rgba(0,0,0,.38);cursor:pointer;white-space:nowrap"><i class="fa fa-envelope"></i> اتصل بنا</button>'
            . '<div id="fp_cemetery_contact_modal" style="display:none;position:fixed;z-index:999999;inset:0;background:rgba(0,0,0,.76);padding:14px;align-items:center;justify-content:center;box-sizing:border-box">'
            . '<div role="dialog" aria-modal="true" aria-labelledby="fp_cemetery_contact_title" style="width:100%;max-width:480px;max-height:90vh;overflow:auto;text-align:right;background:#292d33;color:#fff;border:1px solid rgba(255,255,255,.14);border-radius:12px;padding:16px;box-sizing:border-box">'
            . '<h3 id="fp_cemetery_contact_title" style="margin:0 0 12px;font-size:18px">اتصل بإدارة الشات</h3>'
            . '<label for="fp_cemetery_reason" style="display:block;margin:8px 0 5px">سبب التواصل</label>'
            . '<input id="fp_cemetery_reason" maxlength="160" type="text" placeholder="اكتب سبب التواصل أو اعتراضك على الحجب" style="width:100%;box-sizing:border-box;padding:11px;border:1px solid #626871;border-radius:8px;background:#202327;color:#fff;font:inherit">'
            . '<label for="fp_cemetery_message" style="display:block;margin:12px 0 5px">تفاصيل الرسالة</label>'
            . '<textarea id="fp_cemetery_message" maxlength="3000" rows="5" placeholder="اكتب رسالتك إلى إدارة الشات..." style="width:100%;box-sizing:border-box;padding:11px;border:1px solid #626871;border-radius:8px;background:#202327;color:#fff;font:inherit;resize:vertical"></textarea>'
            . '<div id="fp_cemetery_contact_status" style="display:none;margin-top:9px;font-size:13px"></div>'
            . '<div style="display:flex;gap:8px;margin-top:14px">'
            . '<button type="button" onclick="fpSubmitCemeteryContact()" id="fp_cemetery_contact_send" style="flex:1;border:0;border-radius:8px;padding:11px;background:#3988d6;color:#fff;font:inherit;cursor:pointer">إرسال إلى الإدارة</button>'
            . '<button type="button" onclick="fpCloseCemeteryContact()" style="flex:1;border:1px solid #626871;border-radius:8px;padding:11px;background:transparent;color:#fff;font:inherit;cursor:pointer">إلغاء</button>'
            . '</div></div></div></div>'
            . '<script>(function(){var fpToken=' . json_encode($token) . ';window.fpOpenCemeteryContact=function(){var m=document.getElementById("fp_cemetery_contact_modal");if(m)m.style.display="flex";};window.fpCloseCemeteryContact=function(){var m=document.getElementById("fp_cemetery_contact_modal");if(m)m.style.display="none";};window.fpSubmitCemeteryContact=function(){var r=document.getElementById("fp_cemetery_reason"),m=document.getElementById("fp_cemetery_message"),s=document.getElementById("fp_cemetery_contact_status"),b=document.getElementById("fp_cemetery_contact_send");var reason=r?r.value.trim():"",message=m?m.value.trim():"";if(!reason||!message){s.textContent="اكتب سبب التواصل وتفاصيل الرسالة أولاً.";s.style.color="#ffb45d";s.style.display="block";return;}b.disabled=true;b.textContent="جارٍ الإرسال...";var x=new XMLHttpRequest();x.open("POST","addons/finger_print/system/cemetery_contact.php",true);x.setRequestHeader("Content-Type","application/x-www-form-urlencoded; charset=UTF-8");x.onreadystatechange=function(){if(x.readyState!==4)return;if(x.status===200&&x.responseText.trim()==="1"){s.textContent="تم إرسال رسالتك إلى إدارة الشات بنجاح.";s.style.color="#79d69a";if(r)r.value="";if(m)m.value="";b.textContent="تم الإرسال";}else{s.textContent="تعذر إرسال الرسالة. حاول مرة أخرى.";s.style.color="#ff8b8b";b.disabled=false;b.textContent="إرسال إلى الإدارة";}s.style.display="block";};x.send("token="+encodeURIComponent(fpToken)+"&fp_cemetery_contact=1&reason="+encodeURIComponent(reason)+"&message="+encodeURIComponent(message));};})();</script>';
    }
}

if (!function_exists('fpIsCurrentUserCemeteryBlocked')) {
    function fpIsCurrentUserCemeteryBlocked() {
        return !empty($GLOBALS['fp_current_cemetery_active']) && !fpCurrentUserIsOwner();
    }
}

if (!function_exists('fpHistory')) {
    function fpHistory($eventType, $fingerprint, $targetUser, $targetName, $actorUser, $actorName, $ip, $details) {
        global $mysqli;
        if (!isset($mysqli) || !($mysqli instanceof mysqli)) { return false; }
        $stmt = $mysqli->prepare("INSERT INTO boom_fp_history (event_type,fingerprint,target_user,target_name,actor_user,actor_name,ip,details,event_date) VALUES (?,?,?,?,?,?,?,?,?)");
        if (!$stmt) { return false; }
        $date = time();
        $targetUser = (int) $targetUser;
        $actorUser = (int) $actorUser;
        $stmt->bind_param('ssisisssi', $eventType, $fingerprint, $targetUser, $targetName, $actorUser, $actorName, $ip, $details, $date);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('fpBuildDetailedFingerprint')) {
    function fpBuildDetailedFingerprint($rawSignals) {
        $signals = json_decode((string)$rawSignals, true);
        if (!is_array($signals)) { return ''; }
        $allowed = array('platform','language','languages','timezone','hardware','memory','touch','screen','pixel_ratio','color_depth','webgl','canvas','architecture','bitness','model','mobile');
        $normalized = array();
        foreach ($allowed as $key) {
            if (!isset($signals[$key]) || is_array($signals[$key]) || is_object($signals[$key])) { continue; }
            $value = trim((string)$signals[$key]);
            if ($value === '') { continue; }
            $value = preg_replace('/[^\pL\pN\p{P}\p{S} ]/u', '', $value);
            $normalized[$key] = substr($value, 0, 220);
        }
        if (count($normalized) < 4) { return ''; }
        $ua = strtolower(isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '');
        $platform = 'other';
        if (strpos($ua, 'android') !== false) { $platform = 'android'; }
        elseif (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false || strpos($ua, 'ipod') !== false) { $platform = 'ios'; }
        elseif (strpos($ua, 'windows') !== false) { $platform = 'windows'; }
        elseif (strpos($ua, 'macintosh') !== false || strpos($ua, 'mac os') !== false) { $platform = 'macos'; }
        elseif (strpos($ua, 'linux') !== false) { $platform = 'linux'; }
        $clientPlatform = strtolower(trim(isset($_SERVER['HTTP_SEC_CH_UA_PLATFORM']) ? (string)$_SERVER['HTTP_SEC_CH_UA_PLATFORM'] : ''));
        if ($clientPlatform !== '') { $platform .= '|' . substr($clientPlatform, 0, 30); }
        $mobile = isset($_SERVER['HTTP_SEC_CH_UA_MOBILE']) ? (string)$_SERVER['HTTP_SEC_CH_UA_MOBILE'] : '';
        ksort($normalized, SORT_STRING);
        $canonical = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($canonical)) { return ''; }
        return hash('sha256', 'codychat-device-v2|' . $platform . '|' . $mobile . '|' . $canonical);
    }
}

if (!function_exists('fpBuildDeviceFingerprint')) {
    function fpBuildDeviceFingerprint($rawSignals) {
        // A device-level profile deliberately excludes browser-specific canvas/WebGL
        // and browser-language values so common wrappers and different browsers on
        // the same physical device are more likely to retain a match.
        $signals = json_decode((string)$rawSignals, true);
        if (!is_array($signals)) { return ''; }
        $allowed = array('timezone','hardware','memory','touch','screen','pixel_ratio','color_depth','architecture','bitness','model');
        $normalized = array();
        foreach ($allowed as $key) {
            if (!isset($signals[$key]) || is_array($signals[$key]) || is_object($signals[$key])) { continue; }
            $value = trim((string)$signals[$key]);
            if ($value === '') { continue; }
            if ($key === 'screen') {
                $parts = array_map('intval', preg_split('/x/i', $value));
                $parts = array_values(array_filter($parts, function($part) { return $part > 0; }));
                if (count($parts) >= 2) { sort($parts, SORT_NUMERIC); $value = implode('x', $parts); }
            }
            $value = preg_replace('/[^\pL\pN\p{P}\p{S} ]/u', '', $value);
            if ($value !== '') { $normalized[$key] = substr($value, 0, 220); }
        }
        $ua = strtolower(isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '');
        $clientPlatform = strtolower(trim(isset($signals['platform']) ? (string)$signals['platform'] : ''));
        $platform = 'other';
        if (strpos($ua, 'android') !== false || strpos($clientPlatform, 'android') !== false) { $platform = 'android'; }
        elseif (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false || strpos($ua, 'ipod') !== false || strpos($clientPlatform, 'ios') !== false) { $platform = 'ios'; }
        elseif (strpos($ua, 'windows') !== false || strpos($clientPlatform, 'windows') !== false) { $platform = 'windows'; }
        elseif (strpos($ua, 'macintosh') !== false || strpos($ua, 'mac os') !== false || strpos($clientPlatform, 'mac') !== false) { $platform = 'macos'; }
        elseif (strpos($ua, 'linux') !== false || strpos($clientPlatform, 'linux') !== false) { $platform = 'linux'; }
        $normalized['device_platform'] = $platform;
        if (count($normalized) < 5) { return ''; }
        ksort($normalized, SORT_STRING);
        $canonical = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($canonical)) { return ''; }
        return hash('sha256', 'codychat-device-stable-v3|' . $canonical);
    }
}

if (!function_exists('fpUserFingerprintKeys')) {
    function fpUserFingerprintKeys($user) {
        $keys = array();
        foreach (array('parmakizi_device', 'parmakizi', 'parmakizi_legacy') as $field) {
            $value = isset($user[$field]) ? strtolower(trim((string)$user[$field])) : '';
            if ($value !== '' && preg_match('/^[a-f0-9]{16,128}$/', $value) && !in_array($value, $keys, true)) { $keys[] = $value; }
        }
        return $keys;
    }
}

if (!function_exists('fpPrimaryUserFingerprint')) {
    function fpPrimaryUserFingerprint($user) {
        $keys = fpUserFingerprintKeys($user);
        return empty($keys) ? '' : $keys[0];
    }
}

if (!function_exists('fpGetCemeteryRecord')) {
    function fpGetCemeteryRecord($fingerprint) {
        global $mysqli;
        $now = time();
        $stmt = $mysqli->prepare("SELECT * FROM boom_permabanned WHERE parmakizleri = ? AND (expires_at = 0 OR expires_at > ?) ORDER BY id DESC LIMIT 1");
        if (!$stmt) { return array(); }
        $stmt->bind_param('si', $fingerprint, $now);
        $stmt->execute();
        $result = $stmt->get_result();
        $record = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : array();
        $stmt->close();
        return $record;
    }
}


if (!function_exists('fpHasCemeteryException')) {
    function fpHasCemeteryException($userId, $fingerprint) {
        global $mysqli;
        $userId = (int) $userId;
        if ($userId < 1 || trim((string) $fingerprint) === '') { return false; }
        $stmt = $mysqli->prepare("SELECT id FROM boom_fp_exceptions WHERE user_id = ? AND fingerprint = ? AND active = 1 LIMIT 1");
        if (!$stmt) { return false; }
        $stmt->bind_param('is', $userId, $fingerprint);
        $stmt->execute();
        $result = $stmt->get_result();
        $found = ($result && $result->num_rows > 0);
        $stmt->close();
        return $found;
    }
}

if (!function_exists('fpGetActiveJail')) {
    function fpGetActiveJail($fingerprint) {
        global $mysqli;
        $stmt = $mysqli->prepare("SELECT * FROM boom_fp_jail WHERE fingerprint = ? AND active = 1 ORDER BY created_at DESC, id DESC LIMIT 1");
        if (!$stmt) { return array(); }
        $stmt->bind_param('s', $fingerprint);
        $stmt->execute();
        $result = $stmt->get_result();
        $record = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : array();
        $stmt->close();
        return $record;
    }
}

if (!function_exists('fpEnsureJailRoom')) {
    function fpEnsureJailRoom() {
        global $mysqli, $setting;
        $options = fpSettings();
        $roomId = (int) $options['jail_room_id'];
        if ($roomId > 0) {
            $check = $mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id = '$roomId' LIMIT 1");
            if ($check && $check->num_rows > 0) {
                // Keep the jail room restricted even if someone edits its access in the room manager.
                $mysqli->query("UPDATE boom_rooms SET room_name = 'سجن البصمة', access = 100, password = '', room_system = 1, description = 'غرفة مخصصة لتنفيذ عقوبات السجن بالبصمة' WHERE room_id = '$roomId'");
                return $roomId;
            }
        }
        $existing = $mysqli->query("SELECT room_id FROM boom_rooms WHERE room_name = 'سجن البصمة' ORDER BY room_id ASC LIMIT 1");
        if ($existing && $existing->num_rows > 0) {
            $roomId = (int) $existing->fetch_assoc()['room_id'];
            $mysqli->query("UPDATE boom_rooms SET room_name = 'سجن البصمة', access = 100, password = '', room_system = 1, description = 'غرفة مخصصة لتنفيذ عقوبات السجن بالبصمة' WHERE room_id = '$roomId'");
        } else {
            $ownerId = isset($setting['system_id']) ? (int) $setting['system_id'] : 1;
            $now = time();
            $mysqli->query("INSERT INTO boom_rooms (room_name,access,description,password,room_system,room_creator,room_action) VALUES ('سجن البصمة',100,'غرفة مخصصة لتنفيذ عقوبات السجن بالبصمة','',1,'$ownerId','$now')");
            $roomId = (int) $mysqli->insert_id;
        }
        if ($roomId > 0) {
            $mysqli->query("UPDATE boom_fp_settings SET jail_room_id = '$roomId' WHERE id = 1");
        }
        return $roomId;
    }
}

if (!function_exists('fpMoveUserToRoom')) {
    function fpMoveUserToRoom($userId, $roomId) {
        global $mysqli, $data;
        $userId = (int) $userId;
        $roomId = (int) $roomId;
        if ($userId < 1 || $roomId < 1) { return false; }
        $room = $mysqli->query("SELECT room_id FROM boom_rooms WHERE room_id = '$roomId' LIMIT 1");
        if (!$room || $room->num_rows < 1) { return false; }
        $oldRoomId = 0;
        $oldRoomResult = $mysqli->query("SELECT user_roomid, user_rank FROM boom_users WHERE user_id = '$userId' LIMIT 1");
        if ($oldRoomResult && $oldRoomResult->num_rows > 0) {
            $oldUser = $oldRoomResult->fetch_assoc();
            if ((int)$oldUser['user_rank'] === 100) { return false; }
            $oldRoomId = (int)$oldUser['user_roomid'];
        } else { return false; }
        $now = time();
        $mysqli->query("UPDATE boom_users SET user_roomid = '$roomId', user_role = 0, room_mute = 0, user_move = '$now', last_action = '$now', user_action = user_action + 1 WHERE user_id = '$userId'");
        if (isset($data['user_id']) && (int) $data['user_id'] === $userId) {
            $data['user_roomid'] = $roomId;
            $data['user_role'] = 0;
            $data['room_mute'] = 0;
            $data['user_move'] = $now;
            $data['last_action'] = $now;
        }
        if (function_exists('redisUpdateUser')) { redisUpdateUser($userId); }
        if (function_exists('redisUpdateRoom')) {
            if ($oldRoomId > 0 && $oldRoomId !== $roomId) { redisUpdateRoom($oldRoomId); }
            redisUpdateRoom($roomId);
        }
        return true;
    }
}

if (!function_exists('fpMoveFingerprintAccounts')) {
    function fpMoveFingerprintAccounts($fingerprint, $roomId) {
        global $mysqli;
        $stmt = $mysqli->prepare("SELECT user_id FROM boom_users WHERE (parmakizi_device = ? OR parmakizi = ? OR parmakizi_legacy = ?) AND user_rank <> 100");
        if (!$stmt) { return; }
        $stmt->bind_param('sss', $fingerprint, $fingerprint, $fingerprint);
        $stmt->execute();
        $result = $stmt->get_result();
        $ids = array();
        while ($result && ($row = $result->fetch_assoc())) { $ids[] = (int) $row['user_id']; }
        $stmt->close();
        foreach ($ids as $id) { fpMoveUserToRoom($id, $roomId); }
    }
}

if (!function_exists('fpReleaseFingerprintAccounts')) {
    function fpReleaseFingerprintAccounts($fingerprint, $jailRoomId) {
        global $mysqli, $data;
        $jailRoomId = (int) $jailRoomId;
        $ids = array();
        $select = $mysqli->prepare("SELECT user_id FROM boom_users WHERE (parmakizi_device = ? OR parmakizi = ? OR parmakizi_legacy = ?) AND user_roomid = ? AND user_rank <> 100");
        if ($select) {
            $select->bind_param('sssi', $fingerprint, $fingerprint, $fingerprint, $jailRoomId);
            $select->execute();
            $idsResult = $select->get_result();
            while ($idsResult && ($row = $idsResult->fetch_assoc())) { $ids[] = (int)$row['user_id']; }
            $select->close();
        }
        $now = time();
        $update = $mysqli->prepare("UPDATE boom_users SET user_roomid = 1, user_role = 0, room_mute = 0, user_move = ?, last_action = ?, user_action = user_action + 1 WHERE (parmakizi_device = ? OR parmakizi = ? OR parmakizi_legacy = ?) AND user_roomid = ? AND user_rank <> 100");
        if ($update) {
            $update->bind_param('iisssi', $now, $now, $fingerprint, $fingerprint, $fingerprint, $jailRoomId);
            $update->execute();
            $update->close();
        }
        if (isset($data['user_id']) && (int) $data['user_roomid'] === $jailRoomId && in_array((int) $data['user_id'], $ids, true)) {
            $data['user_roomid'] = 1;
            $data['user_role'] = 0;
            $data['room_mute'] = 0;
            $data['user_move'] = $now;
            $data['last_action'] = $now;
        }
        foreach ($ids as $id) { if (function_exists('redisUpdateUser')) { redisUpdateUser($id); } }
        if (function_exists('redisUpdateRoom')) { redisUpdateRoom(1); redisUpdateRoom($jailRoomId); }
    }
}

if (!function_exists('fpEvaluateFingerprintSet')) {
    function fpEvaluateFingerprintSet($fingerprints) {
        global $mysqli, $data;
        $keys = array();
        foreach ((array)$fingerprints as $key) {
            $key = strtolower(trim((string)$key));
            if ($key !== '' && preg_match('/^[a-f0-9]{16,128}$/', $key) && !in_array($key, $keys, true)) { $keys[] = $key; }
        }
        $GLOBALS['fp_current_jail_active'] = false;
        $GLOBALS['fp_current_jail_room_id'] = 0;
        $GLOBALS['fp_current_cemetery_active'] = false;
        if (empty($keys)) { return 'unknown'; }
        if (fpCurrentUserIsOwner()) { return 'normal'; }

        $currentUserId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
        // Check every known device signature before deciding. This preserves old
        // sanctions while the stronger device signature is being learned.
        foreach ($keys as $key) {
            $cemetery = fpGetCemeteryRecord($key);
            if (!empty($cemetery) && !fpHasCemeteryException($currentUserId, $key)) {
                $GLOBALS['fp_current_cemetery_active'] = true;
                return 'cemetery';
            }
        }

        foreach ($keys as $key) {
            $jail = fpGetActiveJail($key);
            if (empty($jail)) { continue; }
            $now = time();
            $expires = (int)$jail['expires_at'];
            $jailRoomId = fpEnsureJailRoom();
            if ($expires > 0 && $expires <= $now) {
                $jailId = (int)$jail['id'];
                $mysqli->query("UPDATE boom_fp_jail SET active = 0, released_at = '$now', release_reason = 'انتهاء مدة العقوبة' WHERE id = '$jailId' AND active = 1");
                fpHistory('jail_expired', $key, (int)$jail['target_user'], $jail['target_name'], 0, 'النظام', '', 'انتهت مدة السجن تلقائياً');
                fpReleaseFingerprintAccounts($key, $jailRoomId);
                continue;
            }
            if ($jailRoomId > 0 && isset($data['user_id'])) {
                $GLOBALS['fp_current_jail_active'] = true;
                $GLOBALS['fp_current_jail_room_id'] = $jailRoomId;
                fpMoveFingerprintAccounts($key, $jailRoomId);
                return 'jail';
            }
        }
        return 'normal';
    }
}

if (!function_exists('fpEvaluateFingerprint')) {
    function fpEvaluateFingerprint($fingerprint) {
        return fpEvaluateFingerprintSet(array($fingerprint));
    }
}

if (!function_exists('fpRuntimeGuard')) {
    function fpRuntimeGuard() {
        global $data, $mysqli;
        if (!fpAddonIsActive() || empty($data) || empty($data['user_id'])) { return; }
        $GLOBALS['fp_current_fingerprint_missing'] = false;
        $GLOBALS['fp_current_cemetery_active'] = false;
        if (fpCurrentUserIsOwner()) { return; }

        $fpRuntimeSettings = fpSettings();
        if (!empty($fpRuntimeSettings['vpn_monitor'])) { $data['uvpn'] = 0; }
        $fingerprint = isset($data['parmakizi']) ? trim((string)$data['parmakizi']) : '';
        $legacyFingerprint = isset($data['parmakizi_legacy']) ? trim((string)$data['parmakizi_legacy']) : '';
        $deviceFingerprint = isset($data['parmakizi_device']) ? trim((string)$data['parmakizi_device']) : '';
        if (($fingerprint === '' || $legacyFingerprint === '' || $deviceFingerprint === '') && isset($mysqli) && $mysqli instanceof mysqli) {
            $uid = (int)$data['user_id'];
            $q = @$mysqli->query("SELECT parmakizi, parmakizi_legacy, parmakizi_device FROM boom_users WHERE user_id = '$uid' LIMIT 1");
            if ($q && $q->num_rows) {
                $row = $q->fetch_assoc();
                if ($fingerprint === '') { $fingerprint = trim((string)($row['parmakizi'] ?? '')); }
                if ($legacyFingerprint === '') { $legacyFingerprint = trim((string)($row['parmakizi_legacy'] ?? '')); }
                if ($deviceFingerprint === '') { $deviceFingerprint = trim((string)($row['parmakizi_device'] ?? '')); }
                $data['parmakizi'] = $fingerprint;
                $data['parmakizi_legacy'] = $legacyFingerprint;
                $data['parmakizi_device'] = $deviceFingerprint;
            }
        }
        $keys = array_values(array_unique(array_filter(array($deviceFingerprint, $fingerprint, $legacyFingerprint), function($value) { return $value !== ''; })));
        if (empty($keys)) {
            $GLOBALS['fp_current_fingerprint_missing'] = true;
            return;
        }
        $state = fpEvaluateFingerprintSet($keys);
        if ($state === 'cemetery') {
            if (fpIsFingerprintIdentifyRequest() || fpIsCemeteryContactRequest()) { return; }
            http_response_code(403);
            echo fpCemeteryBlockedPage();
            exit;
        }
    }
}

if (!function_exists('fpIsCurrentUserJailed')) {
    function fpIsCurrentUserJailed() {
        return !fpCurrentUserIsOwner() && !empty($GLOBALS['fp_current_jail_active']);
    }
}

if (!function_exists('fpJailChatVisible')) {
    function fpJailChatVisible() {
        if (!fpIsCurrentUserJailed()) { return true; }
        $settings = fpSettings();
        return !empty($settings['jail_show_chat']);
    }
}

if (!function_exists('fpJailRoomId')) {
    function fpJailRoomId() {
        return isset($GLOBALS['fp_current_jail_room_id']) ? (int) $GLOBALS['fp_current_jail_room_id'] : 0;
    }
}

if (!function_exists('fpMayEnterJailRoom')) {
    function fpMayEnterJailRoom($targetRoom) {
        return fpIsCurrentUserJailed() && (int) $targetRoom === fpJailRoomId();
    }
}

if (!function_exists('fpShouldBlockRoomChange')) {
    function fpShouldBlockRoomChange($targetRoom) {
        return fpIsCurrentUserJailed() && (int) $targetRoom !== fpJailRoomId();
    }
}

if (!function_exists('fpBlockLeaveRoom')) {
    function fpBlockLeaveRoom() {
        global $data;
        if (!fpIsCurrentUserJailed()) { return false; }
        $roomId = fpJailRoomId();
        if ($roomId > 0 && (int) $data['user_roomid'] !== $roomId) {
            fpMoveUserToRoom((int) $data['user_id'], $roomId);
        }
        return true;
    }
}



if (!function_exists('fpDefaultRestrictionRules')) {
    function fpDefaultRestrictionRules() {
        return array(
            'private_messages' => 1,
            'news' => 1,
            'wall' => 1,
            'diaries_stories' => 1,
            'friend_requests' => 1,
            'likes' => 1,
            'profile_info' => 1,
            'backgrounds' => 1,
            'appearance' => 1,
            'uploads' => 1,
            'calls' => 1,
            'shop' => 1,
            'addons' => 1,
            'other' => 1,
        );
    }
}

if (!function_exists('fpRestrictionRules')) {
    function fpRestrictionRules() {
        $defaults = fpDefaultRestrictionRules();
        $settings = fpSettings();
        $stored = isset($settings['jail_restrictions']) ? json_decode((string)$settings['jail_restrictions'], true) : null;
        if (!is_array($stored)) { return $defaults; }
        foreach ($defaults as $key => $value) {
            $defaults[$key] = isset($stored[$key]) ? (int)!empty($stored[$key]) : $value;
        }
        return $defaults;
    }
}

if (!function_exists('fpRestrictionEnabled')) {
    function fpRestrictionEnabled($key) {
        $rules = fpRestrictionRules();
        return isset($rules[$key]) ? (int)$rules[$key] === 1 : true;
    }
}

if (!function_exists('fpAllowedAdminRanks')) {
    function fpAllowedAdminRanks() {
        $settings = fpSettings();
        $raw = isset($settings['jail_allowed_admin_ranks']) ? (string)$settings['jail_allowed_admin_ranks'] : '100';
        $ranks = array();
        foreach (explode(',', $raw) as $rank) {
            $rank = (int)trim($rank);
            if ($rank >= 70 && $rank < 999 && !in_array($rank, $ranks, true)) { $ranks[] = $rank; }
        }
        return $ranks;
    }
}

if (!function_exists('fpIsAllowedAdminTarget')) {
    function fpIsAllowedAdminTarget($targetId) {
        global $mysqli;
        $targetId = (int)$targetId;
        if ($targetId < 1) { return false; }
        $stmt = $mysqli->prepare('SELECT user_rank FROM boom_users WHERE user_id = ? LIMIT 1');
        if (!$stmt) { return false; }
        $stmt->bind_param('i', $targetId);
        $stmt->execute();
        $result = $stmt->get_result();
        $rank = ($result && $result->num_rows) ? (int)$result->fetch_assoc()['user_rank'] : -1;
        $stmt->close();
        return in_array($rank, fpAllowedAdminRanks(), true);
    }
}

if (!function_exists('fpJailRestrictionMessage')) {
    function fpJailRestrictionMessage() {
        return 'أنت مسجون، هذه الخدمة مقيدة ولا يمكنك تنفيذ هذا الإجراء. يمكنك المراسلة داخل روم السجن فقط، أو مراسلة الرتب الإدارية المسموح بها.';
    }
}

if (!function_exists('fpEmitJailRestriction')) {
    function fpEmitJailRestriction($message = '') {
        $notice = trim((string)$message) !== '' ? (string)$message : fpJailRestrictionMessage();
        if (function_exists('boomError')) {
            echo boomError($notice);
        } else {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('etype' => 'error', 'econtent' => $notice));
        }
        exit;
    }
}

if (!function_exists('fpRequestRestrictionCategory')) {
    function fpRequestRestrictionCategory($file) {
        // Actions with more than one operation are classified by the submitted command,
        // so disabling one category never accidentally opens another category.
        if ($file === 'action_news.php') {
            return isset($_POST['acu_like_news']) ? 'likes' : 'news';
        }
        if ($file === 'action_wall.php') {
            return (isset($_POST['like'], $_POST['like_type']) ? 'likes' : 'wall');
        }
        if ($file === 'action_member.php') {
            if (isset($_POST['acu_pro_like'])) { return 'likes'; }
            if (isset($_POST['acu_priv_read']) || isset($_POST['acu_clear_priv'])) { return 'private_messages'; }
            return 'other';
        }
        if ($file === 'action_profile.php') {
            if (isset($_POST['svu_theme']) || isset($_POST['svu_pstyle']) || isset($_POST['acu_del_pstyle']) || isset($_POST['svu_name_color']) || isset($_POST['svu_text_color'])) {
                return 'appearance';
            }
            return 'profile_info';
        }
        if ($file === 'action_chat.php') {
            return (isset($_POST['acu_del_plog']) || isset($_POST['acu_del_plogs']) || isset($_POST['acu_del_pconv'])) ? 'private_messages' : 'other';
        }
        if ($file === 'action_log.php') {
            return isset($_POST['acu_mpriv']) ? 'private_messages' : 'other';
        }

        $map = array(
            'action_friend.php' => 'friend_requests',
            'private_process.php' => 'private_messages',
            'private_load.php' => 'private_messages',
            'action_call.php' => 'calls',
            'action_scall.php' => 'calls',
            'action_group_call.php' => 'calls',
            'action_gift.php' => 'shop',
            'action_room.php' => 'room_move',
            'action_rooms.php' => 'room_move',
            'avatar.php' => 'backgrounds',
            'cover.php' => 'backgrounds',
            'action_files.php' => 'uploads',
            'file_chat.php' => 'uploads',
            'action_secure.php' => 'profile_info',
        );
        if (isset($map[$file])) { return $map[$file]; }
        if (in_array($file, array('edit_name.php','edit_info.php','edit_about.php','edit_mood.php','edit_relation.php','edit_shared.php','edit_email.php','edit_profile.php','preference.php'), true)) { return 'profile_info'; }
        if (in_array($file, array('profile_style.php','edit_style.php','edit_color.php','style_preview.php'), true)) { return 'appearance'; }
        if (in_array($file, array('manage_photo.php','delete_photo.php','delete_photo_staff.php'), true)) { return 'uploads'; }
        return 'other';
    }
}

if (!function_exists('fpEnforceCoreRequest')) {
    function fpEnforceCoreRequest() {
        global $data;
        if (!fpAddonIsActive() || empty($data['user_id']) || fpCurrentUserIsOwner()) { return; }
        $file = basename(isset($_SERVER['SCRIPT_FILENAME']) ? $_SERVER['SCRIPT_FILENAME'] : (isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
        if (!empty($GLOBALS['fp_current_fingerprint_missing']) && strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST' && !fpIsFingerprintIdentifyRequest() && !fpIsCemeteryContactRequest() && $file !== 'logout.php') {
            header('X-FP-Fingerprint-Missing: 1');
            http_response_code(428);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'جارٍ التحقق من بصمة الجهاز. أعد المحاولة بعد اكتمال التحقق.';
            exit;
        }
        // Fingerprint identification and the cemetery appeal form must remain reachable
        // even for jailed/blocked members; otherwise missing fingerprints cannot be registered
        // and cemetery users cannot contact administration.
        if (fpIsFingerprintIdentifyRequest() || fpIsCemeteryContactRequest()) { return; }
        if (!fpIsCurrentUserJailed()) { return; }
        $path = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
        $jailRoom = fpJailRoomId();

        // The room poll endpoint is filtered internally: jail-room chat remains visible,
        // while private logs are limited to explicitly allowed administrator ranks.
        if ($file === 'chat_log.php') { return; }

        // Only ordinary text messages in the dedicated prison room remain universally available.
        if ($file === 'chat_process.php') {
            if (!fpJailChatVisible()) { fpEmitJailRestriction('تم إخفاء سجل المحادثة في روم السجن، لذلك لا يمكن إرسال رسائل حالياً.'); }
            if ((int)$data['user_roomid'] === $jailRoom && isset($_POST['content'], $_POST['quote']) && (!isset($_POST['format']) || $_POST['format'] === 'normal')) { return; }
            fpEmitJailRestriction();
        }

        // Private file uploads are private messages too, and additionally obey the upload switch.
        if ($file === 'file_private.php') {
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0;
            if (fpRestrictionEnabled('private_messages') && !fpIsAllowedAdminTarget($target)) { fpEmitJailRestriction(); }
            if (fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }
            return;
        }

        // Profile gallery photos and profile music are profile changes as well as uploads.
        if ($file === 'action_photo.php' || $file === 'file_music.php') {
            if (fpRestrictionEnabled('profile_info') || fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }
            return;
        }

        // News/wall media upload endpoints must respect both their destination service and uploads.
        if ($file === 'file_news.php') {
            if (fpRestrictionEnabled('news') || fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }
            return;
        }
        if ($file === 'file_wall.php') {
            if (fpRestrictionEnabled('wall') || fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }
            return;
        }

        // A prisoner may open only the profiles of administrator ranks selected to receive
        // private messages / friend requests. This lets them start the explicitly allowed contact.
        if ($file === 'profile.php' && (fpRestrictionEnabled('private_messages') || fpRestrictionEnabled('friend_requests'))) {
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0;
            if ($target > 0 && fpIsAllowedAdminTarget($target)) { return; }
            fpEmitJailRestriction();
        }

        // Marking the inbox read is safe and is needed to use the permitted admin conversation.
        if ($file === 'private_read.php') { return; }
        if ($file === 'action_member.php' && isset($_POST['acu_priv_read'])) { return; }

        // Private history pagination is permitted only for the same selected admin targets.
        if ($file === 'action_log.php' && isset($_POST['acu_mpriv'])) {
            if (!fpRestrictionEnabled('private_messages')) { return; }
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0;
            if (fpIsAllowedAdminTarget($target)) { return; }
            fpEmitJailRestriction();
        }

        // Text private conversations are limited to the selected administrator ranks.
        if ($file === 'private_process.php' || $file === 'private_load.php') {
            if (!fpRestrictionEnabled('private_messages')) { return; }
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0;
            if (fpIsAllowedAdminTarget($target)) { return; }
            fpEmitJailRestriction();
        }

        // Reusing an already uploaded file in a post still counts as an upload action.
        if ($file === 'action_news.php' && isset($_POST['post_file']) && $_POST['post_file'] !== '' && fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }
        if ($file === 'action_wall.php' && isset($_POST['post_file']) && $_POST['post_file'] !== '' && fpRestrictionEnabled('uploads')) { fpEmitJailRestriction(); }

        // A friend request can only be sent to the selected administrator ranks while this restriction is active.
        if ($file === 'action_friend.php') {
            if (!fpRestrictionEnabled('friend_requests')) { return; }
            $target = isset($_POST['target']) ? (int)$_POST['target'] : 0;
            if (isset($_POST['acu_add_friend']) && fpIsAllowedAdminTarget($target)) { return; }
            fpEmitJailRestriction();
        }

        // These two read-only views are the only general room-navigation views exposed to a prisoner.
        if ($file === 'room_list.php' && strpos($path, '/panel/') !== false) { return; }
        if (in_array($file, array('user_list.php', 'user_search.php'), true) && strpos($path, '/panel/') !== false) {
            $settings = fpSettings();
            if (!empty($settings['jail_show_members'])) { return; }
            exit;
        }
        if ($file === 'emoticon.php' || $file === 'chat_text.php' || $file === 'logout.php' || $file === 'call_end.php') { return; }

        // Room switching is always prohibited, regardless of the optional service checkboxes.
        if ($file === 'action_room.php' || $file === 'action_rooms.php') { fpEmitJailRestriction('أنت مسجون، لا تستطيع الانتقال إلى أي روم آخر. يمكنك المراسلة داخل روم السجن فقط.'); }

        $category = fpRequestRestrictionCategory($file);
        if ($category === 'room_move' || fpRestrictionEnabled($category)) { fpEmitJailRestriction(); }
    }
}

if (!function_exists('fpAddonRestrictionCategory')) {
    function fpAddonRestrictionCategory() {
        $addon = defined('BOOM_ADDONS') ? strtolower((string)BOOM_ADDONS) : '';
        if ($addon !== '' && preg_match('/shop|store|market|bazaar/', $addon)) { return 'shop'; }
        if ($addon !== '' && preg_match('/diar|stor|story|daily|journal|yawm|qisa/', $addon)) { return 'diaries_stories'; }
        return 'addons';
    }
}

if (!function_exists('fpEnforceAddonRequest')) {
    function fpEnforceAddonRequest() {
        global $data;
        if (!fpAddonIsActive()) { return; }
        if (!empty($data['user_id']) && !fpCurrentUserIsOwner() && !empty($GLOBALS['fp_current_fingerprint_missing']) && strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST') {
            header('X-FP-Fingerprint-Missing: 1');
            http_response_code(428);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'جارٍ التحقق من بصمة الجهاز. أعد المحاولة بعد اكتمال التحقق.';
            exit;
        }
        if (!fpIsCurrentUserJailed()) { return; }
        $category = fpAddonRestrictionCategory();
        if (!fpRestrictionEnabled($category)) { return; }
        header('X-FP-Jail-Restricted: 1');
        header('Content-Type: text/plain; charset=utf-8');
        echo fpJailRestrictionMessage();
        exit;
    }
}

if (!function_exists('fpWriteSystemConsoleLog')) {
    function fpWriteSystemConsoleLog($action, $targetId, $targetName, $reason) {
        global $mysqli, $data;
        if (!isset($data['user_id'])) { return false; }
        $actorId = (int)$data['user_id'];
        $actorName = htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8');
        $targetNameSafe = htmlspecialchars((string)$targetName, ENT_QUOTES, 'UTF-8');
        $actionSafe = htmlspecialchars((string)$action, ENT_QUOTES, 'UTF-8');
        $reasonSafe = htmlspecialchars(strip_tags((string)$reason), ENT_QUOTES, 'UTF-8');
        $text = $actorName . ' — ' . $actionSafe . ' — العضو: ' . $targetNameSafe;
        $room = isset($data['user_roomid']) ? (int)$data['user_roomid'] : 0;
        $rank = 0; $delay = 0; $custom = ''; $custom2 = ''; $type = 'custom'; $date = time(); $targetId = (int)$targetId;
        $stmt = $mysqli->prepare("INSERT INTO boom_console (hunter,target,room,ctype,crank,delay,reason,ctext,custom,custom2,cdate) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        if (!$stmt) { return false; }
        $stmt->bind_param('iiisiissssi', $actorId, $targetId, $room, $type, $rank, $delay, $reasonSafe, $text, $custom, $custom2, $date);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('fpLogVpnIfDetected')) {
    function fpLogVpnIfDetected($fingerprint, $user) {
        global $mysqli, $setting;
        $options = fpSettings();
        if (empty($options['vpn_monitor']) || empty($options['vpn_log'])) { return false; }
        if (empty($setting['vpn_key']) || !function_exists('checkVpn')) { return false; }
        $ip = getIp();
        if (!filter_var($ip, FILTER_VALIDATE_IP)) { return false; }

        // Reuse CodyChat's own proxycheck.io integration and boom_vpn cache.
        // The temporary setting is request-local; it does not change boom_setting.
        $oldUseVpn = isset($setting['use_vpn']) ? $setting['use_vpn'] : 0;
        $setting['use_vpn'] = 1;
        @checkVpn($ip);
        $setting['use_vpn'] = $oldUseVpn;

        $safeIp = $mysqli->real_escape_string($ip);
        $cached = $mysqli->query("SELECT vtype FROM boom_vpn WHERE vip = '$safeIp' LIMIT 1");
        if (!$cached || $cached->num_rows < 1) { return false; }
        $vpn = $cached->fetch_assoc();
        if ((int) $vpn['vtype'] !== 2) { return false; }

        $userId = (int) $user['user_id'];
        $name = $mysqli->real_escape_string($user['user_name']);
        $safeFingerprint = $mysqli->real_escape_string($fingerprint);
        $now = time();
        $mysqli->query("INSERT INTO boom_fp_vpn_log (fingerprint,user_id,user_name,ip,detection_type,hits,first_seen,last_seen)
            VALUES ('$safeFingerprint','$userId','$name','$safeIp','vpn_proxy',1,'$now','$now')
            ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = VALUES(last_seen), fingerprint = VALUES(fingerprint), user_name = VALUES(user_name)");
        fpHistory('vpn_proxy_detected', $fingerprint, $userId, $user['user_name'], 0, 'النظام', $ip, 'تم رصد VPN أو Proxy؛ لم يتم منع الدخول');
        return true;
    }
}
?>
