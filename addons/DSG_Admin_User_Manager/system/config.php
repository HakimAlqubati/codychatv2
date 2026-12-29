<?php
$load_addons = 'DSG_Admin_User_Manager';
require_once('../../../system/config_addons.php');
if(!dsgCanManageAddonSettings()) die();
include(addonsLang('DSG_Admin_User_Manager'));
if(!dsgEnsureSchema()) die('تعذر تهيئة جداول صلاحيات الإضافة.');

$walletEnabled = isset($setting['use_wallet']) && (int)$setting['use_wallet'] === 1;
$levelEnabled = isset($setting['use_level']) && (int)$setting['use_level'] === 1;
$nativeLikesEnabled = isset($setting['use_like']) && (int)$setting['use_like'] === 1;
$likesTableReady = dsgAdminTableExists('boom_dsg_admin_likes');
$likesEnabled = $nativeLikesEnabled && $likesTableReady;
$permissionsReady = dsgAdminTableExists('boom_dsg_user_manager_permissions');
$limitsReady = dsgAdminTableExists('boom_dsg_user_manager_limits');
$statLimits = dsgGetStatLimits();
$adminRanks = dsgAdministrativeRanks();
$permissionRows = array();
foreach($adminRanks as $rankValue){
    $permissionRows[] = dsgGetRankPermission($rankValue);
}
?>
<style>
.dsg-config{direction:rtl;color:var(--tcolor,#333);padding:10px;box-sizing:border-box;max-width:100%}
.dsg-config-card{background:var(--bcolor,#fff);border:1px solid rgba(120,120,120,.2);border-radius:12px;padding:13px;margin-bottom:12px;box-sizing:border-box}
.dsg-config-title{font-size:16px;font-weight:800;margin:0 0 7px}
.dsg-config-note{font-size:12px;line-height:1.8;opacity:.75;margin:4px 0 12px}
.dsg-config-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 12px}
.dsg-config-tab{flex:1 1 140px;min-height:42px;border:1px solid rgba(120,120,120,.22);border-radius:9px;background:var(--bcolor,#fff);color:inherit;font-weight:800;cursor:pointer;padding:9px}
.dsg-config-tab.active{background:var(--theme-color,#7353b8);background:#7353b8;color:#fff;border-color:#7353b8}
.dsg-config-panel{display:none}.dsg-config-panel.active{display:block}
.dsg-status-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px}
.dsg-status{border:1px solid rgba(120,120,120,.2);border-radius:8px;padding:9px;font-size:12px}
.dsg-status strong{display:block;margin-bottom:4px}
.dsg-perm-table-wrap{overflow-x:auto;max-width:100%}
.dsg-perm-table{width:100%;border-collapse:collapse;min-width:980px;font-size:12px}
.dsg-perm-table th,.dsg-perm-table td{border-bottom:1px solid rgba(120,120,120,.16);padding:10px 8px;text-align:center;vertical-align:middle}
.dsg-perm-table th:first-child,.dsg-perm-table td:first-child{text-align:right;min-width:130px}
.dsg-perm-table th{font-weight:800;background:rgba(120,120,120,.05)}
.dsg-perm-table input{width:19px;height:19px;accent-color:#7353b8;cursor:pointer}
.dsg-rank-name{font-weight:800;display:block}.dsg-rank-value{font-size:11px;opacity:.65}
.dsg-config-field{display:flex;flex-direction:column;gap:6px;margin:10px 0}
.dsg-config-field label{font-size:12px;font-weight:800}
.dsg-config-field input,.dsg-config-field select{width:100%;min-height:40px;border:1px solid rgba(120,120,120,.3);border-radius:8px;padding:8px;background:var(--bcolor,#fff);color:inherit;box-sizing:border-box}
.dsg-config-actions{display:flex;gap:7px;flex-wrap:wrap;margin-top:10px}
.dsg-config-help{font-size:11px;line-height:1.8;opacity:.72;margin-top:8px}
.dsg-search-results{overflow-x:auto}
.dsg-limits-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:9px}.dsg-limit-card{border:1px solid rgba(120,120,120,.2);border-radius:9px;padding:10px;min-width:0}.dsg-limit-title{font-size:14px;font-weight:800;margin-bottom:8px}.dsg-limit-unlimited{display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700}.dsg-limit-unlimited input{width:18px;height:18px;accent-color:#7353b8}
@media(max-width:600px){.dsg-config{padding:6px}.dsg-config-card{padding:10px}.dsg-config-tab{flex-basis:100px}.dsg-perm-table{min-width:980px}}
</style>

<div class="page_full dsg-config">
    <?php echo elementTitle($addons['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
    <div class="dsg-config-tabs" role="tablist" aria-label="إعدادات إدارة بيانات العضو">
        <button type="button" class="dsg-config-tab active" data-dsg-section="admin">الإدارة</button>
        <button type="button" class="dsg-config-tab" data-dsg-section="privacy">الخصوصية</button>
        <button type="button" class="dsg-config-tab" data-dsg-section="reset">إعدادات التصفير</button>
    </div>

    <section class="dsg-config-panel active" id="dsg_config_admin">
        <div class="dsg-config-card">
            <div class="dsg-config-title">أنظمة بيانات العضو</div>
            <div class="dsg-config-note">لا تظهر الخاصية داخل صفحة الإدارة إلا عندما يكون نظامها الأصلي مفعّلاً في إعدادات CodyChat. الإعجابات تعرض مجموع الإعجابات الحقيقية من CodyChat والزيادات الإدارية المحاسبية. السحب يخص الزيادة الإدارية فقط، ولا يلمس إعجابات الأعضاء الحقيقية.</div>
            <div class="dsg-status-grid">
                <div class="dsg-status"><strong>المستوى</strong><?php echo $levelEnabled ? '<span class="success">مفعّل</span>' : '<span class="error">متوقف</span>'; ?></div>
                <div class="dsg-status"><strong>الذهب والياقوت</strong><?php echo $walletEnabled ? '<span class="success">مفعّل</span>' : '<span class="error">متوقف</span>'; ?></div>
                <div class="dsg-status"><strong>إعجابات الملف الشخصي</strong><?php echo $likesEnabled ? '<span class="success">مفعّلة مع رصيد إضافي آمن</span>' : '<span class="error">متوقفة / تحتاج تهيئة</span>'; ?></div>
                <div class="dsg-status"><strong>جداول الإضافة</strong><?php echo ($permissionsReady && $limitsReady && $likesTableReady) ? '<span class="success">جاهزة</span>' : '<span class="error">تحتاج تهيئة</span>'; ?></div>
            </div>
            <?php if(!$permissionsReady || !$limitsReady || !$likesTableReady){ ?>
                <div class="dsg-config-actions"><button type="button" class="reg_button theme_btn" onclick="dsgUpgradeManagerSchema()"><i class="fa fa-database"></i> تهيئة / ترقية قاعدة بيانات الإضافة</button></div>
            <?php } ?>
        </div>

        <div class="dsg-config-card">
            <div class="dsg-config-title">صلاحيات الرتب الإدارية</div>
            <div class="dsg-config-note">
                لكل رتبة إدارية أربعة أذونات مستقلة لإدارة حسابات الأعضاء الأقل منها، وأربعة أذونات منفصلة لحساب الإداري نفسه. كما يوجد خيار إشعار مستقل لكل رتبة إدارية، بما فيها رتبة المالك 100؛ عند تعطيله لا يصل إشعار نتيجة تعديلات تلك الرتبة. لا يمكن تعديل حساب رتبته مساوية أو أعلى من رتبة الإداري.
            </div>
            <?php if(empty($permissionRows)){ ?>
                <div class="text_small">لم يتم العثور على رتب إدارية من 70 إلى 100 في نظام الشات.</div>
            <?php } else { ?>
                <div class="dsg-perm-table-wrap">
                    <table class="dsg-perm-table">
                        <thead>
                            <tr>
                                <th rowspan="2">الرتبة الإدارية</th>
                                <th colspan="4">صلاحيات حسابات الأعضاء الأقل رتبة</th>
                                <th colspan="4">صلاحيات حساب الإداري نفسه</th>
                                <th rowspan="2">إشعار العضو عند التعديل</th>
                            </tr>
                            <tr>
                                <th>المستوى</th><th>الذهب</th><th>الياقوت</th><th>الإعجابات</th>
                                <th>المستوى</th><th>الذهب</th><th>الياقوت</th><th>الإعجابات</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach($permissionRows as $permission){ $rankValue=(int)$permission['rank_value']; ?>
                            <tr data-dsg-rank-row="<?php echo $rankValue; ?>">
                                <td><span class="dsg-rank-name"><?php echo htmlspecialchars(rankTitle($rankValue),ENT_QUOTES,'UTF-8'); ?></span><span class="dsg-rank-value">قوة <?php echo $rankValue; ?></span></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="member_level" <?php echo !empty($permission['member_level'])?'checked':''; ?> aria-label="إدارة مستوى الأعضاء الأقل"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="member_gold" <?php echo !empty($permission['member_gold'])?'checked':''; ?> aria-label="إدارة ذهب الأعضاء الأقل"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="member_ruby" <?php echo !empty($permission['member_ruby'])?'checked':''; ?> aria-label="إدارة ياقوت الأعضاء الأقل"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="member_likes" <?php echo !empty($permission['member_likes'])?'checked':''; ?> aria-label="إدارة إعجابات الأعضاء الأقل"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="self_level" <?php echo !empty($permission['self_level'])?'checked':''; ?> aria-label="إدارة المستوى لنفسه"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="self_gold" <?php echo !empty($permission['self_gold'])?'checked':''; ?> aria-label="إدارة الذهب لنفسه"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="self_ruby" <?php echo !empty($permission['self_ruby'])?'checked':''; ?> aria-label="إدارة الياقوت لنفسه"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="self_likes" <?php echo !empty($permission['self_likes'])?'checked':''; ?> aria-label="إدارة الإعجابات لنفسه"></td>
                                <td><input type="checkbox" class="dsg-rank-permission" data-field="notify_member" <?php echo !empty($permission['notify_member'])?'checked':''; ?> aria-label="السماح بإرسال إشعار للعضو عند تعديل هذه الرتبة، ويشمل رتبة 100" title="تشغيل أو إيقاف إشعارات هذه الرتبة بما فيها رتبة المالك 100"></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="dsg-config-actions"><button type="button" class="reg_button theme_btn" onclick="dsgSaveRankPermissions()"><i class="fa fa-save"></i> حفظ صلاحيات الرتب</button></div>
            <?php } ?>
        </div>

        <div class="dsg-config-card">
            <div class="dsg-config-title">حدود الرفع لكل باقة</div>
            <div class="dsg-config-note">يمكن تشغيل الرفع غير المحدود لكل خاصية بشكل مستقل، أو تحديد أكبر قيمة نهائية مسموح بها لكل عضو. حدود الرفع هنا تخص المستوى والذهب والياقوت فقط. الزيادة الإدارية للإعجابات لها رصيد منفصل بلا حد إداري إضافي؛ وتُجمع مع الإعجابات الأصلية في الرقم الظاهر. السحب يخص الزيادة الإدارية المتوفرة فقط ولا يمس الإعجابات الحقيقية.</div>
            <div class="dsg-limits-grid">
                <?php
                $limitLabels = array('level'=>'المستوى','gold'=>'الذهب','ruby'=>'الياقوت');
                foreach($limitLabels as $key=>$label){
                    $limit = $statLimits[$key] ?? array('is_unlimited'=>1,'max_value'=>0);
                ?>
                    <div class="dsg-limit-card" data-dsg-limit-card="<?php echo $key; ?>">
                        <div class="dsg-limit-title"><?php echo $label; ?></div>
                        <label class="dsg-limit-unlimited"><input type="checkbox" class="dsg-limit-unlimited-check" data-stat="<?php echo $key; ?>" <?php echo !empty($limit['is_unlimited'])?'checked':''; ?>> رفع غير محدود</label>
                        <div class="dsg-config-field">
                            <label for="dsg_limit_<?php echo $key; ?>">أقصى قيمة نهائية</label>
                            <input type="number" inputmode="numeric" min="0" step="1" id="dsg_limit_<?php echo $key; ?>" class="dsg-limit-value" data-stat="<?php echo $key; ?>" value="<?php echo htmlspecialchars((string)$limit['max_value'],ENT_QUOTES,'UTF-8'); ?>" <?php echo !empty($limit['is_unlimited'])?'disabled':''; ?>>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="dsg-config-actions"><button type="button" class="reg_button theme_btn" onclick="dsgSaveLimits()"><i class="fa fa-save"></i> حفظ حدود الباقات</button></div>
        </div>

        <div class="dsg-config-card">
            <div class="dsg-config-title">البحث الإداري عن عضو</div>
            <div class="dsg-config-field"><label for="dsg_member_lookup">اسم العضو أو البريد الإلكتروني أو رقم العضوية</label><input id="dsg_member_lookup" type="text" maxlength="190" placeholder="ابحث عن عضو"></div>
            <div class="dsg-config-actions"><button type="button" class="reg_button theme_btn" onclick="dsgSearchManagedUsers()"><i class="fa fa-search"></i> بحث</button></div>
            <div id="dsg_member_results" class="tmargin10 dsg-search-results"></div>
            <div class="dsg-config-help">هذا البحث بديل إداري. ستظهر الحسابات التي تسمح بها صلاحيات رتبتك فقط.</div>
        </div>
    </section>

    <section class="dsg-config-panel" id="dsg_config_privacy">
        <div class="dsg-config-card">
            <div class="dsg-config-title">ظهور إدارة بيانات العضو في الشات</div>
            <div class="dsg-config-note">تم الإبقاء على شرط الظهور الأصلي للإضافة (addons_access) كما هو. عند فتح مربع إدارة العضو الأصلي في الشات يظهر شريط «خيارات | إدارة بيانات العضو»، ولا يتم تغيير عناصر الخيارات الأصلية أو صلاحياتها أو إجراءاتها.</div>
            <div class="dsg-config-field">
                <label for="set_DSG_Admin_User_Manager_access">أقل رتبة لظهور عنصر إدارة بيانات العضو في قائمة الشات</label>
                <select id="set_DSG_Admin_User_Manager_access" class="selectit"><?php foreach(rankList() as $accessRank){ $accessRank=(int)$accessRank; if($accessRank<1 || $accessRank>100 || $accessRank===69) continue; ?><option value="<?php echo $accessRank; ?>" <?php echo ((int)$addons['addons_access']===$accessRank)?'selected':''; ?>><?php echo htmlspecialchars(rankTitle($accessRank),ENT_QUOTES,'UTF-8'); ?> (<?php echo $accessRank; ?>)</option><?php } ?></select>
            </div>
            <div class="dsg-config-actions"><button type="button" class="reg_button theme_btn" onclick="saveDSGAdminManagerSettings()"><i class="fa fa-save"></i> حفظ إعداد الظهور</button></div>
        </div>
        <div class="dsg-config-card">
            <div class="dsg-config-title">معاينة الملف الشخصي</div>
            <div class="dsg-config-note">تظهر تبويبة «إدارة بيانات العضو» بجانب تبويبة «خيارات» داخل مربع إدارة عضو آخر. تبقى عناصر CodyChat الأصلية كما هي داخل تبويبة «خيارات»، وتظهر لوحة الإضافة مباشرة تحت الشريط داخل المربع نفسه، دون فتح نافذة إضافية.</div>
            <div class="dsg-config-help">يتم احترام صلاحيات الرتب وقاعدة عدم التحكم بحساب يساوي رتبتك أو يتجاوزها حتى عند فتح الملف الشخصي مباشرة.</div>
        </div>
    </section>

    <section class="dsg-config-panel" id="dsg_config_reset">
        <div class="dsg-config-card">
            <div class="dsg-config-title">إعدادات التصفير الجماعي</div>
            <div class="dsg-config-note">كل زر ينفذ عملية مستقلة مباشرة في قاعدة البيانات على الحسابات الفعالة ذات الرتب من 0 إلى 100، بما فيها المالك 100. تظهر نافذة تأكيد قبل التنفيذ، ولا يمكن التراجع عن التصفير بعد اعتماده.</div>
            <div class="dsg-limits-grid">
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الذهب</div>
                    <div class="dsg-config-help">يجعل user_gold يساوي صفراً لجميع الحسابات المستهدفة.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('gold')" <?php echo !$walletEnabled?'disabled':''; ?>>تصفير الذهب</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الياقوت</div>
                    <div class="dsg-config-help">يجعل user_ruby يساوي صفراً لجميع الحسابات المستهدفة.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('ruby')" <?php echo !$walletEnabled?'disabled':''; ?>>تصفير الياقوت</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير المستوى</div>
                    <div class="dsg-config-help">يجعل user_level يساوي صفراً فقط، ولا يغيّر أي عداد خبرة.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('level')" <?php echo !$levelEnabled?'disabled':''; ?>>تصفير المستوى</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الزيادات الإدارية للإعجابات</div>
                    <div class="dsg-config-help">يصفر الزيادة التي أضافتها الإدارة فقط. إعجابات الأعضاء الحقيقية في boom_pro_like لا تتغير.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('likes')" <?php echo !$likesEnabled?'disabled':''; ?>>تصفير الزيادات الإدارية فقط</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الخبرة الأسبوعية</div>
                    <div class="dsg-config-help">يصفر exp_week وحده، دون تغيير المستوى أو الشهرية أو الإجمالية.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('exp_week')" <?php echo !$levelEnabled?'disabled':''; ?>>تصفير الخبرة الأسبوعية</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الخبرة الشهرية</div>
                    <div class="dsg-config-help">يصفر exp_month وحده، للحفاظ على تحكم منفصل بكل عداد خبرة أصلي في CodyChat.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('exp_month')" <?php echo !$levelEnabled?'disabled':''; ?>>تصفير الخبرة الشهرية</button>
                </div>
                <div class="dsg-limit-card">
                    <div class="dsg-limit-title">تصفير الخبرة طوال الوقت</div>
                    <div class="dsg-config-help">يصفر exp_total وحده، دون تغيير المستوى أو أي عداد خبرة آخر.</div>
                    <button type="button" class="reg_button delete_btn" onclick="dsgOpenResetConfirm('exp_total')" <?php echo !$levelEnabled?'disabled':''; ?>>تصفير الخبرة طوال الوقت</button>
                </div>
            </div>
        </div>
        <div class="dsg-config-card">
            <div class="dsg-config-title">نطاق التصفير والحماية</div>
            <ul class="text_small" style="line-height:2;margin:0;padding-right:20px;">
                <li>يشمل الحسابات الفعالة ذات الرتب من 0 إلى 100، بما فيها الحسابات ذات الرتبة صفر والمالك برتبة 100.</li>
                <li>تصفير المستوى مستقل تماماً عن الخبرة. للخبرة الأسبوعية والشهرية والإجمالية أزرار مستقلة؛ لا يغيّر أي زر مستوى العضو أو عدادات الخبرة الأخرى.</li>
                                <li>تتم التغييرات على حقول قاعدة البيانات مباشرة، ثم تُحدّث ذاكرة الحسابات.</li>
                <li>إعجابات الملف = الإعجابات الأصلية في boom_pro_like + الزيادات الإدارية المسجلة منفصلة. السحب والتصفير الإداريان يخصان الزيادات فقط ولا يمسان الإعجابات الأصلية.</li>
                <li>تسجل عملية التصفير في سجل النظام عند تنفيذها بواسطة رتبة أقل من 100. عمليات رتبة 100 لا تنشئ سجلاً.</li>
                <li>تظهر سجلات الإداريين من 70 إلى 99 في سجلات النظام بلوحة التحكم فقط. عمليات المالك 100 لا تُسجل.</li>
                <li>تبقى جداول الإضافة وصلاحياتها وأرصدتها محفوظة عند إلغاء تثبيت الإضافة.</li>
            </ul>
        </div>
    </section>
</div>

<div id="dsg_reset_confirm_modal" class="modal_backdrop" style="display:none;position:fixed;inset:0;z-index:999999;background:rgba(0,0,0,.68);align-items:center;justify-content:center;padding:14px;box-sizing:border-box;">
    <div class="modal_content" role="dialog" aria-modal="true" aria-labelledby="dsg_reset_confirm_title" style="width:min(440px,100%);max-height:90vh;overflow:auto;border-radius:12px;">
        <div class="modal_top"><div class="modal_title" id="dsg_reset_confirm_title">تأكيد التصفير</div></div>
        <div class="modal_pad">
            <p id="dsg_reset_confirm_text" class="text_small" style="line-height:1.9;"></p>
            <p class="error">هذا الإجراء جماعي ولا يمكن التراجع عنه.</p>
            <input type="hidden" id="dsg_reset_confirm_stat" value="">
        </div>
        <div class="modal_control">
            <button type="button" class="reg_button delete_btn" id="dsg_reset_confirm_button" onclick="dsgConfirmReset()">تأكيد التصفير</button>
            <button type="button" class="reg_button default_btn" onclick="dsgCloseResetConfirm()">إلغاء</button>
        </div>
    </div>
</div>

<script data-cfasync="false" type="text/javascript">
(function($){
    $(document).off('click.dsgConfigTabs','.dsg-config-tab').on('click.dsgConfigTabs','.dsg-config-tab',function(){
        var section=$(this).attr('data-dsg-section');
        $('.dsg-config-tab').removeClass('active');
        $(this).addClass('active');
        $('.dsg-config-panel').removeClass('active');
        $('#dsg_config_'+section).addClass('active');
    });
})(jQuery);

window.dsgUpgradeManagerSchema=function(){
    if(!confirm('هل تريد تهيئة جداول الإضافة أو ترقيتها الآن؟')) return;
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{action:'upgrade_schema',token:utk},function(response){
        var result=response;try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(result&&result.code==1){callSuccess(result.message||'تمت تهيئة قاعدة البيانات.');configAddons('DSG_Admin_User_Manager');}
        else callError((result&&(result.error||result.emessage))||'تعذر تهيئة قاعدة البيانات.');
    },'json').fail(function(){callError('تعذر الاتصال بالخادم.');});
};

window.dsgSaveRankPermissions=function(){
    var permissions={};
    $('[data-dsg-rank-row]').each(function(){
        var rank=$(this).attr('data-dsg-rank-row');
        var row={};
        $(this).find('.dsg-rank-permission').each(function(){row[$(this).attr('data-field')]=this.checked?1:0;});
        permissions[rank]=row;
    });
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{action:'save_rank_permissions',permissions:JSON.stringify(permissions),token:utk},function(response){
        var result=response;try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(result&&result.code==1)callSuccess(result.message||'تم حفظ الصلاحيات.');
        else callError((result&&(result.error||result.emessage))||'تعذر حفظ الصلاحيات.');
    },'json').fail(function(){callError('تعذر الاتصال بالخادم.');});
};

window.dsgSaveLimits=function(){
    var limits={};
    var valid=true;
    ['level','gold','ruby'].forEach(function(stat){
        var unlimited=$('.dsg-limit-unlimited-check[data-stat="'+stat+'"]').prop('checked')?1:0;
        var raw=$('.dsg-limit-value[data-stat="'+stat+'"]').val();
        if(!unlimited && (raw==='' || !/^\d+$/.test(String(raw)))){
            valid=false;
            callError('أدخل رقماً صحيحاً لحد '+stat+' أو فعّل الرفع غير المحدود.');
            return;
        }
        limits[stat]={is_unlimited:unlimited,max_value:unlimited?0:String(raw)};
    });
    if(!valid) return;
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{action:'save_limits',limits:JSON.stringify(limits),token:utk},function(response){
        var result=response;try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(result&&result.code==1)callSuccess(result.message||'تم حفظ الحدود.');
        else callError((result&&(result.error||result.emessage))||'تعذر حفظ حدود الباقات.');
    },'json').fail(function(){callError('تعذر الاتصال بالخادم.');});
};

window.dsgSearchManagedUsers=function(){
    var query=$('#dsg_member_lookup').val().trim();
    if(!query){callError('أدخل اسم العضو أو بريده أو رقمه.');return;}
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{action:'search_user',query:query,token:utk},function(response){
        var result=response;try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(!result||result.code!=1){$('#dsg_member_results').text((result&&(result.error||result.emessage))||'تعذر البحث.');return;}
        var users=result.users||[];
        if(!users.length){$('#dsg_member_results').text('لا توجد حسابات تسمح صلاحياتك بإدارتها.');return;}
        var esc=function(value){return $('<div>').text(value==null?'':String(value)).html();};
        var html='<div style="overflow-x:auto"><table class="table" style="width:100%"><thead><tr><th>العضو</th><th>البريد</th><th>الرتبة</th><th>إجراء</th></tr></thead><tbody>';
        users.forEach(function(user){html+='<tr><td>'+esc(user.name)+' (#'+user.id+')</td><td>'+esc(user.email)+'</td><td>'+user.rank+'</td><td><button type="button" class="button theme_btn" data-dsg-open-user="'+user.id+'">إدارة</button></td></tr>';});
        html+='</tbody></table></div>';$('#dsg_member_results').html(html);
    },'json').fail(function(){callError('تعذر البحث عن العضو.');});
};

$(document).off('click.dsgOpenFromSearch','[data-dsg-open-user]').on('click.dsgOpenFromSearch','[data-dsg-open-user]',function(){
    var id=parseInt($(this).attr('data-dsg-open-user'),10)||0;if(!id)return;
    $.post('addons/DSG_Admin_User_Manager/system/edituser_simple.php',{target:id,token:utk},function(markup){showModal(markup,560);}).fail(function(){callError('تعذر فتح بيانات العضو.');});
});

$(document).off('change.dsgLimitMode','.dsg-limit-unlimited-check').on('change.dsgLimitMode','.dsg-limit-unlimited-check',function(){
    $('.dsg-limit-value[data-stat="'+$(this).attr('data-stat')+'"]').prop('disabled',this.checked);
});

window.dsgOpenResetConfirm=function(stat){
    var labels={gold:'الذهب',ruby:'الياقوت',level:'المستوى',likes:'الزيادات الإدارية للإعجابات فقط',exp_week:'الخبرة الأسبوعية',exp_month:'الخبرة الشهرية',exp_total:'الخبرة طوال الوقت'};
    if(!labels[stat]) return;
    $('#dsg_reset_confirm_stat').val(stat);
    var text='سيتم تصفير '+labels[stat]+' في قاعدة البيانات لجميع الحسابات الفعالة ذات الرتب من 0 إلى 100، بما فيها المالك 100. هل تؤكد التنفيذ؟';
    if(stat==='likes') text+=' سيُصفّر الرصيد الإداري الإضافي فقط. لا يتم تعديل أي إعجاب حقيقي أو حذفه من نظام CodyChat.';
    if(stat.indexOf('exp_')===0) text+=' سيتم تصفير هذا العداد وحده، ولن يتغير مستوى العضو أو أي عداد خبرة آخر.';
    if(stat==='level') text+=' سيتم تغيير المستوى فقط، ولن تتغير أي بيانات خبرة.';
    $('#dsg_reset_confirm_text').text(text);
    $('#dsg_reset_confirm_modal').css('display','flex');
};
window.dsgCloseResetConfirm=function(){
    $('#dsg_reset_confirm_modal').hide();
    $('#dsg_reset_confirm_stat').val('');
};
window.dsgConfirmReset=function(){
    var stat=$('#dsg_reset_confirm_stat').val();
    if(!stat) return;
    var $button=$('#dsg_reset_confirm_button');
    var oldText=$button.text();
    $button.prop('disabled',true).text('جارٍ التصفير...');
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{
        action:'reset_all_members_stat',stat:stat,token:utk
    },function(response){
        var result=response;
        try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(result&&result.code==1){
            dsgCloseResetConfirm();
            callSuccess(result.message||'تم التصفير بنجاح.');
        } else {
            callError((result&&(result.error||result.emessage))||'تعذر تنفيذ التصفير.');
        }
    },'json').fail(function(){
        callError('تعذر الاتصال بالخادم. لم يتم تأكيد تنفيذ التصفير.');
    }).always(function(){
        $button.prop('disabled',false).text(oldText);
    });
};

window.saveDSGAdminManagerSettings=function(){
    $.post('addons/DSG_Admin_User_Manager/system/action.php',{set_DSG_Admin_User_Manager_access:$('#set_DSG_Admin_User_Manager_access').val(),token:utk},function(response){
        var result=response;try{if(typeof response==='string')result=JSON.parse(response);}catch(e){result=null;}
        if(result&&result.code==1){callSuccess(result.message||'تم حفظ إعداد الظهور.');}
        else callError((result&&(result.error||result.emessage))||'تعذر حفظ الإعداد.');
    },'json').fail(function(){callError('تعذر الاتصال بالخادم.');});
};
</script>
