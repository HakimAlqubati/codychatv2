<?php
$load_addons = 'royal_throne';
require '../../../system/config_addons.php';
header('Content-Type: application/json; charset=utf-8');

function rt_json_out($payload) {
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rt_json_out(array('ok' => false, 'message' => 'طلب غير مسموح.'));
}

$action = isset($_POST['rt_action']) ? trim((string)$_POST['rt_action']) : 'data';
$currentId = (int)$data['user_id'];

if ($action === 'data') {
    if (!rt_can_view_page($currentId, isset($data['user_rank']) ? (int)$data['user_rank'] : null)) {
        rt_json_out(array('ok' => false, 'message' => 'رتبتك لا تملك صلاحية مشاهدة صفحة العرش.'));
    }
    rt_maintenance_tick();
    rt_json_out(array('ok' => true, 'data' => rt_public_payload()));
}

if ($action === 'events') {
    $canView = rt_can_view_page($currentId, isset($data['user_rank']) ? (int)$data['user_rank'] : null);
    $events = array();
    if ($canView) {
        rt_maintenance_tick();
        $activeRoyalRole = rt_role_for_user($currentId);
        if (in_array($activeRoyalRole, array('king', 'minister', 'prince'), true)) rt_check_king_entry();
        $events = rt_events_for_room((int)$data['user_roomid']);
    }
    // The small public role map keeps crown names/icons current in chat, profiles and online lists.
    rt_json_out(array('ok' => true, 'events' => $events, 'roles' => rt_frontend_role_state()));
}

if ($action === 'logs') {
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'السجلات مخصصة لإدارة الإضافات.'));
    $offset = isset($_POST['offset']) ? max(0, (int)$_POST['offset']) : 0;
    rt_json_out(array('ok' => true, 'logs' => rt_get_admin_logs(100, $offset)));
}

if ($action === 'clear_logs') {
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'حذف السجلات مخصص لإدارة الإضافات.'));
    rt_json_out(rt_clear_admin_logs());
}

if ($action === 'manual_assign') {
    rt_maintenance_tick();
    if (!rt_can_assign_roles($currentId)) {
        rt_json_out(array('ok' => false, 'message' => 'تعيين الرتب الملكية يقتصر على رتبة الشات 100 وإدارة الإضافات.'));
    }
    $email = isset($_POST['member_email']) ? trim((string)$_POST['member_email']) : '';
    $role = isset($_POST['role']) ? trim((string)$_POST['role']) : '';
    $days = isset($_POST['days']) ? (int)$_POST['days'] : 7;
    rt_json_out(rt_assign_role_by_email($currentId, $email, $role, $days));
}

if ($action === 'award') {
    $name = isset($_POST['member_name']) ? trim((string)$_POST['member_name']) : '';
    $type = isset($_POST['resource']) ? trim((string)$_POST['resource']) : '';
    $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 0;
    $recipient = rt_user_by_name($name);
    if (empty($recipient) || !empty($recipient['user_bot'])) {
        rt_json_out(array('ok' => false, 'message' => 'لم يتم العثور على عضو عادي بهذا الاسم.'));
    }
    if ((int)$recipient['user_id'] === $currentId) {
        rt_json_out(array('ok' => false, 'message' => 'لا يمكن إرسال هدية إلى حسابك من خزينة العرش.'));
    }
    rt_json_out(rt_award_from_vault($currentId, $recipient, $type, $amount));
}

if ($action === 'start') {
    rt_maintenance_tick();
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'هذه العملية مخصصة لإدارة الإضافات.'));
    $days = isset($_POST['days']) ? (int)$_POST['days'] : (int)rt_settings()['contest_days'];
    rt_json_out(rt_start_competition($days));
}

if ($action === 'save_section') {
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'غير مصرح لك بتعديل إعدادات العرش.'));
    $section = isset($_POST['section']) ? (string)$_POST['section'] : '';
    rt_json_out(rt_save_admin_section($_POST, $section));
}

if ($action === 'save') {
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'غير مصرح لك بتعديل إعدادات العرش.'));
    rt_json_out(rt_save_admin_settings($_POST));
}

if ($action === 'upload') {
    if (!rt_is_admin()) rt_json_out(array('ok' => false, 'message' => 'رفع الصور متاح لإدارة الإضافات فقط.'));
    $role = isset($_POST['role']) ? (string)$_POST['role'] : '';
    $kind = isset($_POST['kind']) ? (string)$_POST['kind'] : '';
    $file = isset($_FILES['asset_file']) ? $_FILES['asset_file'] : array();
    rt_json_out(rt_upload_asset($role, $kind, $file));
}

rt_json_out(array('ok' => false, 'message' => 'الإجراء غير معروف.'));
