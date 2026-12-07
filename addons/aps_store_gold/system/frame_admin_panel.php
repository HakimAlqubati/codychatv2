<?php
/**
 * APS Store does not keep a second frame engine or duplicate frame rules.
 * It uses the dedicated AA_photo_frame engine as an optional presentation service.
 */
$apsFrameAddon = function_exists('addonsDetails') ? addonsDetails('AA_photo_frame') : array();
$apsFrameHelperPath = BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
$apsFrameAvailable = !empty($apsFrameAddon) && is_file($apsFrameHelperPath);
$apsFrameCount = 0;
$apsRuleCount = 0;
if ($apsFrameAvailable) {
    require_once $apsFrameHelperPath;
    aaEnsureFrameSchema();
    $apsFrameCount = count(aaFrameFiles());
    $apsRuleCount = count(aaFrameGetRules());
}
?>
<div class="page_element">
    <div class="config_section">
        <p class="label"><i class="fa fa-picture-o"></i> إطارات الملف الشخصي</p>
        <?php if (!$apsFrameAvailable) { ?>
            <div class="error_zone">ميزة شراء الإطارات تحتاج إلى تفعيل إضافة إطارات الصور أولاً. بقية متجر الذهب تعمل بصورة مستقلة.</div>
        <?php } else { ?>
            <p class="sub_text">تتم إدارة ملفات الإطارات وقواعد الرتب من إضافة الإطارات المخصصة. يستخدم المتجر الإطارات نفسها عند شراء منتج الإطارات، ويُخصم السعر من رصيد الذهب أو الياقوت في محفظة CodyChat.</p>
            <div class="setting_element">
                <div class="sub_list_item"><span>الإطارات المتاحة</span><b><?php echo (int)$apsFrameCount; ?></b></div>
                <div class="sub_list_item"><span>قواعد الإطارات للرتب</span><b><?php echo (int)$apsRuleCount; ?></b></div>
            </div>
            <button type="button" class="reg_button theme_btn" onclick="loadLob('addons/AA_photo_frame/system/config.php');"><i class="fa fa-sliders"></i> فتح إعدادات الإطارات</button>
        <?php } ?>
    </div>
</div>
