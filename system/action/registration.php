<?php
require(__DIR__ . '/../config.php');

function userRegisterProcess() {
    global $mysqli, $data, $setting;
    if (!setPost('username', 'password', 'email')) {
        die();
    }
    if (!boomCheckRecaptcha()) {
        echo batch(boomError('missing_recaptcha'));
        die();
    }
    $username = escape($_POST['username']);
    $password = escape($_POST['password']);
    $email = escape($_POST['email']);
    $gender = isset($_POST['gender']) ? escape($_POST['gender'], true) : 1;
    $birth = isset($_POST['birth']) ? escape($_POST['birth']) : '';
    if (!boomOkRegister(getIp())) {
        echo boomError('register_close');
        die();
    }
    if (!validName($username)) {
        echo boomError('invalid_username');
        die();
    }
    if (!validEmail($email)) {
        echo boomError('invalid_email');
        die();
    }
    if (!checkEmail($email) || !checkSmail($email)) {
        echo boomError('email_exist');
        die();
    }
    if (!boomUsername($username)) {
        echo boomError('username_exist');
        die();
    }
    if (!validPassword($password)) {
        echo boomError('invalid_pass');
        die();
    }
    $hash = hashPassword($password);
    $result = boomInsertUser(array(
        'name' => $username,
        'password' => $hash,
        'email' => $email,
        'ip' => getIp(),
        'gender' => $gender,
        'birth' => $birth
    ), 0);
    if (!empty($result)) {
        $user = userDetails($result['user_id']);
        updateUserSession($user, true);
        echo batch(
            batchReload()
        );
        die();
    }
    echo boomError('error');
    die();
}

if (isset($_POST['acu_register'])) {
    userRegisterProcess();
    die();
}
die();
?>
