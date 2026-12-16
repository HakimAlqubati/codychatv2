<?php
$load_addons = 'finger_print';
require_once('../../../system/config_session.php');
require_once(__DIR__ . '/runtime.php');
header('Content-Type: application/json; charset=utf-8');

if (!fpAddonIsActive() || empty($data['user_id']) || !isset($_POST['fingerprint'])) {
    echo json_encode(array('status' => 'error'));
    exit;
}

$legacyFingerprint = strtolower(trim((string)(isset($_POST['legacy_fingerprint']) ? $_POST['legacy_fingerprint'] : $_POST['fingerprint'])));
if (!preg_match('/^[a-f0-9]{16,128}$/', $legacyFingerprint)) {
    echo json_encode(array('status' => 'invalid'));
    exit;
}
$signals = isset($_POST['device_signals']) ? (string)$_POST['device_signals'] : '';
if (strlen($signals) > 4096) { $signals = ''; }
$detailedFingerprint = fpBuildDetailedFingerprint($signals);
$deviceFingerprint = fpBuildDeviceFingerprint($signals);
if ($detailedFingerprint === '') {
    // Compatibility fallback for browsers that hide supplemental fingerprint APIs.
    $detailedFingerprint = $legacyFingerprint;
}

$stmt = $mysqli->prepare("UPDATE boom_users SET parmakizi = IF(parmakizi IS NULL OR parmakizi = '', ?, parmakizi), parmakizi_legacy = IF(parmakizi_legacy IS NULL OR parmakizi_legacy = '', ?, parmakizi_legacy), parmakizi_device = IF(? = '', parmakizi_device, ?) WHERE user_id = ?");
if (!$stmt) {
    echo json_encode(array('status' => 'error'));
    exit;
}
$userId = (int) $data['user_id'];
$stmt->bind_param('ssssi', $detailedFingerprint, $legacyFingerprint, $deviceFingerprint, $deviceFingerprint, $userId);
$updated = $stmt->execute();
$stmt->close();
if (!$updated) {
    echo json_encode(array('status' => 'error'));
    exit;
}
if (function_exists('redisUpdateUser')) { redisUpdateUser($userId); }
$data['parmakizi'] = isset($data['parmakizi']) && trim((string)$data['parmakizi']) !== '' ? $data['parmakizi'] : $detailedFingerprint;
$data['parmakizi_legacy'] = isset($data['parmakizi_legacy']) && trim((string)$data['parmakizi_legacy']) !== '' ? $data['parmakizi_legacy'] : $legacyFingerprint;
$data['parmakizi_device'] = $deviceFingerprint !== '' ? $deviceFingerprint : (isset($data['parmakizi_device']) ? trim((string)$data['parmakizi_device']) : '');
$keys = array_values(array_unique(array_filter(array($deviceFingerprint, $data['parmakizi'], $data['parmakizi_legacy']), function($value) { return trim((string)$value) !== ''; })));
$state = fpEvaluateFingerprintSet($keys);
$fingerprint = $deviceFingerprint !== '' ? $deviceFingerprint : $detailedFingerprint;
if ($state === 'cemetery') {
    echo json_encode(array('status' => 'cemetery', 'message' => 'بصمة هذا المتصفح موجودة في المقبرة', 'html' => fpCemeteryBlockedPage()), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit;
}
if ($state === 'jail') {
    echo json_encode(array('status' => 'jail', 'room' => fpJailRoomId(), 'message' => 'تم نقلك إلى روم السجن'));
    exit;
}

$vpnDetected = fpLogVpnIfDetected($fingerprint, $data);
fpHistory('fingerprint_seen', $fingerprint, $userId, $data['user_name'], 0, 'النظام', getIp(), 'تم تحديث بصمة المتصفح');
echo json_encode(array(
    'status' => 'normal',
    'vpn' => $vpnDetected ? 1 : 0,
    'message' => $vpnDetected ? 'تم رصد VPN/Proxy وتسجيله دون منع الدخول' : 'ok'
));
exit;
?>
