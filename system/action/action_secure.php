<?php
require(__DIR__ . '/../config_session.php');

function saveUserEmail() {
    global $mysqli, $data;
    if (!setPost('email', 'password')) {
        die();
    }
    $email = escape($_POST['email']);
    $password = escape($_POST['password']);
    if (!userPassword($password)) {
        echo boomError('bad_actual');
        die();
    }
    if (!checkEmail($email)) {
        echo boomError('invalid_email');
        die();
    }
    $mysqli->query("UPDATE boom_users SET user_email = '$email' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);
    echo batch(batchSuccess('updated'));
    die();
}

function saveUserPassword() {
    global $mysqli, $data;
    if (!setPost('actual_pass', 'new_pass', 'repeat_pass')) {
        die();
    }
    $actual = escape($_POST['actual_pass']);
    $new = escape($_POST['new_pass']);
    $repeat = escape($_POST['repeat_pass']);
    if (!userPassword($actual)) {
        echo boomError('bad_actual');
        die();
    }
    if ($new != $repeat) {
        echo boomError('not_match');
        die();
    }
    if (strlen($new) < 4) {
        echo boomError('invalid_pass');
        die();
    }
    $hash = hashPassword($new);
    $mysqli->query("UPDATE boom_users SET user_password = '$hash' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);
    echo batch(batchSuccess('updated'));
    die();
}

function secureUserAccount() {
    global $mysqli, $data;
    if (!setPost('name', 'pass', 'email')) {
        die();
    }
    $name = escape($_POST['name']);
    $pass = escape($_POST['pass']);
    $email = escape($_POST['email']);
    if (!checkUsername($name)) {
        echo boomError('invalid_username');
        die();
    }
    if (!checkEmail($email)) {
        echo boomError('invalid_email');
        die();
    }
    if (strlen($pass) < 4) {
        echo boomError('invalid_pass');
        die();
    }
    if (isSecure($data)) {
        echo boomError('error');
        die();
    }
    $hash = hashPassword($pass);
    $mysqli->query("UPDATE boom_users SET user_name = '$name', user_email = '$email', user_password = '$hash' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);
    echo batch(batchSuccess('updated'));
    die();
}

function deleteSelfAccount() {
    global $mysqli, $data;
    if (!setPost('password')) {
        die();
    }
    $password = escape($_POST['password']);
    if (!userPassword($password)) {
        echo boomError('bad_actual');
        die();
    }
    $mysqli->query("UPDATE boom_users SET user_deleted = 1, user_delete_date = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);
    echo batch(batchSuccess('action_complete'));
    die();
}

function undeleteSelfAccount() {
    global $mysqli, $data;
    if (!isset($_POST['password'])) {
        die();
    }
    $password = escape($_POST['password']);
    if (!userPassword($password)) {
        echo boomError('bad_actual');
        die();
    }
    $mysqli->query("UPDATE boom_users SET user_deleted = 0, user_delete_date = 0 WHERE user_id = '{$data['user_id']}'");
    redisUpdateUser($data['user_id']);
    echo batch(batchSuccess('action_complete'));
    die();
}

if (isset($_POST['svu_email'])) {
    saveUserEmail();
    die();
}
if (isset($_POST['svu_pass'])) {
    saveUserPassword();
    die();
}
if (isset($_POST['svu_secure'])) {
    secureUserAccount();
    die();
}
if (isset($_POST['acu_del_self'])) {
    deleteSelfAccount();
    die();
}
if (isset($_POST['acu_undel_self'])) {
    undeleteSelfAccount();
    die();
}
die();
