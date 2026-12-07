<?php
require(__DIR__ . '/../config_session.php');

function handleDeleteReport() {
    global $mysqli;
    if (!canManageReport()) {
        echo boomError('error');
        die();
    }
    $type = escape($_POST['type'], true);
    $id = escape($_POST['id'], true);
    if ($type == 1) {
        $get = $mysqli->query("SELECT boom_report.*, boom_rooms.* FROM boom_report, boom_rooms WHERE report_id = '$id' AND report_type = 1 AND boom_rooms.room_id = boom_report.report_room LIMIT 1");
        if ($get->num_rows > 0) {
            $rep = $get->fetch_assoc();
            $mysqli->query("DELETE FROM boom_chat WHERE post_id = '{$rep['report_post']}'");
            if (!delExpired($rep['rltime'])) {
                $mysqli->query("UPDATE boom_rooms SET rldelete = CONCAT(rldelete, ',{$rep['report_post']}'), rltime = '" . time() . "' WHERE room_id = '{$rep['room_id']}'");
            } else {
                $mysqli->query("UPDATE boom_rooms SET rldelete = '{$rep['report_post']}', rltime = '" . time() . "' WHERE room_id = '{$rep['room_id']}'");
            }
            redisUpdateRoom($rep['room_id']);
        }
        $mysqli->query("DELETE FROM boom_report WHERE report_id = '$id' AND report_type = 1");
        updateStaffNotify();
        chatAction($rep['room_id']);
    } elseif ($type == 2) {
        $get = $mysqli->query("SELECT * FROM boom_report WHERE report_id = '$id' AND report_type = 2 LIMIT 1");
        if ($get->num_rows > 0) {
            $rep = $get->fetch_assoc();
            $mysqli->query("DELETE FROM boom_post WHERE post_id = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_post_reply WHERE parent_id = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_notification WHERE notify_id = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_post_like WHERE like_post = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_report WHERE report_post = '{$rep['report_post']}' AND report_type = 2");
        }
        $mysqli->query("DELETE FROM boom_report WHERE report_id = '$id' AND report_type = 2");
        updateStaffNotify();
    } elseif ($type == 3) {
        $get = $mysqli->query("SELECT * FROM boom_report WHERE report_id = '$id' AND report_type = 3 LIMIT 1");
        if ($get->num_rows > 0) {
            $rep = $get->fetch_assoc();
            clearPrivate($rep['report_user'], $rep['report_target']);
        }
        $mysqli->query("DELETE FROM boom_report WHERE report_id = '$id' AND report_type = 3");
        updateStaffNotify();
    } elseif ($type == 5) {
        $get = $mysqli->query("SELECT * FROM boom_report WHERE report_id = '$id' AND report_type = 5 LIMIT 1");
        if ($get->num_rows > 0) {
            $rep = $get->fetch_assoc();
            $mysqli->query("DELETE FROM boom_news WHERE id = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_news_reply WHERE parent_id = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_news_like WHERE like_post = '{$rep['report_post']}'");
            $mysqli->query("DELETE FROM boom_report WHERE report_post = '{$rep['report_post']}' AND report_type = 5");
        }
        $mysqli->query("DELETE FROM boom_report WHERE report_id = '$id' AND report_type = 5");
        updateStaffNotify();
    }
    echo batch(batchSuccess('action_complete'));
    die();
}

function handleDismissReport() {
    global $mysqli;
    if (!canManageReport()) {
        echo boomError('error');
        die();
    }
    $id = escape($_POST['id'], true);
    $type = escape($_POST['type'], true);
    $mysqli->query("DELETE FROM boom_report WHERE report_id = '$id' AND report_type = '$type'");
    updateStaffNotify();
    echo boomCode(1);
    die();
}

if (isset($_POST['acs_del_report'])) {
    handleDeleteReport();
    die();
}
if (isset($_POST['acs_dismiss_report'])) {
    handleDismissReport();
    die();
}
die();
