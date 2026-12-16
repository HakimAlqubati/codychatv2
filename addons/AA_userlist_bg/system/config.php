<?php
$load_addons = 'AA_userlist_bg';
require('../../../system/config_addons.php');
require_once __DIR__ . '/../../../system/addon_menu_labels.php';
if(!canManageAddons() || !aaListBgEnsureSchema()){
    die();
}

$assets = array();
$q = $mysqli->query("SELECT a.bg_id, a.bg_file, a.bg_title, a.bg_price, a.bg_active, r.rank_type, r.rank_value
    FROM userlist_bg_assets a
    LEFT JOIN userlist_bg_rank r ON r.bg_id = a.bg_id
    ORDER BY a.bg_created DESC, a.bg_id DESC");
if($q){ while($row = $q->fetch_assoc()){ $assets[] = $row; } $q->free(); }
$rankOptions = aaListBgRankOptions();
?>
<?php echo elementTitle('إدارة مكتبة خلفيات المتصلين', 'loadLob(\'admin/setting_addons.php\');'); ?>
<?php echo addonMenuLabelSettingsBlock('AA_userlist_bg', 'متجر خلفية العضو في المتصلين', 'يظهر تحت تصنيف المتاجر بعد متجر الإطارات.'); ?>

<div class="page_full aaulbg-admin">
    <div class="page_element">
        <div class="config_section">
            <div class="setting_element">
                <p class="label">من يمكنه استخدام خلفيات القائمة الشخصية</p>
                <select id="set_addon_access"><?php echo listRank($addons['addons_access']); ?></select>
            </div>
            <div class="setting_element">
                <p class="label">رتبة الإدارة المسموح لها بتغيير خلفيات الأعضاء</p>
                <select id="set_addon_access_staff"><?php echo listRank($addons['custom1']); ?></select>
            </div>
            <button onclick="aaSaveAccess();" type="button" class="reg_button theme_btn"><i class="fa fa-floppy-o"></i> حفظ الصلاحيات</button>
        </div>

        <div class="config_section">
            <h3 class="label">إضافة خلفية جديدة إلى المكتبة</h3>
            <p class="sub_text">رفع الصورة يضيفها إلى المكتبة فقط ولا يغيّر خلفية أي عضو. بعد الرفع اضغط على معاينتها لاختيار الرتبة التي تُثبّت عليها.</p>
            <div class="setting_element">
                <label class="label" for="aa_bg_new_title">اسم الخلفية</label>
                <input id="aa_bg_new_title" class="full_input" type="text" maxlength="120" placeholder="مثال: خلفية الملوك" />
            </div>
            <div class="setting_element">
                <label class="label" for="aa_bg_new_file">ملف الصورة</label>
                <input id="aa_bg_new_file" class="full_input" type="file" accept="image/png,image/jpeg,image/gif,image/webp" />
            </div>
            <p class="sub_text">الحد الأعلى 5 ميجابايت، والأبعاد القصوى 4096 × 4096. الصور المتحركة GIF وWEBP مدعومة.</p>
            <button type="button" onclick="aaUploadAsset();" class="reg_button theme_btn"><i class="fa fa-upload"></i> رفع إلى المكتبة</button>
        </div>

        <div class="config_section">
            <h3 class="label">مكتبة الخلفيات (<?php echo count($assets); ?>)</h3>
            <?php if(!count($assets)){ ?>
                <div class="sub_text">لا توجد خلفيات مرفوعة حتى الآن.</div>
            <?php } ?>
            <div class="aaulbg-asset-grid">
            <?php foreach($assets as $asset){
                $selectedRank = 'none';
                if($asset['rank_type'] !== null && $asset['rank_type'] !== ''){
                    $selectedRank = $asset['rank_type'] . ':' . (int)$asset['rank_value'];
                }
                $selectedMode = $selectedRank === 'none' ? 'gold' : 'rank';
                $bgId = (int)$asset['bg_id'];
            ?>
                <div class="aaulbg-asset"
                    data-bg-id="<?php echo $bgId; ?>"
                    data-bg-file="<?php echo htmlspecialchars($asset['bg_file'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-bg-title="<?php echo htmlspecialchars($asset['bg_title'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-bg-mode="<?php echo $selectedMode; ?>"
                    data-bg-rank="<?php echo htmlspecialchars($selectedRank, ENT_QUOTES, 'UTF-8'); ?>"
                    data-bg-price="<?php echo (int)$asset['bg_price']; ?>"
                    data-bg-active="<?php echo (int)$asset['bg_active']; ?>">
                    <button type="button" class="aaulbg-asset-open" onclick="aaOpenAssetSettings(<?php echo $bgId; ?>);" title="فتح إعدادات الخلفية">
                        <span class="aaulbg-asset-preview" style="background-image:url('addons/AA_userlist_bg/files/background/<?php echo rawurlencode($asset['bg_file']); ?>');"></span>
                        <span class="aaulbg-asset-caption"><?php echo htmlspecialchars($asset['bg_title'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="aaulbg-asset-state"><?php
                            if($selectedMode === 'rank'){ echo 'مثبتة على رتبة'; }
                            elseif((int)$asset['bg_active'] === 1){ echo 'متاحة في المكتبة'; }
                            else { echo 'غير مفعلة'; }
                        ?></span>
                    </button>
                    <button type="button" class="reg_button default_btn" onclick="aaOpenAssetSettings(<?php echo $bgId; ?>);">إعدادات الخلفية</button>
                </div>
            <?php } ?>
            </div>
        </div>
    </div>

    <div class="aaulbg-modal" id="aaulbg-asset-modal" aria-hidden="true">
        <div class="aaulbg-modal-backdrop" onclick="aaCloseAssetSettings();"></div>
        <div class="aaulbg-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="aaulbg-modal-title">
            <div class="aaulbg-modal-head">
                <div id="aaulbg-modal-title" class="label">إعدادات الخلفية</div>
                <button type="button" class="aaulbg-modal-close" onclick="aaCloseAssetSettings();" aria-label="إغلاق"><i class="fa fa-times"></i></button>
            </div>
            <div class="aaulbg-modal-body">
                <div id="aaulbg-modal-preview" class="aaulbg-modal-preview"></div>
                <input type="hidden" id="aa_bg_edit_id" value="0" />
                <div class="setting_element">
                    <label class="label" for="aa_bg_edit_title">اسم الخلفية</label>
                    <input id="aa_bg_edit_title" class="full_input" type="text" maxlength="120" />
                </div>
                <div class="setting_element">
                    <label class="label" for="aa_bg_edit_mode">طريقة استخدام الخلفية</label>
                    <select id="aa_bg_edit_mode" class="full_input">
                        <option value="rank">تثبيت الخلفية على رتبة محددة</option>
                        <option value="gold">إتاحتها في المكتبة بالذهب</option>
                    </select>
                </div>
                <div class="setting_element" id="aa_bg_edit_rank_wrap">
                    <label class="label" for="aa_bg_edit_rank">اختر الرتبة التي ستظهر لها الخلفية تلقائياً</label>
                    <select id="aa_bg_edit_rank" class="full_input">
                        <option value="none">اختر رتبة</option>
                        <optgroup label="الرتب العامة">
                        <?php foreach($rankOptions as $option){ if($option['type'] !== 'system'){ continue; } $key = $option['type'].':'.$option['value']; ?>
                            <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php } ?>
                        </optgroup>
                        <optgroup label="رتب الغرف">
                        <?php foreach($rankOptions as $option){ if($option['type'] !== 'room'){ continue; } $key = $option['type'].':'.$option['value']; ?>
                            <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($option['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php } ?>
                        </optgroup>
                    </select>
                    <p class="sub_text">تظهر الخلفية تلقائياً لكل عضو يحمل هذه الرتبة، وتبقى ثابتة عند إغلاق قائمة المتصلين وفتحها. عند اختيار رتبة تُفعّل الخلفية تلقائياً.</p>
                </div>
                <div class="setting_element" id="aa_bg_edit_price_wrap">
                    <label class="label" for="aa_bg_edit_price">سعر الخلفية بالذهب (اكتب 0 لتكون مجانية)</label>
                    <input id="aa_bg_edit_price" class="full_input" type="number" min="0" max="100000000" step="1" value="0" />
                </div>
                <div class="setting_element" id="aa_bg_edit_active_wrap">
                    <label class="label" for="aa_bg_edit_active">حالة الخلفية في المكتبة</label>
                    <select id="aa_bg_edit_active" class="full_input">
                        <option value="1">مفعلة</option>
                        <option value="0">موقوفة</option>
                    </select>
                </div>
                <p class="sub_text" id="aa_bg_edit_note">اختر طريقة استخدام الخلفية.</p>
                <div class="aaulbg-modal-actions">
                    <button type="button" class="reg_button theme_btn" onclick="aaSaveAsset();"><i class="fa fa-floppy-o"></i> حفظ الإعدادات</button>
                    <button type="button" class="reg_button delete_btn" onclick="aaDeleteAsset();"><i class="fa fa-trash"></i> حذف الخلفية</button>
                    <button type="button" class="reg_button default_btn" onclick="aaCloseAssetSettings();">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
.aaulbg-admin .aaulbg-asset-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(118px,1fr));gap:9px;margin-top:12px}
.aaulbg-admin .aaulbg-asset{display:flex;flex-direction:column;min-width:0;padding:7px;border:1px solid rgba(127,127,127,.25);border-radius:9px;background:rgba(127,127,127,.04)}
.aaulbg-admin .aaulbg-asset-open{display:flex;flex:1;flex-direction:column;align-items:stretch;width:100%;min-width:0;padding:0;border:0;border-radius:7px;background:transparent;color:inherit;text-align:inherit;cursor:pointer}
.aaulbg-admin .aaulbg-asset-open:hover .aaulbg-asset-preview,.aaulbg-admin .aaulbg-asset-open:focus-visible .aaulbg-asset-preview{border-color:var(--theme-color,#8a3ffc)}
.aaulbg-admin .aaulbg-asset-open:focus-visible{outline:2px solid var(--theme-color,#8a3ffc);outline-offset:2px}
.aaulbg-admin .aaulbg-asset-preview{display:block;width:100%;height:66px;flex:0 0 66px;border-radius:7px;background-position:center;background-size:cover;background-repeat:no-repeat;border:1px solid rgba(127,127,127,.25);box-sizing:border-box}
.aaulbg-admin .aaulbg-asset-caption{display:block;width:100%;font-weight:700;font-size:11px;line-height:1.35;margin:6px 0 3px;overflow-wrap:anywhere}
.aaulbg-admin .aaulbg-asset-state{display:block;width:100%;font-size:10px;line-height:1.35;opacity:.72;margin:0 0 7px}
.aaulbg-admin .aaulbg-asset>button.reg_button{width:100%;margin:0;padding:5px 4px;font-size:11px}
.aaulbg-admin .sub_text{margin:6px 0 10px}
.aaulbg-modal{display:none;position:fixed;inset:0;z-index:100050;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}
.aaulbg-modal.is-open{display:flex}
.aaulbg-modal-backdrop{position:absolute;inset:0;background:rgba(0,0,0,.68)}
.aaulbg-modal-dialog{position:relative;width:min(520px,100%);max-height:calc(100vh - 32px);overflow:auto;border-radius:12px;background:var(--theme-bg, #fff);color:var(--theme-color, #222);box-shadow:0 15px 60px rgba(0,0,0,.35)}
.aaulbg-modal-head{display:flex;align-items:center;justify-content:space-between;padding:13px 16px;border-bottom:1px solid rgba(127,127,127,.25)}
.aaulbg-modal-close{width:34px;height:34px;border:0;border-radius:8px;background:rgba(127,127,127,.12);color:inherit;cursor:pointer}
.aaulbg-modal-body{padding:14px}
.aaulbg-modal-preview{width:100%;height:150px;border-radius:9px;background-position:center;background-size:cover;background-repeat:no-repeat;border:1px solid rgba(127,127,127,.25);margin-bottom:14px}
.aaulbg-modal-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.aaulbg-modal-actions .reg_button{flex:1;min-width:120px;margin:0}
.aaulbg-modal .setting_element{margin-bottom:12px}
@media(max-width:520px){.aaulbg-admin .aaulbg-asset-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.aaulbg-admin .aaulbg-asset{padding:6px}.aaulbg-admin .aaulbg-asset-preview{height:60px;flex-basis:60px}.aaulbg-modal{padding:8px}.aaulbg-modal-dialog{max-height:calc(100vh - 16px)}.aaulbg-modal-preview{height:120px}.aaulbg-modal-actions{display:grid;grid-template-columns:1fr 1fr}.aaulbg-modal-actions .reg_button:first-child{grid-column:1/-1}}
</style>
<script data-cfasync="false" type="text/javascript">
(function(){
    function aaReloadConfig(){ configAddons('AA_userlist_bg'); }

    window.aaSaveAccess = function(){
        $.post('addons/AA_userlist_bg/system/action.php', {
            set_addon_access: $('#set_addon_access').val(),
            set_addon_access_staff: $('#set_addon_access_staff').val(),
            token: utk
        }, function(r){
            if(r && r.code === 1){ callSaved('تم حفظ الصلاحيات', 1); }
            else { callSaved('تعذر حفظ الصلاحيات', 3); }
        }, 'json');
    };

    window.aaUploadAsset = function(){
        var input = document.getElementById('aa_bg_new_file');
        if(!input || !input.files || !input.files[0]){ callSaved('اختر صورة أولاً', 3); return; }
        var form = new FormData();
        form.append('file', input.files[0]);
        form.append('title', $('#aa_bg_new_title').val());
        form.append('upload_asset', 1);
        form.append('token', utk);
        $.ajax({url:'addons/AA_userlist_bg/system/action.php', type:'post', data:form, contentType:false, processData:false, dataType:'json', timeout:30000})
        .done(function(r){
            if(r && r.code === 1){ callSaved('تم رفع الخلفية إلى المكتبة فقط؛ لم يتم تطبيقها على أي عضو. افتح معاينتها لاختيار الرتبة.', 1); aaReloadConfig(); }
            else { callSaved(r && r.code === 3 ? 'حجم الصورة أكبر من الحد المسموح' : 'تعذر رفع الصورة', 3); }
        })
        .fail(function(){ callSaved('تعذر الاتصال بالخادم أثناء رفع الصورة', 3); });
    };

    function aaUpdateAssetMode(){
        var isRank = $('#aa_bg_edit_mode').val() === 'rank';
        $('#aa_bg_edit_rank_wrap').toggle(isRank);
        $('#aa_bg_edit_price_wrap').toggle(!isRank);
        $('#aa_bg_edit_active_wrap').toggle(!isRank);
        $('#aa_bg_edit_note').text(isRank
            ? 'الخلفية ستثبت على الرتبة المختارة وتظهر تلقائياً لكل أعضائها. يتم تفعيلها تلقائياً ولا تتأثر بحالة متجر الذهب.'
            : 'الخلفية تظهر في مكتبة الأعضاء وفق السعر وحالة التفعيل المحددين.');
    }

    window.aaOpenAssetSettings = function(id){
        var card = document.querySelector('.aaulbg-asset[data-bg-id="' + parseInt(id, 10) + '"]');
        if(!card){ return; }
        var file = card.getAttribute('data-bg-file') || '';
        document.getElementById('aa_bg_edit_id').value = card.getAttribute('data-bg-id') || '0';
        document.getElementById('aa_bg_edit_title').value = card.getAttribute('data-bg-title') || '';
        document.getElementById('aa_bg_edit_mode').value = card.getAttribute('data-bg-mode') || 'gold';
        document.getElementById('aa_bg_edit_rank').value = card.getAttribute('data-bg-rank') || 'none';
        document.getElementById('aa_bg_edit_price').value = card.getAttribute('data-bg-price') || '0';
        document.getElementById('aa_bg_edit_active').value = card.getAttribute('data-bg-active') || '0';
        document.getElementById('aaulbg-modal-preview').style.backgroundImage = file ? 'url("addons/AA_userlist_bg/files/background/' + encodeURIComponent(file) + '")' : 'none';
        aaUpdateAssetMode();
        var modal = document.getElementById('aaulbg-asset-modal');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    };

    window.aaCloseAssetSettings = function(){
        var modal = document.getElementById('aaulbg-asset-modal');
        if(!modal){ return; }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    };

    $('#aa_bg_edit_mode').off('change.aaulbg').on('change.aaulbg', aaUpdateAssetMode);
    $(document).off('keydown.aaulbg').on('keydown.aaulbg', function(e){
        if(e.key === 'Escape'){ aaCloseAssetSettings(); }
    });

    window.aaSaveAsset = function(){
        var id = parseInt($('#aa_bg_edit_id').val(), 10) || 0;
        var mode = $('#aa_bg_edit_mode').val();
        $.post('addons/AA_userlist_bg/system/action.php', {
            save_asset: 1,
            bg_id: id,
            title: $('#aa_bg_edit_title').val(),
            mode: mode,
            rank_key: $('#aa_bg_edit_rank').val(),
            price: $('#aa_bg_edit_price').val() || 0,
            active: mode === 'rank' ? 1 : $('#aa_bg_edit_active').val(),
            token: utk
        }, function(r){
            if(r && r.code === 1){ if(typeof window.aaListBgRefresh === 'function'){ window.aaListBgRefresh(true); } callSaved('تم حفظ إعدادات الخلفية وتحديث قائمة المتصلين', 1); aaReloadConfig(); }
            else { callSaved('تعذر حفظ الإعدادات. تحقق من اختيار الرتبة والسعر.', 3); }
        }, 'json');
    };

    window.aaDeleteAsset = function(){
        var id = parseInt($('#aa_bg_edit_id').val(), 10) || 0;
        if(id <= 0 || !confirm('هل تريد حذف هذه الخلفية نهائياً؟ لا يمكن حذف خلفية سبق شراؤها؛ يمكنك إيقافها بدلاً من ذلك.')){ return; }
        $.post('addons/AA_userlist_bg/system/action.php', {delete_asset:id, token:utk}, function(r){
            if(r && r.code === 1){ if(typeof window.aaListBgRefresh === 'function'){ window.aaListBgRefresh(true); } callSaved('تم حذف الخلفية', 1); aaReloadConfig(); }
            else if(r && r.code === 6){ callSaved('لا يمكن حذف خلفية اشتراها أعضاء. أوقفها بدلاً من حذفها حتى لا تضيع مشترياتهم.', 3); }
            else { callSaved('تعذر حذف الخلفية', 3); }
        }, 'json');
    };
})();
</script>
