<?php
require(__DIR__ . '/../config_session.php');

function deleteStaffIp() {
    global $mysqli, $data;
    if (!canManageIp()) {
        echo boomError('error');
        die();
    }
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $mysqli->query("DELETE FROM boom_banned WHERE id = '$id'");
    echo batch(
        batchDelete('ipdel' . $id),
        batchSuccess('action_complete')
    );
    die();
}

function deleteStaffHistory() {
    global $mysqli, $data, $setting;
    if (!boomAllow($setting['can_vhistory'])) {
        echo boomError('error');
        die();
    }
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $mysqli->query("DELETE FROM boom_history WHERE id = '$id'");
    echo batch(batchSuccess('action_complete'));
    die();
}

function staffIpInfo() {
    global $mysqli, $data, $lang;
    if (!setPost('target')) {
        die();
    }
    $target = escape($_POST['target'], true);
    $user = userDetails($target);
    if (empty($user) || !canViewOther($user)) {
        echo boomError('error');
        die();
    }
    $ip = $user['user_ip'];
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        echo boomError('error');
        die();
    }
    $loc = doCurl("http://ip-api.com/json/{$ip}?fields=status,country,countryCode,region,regionName,city,lat,lon,isp,org,as");
    $res = json_decode($loc, true);
    $html = '';
    if ($res && isset($res['status']) && $res['status'] === 'success') {
        if (!empty($res['country'])) {
            $cc = !empty($res['countryCode']) ? ' (' . $res['countryCode'] . ')' : '';
            $html .= '<div class="pad15 blist"><div class="bold">Country</div><div class="sub_text tpad3">' . $res['country'] . $cc . '</div></div>';
        }
        if (!empty($res['regionName'])) {
            $html .= '<div class="pad15 blist"><div class="bold">Region</div><div class="sub_text tpad3">' . $res['regionName'] . '</div></div>';
        }
        if (!empty($res['city'])) {
            $html .= '<div class="pad15 blist"><div class="bold">City</div><div class="sub_text tpad3">' . $res['city'] . '</div></div>';
        }
        if (!empty($res['lat']) && !empty($res['lon'])) {
            $html .= '<div class="pad15 blist"><div class="bold">Coordinates</div><div class="sub_text tpad3">' . $res['lat'] . ', ' . $res['lon'] . '</div></div>';
        }
        if (!empty($res['isp'])) {
            $html .= '<div class="pad15 blist"><div class="bold">ISP</div><div class="sub_text tpad3">' . $res['isp'] . '</div></div>';
        }
        if (!empty($res['org'])) {
            $html .= '<div class="pad15 blist"><div class="bold">Organization</div><div class="sub_text tpad3">' . $res['org'] . '</div></div>';
        }
        if (!empty($res['as'])) {
            $html .= '<div class="pad15 blist"><div class="bold">AS</div><div class="sub_text tpad3">' . $res['as'] . '</div></div>';
        }
    } else {
        $html .= '<div class="pad15 blist"><div class="sub_text tpad3">' . $lang['no_data'] . '</div></div>';
    }
    echo batch(
        batchContent('ip_details', $html),
        batchShow('ip_details'),
        batchHide('scanbtn')
    );
    die();
}

function saveStaffUserNote() {
    global $mysqli, $data;
    if (!setPost('target', 'note')) {
        die();
    }
    $target = escape($_POST['target'], true);
    $user = userDetails($target);
    if (empty($user) || !canNote($user)) {
        echo boomError('error');
        die();
    }
    $note = escape($_POST['note']);
    $chk = $mysqli->query("SELECT uid FROM boom_users_data WHERE uid = '$target' LIMIT 1");
    if ($chk && $chk->num_rows > 0) {
        $mysqli->query("UPDATE boom_users_data SET user_note = '$note' WHERE uid = '$target'");
    } else {
        $mysqli->query("INSERT INTO boom_users_data (uid, user_note) VALUES ('$target', '$note')");
    }
    redisUpdateUser($target);
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete')
    );
    die();
}

if (isset($_POST['acs_del_ip'])) {
    deleteStaffIp();
    die();
}
if (isset($_POST['acs_del_history'])) {
    deleteStaffHistory();
    die();
}
if (isset($_POST['acs_ip_info'])) {
    staffIpInfo();
    die();
}
if (isset($_POST['svs_user_note'])) {
    saveStaffUserNote();
    die();
}
die();
