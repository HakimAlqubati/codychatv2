<?php
$load_addons = 'rank_control_blk';
require(__DIR__ . '/../../../system/config_addons.php');

if(!rankControlIsPrimaryOwner()){
    die();
}

function rcHtml($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function rcRankImage($rank){
    $url = function_exists('rankControlRankIconUrl') ? rankControlRankIconUrl((int)$rank) : '';
    if($url === ''){
        $url = 'default_images/rank/' . basename(rankIcon((int)$rank));
    }
    return $url;
}

$rankValues = [];
foreach(rankList() as $value){
    $value = (int)$value;
    if($value >= 0 && $value <= 100){
        $rankValues[$value] = $value;
    }
}
ksort($rankValues, SORT_NUMERIC);

$rankRows = [];
$rankNameMap = [];
foreach($rankValues as $rankValue){
    $meta = rankControlGetCustomRank($rankValue);
    $rankName = isset($meta['rank_name']) && trim((string)$meta['rank_name']) !== '' ? (string)$meta['rank_name'] : rankTitle($rankValue);
    $rankIcon = isset($meta['rank_icon']) ? (string)$meta['rank_icon'] : rankIcon($rankValue);
    $rankRows[] = [
        'value' => $rankValue,
        'name' => $rankName,
        'icon' => $rankIcon,
        'icon_url' => rcRankImage($rankValue),
        'can_promote' => rankControlCanPromoteFlag($rankValue),
        'permission_enabled' => ($rankValue >= 2 && $rankValue <= 99 && $rankValue !== 69),
    ];
    $rankNameMap[$rankValue] = $rankName;
}

$rankIconList = [];
$iconDir = BOOM_PATH . '/addons/rank_control_blk/files/rank_icons';
if(is_dir($iconDir)){
    foreach(glob($iconDir . '/*') as $iconPath){
        if(!is_file($iconPath) || is_link($iconPath)) continue;
        $ext = strtolower(pathinfo($iconPath, PATHINFO_EXTENSION));
        if(in_array($ext, ['png','jpg','jpeg','gif','webp'], true)){
            $rankIconList[] = basename($iconPath);
        }
    }
    sort($rankIconList, SORT_NATURAL | SORT_FLAG_CASE);
}

$usedNumbers = [];
foreach($rankValues as $rankValue){
    if($rankValue >= 0 && $rankValue <= 99) $usedNumbers[$rankValue] = 'defined';
}
$userRankQuery = $mysqli->query("SELECT DISTINCT user_rank FROM boom_users WHERE user_rank BETWEEN 0 AND 99");
if($userRankQuery){
    while($userRankRow = $userRankQuery->fetch_assoc()){
        $number = (int)$userRankRow['user_rank'];
        if(!isset($usedNumbers[$number])) $usedNumbers[$number] = 'accounts';
    }
}
$reservedNumbers = array_fill_keys(array_merge([0,1], rankControlReservedNumbers()), true);
$freeRankCount = 0;
for($number = 0; $number <= 99; $number++){
    if(!isset($usedNumbers[$number]) && !isset($reservedNumbers[$number]) && $number >= 2){
        $freeRankCount++;
    }
}

$owners = [];
$ownerQuery = $mysqli->query("SELECT o.user_id, o.previous_rank, o.granted_at, u.user_name, u.user_tumb, u.user_rank FROM rank_control_owners o LEFT JOIN boom_users u ON u.user_id = o.user_id ORDER BY o.granted_at DESC, o.user_id DESC");
if($ownerQuery){
    while($ownerRow = $ownerQuery->fetch_assoc()) $owners[] = $ownerRow;
}

$primaryId = (int)(rankControlCache()['settings']['primary_owner_id'] ?? 0);
$primaryUser = $primaryId ? userDetails($primaryId) : [];
?>
<style>
.rc_wrap{padding:12px;direction:rtl;color:var(--tcolor,#333);max-width:100%;box-sizing:border-box}
.rc_card{background:var(--bcolor,#fff);border:1px solid rgba(120,120,120,.23);border-radius:13px;padding:14px;margin:0 0 14px;box-sizing:border-box}
.rc_title{font-size:17px;font-weight:800;margin:0 0 8px}
.rc_sub{font-size:12px;line-height:1.8;opacity:.76;margin:5px 0 12px}
.rc_grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
.rc_field{display:flex;flex-direction:column;gap:6px;margin-bottom:10px;min-width:0}
.rc_field label{font-size:12px;font-weight:800}
.rc_field input,.rc_field select{width:100%;min-height:40px;border:1px solid #aaa6;border-radius:8px;padding:8px;background:var(--bcolor,#fff);color:inherit;box-sizing:border-box;max-width:100%}
.rc_field input[type=file]{padding:7px;font-size:12px}
.rc_btn{border:0;border-radius:8px;padding:10px 15px;cursor:pointer;font-weight:800;margin:3px;min-height:38px}
.rc_btn:disabled{opacity:.55;cursor:not-allowed}
.rc_primary{background:#7353b8;color:#fff}.rc_danger{background:#b23b45;color:#fff}.rc_muted{background:#777;color:#fff}
.rc_msg{padding:10px 12px;border-radius:8px;margin:8px 0 14px;display:none;font-size:13px;line-height:1.7}
.rc_ok{background:#1987541c;color:#198754}.rc_err{background:#c0392b1c;color:#c0392b}
.rc_small{font-size:11px;opacity:.72;line-height:1.6}.rc_divider{height:1px;background:rgba(120,120,120,.24);margin:17px 0}
.rc_tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}
.rc_tab{flex:1 1 130px;min-height:42px;border:1px solid rgba(120,120,120,.25);border-radius:9px;background:var(--bcolor,#fff);color:inherit;font-weight:800;cursor:pointer;padding:9px}
.rc_tab.active{background:#7353b8;border-color:#7353b8;color:#fff}
.rc_panel{display:none}.rc_panel.active{display:block}
.rc_num_grid{display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:4px;margin-top:9px}
.rc_num{border:1px solid rgba(120,120,120,.2);border-radius:6px;padding:5px 1px;text-align:center;min-width:0;font-size:11px;line-height:1.3;background:rgba(120,120,120,.05)}
.rc_num b{display:block;font-size:12px}.rc_num.free{border-color:#19875470;background:#19875410}.rc_num.used{background:rgba(120,120,120,.1)}.rc_num.reserved{opacity:.62}
.rc_icon_field{max-width:460px;margin-top:8px}.rc_form_footer{display:flex;align-items:center;justify-content:flex-start;flex-wrap:wrap;margin-top:6px}
.rc_permission_list{display:flex;flex-direction:column;gap:7px}
.rc_permission_row,.rc_rank_row,.rc_owner_row{display:flex;align-items:center;justify-content:space-between;gap:10px;border:1px solid rgba(120,120,120,.2);border-radius:9px;padding:9px 11px;min-width:0;background:rgba(120,120,120,.025)}
.rc_rank_info{display:flex;align-items:center;gap:9px;min-width:0;flex:1}
.rc_icon{width:30px;height:30px;object-fit:contain;flex:0 0 30px}
.rc_rank_text{min-width:0;display:flex;flex-direction:column;gap:2px}.rc_rank_text strong{font-size:13px;overflow-wrap:anywhere}.rc_rank_text small{font-size:11px;opacity:.7}
.rc_check{display:flex;align-items:center;justify-content:center;flex:0 0 34px;min-height:34px;cursor:pointer}
.rc_check input{width:21px;height:21px;accent-color:#7353b8;cursor:pointer}.rc_check input:disabled{cursor:not-allowed}
.rc_edit_trigger{width:36px;height:36px;flex:0 0 36px;border:1px solid rgba(120,120,120,.25);border-radius:8px;background:transparent;color:inherit;cursor:pointer;font-size:17px;font-weight:800}
.rc_owner_row{padding:11px}.rc_owner_avatar{width:43px;height:43px;object-fit:cover;border-radius:50%;flex:0 0 43px}.rc_owner_action{white-space:nowrap;flex:0 0 auto}
.rc_modal_backdrop{position:fixed;inset:0;z-index:999999;background:rgba(0,0,0,.68);display:none;align-items:center;justify-content:center;padding:14px;box-sizing:border-box}
.rc_modal_box{width:min(480px,100%);max-height:90vh;overflow:auto;background:var(--bcolor,#fff);color:var(--tcolor,#222);border-radius:14px;padding:17px;box-shadow:0 12px 50px #0005;box-sizing:border-box}
.rc_modal_head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px}.rc_modal_head .rc_title{margin:0}
.rc_modal_actions{display:flex;gap:6px;flex-wrap:wrap;margin-top:12px}
.rc_current_owner{display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:13px}
.rc_current_owner img{width:38px;height:38px;object-fit:cover;border-radius:50%}
@media(max-width:600px){.rc_wrap{padding:7px}.rc_card{padding:11px}.rc_num_grid{grid-template-columns:repeat(5,minmax(0,1fr))}.rc_owner_row{align-items:flex-start}.rc_owner_action .rc_btn{padding:8px 9px;font-size:11px}.rc_rank_row,.rc_permission_row{padding:8px}.rc_icon{width:27px;height:27px;flex-basis:27px}}
</style>

<div class="rc_wrap">
    <div class="rc_card">
        <div class="rc_title">لوحة التحكم في الرتب</div>
        <div class="rc_sub">الإدارة محصورة بالمالك الرئيسي فقط. أرقام الرتب العادية من 0 إلى 99، والرتبة 100 محجوزة للمالك. تبقى تعريفات الرتب وأسماؤها وأيقوناتها محفوظة عند إزالة الإضافة.</div>
        <div class="rc_current_owner">
            <?php if(!empty($primaryUser['user_tumb'])){ ?><img src="<?php echo rcHtml(myAvatar($primaryUser['user_tumb'])); ?>" alt=""><?php } ?>
            <span><b>المالك الرئيسي:</b> <?php echo rcHtml($primaryUser['user_name'] ?? 'غير معروف'); ?> <span class="rc_small">(#<?php echo $primaryId; ?>)</span></span>
            <span class="rc_small">الرتب المعرفة: <?php echo count($rankRows); ?> · المالكين المفوضين: <?php echo count($owners); ?></span>
        </div>
    </div>

    <div id="rc_message" class="rc_msg"></div>

    <div class="rc_tabs" role="tablist" aria-label="أقسام إدارة الرتب">
        <button type="button" class="rc_tab active" data-tab="commands" onclick="rcShowTab('commands')">أوامر الرتب</button>
        <button type="button" class="rc_tab" data-tab="manage" onclick="rcShowTab('manage')">إدارة الرتب</button>
        <button type="button" class="rc_tab" data-tab="owners" onclick="rcShowTab('owners')">تفويض مالك</button>
    </div>

    <section id="rc_panel_commands" class="rc_panel active">
        <div class="rc_card">
            <div class="rc_title">إضافة رتبة جديدة</div>
            <div class="rc_sub">اكتب اسم الرتبة، ثم اختر قوة محددة أو اتركها تلقائية ليُختار أول رقم متاح. الأرقام المحجوزة أو المستخدمة تظهر في القائمة لكنها غير قابلة للاختيار.</div>
            <div class="rc_grid">
                <div class="rc_field">
                    <label for="rc_new_rank_name">اسم الرتبة</label>
                    <input id="rc_new_rank_name" type="text" maxlength="80" autocomplete="off" placeholder="اكتب اسم الرتبة">
                </div>
                <div class="rc_field">
                    <label for="rc_new_rank_value">قوة الرتبة (اختياري)</label>
                    <select id="rc_new_rank_value">
                        <option value="">تلقائي — أول رقم متاح</option>
                        <?php for($number = 0; $number <= 99; $number++){
                            $reserved = isset($reservedNumbers[$number]);
                            $used = isset($usedNumbers[$number]);
                            $available = (!$reserved && !$used && $number >= 2);
                            $label = (string)$number;
                            if($reserved) $label .= ' — محجوزة';
                            elseif($used) $label .= ' — مستخدمة';
                            else $label .= ' — متاحة';
                        ?>
                            <option value="<?php echo $number; ?>" <?php echo $available ? '' : 'disabled'; ?>><?php echo rcHtml($label); ?></option>
                        <?php } ?>
                    </select>
                    <span class="rc_small">الأرقام المعروضة فعلية من 0 إلى 99. المتاح حالياً: <?php echo $freeRankCount; ?> رقم.</span>
                </div>
            </div>
            <div class="rc_field rc_icon_field">
                <label for="rc_new_rank_icon">أيقونة الرتبة (اختياري)</label>
                <select id="rc_new_rank_icon">
                    <option value="">استخدام الأيقونة الافتراضية</option>
                    <?php foreach($rankIconList as $iconName){ ?><option value="<?php echo rcHtml($iconName); ?>"><?php echo rcHtml($iconName); ?></option><?php } ?>
                </select>
                <input id="rc_new_rank_icon_file" type="file" accept="image/png,image/jpeg,image/gif,image/webp">
                <button type="button" class="rc_btn rc_muted" onclick="rcUploadRankIcon('new')">رفع الأيقونة إلى المعرض</button>
            </div>
            <div class="rc_sub">دليل قوة الرتب من 0 إلى 99 — الأرقام الموجودة والمستخدمة لا يمكن حجزها من جديد.</div>
            <div class="rc_num_grid">
                <?php for($number = 0; $number <= 99; $number++){
                    $reserved = isset($reservedNumbers[$number]);
                    $used = isset($usedNumbers[$number]);
                    $available = (!$reserved && !$used && $number >= 2);
                    $numClass = $available ? 'free' : ($reserved ? 'reserved' : 'used');
                    if($reserved) $numStatus = 'محجوزة';
                    elseif($used) $numStatus = isset($rankNameMap[$number]) ? 'له رتبة' : 'مستخدم';
                    else $numStatus = 'متاح';
                    $numTitle = isset($rankNameMap[$number]) ? $rankNameMap[$number] : $numStatus;
                ?>
                    <div class="rc_num <?php echo $numClass; ?>" title="<?php echo rcHtml($numTitle); ?>"><b><?php echo $number; ?></b><?php echo rcHtml($numStatus); ?></div>
                <?php } ?>
            </div>
            <div class="rc_form_footer">
                <button type="button" class="rc_btn rc_primary" onclick="rcCreateRank()">حفظ الرتبة</button>
                <button type="button" class="rc_btn rc_muted" onclick="rcClearRankForm()">تفريغ الحقول</button>
            </div>
        </div>

        <div class="rc_divider"></div>

        <div class="rc_card">
            <div class="rc_title">صلاحيات رفع وخفض الرتب</div>
            <div class="rc_sub">عند تفعيل رتبة، يستطيع صاحبها تغيير رتبة أي عضو أدنى منه: رفعها أو خفضها إلى أي رتبة معرفة أقل من قوة رتبته. تشمل الصلاحية جميع الرتب الأدنى، ولا تسمح بتغيير رتبة مساوية أو أعلى منه أو رتبة المالك 100. الرتب غير المفعّل لها هذا الخيار تستمر على صلاحيات الشات الأصلية.</div>
            <div class="rc_permission_list">
                <?php foreach($rankRows as $row){
                    $disabled = !$row['permission_enabled'];
                ?>
                    <div class="rc_permission_row">
                        <div class="rc_rank_info">
                            <img class="rc_icon" src="<?php echo rcHtml($row['icon_url']); ?>" alt="">
                            <div class="rc_rank_text">
                                <strong><?php echo rcHtml($row['name']); ?></strong>
                                <small>قوة الرتبة: <?php echo (int)$row['value']; ?><?php if((int)$row['value'] === 100){ ?> · رتبة المالك<?php } elseif($disabled){ ?> · لا تحتاج صلاحية رفع<?php } ?></small>
                            </div>
                        </div>
                        <label class="rc_check" title="تفعيل صلاحية رفع وخفض الرتب">
                            <input class="rc_permission_toggle" type="checkbox" data-rank="<?php echo (int)$row['value']; ?>" <?php echo $row['can_promote'] ? 'checked' : ''; ?> <?php echo $disabled ? 'disabled' : ''; ?> aria-label="صلاحية رفع وخفض الرتب للرتبة <?php echo (int)$row['value']; ?>">
                        </label>
                    </div>
                <?php } ?>
            </div>
            <div class="rc_form_footer">
                <button type="button" class="rc_btn rc_primary" onclick="rcSavePermissions()">حفظ صلاحيات الرفع والخفض</button>
            </div>
        </div>
    </section>

    <section id="rc_panel_manage" class="rc_panel">
        <div class="rc_card">
            <div class="rc_title">إدارة أسماء وأيقونات الرتب</div>
            <div class="rc_sub">تظهر هنا جميع الرتب المعرفة في الشات والرتب التي أُضيفت، بما فيها رتبة المالك 100. اضغط مربع التعديل في يسار البطاقة لتعديل الاسم أو الأيقونة. تعديل الرتبة 100 ينعكس على المالك الرئيسي وجميع المالكين المفوضين لأنهم جميعاً يحملون القوة نفسها. التعديل ينعكس مباشرة في عرض الرتب داخل الشات.</div>
            <div class="rc_permission_list">
                <?php foreach($rankRows as $row){ ?>
                    <div class="rc_rank_row">
                        <div class="rc_rank_info">
                            <img class="rc_icon" src="<?php echo rcHtml($row['icon_url']); ?>" alt="">
                            <div class="rc_rank_text">
                                <strong><?php echo rcHtml($row['name']); ?></strong>
                                <small>قوة الرتبة: <?php echo (int)$row['value']; ?><?php echo ((int)$row['value'] === 100) ? ' · المالك' : ''; ?></small>
                            </div>
                        </div>
                        <button type="button" class="rc_edit_trigger" title="تعديل الرتبة" aria-label="تعديل الرتبة <?php echo (int)$row['value']; ?>" onclick="rcEditRank(<?php echo (int)$row['value']; ?>, <?php echo json_encode($row['name'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?>, <?php echo json_encode($row['icon'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>)">✎</button>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <section id="rc_panel_owners" class="rc_panel">
        <div class="rc_card">
            <div class="rc_title">تفويض مالك — رتبة 100</div>
            <div class="rc_sub">أدخل البريد الإلكتروني أو معرف الحساب أو عنوان IP. عند الحفظ ستظهر نافذة تطلب كلمة مرور المالك الرئيسي. يمكن إضافة عدد غير محدود من المالكين المفوضين، ولا يحق لأي مالك مفوض التحكم بالمالك الرئيسي أو سحب رتبته.</div>
            <div class="rc_field">
                <label for="rc_owner_lookup">البريد الإلكتروني أو معرف الحساب أو اسم المستخدم أو IP</label>
                <input id="rc_owner_lookup" type="text" maxlength="190" autocomplete="off" placeholder="مثال: 123 أو اسم المستخدم أو name@example.com أو عنوان IP">
            </div>
            <button type="button" class="rc_btn rc_primary" onclick="rcOpenSecurityModal('grant', 0)">حفظ التفويض</button>
        </div>

        <div class="rc_card">
            <div class="rc_title">المالكون المفوضون</div>
            <?php if(count($owners) > 0){ ?>
                <div class="rc_permission_list">
                    <?php foreach($owners as $owner){
                        $ownerName = !empty($owner['user_name']) ? $owner['user_name'] : 'حساب غير موجود';
                        $ownerAvatar = !empty($owner['user_tumb']) ? myAvatar($owner['user_tumb']) : 'default_images/avatar/default_avatar.png';
                    ?>
                        <div class="rc_owner_row">
                            <div class="rc_rank_info">
                                <img class="rc_owner_avatar" src="<?php echo rcHtml($ownerAvatar); ?>" alt="">
                                <div class="rc_rank_text">
                                    <strong><?php echo rcHtml($ownerName); ?></strong>
                                    <small><?php echo rcHtml(rankTitle(100)); ?> · رتبة 100 · الحساب #<?php echo (int)$owner['user_id']; ?></small>
                                    <small>رتبته السابقة: <?php echo (int)$owner['previous_rank']; ?> · تاريخ التفويض: <?php echo date('Y-m-d H:i', (int)$owner['granted_at']); ?></small>
                                </div>
                            </div>
                            <div class="rc_owner_action">
                                <button type="button" class="rc_btn rc_danger" onclick="rcOpenSecurityModal('revoke', <?php echo (int)$owner['user_id']; ?>)">إلغاء التفويض</button>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="rc_sub">لا يوجد مالكون مفوضون حالياً.</div>
            <?php } ?>
        </div>
    </section>
</div>

<div id="rc_edit_modal" class="rc_modal_backdrop" onclick="if(event.target===this)rcCloseEditModal()">
    <div class="rc_modal_box" role="dialog" aria-modal="true" aria-label="تعديل الرتبة">
        <div class="rc_modal_head"><div class="rc_title">تعديل الرتبة</div><button type="button" class="rc_btn rc_muted" onclick="rcCloseEditModal()">إغلاق</button></div>
        <input type="hidden" id="rc_edit_value">
        <div class="rc_field"><label for="rc_edit_name">اسم الرتبة</label><input id="rc_edit_name" type="text" maxlength="80"></div>
        <div class="rc_field">
            <label for="rc_edit_icon">أيقونة الرتبة</label>
            <select id="rc_edit_icon"><option value="__keep__">الاحتفاظ بالأيقونة الحالية</option><option value="">الأيقونة الافتراضية</option>
                <?php foreach($rankIconList as $iconName){ ?><option value="<?php echo rcHtml($iconName); ?>"><?php echo rcHtml($iconName); ?></option><?php } ?>
            </select>
            <input id="rc_edit_icon_file" type="file" accept="image/png,image/jpeg,image/gif,image/webp">
            <button type="button" class="rc_btn rc_muted" onclick="rcUploadRankIcon('edit')">رفع أيقونة من معرض الهاتف</button>
        </div>
        <div class="rc_modal_actions"><button type="button" class="rc_btn rc_primary" onclick="rcSaveEditedRank()">حفظ التعديل</button><button type="button" class="rc_btn rc_muted" onclick="rcCloseEditModal()">إلغاء</button></div>
    </div>
</div>

<div id="rc_security_modal" class="rc_modal_backdrop" onclick="if(event.target===this)rcCloseSecurityModal()">
    <div class="rc_modal_box" role="dialog" aria-modal="true" aria-label="تأكيد كلمة مرور المالك الرئيسي">
        <div class="rc_modal_head"><div class="rc_title" id="rc_security_title">تأكيد العملية</div><button type="button" class="rc_btn rc_muted" onclick="rcCloseSecurityModal()">إغلاق</button></div>
        <div class="rc_sub">أدخل كلمة مرور المالك الرئيسي لتأكيد العملية الحساسة.</div>
        <div class="rc_field"><label for="rc_owner_password">كلمة مرور المالك الرئيسي</label><input id="rc_owner_password" type="password" maxlength="100" autocomplete="current-password"></div>
        <div class="rc_modal_actions"><button type="button" class="rc_btn rc_primary" onclick="rcConfirmSecurityAction()">تأكيد</button><button type="button" class="rc_btn rc_muted" onclick="rcCloseSecurityModal()">إلغاء</button></div>
    </div>
</div>

<script>
var rcSecurityAction = '';
var rcSecurityTarget = 0;

function rcShowTab(tab){
    $('.rc_tab').removeClass('active');
    $('.rc_tab[data-tab="' + tab + '"]').addClass('active');
    $('.rc_panel').removeClass('active');
    $('#rc_panel_' + tab).addClass('active');
}
function rcMessage(ok, message){
    var box = document.getElementById('rc_message');
    if(!box) return;
    box.className = 'rc_msg ' + (ok ? 'rc_ok' : 'rc_err');
    box.textContent = message || (ok ? 'تم الحفظ بنجاح.' : 'تعذر تنفيذ العملية.');
    box.style.display = 'block';
}
function rcPost(payload, callback){
    payload.token = typeof utk !== 'undefined' ? utk : '';
    $.post('addons/rank_control_blk/system/action.php', payload, function(response){
        var result = response;
        if(typeof response === 'string'){
            try { result = JSON.parse(response); }
            catch(e){ result = {ok:false, message:'استجابة غير مفهومة من الخادم.'}; }
        }
        if(callback) callback(result || {ok:false, message:'لم تصل استجابة صالحة.'});
    }, 'json').fail(function(){
        rcMessage(false, 'تعذر الاتصال بالخادم.');
    });
}
function rcUploadRankIcon(target){
    target = target === 'edit' ? 'edit' : 'new';
    var fileInput = target === 'edit' ? $('#rc_edit_icon_file')[0] : $('#rc_new_rank_icon_file')[0];
    var file = fileInput && fileInput.files ? fileInput.files[0] : null;
    if(!file){ rcMessage(false, 'اختر صورة من معرض الهاتف أولاً.'); return; }
    var fd = new FormData();
    fd.append('action', 'upload_rank_icon');
    fd.append('rank_icon_file', file);
    fd.append('token', typeof utk !== 'undefined' ? utk : '');
    $.ajax({url:'addons/rank_control_blk/system/action.php', type:'POST', data:fd, processData:false, contentType:false, dataType:'json'})
    .done(function(result){
        if(result && result.ok && result.icon){
            var select = target === 'edit' ? document.getElementById('rc_edit_icon') : document.getElementById('rc_new_rank_icon');
            var exists = false;
            for(var i=0; i<select.options.length; i++) if(select.options[i].value === result.icon) exists = true;
            if(!exists){ var option = document.createElement('option'); option.value = result.icon; option.textContent = result.icon; select.appendChild(option); }
            select.value = result.icon;
            fileInput.value = '';
            rcMessage(true, result.message);
        } else {
            rcMessage(false, (result && result.message) || 'تعذر رفع الأيقونة.');
        }
    }).fail(function(){ rcMessage(false, 'تعذر الاتصال بالخادم أثناء رفع الأيقونة.'); });
}
function rcCreateRank(){
    var name = $('#rc_new_rank_name').val().trim();
    if(!name){ rcMessage(false, 'اكتب اسم الرتبة أولاً.'); return; }
    rcPost({action:'create_rank', rank_value:$('#rc_new_rank_value').val(), rank_name:name, rank_icon:$('#rc_new_rank_icon').val()}, function(result){
        rcMessage(!!result.ok, result.message);
        if(result.ok && typeof configAddons === 'function') configAddons('rank_control_blk');
    });
}
function rcClearRankForm(){
    $('#rc_new_rank_name').val('');
    $('#rc_new_rank_value').val('');
    $('#rc_new_rank_icon').val('');
    $('#rc_new_rank_icon_file').val('');
}
function rcSavePermissions(){
    var permissions = {};
    $('.rc_permission_toggle:not(:disabled)').each(function(){
        permissions[String($(this).data('rank'))] = this.checked ? 1 : 0;
    });
    rcPost({action:'save_permissions', permissions:JSON.stringify(permissions)}, function(result){
        rcMessage(!!result.ok, result.message);
        if(result.ok && typeof configAddons === 'function') configAddons('rank_control_blk');
    });
}
function rcEditRank(rank, name, icon){
    $('#rc_edit_value').val(rank);
    $('#rc_edit_name').val(name || '');
    var select = document.getElementById('rc_edit_icon');
    var hasOption = false;
    for(var i=0; i<select.options.length; i++) if(select.options[i].value === String(icon || '')) hasOption = true;
    if(icon && hasOption) select.value = icon;
    else if(icon) select.value = '__keep__';
    else select.value = '';
    $('#rc_edit_icon_file').val('');
    $('#rc_edit_modal').css('display','flex');
}
function rcCloseEditModal(){ $('#rc_edit_modal').hide(); }
function rcSaveEditedRank(){
    var name = $('#rc_edit_name').val().trim();
    if(!name){ rcMessage(false, 'اسم الرتبة مطلوب.'); return; }
    rcPost({action:'update_rank', rank_value:$('#rc_edit_value').val(), rank_name:name, rank_icon:$('#rc_edit_icon').val()}, function(result){
        rcMessage(!!result.ok, result.message);
        if(result.ok){ rcCloseEditModal(); if(typeof configAddons === 'function') configAddons('rank_control_blk'); }
    });
}
function rcOpenSecurityModal(action, target){
    if(action === 'grant' && !$('#rc_owner_lookup').val().trim()){
        rcMessage(false, 'أدخل البريد الإلكتروني أو معرف الحساب أو اسم المستخدم أو IP أولاً.');
        return;
    }
    rcSecurityAction = action;
    rcSecurityTarget = parseInt(target || 0, 10) || 0;
    $('#rc_security_title').text(action === 'grant' ? 'تأكيد تفويض مالك برتبة 100' : 'تأكيد إلغاء التفويض');
    $('#rc_owner_password').val('');
    $('#rc_security_modal').css('display','flex');
}
function rcCloseSecurityModal(){
    $('#rc_security_modal').hide();
    $('#rc_owner_password').val('');
    rcSecurityAction = '';
    rcSecurityTarget = 0;
}
function rcConfirmSecurityAction(){
    var password = $('#rc_owner_password').val();
    if(!password){ rcMessage(false, 'أدخل كلمة مرور المالك الرئيسي.'); return; }
    var payload = {owner_password:password};
    if(rcSecurityAction === 'grant'){
        payload.action = 'grant_owner';
        payload.lookup_value = $('#rc_owner_lookup').val().trim();
    } else if(rcSecurityAction === 'revoke'){
        payload.action = 'revoke_owner';
        payload.target_id = rcSecurityTarget;
    } else {
        rcMessage(false, 'العملية غير محددة.');
        return;
    }
    rcPost(payload, function(result){
        rcMessage(!!result.ok, result.message);
        if(result.ok){
            rcCloseSecurityModal();
            if(payload.action === 'grant_owner') $('#rc_owner_lookup').val('');
            if(typeof configAddons === 'function') configAddons('rank_control_blk');
        }
    });
}
</script>
