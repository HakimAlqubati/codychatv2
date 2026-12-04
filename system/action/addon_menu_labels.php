<?php
require(__DIR__ . '/../config_session.php');
header('Content-Type: application/json; charset=utf-8');
function addonMenuLabelReply($code, $message) {
    echo json_encode(array('code' => (int)$code, 'message' => (string)$message), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (!function_exists('canManageAddons') || !canManageAddons()) addonMenuLabelReply(0, 'غير مصرح لك بتعديل أسماء الإضافات.');
$addon = isset($_POST['addon']) ? trim((string)$_POST['addon']) : '';
$label = isset($_POST['label']) ? trim(strip_tags((string)$_POST['label'])) : '';
if (!preg_match('/\\A[A-Za-z0-9_-]{1,64}\\z/D', $addon)) addonMenuLabelReply(0, 'معرف الإضافة غير صالح.');
$check = $mysqli->prepare('SELECT addons_id FROM boom_addons WHERE addons = ? LIMIT 1');
if (!$check) addonMenuLabelReply(0, 'تعذر التحقق من الإضافة.');
$check->bind_param('s', $addon);
$check->execute();
$check->store_result();
$active = $check->num_rows > 0;
$check->close();
if (!$active) addonMenuLabelReply(0, 'الإضافة غير مثبتة حالياً.');
if (function_exists('mb_strlen')) $length = mb_strlen($label, 'UTF-8'); else $length = strlen($label);
if ($length > 80) addonMenuLabelReply(0, 'الاسم طويل جداً؛ الحد الأقصى 80 حرفاً.');
$schema = "CREATE TABLE IF NOT EXISTS boom_addon_menu_labels (
    addon_key VARCHAR(64) NOT NULL PRIMARY KEY,
    display_label VARCHAR(240) NOT NULL,
    updated_by INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (!$mysqli->query($schema)) addonMenuLabelReply(0, 'تعذر تجهيز جدول أسماء الإضافات.');
if ($label === '') {
    $stmt = $mysqli->prepare('DELETE FROM boom_addon_menu_labels WHERE addon_key = ?');
    if (!$stmt) addonMenuLabelReply(0, 'تعذر إعادة الاسم الافتراضي.');
    $stmt->bind_param('s', $addon);
    $ok = $stmt->execute();
    $stmt->close();
    addonMenuLabelReply($ok ? 1 : 0, $ok ? 'تمت إعادة الاسم الافتراضي.' : 'تعذر حفظ الاسم.');
}
$userId = isset($data['user_id']) ? (int)$data['user_id'] : 0;
$now = time();
$stmt = $mysqli->prepare('INSERT INTO boom_addon_menu_labels (addon_key, display_label, updated_by, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE display_label = VALUES(display_label), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)');
if (!$stmt) addonMenuLabelReply(0, 'تعذر تجهيز عملية الحفظ.');
$stmt->bind_param('ssii', $addon, $label, $userId, $now);
$ok = $stmt->execute();
$stmt->close();
addonMenuLabelReply($ok ? 1 : 0, $ok ? 'تم الحفظ.' : 'تعذر حفظ الاسم.');
?>
