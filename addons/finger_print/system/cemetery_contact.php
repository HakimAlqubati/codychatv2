<?php
require_once('../../../system/config_session.php');
require_once(__DIR__ . '/runtime.php');

header('Content-Type: text/plain; charset=utf-8');
if (!isset($_POST['fp_cemetery_contact']) || !fpIsCurrentUserCemeteryBlocked() || fpCurrentUserIsOwner()) {
    http_response_code(403);
    echo '0';
    exit;
}

$reason = isset($_POST['reason']) ? trim(strip_tags((string)$_POST['reason'])) : '';
$message = isset($_POST['message']) ? trim(strip_tags((string)$_POST['message'])) : '';
if ($reason === '' || $message === '' || strlen($reason) > 640 || strlen($message) > 12000) {
    echo '0';
    exit;
}

$name = htmlspecialchars((string)$data['user_name'], ENT_QUOTES, 'UTF-8');
$emailRaw = isset($data['user_email']) ? trim((string)$data['user_email']) : '';
$email = ($emailRaw !== '' && function_exists('checkEmail') && checkEmail($emailRaw)) ? htmlspecialchars($emailRaw, ENT_QUOTES, 'UTF-8') : '';
$ipRaw = function_exists('getIp') ? (string)getIp() : (isset($data['user_ip']) ? (string)$data['user_ip'] : '');
$ip = htmlspecialchars(substr($ipRaw, 0, 100), ENT_QUOTES, 'UTF-8');
$content = "سبب التواصل: " . $reason . "\n\nتفاصيل الرسالة:\n" . $message;
$content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
$date = time();

$stmt = $mysqli->prepare("INSERT INTO boom_contact (cname, cmessage, cemail, cip, cdate, cview) VALUES (?, ?, ?, ?, ?, 0)");
if (!$stmt) {
    echo '0';
    exit;
}
$stmt->bind_param('ssssi', $name, $content, $email, $ip, $date);
$ok = $stmt->execute();
$stmt->close();
if ($ok) {
    echo '1';
} else {
    echo '0';
}
exit;
?>
