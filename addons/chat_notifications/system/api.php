<?php
$root = dirname(__DIR__, 3);
require_once $root . '/system/config.php';
require_once __DIR__ . '/helpers.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if ($chat_install != 1) cnf_api_reply(false, 'الخادم غير جاهز.', array(), 503);

function cnf_api_reply($ok, $message = '', $extra = array(), $httpCode = 200) {
    if (!headers_sent()) http_response_code($httpCode);
    echo json_encode(array_merge(array('ok' => (bool)$ok, 'message' => (string)$message), $extra), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}
function cnf_api_admin_items() {
    global $mysqli;
    $items = array();
    $q = $mysqli->query("SELECT a.*, COALESCE((SELECT COUNT(*) FROM boom_chatnotif_reads r WHERE r.ref_type = 'announcement' AND r.ref_id = a.id AND r.viewed_at > 0),0) AS view_count, COALESCE((SELECT COUNT(*) FROM boom_chatnotif_reads r WHERE r.ref_type = 'announcement' AND r.ref_id = a.id AND r.read_at > 0),0) AS read_count FROM boom_chatnotif_announcements a WHERE a.is_deleted = 0 ORDER BY a.created_at DESC LIMIT 100");
    if ($q) while ($r = $q->fetch_assoc()) { $r['feed_type'] = 'announcement'; $r['target_rank_name'] = cnf_rank_name((int)$r['target_rank']); $items[] = $r; }
    return $items;
}
$op = isset($_REQUEST['op']) ? trim((string)$_REQUEST['op']) : '';
$settings = cnf_settings();
if (empty($settings['enabled']) && !in_array($op, array('settings', 'admin_data', 'logs'), true)) cnf_api_reply(false, 'الإضافة متوقفة حالياً.', array(), 503);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($op === 'list') {
        if (empty($settings['page_enabled'])) cnf_api_reply(false, 'صفحة الإشعارات متوقفة.', array(), 404);
        $feed = cnf_load_feed(100, true);
        cnf_api_reply(true, '', array('feed' => $feed, 'can_send' => cnf_can_send(), 'token' => cnf_action_token()));
    }
    if ($op === 'member_search') {
        if (!cnf_can_send()) cnf_api_reply(false, 'غير مصرح.', array(), 403);
        $term = trim((string)($_GET['q'] ?? ''));
        if (function_exists('mb_strlen') && mb_strlen($term, 'UTF-8') < 2) cnf_api_reply(true, '', array('users' => array()));
        if (strlen($term) < 2) cnf_api_reply(true, '', array('users' => array()));
        $stmt = $mysqli->prepare('SELECT user_id, user_name, user_rank FROM boom_users WHERE user_bot = 0 AND user_rank > 0 AND user_rank <> 69 AND user_rank < 999 AND user_name LIKE CONCAT("%", ?, "%") ORDER BY user_name ASC LIMIT 20');
        $users = array();
        if ($stmt) {
            $stmt->bind_param('s', $term); $stmt->execute(); $res = $stmt->get_result();
            if ($res) while ($u = $res->fetch_assoc()) $users[] = array('id' => (int)$u['user_id'], 'name' => $u['user_name'], 'rank' => cnf_rank_name((int)$u['user_rank']));
            $stmt->close();
        }
        cnf_api_reply(true, '', array('users' => $users));
    }
    if ($op === 'admin_data') {
        if (!cnf_is_admin()) cnf_api_reply(false, 'غير مصرح.', array(), 403);
        $announcements = cnf_api_admin_items();
        $private = array();
        $q = $mysqli->query("SELECT p.*, u.user_name AS recipient_name, COALESCE(r.read_at, 0) AS recipient_read_at FROM boom_chatnotif_private p LEFT JOIN boom_chatnotif_private_recipient pr ON pr.notification_id = p.id LEFT JOIN boom_users u ON u.user_id = pr.user_id LEFT JOIN boom_chatnotif_reads r ON r.ref_type = 'private' AND r.ref_id = p.id AND r.user_id = pr.user_id WHERE p.is_deleted = 0 ORDER BY p.created_at DESC LIMIT 100");
        if ($q) while ($r = $q->fetch_assoc()) $private[] = $r;
        $stats = array('announcements' => 0, 'private' => 0, 'views' => 0, 'reads' => 0, 'active' => 0);
        $q = $mysqli->query("SELECT COUNT(*) AS total, SUM(status = 'active' AND is_deleted = 0) AS active_count FROM boom_chatnotif_announcements WHERE is_deleted = 0");
        if ($q && ($s = $q->fetch_assoc())) { $stats['announcements'] = (int)$s['total']; $stats['active'] = (int)$s['active_count']; }
        $q = $mysqli->query('SELECT COUNT(*) AS total FROM boom_chatnotif_private WHERE is_deleted = 0');
        if ($q && ($s = $q->fetch_assoc())) $stats['private'] = (int)$s['total'];
        $q = $mysqli->query("SELECT COUNT(*) AS views, SUM(read_at > 0) AS reads FROM boom_chatnotif_reads");
        if ($q && ($s = $q->fetch_assoc())) { $stats['views'] = (int)$s['views']; $stats['reads'] = (int)$s['reads']; }
        cnf_api_reply(true, '', array('announcements' => $announcements, 'private' => $private, 'stats' => $stats, 'settings' => $settings));
    }
    if ($op === 'logs') {
        if (!cnf_is_admin()) cnf_api_reply(false, 'غير مصرح.', array(), 403);
        $logs = array();
        $q = $mysqli->query('SELECT * FROM boom_chatnotif_log ORDER BY created_at DESC LIMIT 100');
        if ($q) while ($r = $q->fetch_assoc()) $logs[] = $r;
        cnf_api_reply(true, '', array('logs' => $logs));
    }
    cnf_api_reply(false, 'طلب غير معروف.', array(), 400);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') cnf_api_reply(false, 'طريقة الطلب غير مدعومة.', array(), 405);
if (!cnf_check_action_token()) cnf_api_reply(false, 'انتهت صلاحية الطلب. حدّث الصفحة ثم أعد المحاولة.', array(), 403);

if ($op === 'send') {
    $result = cnf_save_announcement();
    cnf_api_reply(!empty($result['ok']), $result['message'] ?? '', $result, !empty($result['ok']) ? 200 : 400);
}
if ($op === 'read') {
    $type = (string)($_POST['type'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($type === 'announcement') {
        $stmt = $mysqli->prepare('SELECT * FROM boom_chatnotif_announcements WHERE id = ? AND status = \'active\' AND is_deleted = 0 AND (expires_at = 0 OR expires_at > ?) LIMIT 1');
        if (!$stmt) cnf_api_reply(false, 'تعذر التحقق من الإعلان.', array(), 500);
        $now = cnf_now(); $stmt->bind_param('ii', $id, $now); $stmt->execute(); $res = $stmt->get_result(); $row = $res ? $res->fetch_assoc() : null; $stmt->close();
        if (!$row || !cnf_user_can_view_announcement($row)) cnf_api_reply(false, 'هذا الإشعار غير متاح لحسابك.', array(), 403);
    } elseif ($type === 'private') {
        if (!cnf_is_logged()) cnf_api_reply(false, 'غير مصرح.', array(), 403);
        $uid = (int)$data['user_id'];
        $stmt = $mysqli->prepare("SELECT p.id FROM boom_chatnotif_private p INNER JOIN boom_chatnotif_private_recipient pr ON pr.notification_id = p.id WHERE p.id = ? AND pr.user_id = ? AND p.status = 'active' AND p.is_deleted = 0 AND (p.expires_at = 0 OR p.expires_at > ?) LIMIT 1");
        if (!$stmt) cnf_api_reply(false, 'تعذر التحقق من الإشعار الخاص.', array(), 500);
        $now = cnf_now(); $stmt->bind_param('iii', $id, $uid, $now); $stmt->execute(); $stmt->store_result(); $allowed = $stmt->num_rows > 0; $stmt->close();
        if (!$allowed) cnf_api_reply(false, 'هذا الإشعار الخاص لا يخص حسابك.', array(), 403);
    } else cnf_api_reply(false, 'نوع الإشعار غير صالح.', array(), 400);
    cnf_record_view($type, $id, true);
    cnf_log('mark_read', $type, $id, 'success', 'تم تسجيل القراءة');
    cnf_api_reply(true, 'تم تسجيل القراءة.');
}
if ($op === 'moderate') {
    if (!cnf_is_admin()) cnf_api_reply(false, 'إدارة الإعلانات متاحة من لوحة تحكم الإضافة فقط.', array(), 403);
    $type = (string)($_POST['type'] ?? 'announcement');
    $id = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    if ($id < 1 || !in_array($type, array('announcement', 'private'), true) || !in_array($action, array('pause', 'resume', 'delete'), true)) cnf_api_reply(false, 'الطلب غير صالح.', array(), 400);
    $table = $type === 'private' ? 'boom_chatnotif_private' : 'boom_chatnotif_announcements';
    if ($action === 'delete') $sql = "UPDATE {$table} SET is_deleted = 1, status = 'deleted', updated_at = ? WHERE id = ? LIMIT 1";
    elseif ($action === 'pause') $sql = "UPDATE {$table} SET status = 'paused', updated_at = ? WHERE id = ? LIMIT 1";
    else $sql = "UPDATE {$table} SET status = 'active', updated_at = ? WHERE id = ? LIMIT 1";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) cnf_api_reply(false, 'تعذر تجهيز العملية.', array(), 500);
    $now = cnf_now(); $stmt->bind_param('ii', $now, $id); $ok = $stmt->execute(); $stmt->close();
    cnf_log('moderate_' . $action, $type, $id, $ok ? 'success' : 'failed', 'إدارة من لوحة التحكم');
    cnf_api_reply($ok, $ok ? 'تم تنفيذ العملية.' : 'تعذر تنفيذ العملية.');
}
if ($op === 'settings') {
    if (!cnf_is_admin()) cnf_api_reply(false, 'غير مصرح.', array(), 403);
    $enabled = !empty($_POST['enabled']) ? 1 : 0;
    $pageEnabled = !empty($_POST['page_enabled']) ? 1 : 0;
    $menuEnabled = !empty($_POST['menu_enabled']) ? 1 : 0;
    $privateEnabled = !empty($_POST['private_enabled']) ? 1 : 0;
    $nativeEnabled = !empty($_POST['native_enabled']) ? 1 : 0;
    $tickerEnabled = !empty($_POST['ticker_enabled']) ? 1 : 0;
    $tickerInterval = max(3, min(30, (int)($_POST['ticker_interval'] ?? 6)));
    $systemUser = (int)($_POST['native_system_id'] ?? 0);
    if ($systemUser > 0) {
        $check = $mysqli->prepare('SELECT user_id FROM boom_users WHERE user_id = ? AND user_bot = 1 LIMIT 1');
        if (!$check) cnf_api_reply(false, 'تعذر التحقق من حساب النظام.', array(), 500);
        $check->bind_param('i', $systemUser); $check->execute(); $check->store_result(); $valid = $check->num_rows > 0; $check->close();
        if (!$valid) cnf_api_reply(false, 'اختر حساب نظام معتمداً من الموقع.', array(), 400);
    }
    $updatedBy = cnf_is_logged() ? (int)$data['user_id'] : 0; $now = cnf_now();
    $stmt = $mysqli->prepare('UPDATE boom_chatnotif_settings SET enabled = ?, page_enabled = ?, menu_enabled = ?, private_enabled = ?, native_enabled = ?, native_system_id = ?, ticker_enabled = ?, ticker_interval = ?, updated_by = ?, updated_at = ? WHERE id = 1');
    if (!$stmt) cnf_api_reply(false, 'تعذر تجهيز حفظ الإعدادات.', array(), 500);
    $stmt->bind_param('iiiiiiiiii', $enabled, $pageEnabled, $menuEnabled, $privateEnabled, $nativeEnabled, $systemUser, $tickerEnabled, $tickerInterval, $updatedBy, $now);
    $ok = $stmt->execute(); $stmt->close();
    cnf_log('settings_update', 'settings', 1, $ok ? 'success' : 'failed', 'تحديث إعدادات الإضافة');
    cnf_api_reply($ok, $ok ? 'تم حفظ الإعدادات.' : 'تعذر حفظ الإعدادات.');
}
cnf_api_reply(false, 'العملية غير معروفة.', array(), 400);
?>
