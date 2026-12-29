<?php
if (!isset($settings)) $settings = cnf_settings();
$rankOptions = cnf_rank_values();
$systemUserId = cnf_get_system_user_id();
?>
<div id="cnf_compose_modal" class="cnf-modal" data-api="<?php echo cnf_h(isset($cnfApiPath) ? $cnfApiPath : 'addons/chat_notifications/system/api.php'); ?>" aria-hidden="true">
    <div class="cnf-modal-backdrop" data-cnf-close="1"></div>
    <div class="cnf-modal-panel" role="dialog" aria-modal="true" aria-labelledby="cnf_compose_title">
        <div class="cnf-modal-head">
            <strong id="cnf_compose_title">إرسال إشعار جديد</strong>
            <button type="button" class="cnf-icon-button" data-cnf-close="1" aria-label="إغلاق">×</button>
        </div>
        <form id="cnf_compose_form" enctype="multipart/form-data">
            <input type="hidden" name="edit_id" id="cnf_edit_id" value="0">
            <input type="hidden" name="cnf_token" value="<?php echo cnf_h(cnf_action_token()); ?>">
            <label class="cnf-field"><span>عنوان الإشعار</span><input type="text" name="title" id="cnf_title" maxlength="190" required></label>
            <label class="cnf-field"><span>محتوى الإشعار</span><textarea name="body" id="cnf_body" rows="5" required></textarea></label>
            <label class="cnf-field"><span>صورة اختيارية</span><input type="file" name="image" id="cnf_image" accept="image/jpeg,image/png,image/gif,image/webp"></label>
            <div class="cnf-field" id="cnf_public_audience_wrap">
                <span>الجمهور</span>
                <select name="audience" id="cnf_audience">
                    <option value="all">جميع المستخدمين والزوار</option>
                    <option value="rank">رتبة محددة</option>
                    <option value="staff">رتب الإدارة</option>
                </select>
            </div>
            <div class="cnf-field" id="cnf_rank_wrap" hidden>
                <span>الرتبة المستهدفة</span>
                <select name="target_rank" id="cnf_target_rank">
                    <?php foreach ($rankOptions as $rank) { ?><option value="<?php echo (int)$rank; ?>"><?php echo cnf_h(cnf_rank_name($rank)); ?></option><?php } ?>
                </select>
            </div>
            <?php if (!empty($settings['private_enabled'])) { ?>
            <label class="cnf-check-row"><input type="checkbox" name="is_private" id="cnf_is_private" value="1"><span>إشعار خاص</span></label>
            <div id="cnf_private_wrap" class="cnf-private-wrap" hidden>
                <label class="cnf-field"><span>البحث عن العضو المستلم</span><input type="search" id="cnf_member_search" autocomplete="off" placeholder="اكتب اسم العضو"></label>
                <div id="cnf_member_results" class="cnf-member-results"></div>
                <input type="hidden" name="target_user_id" id="cnf_target_user_id" value="0">
                <div id="cnf_selected_member" class="cnf-selected-member" hidden></div>
            </div>
            <?php } ?>
            <?php if (!empty($settings['native_enabled'])) { ?>
            <label class="cnf-check-row"><input type="checkbox" name="native_copy" id="cnf_native_copy" value="1"><span>إرسال أيضاً إلى نظام الإشعارات الأصلي</span></label>
            <div id="cnf_native_wrap" class="cnf-field" hidden>
                <span>هوية المرسل في النظام الأصلي</span>
                <select name="native_sender_mode" id="cnf_native_sender_mode">
                    <option value="current">الإرسال باسم حسابي الحالي</option>
                    <option value="system" <?php echo $systemUserId < 1 ? 'disabled' : ''; ?>>الإرسال باسم حساب النظام</option>
                </select>
            </div>
            <?php } ?>
            <?php if (!empty($settings['ticker_enabled'])) { ?>
            <label class="cnf-check-row" id="cnf_ticker_option"><input type="checkbox" name="show_ticker" id="cnf_show_ticker" value="1"><span>إظهار الإعلان في الشريط المتحرك</span></label>
            <?php } ?>
            <label class="cnf-field"><span>تاريخ انتهاء العرض (اختياري)</span><input type="datetime-local" name="expires_at" id="cnf_expires_at"></label>
            <div class="cnf-form-actions">
                <button type="submit" class="cnf-primary-button" id="cnf_send_button">إرسال الإشعار</button>
                <button type="button" class="cnf-secondary-button" data-cnf-close="1">إلغاء</button>
            </div>
            <div id="cnf_compose_message" class="cnf-form-message" aria-live="polite"></div>
        </form>
    </div>
</div>
