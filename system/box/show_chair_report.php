<?php
require(__DIR__ . '/../config_session.php');
if (!canManageReport() || !isset($_POST['id'])) {
    die();
}
if (!defined('BOOM_ADDONS')) {
    define('BOOM_ADDONS', 'confession_chair');
}
require_once BOOM_PATH . '/addons/confession_chair/system/addons_function.php';

$ccSettings = ccChairSettings();
$ccCanDelete = !empty($ccSettings['admin_delete_show']) && ccChairCanAdmin($data, $ccSettings, 'admin_delete_ranks');
$reportId = (int)escape($_POST['id'], true);
$report = reportDetails($reportId);
if (empty($report) || (int)$report['report_type'] !== 6) {
    removeReport($reportId, 6);
    echo boomOverModal(boomTemplate('box/notice_over', $lang['data_deleted']), 500);
    die();
}

$kind = (int)$report['report_room']; // 1 = question, 2 = reply
$contentId = (int)$report['report_post'];
$contentRow = array();
if ($kind === 1) {
    $stmt = $mysqli->prepare('SELECT question_id, session_id, member_id AS owner_id, question_text AS content_text, created_at AS content_date FROM confession_chair_questions WHERE question_id = ? LIMIT 1');
} elseif ($kind === 2) {
    $stmt = $mysqli->prepare('SELECT r.reply_id, r.session_id, r.member_id AS owner_id, r.reply_text AS content_text, r.created_at AS content_date, r.question_id, q.question_text AS parent_text, q.created_at AS parent_date, q.member_id AS parent_owner_id FROM confession_chair_replies r LEFT JOIN confession_chair_questions q ON q.question_id = r.question_id WHERE r.reply_id = ? LIMIT 1');
} else {
    $stmt = false;
}
if ($stmt) {
    $stmt->bind_param('i', $contentId);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result) {
            $contentRow = $result->fetch_assoc() ?: array();
        }
    }
    $stmt->close();
}
if (empty($contentRow)) {
    removeReport($reportId, 6);
    echo boomOverModal(boomTemplate('box/notice_over', $lang['data_deleted']), 500);
    die();
}

$reporter = userDetails((int)$report['report_user']);
$contentOwner = userDetails((int)$contentRow['owner_id']);
$parentOwner = ($kind === 2 && !empty($contentRow['parent_owner_id'])) ? userDetails((int)$contentRow['parent_owner_id']) : array();
$e = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$reporterName = !empty($reporter['user_name']) ? $reporter['user_name'] : 'عضو';
$contentOwnerName = !empty($contentOwner['user_name']) ? $contentOwner['user_name'] : 'صاحب المحتوى';
$parentOwnerName = !empty($parentOwner['user_name']) ? $parentOwner['user_name'] : 'صاحب السؤال';
$reportedTitle = $kind === 1 ? 'السؤال المبلّغ عنه' : 'الرد المبلّغ عنه';
$reportedDate = isset($contentRow['content_date']) ? (int)$contentRow['content_date'] : 0;
$reportReason = renderReport((int)$report['report_reason']);
start();
?>
<div class="modal_content">
    <div class="report_user vpad10 blist">
        <div class="report_avatar get_info" data="<?php echo (int)$report['report_user']; ?>">
            <img src="<?php echo $e(myAvatar(isset($reporter['user_tumb']) ? $reporter['user_tumb'] : '')); ?>" alt="" />
        </div>
        <div class="hpad5 report_info bcell_mid">
            <p class="text_small username"><?php echo $e($reporterName); ?></p>
            <p class="text_xsmall sub_date">المبلّغ · <?php echo $e(displayDate((int)$report['report_date'])); ?></p>
        </div>
    </div>

    <div class="report_user vpad10 blist">
        <div class="report_avatar get_info" data="<?php echo (int)$contentRow['owner_id']; ?>">
            <img src="<?php echo $e(myAvatar(isset($contentOwner['user_tumb']) ? $contentOwner['user_tumb'] : '')); ?>" alt="" />
        </div>
        <div class="hpad5 report_info bcell_mid">
            <p class="text_small username"><?php echo $e($contentOwnerName); ?></p>
            <p class="text_xsmall sub_date"><?php echo $e($reportedTitle); ?> · <?php echo $e(displayDate($reportedDate)); ?></p>
        </div>
    </div>

    <div class="report_data vpad15">
        <?php if ($kind === 2 && isset($contentRow['parent_text']) && $contentRow['parent_text'] !== null) { ?>
            <div class="vpad5">
                <p class="text_small bold">السؤال الأصلي المرتبط بهذا الرد</p>
                <?php if (!empty($parentOwner)) { ?>
                    <div class="report_user vpad5 blist">
                        <div class="report_avatar get_info" data="<?php echo (int)$contentRow['parent_owner_id']; ?>">
                            <img src="<?php echo $e(myAvatar(isset($parentOwner['user_tumb']) ? $parentOwner['user_tumb'] : '')); ?>" alt="" />
                        </div>
                        <div class="hpad5 report_info bcell_mid">
                            <p class="text_small username"><?php echo $e($parentOwnerName); ?></p>
                            <p class="text_xsmall sub_date"><?php echo $e(displayDate((int)$contentRow['parent_date'])); ?></p>
                        </div>
                    </div>
                <?php } ?>
                <div class="pad10 bback brad5"><?php echo nl2br($e($contentRow['parent_text'])); ?></div>
            </div>
        <?php } ?>

        <div class="vpad10">
            <p class="text_small bold"><?php echo $e($reportedTitle); ?></p>
            <div class="pad10 bback brad5"><?php echo nl2br($e($contentRow['content_text'])); ?></div>
        </div>
        <div class="vpad10"><b><?php echo $e($lang['reason']); ?>:</b> <?php echo $e($reportReason); ?></div>
    </div>
</div>
<div class="modal_control">
    <div class="bcell report_action">
        <?php if ($ccCanDelete) { ?>
            <button class="remove_report reg_button delete_btn boom_request" data-boom="action/action_reports" name="acs_del_report" data-type="6" data-id="<?php echo (int)$report['report_id']; ?>" data-target="<?php echo (int)$contentRow['owner_id']; ?>"><?php echo $e($lang['delete']); ?></button>
        <?php } ?>
        <button class="unset_report reg_button default_btn boom_request" data-boom="action/action_reports" name="acs_dismiss_report" data-mod="1" data-id="<?php echo (int)$report['report_id']; ?>" data-type="6"><?php echo $e($lang['action_none']); ?></button>
    </div>
</div>
<?php echo boomOverModal(clean(), 500); ?>
