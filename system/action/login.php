<?php
require(__DIR__ . '/../config.php');

function userLoginProcess() {
    global $mysqli, $data, $setting;
    if (!setPost('username', 'password')) {
        die();
    }
    $username = escape($_POST['username']);
    $password = escape($_POST['password']);
    if (loginFail(getIp())) {
        echo boomError('login_fail');
        die();
    }
    $username = escape($_POST['username']);
    $password = escape($_POST['password']);
    $check = $mysqli->query("SELECT * FROM boom_users WHERE (user_name = '$username' OR user_email = '$username') LIMIT 1");
    if ($check->num_rows == 0) {
        recordLoginFail(getIp());
        echo boomError('bad_login');
        die();
    }
    $user = $check->fetch_assoc();
    if (!verifyPassword($password, $user['user_password'])) {
        recordLoginFail(getIp());
        echo boomError('bad_login');
        die();
    }
    if (!empty($user['user_deleted'])) {
        echo boomError('cant_modify_user');
        die();
    }
    if (!password_verify($password, $user['user_password'])){
        $hash = hashPassword($password);
        $mysqli->query("UPDATE boom_users SET user_password = '$hash' WHERE user_id = '{$user['user_id']}'");
    }
    updateUserSession($user, true);
    echo batch(
        batchReload()
    );
    die();
}

function guestLoginProcess() {
    global $mysqli, $data, $setting;

    if (!setPost('username')) {
        die();
    }

    if (loginFail($data['user_ip'])) {
        echo boomError('login_fail');
        die();
    }
    if (!allowGuest()) {
        echo boomError('error');
        die();
    }
    if (!boomCheckRecaptcha()) {
        echo boomError('missing_recaptcha');
        die();
    }
    if (!okGuest(getIp())) {
        echo boomError('max_reg');
        die();
    }

    $username = escape($_POST['username']);
    if (!validName($username)) {
        echo boomError('invalid_data');
        die();
    }
    if (!boomUsername($username)) {
        echo boomError('username_exist');
        die();
    }

    $uniqueEmail = 'guest_' . uniqid() . '@local';

    if (guestForm()) {
        $gender = setPost('gender') ? escape($_POST['gender'], true) : 1;
        $birth  = setPost('birth') ? escape($_POST['birth']) : '';

        if (!validDateAge($birth)) {
            echo boomError('sel_age');
            die();
        }

        $age = getDateAge($birth);
        if ($age < $setting['min_age']) {
            echo boomError('coppa');
            die();
        }

        if (!validGender($gender)) {
            echo boomError('invalid_data');
            die();
        }
    } else {
        $gender = 1;
        $birth  = '1998-01-01';
        $age    = 20;
    }

    $result = boomInsertUser(array(
        'name'     => $username,
        'password' => randomPass(),
        'email'    => $uniqueEmail,
        'language' => getLanguage(),
        'ip'       => getIp(),
        'rank'     => 0,
        'avatar'   => 'default_guest.png',
        'gender'   => $gender,
        'age'      => $age,
        'birth'    => $birth
    ), 1);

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
if (isset($_POST['acu_login'])) {
    userLoginProcess();
    die();
}
if (isset($_POST['acu_guest_login'])) {
    guestLoginProcess();
    die();
}
die();
?>
