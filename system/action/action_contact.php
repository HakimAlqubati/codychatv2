<?php
require(__DIR__ . '/../config_session.php');

if (isset($_POST['acu_send_contact'])) {
    if (!setPost('name', 'email', 'message')) {
        die();
    }
    $name = escape($_POST['name']);
    $email = escape($_POST['email']);
    $message = escape($_POST['message']);
    if (!checkEmail($email)) {
        echo boomError('error');
        die();
    }
    $result = sendContact($name, $email, $message);
    if ($result) {
        echo batch(batchSuccess('action_complete'));
        die();
    }
    echo boomError('error');
    die();
}
die();
