<?php
$load_addons = 'DSG_Admin_User_Manager';
require_once('../../../system/config_addons.php');

if(!dsgEnsureSchema()){
    echo '<div class="modal_pad">تعذر تهيئة قاعدة بيانات إدارة بيانات العضو.</div>';
    exit;
}

if(!dsgCanAccessManager()){
    echo '<div class="modal_pad">ليست لديك صلاحية استخدام إدارة الأعضاء.</div>';
    exit;
}
$inlineMode = isset($_POST['inline']) && (string)$_POST['inline'] === '1';
$targetId = isset($_POST['target']) ? filter_var($_POST['target'], FILTER_VALIDATE_INT) : false;
if($targetId === false || $targetId <= 0){
    echo '<div class="modal_pad">رقم العضو غير صالح.</div>';
    exit;
}

$userStmt = $mysqli->prepare('SELECT user_id, user_name, user_tumb, user_rank, user_bot, user_delete, user_gold, user_ruby, user_level FROM boom_users WHERE user_id = ? LIMIT 1');
if(!$userStmt){
    echo '<div class="modal_pad">تعذر تحميل بيانات العضو.</div>';
    exit;
}
$userStmt->bind_param('i', $targetId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult ? $userResult->fetch_assoc() : null;
$userStmt->close();

if(!$user){
    echo '<div class="modal_pad">العضو غير موجود.</div>';
    exit;
}

if(!dsgCanEditManagedUser($user)){
    echo '<div class="modal_pad">لا تملك صلاحية إدارة هذا الحساب. يجب أن تكون الرتبة أقل من رتبتك، أو أن تملك صلاحية خاصة لإدارة حسابك.</div>';
    exit;
}

// The number shown to members is the native CodyChat likes plus the separately
// tracked administrative bonus. Only the bonus balance is editable here.
$likesEnabled = isset($setting['use_like']) && (int)$setting['use_like'] === 1 && dsgAdminTableExists('boom_dsg_admin_likes');
$nativeLikesCount = $likesEnabled ? (int)dsgGetNativeLikes($targetId) : null;
$adminBonusLikes = $likesEnabled ? (int)dsgGetAdminLikes($targetId) : 0;
$combinedLikesCount = ($nativeLikesCount === null) ? null : ($nativeLikesCount + $adminBonusLikes);

$allowedStats = dsgAllowedStatsForUser($user);
$walletEnabled = isset($setting['use_wallet']) && (int)$setting['use_wallet'] === 1;
$levelEnabled = isset($setting['use_level']) && (int)$setting['use_level'] === 1;
$tabs = array();
if($walletEnabled && in_array('gold', $allowedStats, true)){
    $tabs['gold'] = array('label' => 'الذهب', 'icon' => 'fa-coins', 'color' => '#d6a52b', 'value' => (string)$user['user_gold']);
}
if($walletEnabled && in_array('ruby', $allowedStats, true)){
    $tabs['ruby'] = array('label' => 'الياقوت', 'icon' => 'fa-gem', 'color' => '#d94a72', 'value' => (string)$user['user_ruby']);
}
if($levelEnabled && in_array('level', $allowedStats, true)){
    $tabs['level'] = array('label' => 'المستوى', 'icon' => 'fa-star', 'color' => '#4685d5', 'value' => (string)$user['user_level']);
}
if($likesEnabled && in_array('likes', $allowedStats, true)){
    // The input value is the bonus balance, while display_value is the combined
    // native + administrative count shown in the real profile-like field.
    $tabs['likes'] = array('label' => 'إعجابات الملف', 'icon' => 'fa-heart', 'color' => '#d94a72', 'value' => (string)$adminBonusLikes, 'display_value' => (string)$combinedLikesCount);
}
$tabKeys = array_keys($tabs);
$firstTab = !empty($tabKeys) ? $tabKeys[0] : '';

function dsgH($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>
<div class="modal_pad dsg-manager-modal <?php echo $inlineMode ? 'dsg-manager-inline' : 'dsg-manager-popup'; ?>" dir="rtl" data-dsg-inline="<?php echo $inlineMode ? '1' : '0'; ?>">
    <div class="modal_title dsg-manager-title" style="display:flex;align-items:center;gap:10px;">
        <img src="<?php echo dsgH(myAvatar($user['user_tumb'])); ?>" alt="" style="width:38px;height:38px;border-radius:50%;object-fit:cover;">
        <span>إدارة بيانات العضو: <?php echo dsgH($user['user_name']); ?></span>
    </div>
    <?php if($combinedLikesCount !== null){ ?>
        <div class="setting_element" style="margin:10px 0;padding:10px;border:1px solid rgba(120,120,120,.2);border-radius:9px;">
            <p class="label">إعجابات الملف الشخصي كما تظهر في الشات</p>
            <div style="font-size:22px;font-weight:700;color:#d94a72;margin:5px 0;"><?php echo number_format($combinedLikesCount); ?></div>
            <p class="text_small">الإعجابات الحقيقية: <strong><?php echo number_format($nativeLikesCount); ?></strong> — الزيادات الإدارية: <strong><?php echo number_format($adminBonusLikes); ?></strong>.</p>
            <p class="text_small">العدد الظاهر يساوي مجموع الاثنين. لا يتم حذف أو تعديل أي سجل إعجاب حقيقي.</p>
        </div>
    <?php } ?>

    <?php if(empty($tabs)){ ?>
        <div class="setting_element">
            <p class="label">لا توجد خصائص مسموح لك بإدارتها في هذا الحساب.</p>
            <p class="text_small">قد يكون النظام الأصلي متوقفاً، أو لم تمنح رتبتك صلاحية هذه الخاصية.</p>
        </div>
    <?php } else { ?>
        <div class="tab_menu">
            <ul>
                <?php foreach($tabs as $key => $tab){ ?>
                    <li class="tab_menu_item dsg-manager-tab <?php echo $key === $firstTab ? 'tab_selected' : ''; ?>" data-tab="<?php echo dsgH($key); ?>">
                        <i class="fa <?php echo dsgH($tab['icon']); ?>" style="color:<?php echo dsgH($tab['color']); ?>;"></i>
                        <?php echo dsgH($tab['label']); ?>
                    </li>
                <?php } ?>
            </ul>
        </div>

        <div class="page_element">
            <?php foreach($tabs as $key => $tab){ ?>
                <div class="tab_zone dsg-stat-zone" id="dsg_<?php echo dsgH($key); ?>_tab" style="display:<?php echo $key === $firstTab ? 'block' : 'none'; ?>;">
                    <div class="setting_element">
                        <?php if($key === 'likes'){ ?>
                            <p class="label">المجموع الظاهر في الملف الشخصي وترتيب أعلى الإعجابات</p>
                            <div style="font-size:25px;font-weight:700;color:<?php echo dsgH($tab['color']); ?>;margin:8px 0;"><?php echo number_format((int)$tab['display_value']); ?></div>
                            <p class="text_small">الإعجابات الحقيقية: <strong><?php echo number_format($nativeLikesCount); ?></strong></p>
                            <p class="text_small">الرصيد الإداري الإضافي القابل للتعديل: <strong><?php echo number_format($adminBonusLikes); ?></strong></p>
                            <p class="text_small">أي سحب يخص الرصيد الإداري الإضافي فقط. لا يمكن أن يسحب من الإعجابات الحقيقية.</p>
                        <?php } else { ?>
                            <p class="label">الرصيد الحالي: <?php echo dsgH($tab['label']); ?></p>
                            <div style="font-size:25px;font-weight:700;color:<?php echo dsgH($tab['color']); ?>;margin:8px 0;">
                                <?php echo number_format((int)$tab['value']); ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="setting_element">
                        <p class="label">طريقة التعديل</p>
                        <select id="dsg_<?php echo dsgH($key); ?>_method" class="selectit dsg-method" data-stat="<?php echo dsgH($key); ?>">
                            <?php if($key === 'likes'){ ?>
                                <option value="set">تعيين رصيد الزيادات الإدارية</option>
                                <option value="adjust">إضافة أو سحب من الزيادات الإدارية</option>
                            <?php } else { ?>
                                <option value="set">تعيين قيمة محددة</option>
                                <option value="adjust">إضافة أو خصم</option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="setting_element dsg-set-section" id="dsg_<?php echo dsgH($key); ?>_set_section">
                        <p class="label"><?php echo $key === 'likes' ? 'رصيد الزيادات الإدارية الجديد فقط' : 'القيمة الجديدة'; ?></p>
                        <input type="number" inputmode="numeric" step="1" min="0" id="dsg_<?php echo dsgH($key); ?>_set" class="full_input" value="<?php echo dsgH($tab['value']); ?>">
                        <?php if($key === 'likes'){ ?><p class="text_small">هذه القيمة لا تشمل الإعجابات الحقيقية. المجموع الظاهر يحتسب الإعجابات الحقيقية + هذا الرصيد.</p><?php } ?>
                    </div>
                    <div class="setting_element dsg-adjust-section" id="dsg_<?php echo dsgH($key); ?>_adjust_section" style="display:none;">
                        <p class="label"><?php echo $key === 'likes' ? 'مقدار الزيادة أو السحب من الرصيد الإداري فقط' : 'مقدار الإضافة أو الخصم'; ?></p>
                        <input type="number" inputmode="numeric" step="1" id="dsg_<?php echo dsgH($key); ?>_adjust" class="full_input" placeholder="مثال: 100 أو -50">
                        <p class="text_small"><?php echo $key === 'likes' ? 'الموجب يضيف إلى الزيادة الإدارية، والسالب يسحب منها فقط ولا يقترب من الإعجابات الحقيقية.' : 'استخدم رقماً موجباً للإضافة وسالباً للخصم.'; ?></p>
                    </div>
                    <div class="setting_element">
                        <p class="label">سبب التعديل (اختياري)</p>
                        <textarea id="dsg_<?php echo dsgH($key); ?>_reason" class="full_input" rows="2" maxlength="255" placeholder="اكتب سبب التعديل ليظهر في إشعار العضو وسجلات النظام"></textarea>
                    </div>
                </div>
            <?php } ?>


        </div>

        <input type="hidden" id="dsg_manager_user_id" value="<?php echo (int)$user['user_id']; ?>">
        <div class="modal_control dsg-save-controls">
            <button onclick="dsgSaveUserStat()" type="button" class="reg_button ok_btn tmargin10 dsg-save-button"><i class="fa fa-save"></i> حفظ التعديل</button>
            <?php if(!$inlineMode){ ?><button type="button" class="reg_button default_btn close_modal tmargin10">إغلاق</button><?php } ?>
        </div>
    <?php } ?>
</div>

<script data-cfasync="false" type="text/javascript">
(function($){
    $(document).off('click.dsgManagerTabs', '.dsg-manager-tab').on('click.dsgManagerTabs', '.dsg-manager-tab', function(){
        var tab = $(this).attr('data-tab');
        var $modal = $(this).closest('.dsg-manager-modal');
        $modal.find('.dsg-manager-tab').removeClass('tab_selected');
        $(this).addClass('tab_selected');
        $modal.find('.tab_zone').hide();
        $modal.find('#dsg_' + tab + '_tab').show();
        $modal.find('.dsg-save-controls').show();
        if(typeof selectIt === 'function'){
            selectIt();
        }
    });

    $(document).off('change.dsgManagerMethod', '.dsg-method').on('change.dsgManagerMethod', '.dsg-method', function(){
        var stat = $(this).attr('data-stat');
        var isSet = $(this).val() === 'set';
        $('#dsg_' + stat + '_set_section').toggle(isSet);
        $('#dsg_' + stat + '_adjust_section').toggle(!isSet);
    });
})(jQuery);

window.dsgSaveUserStat = function(){
    var $modal = $('.dsg-manager-modal').last();
    var $activeTab = $modal.find('.dsg-manager-tab.tab_selected');
    var stat = $activeTab.attr('data-tab');
    if(!stat){
        return;
    }
    var method = $modal.find('#dsg_' + stat + '_method').val();
    var value = method === 'set' ? $modal.find('#dsg_' + stat + '_set').val() : $modal.find('#dsg_' + stat + '_adjust').val();
    if(value === '' || !/^[+-]?\d+$/.test(String(value))){
        callError('أدخل رقماً صحيحاً بدون كسور.');
        return;
    }
    if(method === 'adjust' && Number(value) === 0){
        callError('أدخل مقداراً غير صفري للإضافة أو الخصم.');
        return;
    }

    var userId = $modal.find('#dsg_manager_user_id').val();
    var reason = $modal.find('#dsg_' + stat + '_reason').val() || '';
    var $button = $modal.find('.dsg-save-button');
    var original = $button.html();
    $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> جارٍ الحفظ...');

    $.post('addons/DSG_Admin_User_Manager/system/action.php', {
        action: 'save_user_stat',
        user_id: userId,
        stat: stat,
        method: method,
        value: value,
        reason: reason,
        token: utk
    }, function(response){
        var result = response;
        try {
            if(typeof response === 'string'){
                result = JSON.parse(response);
            }
        } catch(e){
            callError('استجابة غير مفهومة من الخادم.');
            return;
        }
        if(result && result.code == 1){
            var successMessage = result.message || 'تم حفظ التعديل بنجاح.';
            var eventValue = (stat === 'likes' && result.total_likes !== undefined)
                ? result.total_likes : (result.new_value || value);
            $(document).trigger('dsg:statUpdated', [parseInt(userId, 10) || 0, stat, String(eventValue)]);
            var $inlineZone = $modal.closest('.dsg-admin-manager-panel');
            if($inlineZone.length && stat === 'level'){
                $inlineZone.closest('.profile_wrap').find('.plevel_count').text(result.new_value || value);
            }
            $.post('addons/DSG_Admin_User_Manager/system/edituser_simple.php', {
                target: userId,
                inline: $inlineZone.length ? 1 : 0,
                token: utk
            }, function(markup){
                if($inlineZone.length){
                    $inlineZone.html(markup);
                } else {
                    hideModal();
                    showModal(markup, 560);
                }
                callSuccess(successMessage);
            }).fail(function(){
                if(!$inlineZone.length) hideModal();
                callSuccess(successMessage);
            });
        } else {
            callError((result && (result.error || result.emessage)) || 'تعذر حفظ التعديل.');
        }
    }).fail(function(){
        callError('تعذر الاتصال بالخادم. لم يتم تأكيد حفظ التعديل.');
    }).always(function(){
        $button.prop('disabled', false).html(original);
    });
};


</script>
