<?php
require(__DIR__ . '/../config_session.php');

if (isset($_POST['acu_ignore'])) {
    addIgnore();
    die();
}

if (isset($_POST['acu_unignore'])) {
    removeIgnore();
    die();
}

if (isset($_POST['acu_verify'])) {
    verifyCode();
    die();
}

if (isset($_POST['acu_resend_verify'])) {
    resendVerify();
    die();
}

if (isset($_POST['acu_awarn'])) {
    acceptWarn();
    die();
}

if (isset($_POST['acu_priv_read'])) {
    readPrivate();
    die();
}

if (isset($_POST['acu_clear_priv'])) {
    handleClearPrivate();
    die();
}

if (isset($_POST['acu_guest_reg'])) {
    registerGuest();
    die();
}

if (isset($_POST['acu_sgold'])) {
    shareGold();
    die();
}

if (isset($_POST['acu_sruby'])) {
    shareRuby();
    die();
}

if (isset($_POST['acu_cnotify'])) {
    clearNotification();
    die();
}

if (isset($_POST['acu_pro_like'])) {
    likeProfile();
    die();
}

die();

function addIgnore() {
    global $mysqli, $data;

    $target = escape($_POST['target'], true);
    $targetUser = userDetails($target);

    if (empty($targetUser) || !canIgnore($targetUser)) {
        echo batch(boomError('cannot_action'));
        return;
    }

    $check = $mysqli->query("SELECT ignore_id FROM boom_ignore WHERE ignorer = '{$data['user_id']}' AND ignored = '{$target}'");
    if ($check && $check->num_rows > 0) {
        echo batch(boomError('already_action'));
        return;
    }

    $mysqli->query("INSERT INTO boom_ignore (ignorer, ignored, ignore_date) VALUES ('{$data['user_id']}', '{$target}', '" . time() . "')");
    redisUpdateIgnore($data['user_id']);

    echo batch(
        batchHideModal(),
        batchSuccess('action_complete')
    );
}

function removeIgnore() {
    global $mysqli, $data;

    $target = escape($_POST['target'], true);

    $mysqli->query("DELETE FROM boom_ignore WHERE ignorer = '{$data['user_id']}' AND ignored = '{$target}'");
    redisUpdateIgnore($data['user_id']);

    $count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_ignore WHERE ignorer = '{$data['user_id']}'");
    $remaining = (int) $count->fetch_assoc()['cnt'];

    if ($remaining == 0) {
        echo batch(batchDelete('mignore' . $target), batchHideModal());
        die();
    }
    echo batch(batchDelete('mignore' . $target), batchSuccess('action_complete'));
    die();
}

function verifyCode() {
    global $mysqli, $data;

    $code = escape($_POST['code']);

    if ($data['user_verify'] == 1) {
        echo batch(boomError('already_action'));
        return;
    }

    if ($data['valid_key'] != $code) {
        echo batch(boomError('invalid_code'));
        return;
    }

    $mysqli->query("UPDATE boom_users SET user_verify = 1, valid_key = '' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);

    echo batch(batchSuccess('action_complete'));
}

function resendVerify() {
    global $data;

    if ($data['user_verify'] == 1) {
        echo batch(boomError('already_action'));
        return;
    }

    $result = sendActivation($data);
    if ($result == 1) {
        echo batch(batchSuccess('action_complete'));
    } else {
        echo batch(boomError('error'));
    }
}

function acceptWarn() {
    global $mysqli, $data;

    $mysqli->query("UPDATE boom_users SET warn_msg = '' WHERE user_id = '{$data['user_id']}'");
    $data['warn_msg'] = '';
    redisUpdateUser($data['user_id']);

    echo batch(batchHideModal());
}

function readPrivate() {
    global $mysqli, $data;

    $mysqli->query("UPDATE boom_conversation SET unread = 0 WHERE target = '{$data['user_id']}'");
    updateNotify($data['user_id']);

    echo batch(batchSuccess('action_complete'));
}

function handleClearPrivate() {
    global $mysqli, $data, $lang;

    $hunter = $data['user_id'];
    $mysqli->query("DELETE FROM boom_private WHERE hunter = '$hunter' OR target = '$hunter'");
    $mysqli->query("DELETE FROM boom_conversation WHERE hunter = '$hunter' OR target = '$hunter'");
    redisUpdateNotify($hunter);

    echo batch(
        batchSuccess('action_complete'),
        batchClear('show_private'),
        batchContent('private_menu_content', emptyZone($lang['no_unread_private'], array('size'=> 'reg_icon')))
    );
}

function registerGuest() {
    global $mysqli, $setting, $data;

    if (!boomCheckRecaptcha()) {
        echo batch(batchError('missing_recaptcha'));
        return;
    }

    $name = escape($_POST['name']);
    $password = escape($_POST['pass']);
    $email = escape($_POST['email']);

    if (!validName($name)) {
        echo batch(batchError('invalid_username'));
        return;
    }

    if (!validEmail($email)) {
        echo batch(batchError('invalid_email'));
        return;
    }

    if (!checkEmail($email) || !checkSmail($email)) {
        echo batch(batchError('email_exist'));
        return;
    }

    if (!validPassword($password)) {
        echo batch(batchError('invalid_pass'));
        return;
    }

    if (!boomOkRegister(getIp())) {
        echo batch(batchError('register_close'));
        return;
    }

    if (!boomUsername($name)) {
        echo batch(batchError('username_exist'));
        return;
    }

    $user = [
        'name'     => $name,
        'password' => hashPassword($password),
        'email'    => $email,
        'language' => getLanguage(),
        'ip'       => getIp(),
        'rank'     => 1,
        'avatar'   => 'default_avatar.png',
        'age'      => 28,
        'gender'   => '1',
        'birth'    => '1998-01-01'
    ];

    $newUser = boomInsertUser($user);
    if (empty($newUser)) {
        echo batch(batchError('error'));
        return;
    }

    $mysqli->query("UPDATE boom_users_data SET badge_member = 1 WHERE uid = '{$newUser['user_id']}'");
    redisUpdateUser($newUser['user_id']);

    if (isset($data) && !empty($data)) {
        $mysqli->query("UPDATE boom_users SET user_delete = 1 WHERE user_id = '{$data['user_id']}'");
    }

    $_SESSION['user_id'] = $newUser['user_id'];
    $_SESSION['user_name'] = $newUser['user_name'];
    $_SESSION['user_rank'] = $newUser['user_rank'];

    echo batch(
        batchSuccess('action_complete'),
        ['etype' => 'reload']
    );
}

function shareGold() {
    global $mysqli, $data;

    $target = escape($_POST['target'], true);
    $amount = intval($_POST['amount']);

    if ($amount <= 0) {
        echo batch(boomError('invalid_amount'));
        return;
    }

    if ($target == $data['user_id']) {
        echo batch(boomError('cannot_action'));
        return;
    }

    $targetUser = userDetails($target);
    if (empty($targetUser)) {
        echo batch(boomError('no_user'));
        return;
    }

    if ($data['user_gold'] < $amount) {
        echo batch(boomError('low_balance'));
        return;
    }

    $mysqli->query("UPDATE boom_users SET user_gold = user_gold - {$amount} WHERE user_id = '{$data['user_id']}'");
    $mysqli->query("UPDATE boom_users SET user_gold = user_gold + {$amount} WHERE user_id = '{$target}'");
    redisUpdateUser($data['user_id']);
    redisUpdateUser($target);

    boomNotify('gold_share', [
        'hunter' => $data['user_id'],
        'target' => $target,
        'data'   => $amount,
        'icon'   => 'gold'
    ]);

    boomConsole('share_gold', [
        'from'   => $data['user_id'],
        'to'     => $target,
        'amount' => $amount
    ]);

    echo batch(
        batchHideModal(),
        batchSuccess('action_complete')
    );
}

function shareRuby() {
    global $mysqli, $data;

    $target = escape($_POST['target'], true);
    $amount = intval($_POST['amount']);

    if ($amount <= 0) {
        echo batch(boomError('invalid_amount'));
        return;
    }

    if ($target == $data['user_id']) {
        echo batch(boomError('cannot_action'));
        return;
    }

    $targetUser = userDetails($target);
    if (empty($targetUser)) {
        echo batch(boomError('no_user'));
        return;
    }

    if ($data['user_ruby'] < $amount) {
        echo batch(boomError('low_balance'));
        return;
    }

    $mysqli->query("UPDATE boom_users SET user_ruby = user_ruby - {$amount} WHERE user_id = '{$data['user_id']}'");
    $mysqli->query("UPDATE boom_users SET user_ruby = user_ruby + {$amount} WHERE user_id = '{$target}'");
    redisUpdateUser($data['user_id']);
    redisUpdateUser($target);

    boomNotify('ruby_share', [
        'hunter' => $data['user_id'],
        'target' => $target,
        'data'   => $amount,
        'icon'   => 'ruby'
    ]);

    boomConsole('share_ruby', [
        'from'   => $data['user_id'],
        'to'     => $target,
        'amount' => $amount
    ]);

    echo batch(
        batchHideModal(),
        batchSuccess('action_complete')
    );
}

function clearNotification() {
    global $mysqli, $data;

    $mysqli->query("DELETE FROM boom_notification WHERE notified = '{$data['user_id']}'");
    updateNotify($data['user_id']);

    echo batch(batchSuccess('action_complete'));
}

function likeProfile() {
    global $mysqli, $data;

    $target = escape($_POST['target'], true);

    if ($target == $data['user_id']) {
        echo batch(boomError('cannot_action'));
        return;
    }

    $targetUser = userDetails($target);
    if (empty($targetUser)) {
        echo batch(boomError('no_user'));
        return;
    }

    $check = $mysqli->query("SELECT id FROM boom_pro_like WHERE hunter = '{$data['user_id']}' AND target = '{$target}'");
    if ($check && $check->num_rows > 0) {
        $mysqli->query("DELETE FROM boom_pro_like WHERE hunter = '{$data['user_id']}' AND target = '{$target}'");
    } else {
        $mysqli->query("INSERT INTO boom_pro_like (hunter, target, like_date) VALUES ('{$data['user_id']}', '{$target}', '" . time() . "')");
        boomNotify('prolike', [
            'hunter' => $data['user_id'],
            'target' => $target,
            'icon'   => 'like'
        ]);
    }

    $countResult = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_pro_like WHERE target = '{$target}'");
    $likeCount = (int) $countResult->fetch_assoc()['cnt'];

    $liked = $mysqli->query("SELECT id FROM boom_pro_like WHERE hunter = '{$data['user_id']}' AND target = '{$target}'")->num_rows > 0;

    $liked_src = $liked ? 'proliked.svg' : 'prolike.svg';
    $html = '<img src="default_images/prolike/' . $liked_src . '"> <span class="plike_count">' . $likeCount . '</span>';
    echo batch(
        batchContent('plikepro', $html)
    );
}
