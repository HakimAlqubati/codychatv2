<?php
$load_addons = 'aps_box_xo';
require_once('../../../system/config_addons.php');
if (!canManageAddons()) { die(); }
?>
<div class="page_full">
    <?php echo elementTitle('إعدادات لعبة XO', 'loadLob(\'admin/setting_addons.php\');'); ?>
    <div class="page_element">
        <div class="setting_element"><p class="label"><?php echo $lang['limit_feature'] ?? 'الرتبة المسموح لها باستخدام اللعبة'; ?></p><select id="set_Xo_access"><?php echo listRank((int)$addons['addons_access'], 1); ?></select></div>
        <button type="button" class="reg_button theme_btn" onclick="saveXOSettings();"><i class="fa fa-floppy-o"></i> <?php echo $lang['save'] ?? 'حفظ'; ?></button>
    </div>
</div>
<script data-cfasync="false">
function saveXOSettings(){ $.post('addons/aps_box_xo/system/action.php',{set_Xo_access:$('#set_Xo_access').val(),token:utk},function(r){if($.trim(String(r))==='5')callSaved(system.saved,1);else callSaved(system.error,3);}).fail(function(){callSaved(system.error,3);}); }
</script>
