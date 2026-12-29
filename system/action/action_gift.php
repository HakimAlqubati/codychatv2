<?php
require(__DIR__ . '/../config_session.php');

function addGiftImage() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (empty($_FILES['file'])) {
        echo boomError('error');
        die();
    }
    $file = $_FILES['file'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = encodeFile($ext);
    $dest = 'gift/' . $filename;
    boomMoveImageFile($dest, $file['type']);
    if (sourceExist($dest)) {
        $mysqli->query("INSERT INTO boom_gift (gift_image) VALUES ('$filename')");
        $new_id = $mysqli->insert_id;
        $gift_data = $mysqli->query("SELECT * FROM boom_gift WHERE id = '$new_id'");
        if ($gift_data && $gift_data->num_rows > 0) {
            $gift = $gift_data->fetch_assoc();
            echo batch(
                batchSuccess('action_complete'),
                batchPrepend('gift_list', boomTemplate('element/admin_gift', $gift))
            );
            die();
        }
    echo batch(batchHideAllModal(), batchSuccess('action_complete'));
        die();
    }
    echo boomError('error');
    die();
}

function saveGiftDetails() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('id', 'title', 'rank', 'method', 'cost')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $title = escape($_POST['title']);
    $rank = escape($_POST['rank'], true);
    $method = escape($_POST['method'], true);
    $cost = escape($_POST['cost'], true);
    $mysqli->query("UPDATE boom_gift SET gift_title = '$title', gift_rank = '$rank', gift_method = '$method', gift_cost = '$cost' WHERE id = '$id'");
    $gift_data = $mysqli->query("SELECT * FROM boom_gift WHERE id = '$id'");
    if ($gift_data && $gift_data->num_rows > 0) {
        $gift = $gift_data->fetch_assoc();
        echo batch(
            batchHideModal(),
            batchSuccess('action_complete'),
            batchReplace('agift' . $id, boomTemplate('element/admin_gift', $gift))
        );
        die();
    }
    echo batch(batchSuccess('action_complete'));
    die();
}

function deleteGiftAdmin() {
    global $mysqli, $data;
    if (!boomAllow(100)) {
        echo boomError('error');
        die();
    }
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $mysqli->query("DELETE FROM boom_gift WHERE id = '$id'");
    echo batch(
        batchHideModal(),
        batchSuccess('action_complete'),
        batchDelete('agift' . $id)
    );
    die();
}

function deleteUserGift() {
    global $mysqli, $data;
    if (!setPost('id')) {
        die();
    }
    $id = escape($_POST['id'], true);
    $check = $mysqli->query("SELECT * FROM boom_users_gift WHERE id = '$id' AND target = '{$data['user_id']}'");
    if (!$check || $check->num_rows == 0) {
        echo boomError('error');
        die();
    }
    $mysqli->query("DELETE FROM boom_users_gift WHERE id = '$id' AND target = '{$data['user_id']}'");
    echo batch(batchSuccess('action_complete'));
    die();
}

function sendUserGift() {
    global $mysqli, $data;
    if (!setPost('id', 'target')) {
        die();
    }
    $gift_id = escape($_POST['id'], true);
    $target = escape($_POST['target'], true);
    $gift = $mysqli->query("SELECT * FROM boom_gift WHERE id = '$gift_id'");
    if ($gift->num_rows == 0) {
        echo boomError('error');
        die();
    }
    $gift_data = $gift->fetch_assoc();
    $target_user = userDetails($target);
    if (empty($target_user)) {
        echo boomError('error');
        die();
    }
    if (!useGift()) {
        echo boomError('error');
        die();
    }
    if (!walletBalance($gift_data['gift_method'], $gift_data['gift_cost'])) {
        echo boomError('low_balance');
        die();
    }
    removeWallet($data, $gift_data['gift_method'], $gift_data['gift_cost']);
    giftRecord($target_user, $gift_data);
    boomNotify('gift_send', array(
        'target' => $target_user['user_id'],
        'hunter' => $data['user_id'],
        'custom' => $gift_data['gift_title'],
        'icon' => 'gift',
        'class' => 'open_gift',
        'data' => $gift_data['id']
    ));
    boomConsole('gift_send', array(
        'target' => $target_user['user_id'],
        'custom' => $gift_data['gift_title']
    ));
    redisUpdateUser($data['user_id']);
    redisUpdateUser($target_user['user_id']);
    echo batch(batchHideAllModal(), batchSuccess('action_complete'));
    die();
}

if (isset($_POST['aca_add_gift'])) {
    addGiftImage();
    die();
}
if (isset($_POST['aca_save_gift'])) {
    saveGiftDetails();
    die();
}
if (isset($_POST['aca_del_gift'])) {
    deleteGiftAdmin();
    die();
}
if (isset($_POST['acu_del_gift'])) {
    deleteUserGift();
    die();
}
if (isset($_POST['acu_send_gift'])) {
    sendUserGift();
    die();
}
die();
