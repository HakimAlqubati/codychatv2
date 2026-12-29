<?php
require(__DIR__ . '/../config.php');

function userRegisterProcess() {
    global $mysqli, $data, $setting;
    if (!setPost('username', 'password')) {
        echo boomError('invalid_data');
        die();
    }
    if (!boomCheckRecaptcha()) {
        echo boomError('missing_recaptcha');
        die();
    }
    $rawName = trim($_POST['username']);
    $password = escape($_POST['password']);
    $gender = isset($_POST['gender']) ? escape($_POST['gender'], true) : 1;
    $age = isset($_POST['age']) ? intval($_POST['age']) : 0;

    if (!boomOkRegister(getIp())) {
        echo boomError('register_close');
        die();
    }
    if ($rawName === '' || !validName(escape($rawName))) {
        echo boomError('invalid_username');
        die();
    }
    if (!validPassword($password)) {
        echo boomError('invalid_pass');
        die();
    }
    if (!validGender($gender)) {
        $gender = 1;
    }
    // Age is optional; when selected it must be between 15 and 80
    if ($age !== 0 && ($age < 15 || $age > 80)) {
        echo boomError('sel_age');
        die();
    }

    // Allow duplicate usernames with automatic sequential numbering (e.g., أحمد, أحمد 2, أحمد 3)
    $username = escape(generateUniqueUsername($rawName));

    // Auto-generate guaranteed-unique background email (7 English letters + 3 digits)
    $email = generateAutoEmail();

    $hash = hashPassword($password);
    $result = boomInsertUser(array(
        'name'     => $username,
        'password' => $hash,
        'email'    => $email,
        'ip'       => getIp(),
        'gender'   => $gender,
        'age'      => $age,
        'birth'    => null,
        'verify'   => 0,
        'cookie'   => 0
    ), 0);

    if (!empty($result) && !empty($result['user_id'])) {
        $user = userDetails($result['user_id']);
        if (!empty($user)) {
            updateUserSession($user, true);
            echo batch(
                batchReload()
            );
            die();
        }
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
