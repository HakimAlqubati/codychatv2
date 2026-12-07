<?php
require(__DIR__ . '/../config_session.php');
require(__DIR__ . '/gen.php');

function handleReport() {
    global $mysqli, $data;
    if (!canSendReport()) {
        echo boomError('report_limit');
        die();
    }
    $type = escape($_POST['type'], true);
    $id = escape($_POST['id'], true);
    $reason = escape($_POST['reason'], true);
    if (!validReport($reason)) {
        echo boomError('error');
        die();
    }
    if ($type == 1) {
        $check = $mysqli->query("SELECT * FROM boom_report WHERE report_post = '$id' AND report_type = 1");
        if ($check->num_rows > 0) {
            echo batch(batchSuccess('reported'));
            die();
        }
        $log = logDetails($id);
        if (!empty($log)) {
            $mysqli->query("INSERT INTO boom_report (report_type, report_user, report_target, report_post, report_reason, report_date, report_room) VALUES (1, '{$data['user_id']}', '{$log['user_id']}', '$id', '$reason', '" . time() . "', '{$data['user_roomid']}')");
            updateStaffNotify();
            echo batch(batchSuccess('reported'));
            die();
        }
    } elseif ($type == 2) {
        $check = $mysqli->query("SELECT * FROM boom_report WHERE report_post = '$id' AND report_type = 2");
        if ($check->num_rows > 0) {
            echo batch(batchSuccess('reported'));
            die();
        }
        $valid = $mysqli->query("SELECT post_id, post_user FROM boom_post WHERE post_id = '$id'");
        if ($valid->num_rows > 0) {
            $wall = $valid->fetch_assoc();
            $mysqli->query("INSERT INTO boom_report (report_type, report_user, report_target, report_post, report_reason, report_date, report_room) VALUES (2, '{$data['user_id']}', '{$wall['post_user']}', '$id', '$reason', '" . time() . "', 0)");
            updateStaffNotify();
            echo batch(batchSuccess('reported'));
            die();
        }
    } elseif ($type == 3) {
        $user = userDetails($id);
        if (empty($user)) {
            echo boomError('error');
            die();
        }
        $check = $mysqli->query("SELECT hunter FROM boom_private WHERE hunter = '{$data['user_id']}' AND target = '$id' OR hunter = '$id' AND target = '{$data['user_id']}' LIMIT 1");
        if ($check->num_rows < 1) {
            echo boomError('error');
            die();
        }
        $check_report = $mysqli->query("SELECT * FROM boom_report WHERE report_user = '{$data['user_id']}' AND report_target = '$id' AND report_type = 3");
        if ($check_report->num_rows > 0) {
            echo batch(batchSuccess('reported'));
            die();
        }
        $mysqli->query("INSERT INTO boom_report (report_type, report_user, report_target, report_reason, report_date, report_room) VALUES (3, '{$data['user_id']}', '$id', '$reason', '" . time() . "', 0)");
        updateStaffNotify();
        echo batch(batchSuccess('reported'));
        die();
    } elseif ($type == 4) {
        if (mySelf($id)) {
            echo boomError('error');
            die();
        }
        $check = $mysqli->query("SELECT * FROM boom_report WHERE report_target = '$id' AND report_type = 4");
        if ($check->num_rows > 0) {
            echo batch(batchSuccess('reported'));
            die();
        }
        $user = userDetails($id);
        if (empty($user) || isBot($user)) {
            echo boomError('error');
            die();
        }
        $mysqli->query("INSERT INTO boom_report (report_type, report_user, report_target, report_reason, report_date) VALUES (4, '{$data['user_id']}', '{$user['user_id']}', '$reason', '" . time() . "')");
        updateStaffNotify();
        echo batch(batchSuccess('reported'));
        die();
    } elseif ($type == 5) {
        $check = $mysqli->query("SELECT * FROM boom_report WHERE report_post = '$id' AND report_type = 5");
        if ($check->num_rows > 0) {
            echo batch(batchSuccess('reported'));
            die();
        }
        $valid = $mysqli->query("SELECT id, news_poster FROM boom_news WHERE id = '$id'");
        if ($valid->num_rows > 0) {
            $news = $valid->fetch_assoc();
            $mysqli->query("INSERT INTO boom_report (report_type, report_user, report_target, report_post, report_reason, report_date, report_room) VALUES (5, '{$data['user_id']}', '{$news['news_poster']}', '$id', '$reason', '" . time() . "', 0)");
            updateStaffNotify();
            echo batch(batchSuccess('reported'));
            die();
        }
    }
    echo boomError('error');
    die();
}

if (isset($_POST['acu_report'])) {
    handleReport();
    die();
}
die();
