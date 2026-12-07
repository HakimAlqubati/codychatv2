<?php
$load_addons = 'finger_print';
require_once('../../../../system/config_addons.php');
require_once(__DIR__ . '/../runtime.php');

if (!boomAllow((int) $addons['addons_access'])) { die('0'); }
$targetId = isset($_POST['target_id']) ? (int) $_POST['target_id'] : 0;
$type = isset($_POST['sanction_type']) ? (string) $_POST['sanction_type'] : '';
if ($targetId < 1 || !in_array($type, array('cemetery', 'jail'), true)) { die('0'); }
$user = userDetails($targetId);
if (empty($user) || $targetId === (int) $data['user_id'] || !isGreater($user['user_rank'])) { die('0'); }
$fingerprint = isset($user['parmakizi']) ? trim((string) $user['parmakizi']) : '';
if ($fingerprint === '') { die('100'); }

$isCemetery = $type === 'cemetery';
$title = $isCemetery ? 'إرسال البصمة إلى المقبرة' : 'السجن بالبصمة';
$description = $isCemetery
    ? 'سيُمنع أي حساب يستخدم هذه البصمة من دخول الشات حتى انتهاء المدة أو فك الحظر يدوياً.'
    : 'سيُنقل كل حساب يستخدم هذه البصمة إلى روم السجن، ويبقى فيه حتى انتهاء المدة أو فك السجن.';
$defaultValue = $isCemetery ? 1 : 60;
$defaultUnit = $isCemetery ? 'days' : 'minutes';
$targetName = htmlspecialchars((string) $user['user_name'], ENT_QUOTES, 'UTF-8');
?>
<div class="modal_content fp-sanction-modal" dir="rtl">
    <div class="modal_title"><i class="fa <?php echo $isCemetery ? 'fa-ban error' : 'fa-lock warning'; ?>"></i> <?php echo $title; ?></div>
    <div class="fp-sanction-target">
        <div class="fp-sanction-target-label">العضو المستهدف</div>
        <div class="fp-sanction-target-name"><?php echo $targetName; ?> <span>#<?php echo $targetId; ?></span></div>
    </div>
    <div class="fp-sanction-description"><?php echo $description; ?></div>
    <form id="fp_sanction_form" onsubmit="return false;">
        <input type="hidden" name="target_id" value="<?php echo $targetId; ?>">
        <input type="hidden" name="sanction_type" value="<?php echo $type; ?>">
        <div class="fp-sanction-field">
            <label for="fp_sanction_duration">مدة العقوبة</label>
            <div id="fp_sanction_duration_box" class="fp-sanction-duration-row">
                <input id="fp_sanction_duration" type="number" min="1" max="36500" step="1" value="<?php echo $defaultValue; ?>" inputmode="numeric">
                <select id="fp_sanction_unit">
                    <option value="minutes" <?php echo $defaultUnit === 'minutes' ? 'selected' : ''; ?>>دقيقة</option>
                    <option value="hours" <?php echo $defaultUnit === 'hours' ? 'selected' : ''; ?>>ساعة</option>
                    <option value="days" <?php echo $defaultUnit === 'days' ? 'selected' : ''; ?>>يوم</option>
                    <option value="weeks" <?php echo $defaultUnit === 'weeks' ? 'selected' : ''; ?>>أسبوع</option>
                    <option value="months" <?php echo $defaultUnit === 'months' ? 'selected' : ''; ?>>شهر (30 يوماً)</option>
                </select>
            </div>
            <label class="fp-sanction-permanent"><input id="fp_sanction_permanent" type="checkbox" value="1" onchange="fpToggleSanctionPermanent()"> عقوبة دائمة حتى فكها يدوياً</label>
            <div class="fp-sanction-hint">أدخل المدة يدوياً. الحد الأقصى للعقوبة 100 سنة، ويمكن اختيار الدوام حتى فكها يدوياً.</div>
        </div>
        <div class="fp-sanction-field">
            <label for="fp_sanction_reason">سبب العقوبة</label>
            <textarea id="fp_sanction_reason" maxlength="500" rows="3" placeholder="اكتب سبب إرسال البصمة أو السجن..." required></textarea>
        </div>
        <div class="fp-sanction-actions">
            <button type="button" class="reg_button default_btn" onclick="hideOver()">إلغاء</button>
            <button type="button" id="fp_sanction_submit" class="reg_button theme_btn" onclick="fpSubmitSanction()"><i class="fa fa-check"></i> تنفيذ العقوبة</button>
        </div>
    </form>
</div>
<style>
.fp-sanction-modal{direction:rtl;text-align:right}
.fp-sanction-target{padding:10px 12px;margin:10px 0;border:1px solid rgba(128,128,128,.22);border-radius:10px;background:rgba(128,128,128,.06)}
.fp-sanction-target-label,.fp-sanction-hint{font-size:12px;opacity:.72}
.fp-sanction-target-name{font-weight:700;margin-top:4px}.fp-sanction-target-name span{font-weight:400;opacity:.65;font-size:12px}
.fp-sanction-description{font-size:13px;line-height:1.8;margin:8px 0 14px;color:var(--text-muted,inherit)}
.fp-sanction-field{margin:12px 0}.fp-sanction-field>label{display:block;font-weight:700;margin-bottom:7px}
.fp-sanction-duration-row{display:flex;gap:8px;align-items:stretch}
.fp-sanction-duration-row input,.fp-sanction-duration-row select,.fp-sanction-field textarea{box-sizing:border-box;width:100%;min-width:0;padding:11px;border:1px solid rgba(128,128,128,.35);border-radius:8px;background:var(--input-bg,transparent);color:inherit;font:inherit}
.fp-sanction-duration-row input{flex:1}.fp-sanction-duration-row select{flex:1}
.fp-sanction-field textarea{resize:vertical;min-height:78px}
.fp-sanction-permanent{display:flex!important;align-items:center;gap:8px;margin-top:10px;font-weight:500!important;cursor:pointer}
.fp-sanction-permanent input{width:18px;height:18px;margin:0}
.fp-sanction-hint{margin-top:7px}.fp-sanction_disabled{opacity:.45}
.fp-sanction-actions{display:flex;gap:8px;margin-top:16px}.fp-sanction-actions button{flex:1;min-width:0}
.fp-sanction-actions button:disabled{opacity:.65;cursor:wait}
</style>
