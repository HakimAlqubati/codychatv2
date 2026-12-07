<?php
require(__DIR__ . '/../config_session.php');

function handlePrivateLogDelete() {
    global $mysqli, $data;
    if (!canDeletePrivate()) {
        echo boomError('error');
        die();
    }
    $id = escape($_POST['id'], true);
    $target = escape($_POST['target'], true);
    $condition = "(hunter = '$target' AND target = '{$data['user_id']}') OR (hunter = '{$data['user_id']}' AND target = '$target')";
    $check = $mysqli->query("SELECT file FROM boom_private WHERE id = '$id' AND ($condition)");
    if ($check && $check->num_rows > 0){
        $log = $check->fetch_assoc();
        if ($log['file'] == '1'){
            $upload = $mysqli->query("SELECT file_name FROM boom_upload WHERE file_zone = 'private' AND relative_post = '$id' LIMIT 1");
            if ($upload && $upload->num_rows > 0){
                $ufile = $upload->fetch_assoc();
                unlinkUpload('private', $ufile['file_name']);
                $mysqli->query("DELETE FROM boom_upload WHERE file_zone = 'private' AND relative_post = '$id'");
            }
        }
        $mysqli->query("DELETE FROM boom_private WHERE id = '$id' AND ($condition)");
    }
    echo batch(
        batchSuccess('action_complete'),
        batchDelete('priv' . $id)
    );
    die();
}

function handlePrivateLogsDelete() {
    global $mysqli, $data;
    if (!canDeletePrivate()) {
        echo boomError('error');
        die();
    }
    $target = escape($_POST['target'], true);
    clearPrivate($data['user_id'], $target);
    echo batch(
        batchSuccess('action_complete'),
        batchClear('show_private')
    );
    die();
}

function handlePrivateConvDelete() {
    global $mysqli, $data;
    if (!canDeletePrivate()) {
        echo boomError('error');
        die();
    }
    $target = escape($_POST['target'], true);
    $mysqli->query("DELETE FROM boom_conversation WHERE hunter = '$target' AND target = '{$data['user_id']}'");
    echo batch(batchSuccess('action_complete'));
    die();
}

function handleChatDelete() {
    global $mysqli, $data;
    $postId = escape($_POST['acu_del_chat'], true);
    $log = logDetails($postId);
    if (empty($log)) {
        echo boomError('no_result');
        die();
    }
    $success = false;
    if ($log['user_id'] == $data['user_id']) {
        if (canDeleteSelfLog($log)) {
            $success = executeDeleteLog($log, $postId);
        }
    } else {
        if (canDeleteContent()) {
            $success = executeDeleteLog($log, $postId);
        }
    }
    if ($success) {
        echo boomCode(1);
    } else {
        echo boomError('error');
    }
    die();
}

function executeDeleteLog($log, $postId) {
    global $mysqli, $data;
    $room = roomDetails($data['user_roomid']);
    if (empty($room)) {
        return false;
    }
    $mysqli->query("DELETE FROM boom_chat WHERE post_id = '{$postId}' AND post_roomid = '{$data['user_roomid']}'");
    $affected = $mysqli->affected_rows;
    $mysqli->query("DELETE FROM boom_report WHERE report_post = '{$postId}' AND report_type = '1' AND report_room = '{$data['user_roomid']}'");
    $affected += $mysqli->affected_rows;
    if ($affected == 0) {
        return false;
    }
    updateStaffNotify();
    $now = time();
    if (!delExpired($room['rltime'])) {
        $mysqli->query("UPDATE boom_rooms SET rldelete = CONCAT(rldelete, ',{$postId}'), rltime = '{$now}' WHERE room_id = '{$data['user_roomid']}'");
    } else {
        $mysqli->query("UPDATE boom_rooms SET rldelete = '{$postId}', rltime = '{$now}' WHERE room_id = '{$data['user_roomid']}'");
    }
    boomConsole('delete_log', array(
        'target' => $log['user_id'],
        'room' => $data['user_roomid'],
        'reason' => strip_tags($log['post_message'])
    ));
    if ($log['file'] != '0' && $log['file'] != '') {
        unlinkUpload('chat', $log['file']);
    }
    return true;
}

if (isset($_POST['acu_del_plog'])) {
    handlePrivateLogDelete();
    die();
}
if (isset($_POST['acu_del_plogs'])) {
    handlePrivateLogsDelete();
    die();
}
if (isset($_POST['acu_del_pconv'])) {
    handlePrivateConvDelete();
    die();
}
if (isset($_POST['acu_del_chat'])) {
    handleChatDelete();
    die();
}
die();
