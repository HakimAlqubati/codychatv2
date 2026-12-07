<?php
$load_addons = 'finger_print';
require('../../../../system/config_addons.php');
require_once(__DIR__ . '/../runtime.php');
if (!boomAllow((int)$addons['addons_access'])) { http_response_code(403); exit; }
$targetId = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
$user = $targetId > 0 ? userDetails($targetId) : array();
if ($targetId > 0 && (empty($user) || $targetId === (int)$data['user_id'] || !isGreater($user['user_rank']))) { echo '0'; exit; }
$name = $targetId > 0 ? htmlspecialchars((string)$user['user_name'], ENT_QUOTES, 'UTF-8') : '';
?>
<div class="modal_content fp-sanction-modal" dir="rtl">
    <div class="modal_title"><i class="fa fa-user-check success"></i> استثناء حساب من المقبرة</div>
    <div class="fp-sanction-description">يُستثنى الحساب المحدد فقط من حظر المقبرة لهذه البصمة. لا يلغي الاستثناء السجن ولا يرفع الحظر عن الحسابات الأخرى المرتبطة بالبصمة.</div>
    <form id="fp_exception_form" onsubmit="return false;">
        <?php if ($targetId > 0) { ?>
            <input type="hidden" id="fp_exception_target" value="<?php echo $targetId; ?>">
            <div class="fp-sanction-target"><div class="fp-sanction-target-label">العضو المستهدف</div><div class="fp-sanction-target-name"><?php echo $name; ?> <span>#<?php echo $targetId; ?></span></div></div>
        <?php } else { ?>
            <div class="fp-sanction-field"><label for="fp_exception_target">رقم العضوية</label><input id="fp_exception_target" type="number" min="1" step="1" inputmode="numeric" placeholder="أدخل رقم العضوية"></div>
        <?php } ?>
        <div class="fp-sanction-field"><label for="fp_exception_reason">سبب الاستثناء</label><textarea id="fp_exception_reason" maxlength="500" rows="3" placeholder="اكتب سبب الاستثناء..." required>اشتباه تطابق بصمة غير صحيح</textarea></div>
        <div class="fp-sanction-actions"><button type="button" class="reg_button default_btn" onclick="hideOver()">إلغاء</button><button type="button" id="fp_exception_submit" class="reg_button theme_btn" onclick="fpSubmitException()"><i class="fa fa-check"></i> حفظ الاستثناء</button></div>
    </form>
</div>
<style>
.fp-sanction-modal{direction:rtl;text-align:right}.fp-sanction-description{font-size:13px;line-height:1.8;margin:8px 0 14px}.fp-sanction-field{margin:12px 0}.fp-sanction-field>label{display:block;font-weight:700;margin-bottom:7px}.fp-sanction-field input,.fp-sanction-field textarea{box-sizing:border-box;width:100%;padding:11px;border:1px solid rgba(128,128,128,.35);border-radius:8px;background:var(--input-bg,transparent);color:inherit;font:inherit}.fp-sanction-actions{display:flex;gap:8px;margin-top:16px}.fp-sanction-actions button{flex:1}
</style>
