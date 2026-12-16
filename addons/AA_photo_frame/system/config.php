<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!aaFrameAdminAllowed()) die();
$levelSettings = aaFrameGetLevelSettings();
?>
<?php echo elementTitle($data['addons'], 'loadLob(\'admin/setting_addons.php\');'); ?>
<div class="page_full">
    <div class="page_element">
        <div class="config_section">
            <p class="label"><i class="fa fa-sliders"></i> إعدادات استخدام الإضافة</p>
            <div class="setting_element">
                <p class="label">الرتبة التي يسمح لها باستخدام الإطارات لنفسها</p>
                <select id="set_addon_access"><?php echo listRank($addons['addons_access']); ?></select>
            </div>
            <div class="setting_element">
                <p class="label">أقل رتبة يسمح لها بتغيير إطار عضو آخر</p>
                <select id="set_addon_access_staff"><?php echo listRankStaff($addons['custom1']); ?></select>
            </div>
            <button onclick="saveAaPhotoSettings();" type="button" class="clear_top reg_button theme_btn"><i class="fa fa-floppy-o"></i> حفظ الصلاحيات</button>
        </div>

        <div class="config_section">
            <p class="label"><i class="fa fa-upload"></i> رفع إطار جديد</p>
            <div class="aa-admin-panel">
                <div class="aa-control-line">
                    <input type="file" id="aa_new_frame_file" accept="image/png,image/jpeg,image/gif,image/webp">
                    <button type="button" class="reg_button theme_btn" onclick="uploadAaPhotoFrame()"><i class="fa fa-cloud-upload"></i> رفع الإطار</button>
                </div>
                <p class="aa-muted">الأنواع المدعومة: PNG وJPG وGIF وWEBP. الحد الأقصى 5 ميجابايت. الإطار المرفوع يظهر في القائمة ويمكنك تحديد رتبته ومكان ظهوره بالضغط عليه.</p>
                <div id="aa_upload_message" class="aa-muted"></div>
            </div>
        </div>

        <div class="config_section">
            <p class="label"><i class="fa fa-image"></i> إطارات الصور وإعداداتها</p>
            <p class="aa-muted">اضغط على أي إطار لفتح نافذة منبثقة تختار منها الرتبة ومكان الظهور والحجم. تشمل الأماكن الدردشة العامة والخاص والأخبار وحائط الأصدقاء واليوميات والقصص والتعليقات والتصنيفات والملف الشخصي. لكل إطار تحكم مستقل بحجمه في كل مكان، وتُطبق إعدادات الموضع على الأعضاء حسب الرتبة المحددة.</p>
            <div id="aa-photo-grid" class="aa-photo-grid">
                <?php
                $aaRules = aaFrameGetRules();
                $aaRuleMap = array();
                foreach($aaRules as $r) $aaRuleMap[$r['frame_name']] = $r;
                foreach(aaFrameList() as $frame){
                    $rule = isset($aaRuleMap[$frame]) ? $aaRuleMap[$frame] : array('ranks'=>array(), 'places'=>array());
                    $rankNames = array();
                    foreach($rule['ranks'] as $rank) $rankNames[] = rankTitle((int)$rank);
                    $placeLabels = array(
                        'list'=>'قائمة المتصلين', 'chat'=>'الدردشة العامة', 'social'=>'الأخبار والحائط',
                        'daily'=>'اليوميات', 'stories'=>'القصص', 'comments'=>'التعليقات',
                        'friends'=>'الأصدقاء', 'categories'=>'التصنيفات', 'leaderboard'=>'المتصدرون',
                        'private'=>'الخاص', 'profile'=>'الملف الشخصي', 'header'=>'الشريط العلوي'
                    );
                    $placeNames = array();
                    foreach(($rule['rank_places'] ?? array()) as $rank => $places){
                        foreach($places as $place){
                            if(isset($placeLabels[$place])) $placeNames[] = $placeLabels[$place];
                        }
                    }
                    $placeNames = array_values(array_unique($placeNames));
                    $summary = count($rankNames) && count($placeNames) ? implode('، ', $rankNames) . ' • ' . implode('، ', $placeNames) : 'غير مخصص للرتب';
                ?>
                    <button type="button" class="aa-photo-card" onclick="editAaPhotoFrame(<?php echo htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8'); ?>)" aria-label="فتح إعدادات الإطار <?php echo htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="aa-photo-thumb" style="--aa-thumb-frame-size:<?php echo number_format(max(31.5, min(66, 30 * (int)($rule['frame_size'] ?? 140) / 100)), 1, '.', ''); ?>px">
                            <span class="aa-photo-thumb-avatar"><i class="fa fa-user" aria-hidden="true"></i></span>
                            <img src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt="" loading="lazy">
                        </span>
                        <span class="aa-photo-card-name"><?php echo htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="aa-photo-card-state"><?php echo htmlspecialchars($summary, ENT_QUOTES, 'UTF-8'); ?></span>
                    </button>
                <?php } ?>
                <?php if(!count(aaFrameList())){ ?><div class="aa-muted">لا توجد إطارات بعد. ارفع إطاراً من الأعلى.</div><?php } ?>
            </div>
        </div>

        <div class="config_section">
            <p class="label"><i class="fa fa-sort-numeric-asc"></i> ضبط رقم المستوى فوق الإطار</p>
            <p class="aa-muted">يمكن تعديل موضع الشارة وحجم الرقم وارتفاع الشارة واستدارة حوافها. عرضها يتمدد تلقائياً حسب عدد أرقام المستوى، وخلفيتها تستخدم مظهر عنصر المستوى الأصلي في الشات بدلاً من لون ثابت.</p>
            <div class="aa-admin-panel">
                <div class="aa-control-line">
                    <label><input type="checkbox" id="aa_level_enabled" <?php echo $levelSettings['level_enabled'] ? 'checked' : ''; ?>> إظهار رقم المستوى فوق الإطار في الدردشة العامة</label>
                </div>
                <div class="aa-control-line"><label for="aa_level_x">تحريك يسار / يمين</label><input class="aa-range" id="aa_level_x" type="range" min="-24" max="24" step="1" value="<?php echo $levelSettings['level_x']; ?>"><span id="aa_level_x_value" class="aa-range-value"><?php echo $levelSettings['level_x']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_y">تحريك أعلى / أسفل</label><input class="aa-range" id="aa_level_y" type="range" min="-24" max="24" step="1" value="<?php echo $levelSettings['level_y']; ?>"><span id="aa_level_y_value" class="aa-range-value"><?php echo $levelSettings['level_y']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_scale">حجم الشارة والرقم</label><input class="aa-range" id="aa_level_scale" type="range" min="55" max="180" step="1" value="<?php echo $levelSettings['level_scale']; ?>"><span id="aa_level_scale_value" class="aa-range-value"><?php echo $levelSettings['level_scale']; ?>%</span></div>
                <div class="aa-control-line"><label for="aa_level_font">حجم الرقم داخلها</label><input class="aa-range" id="aa_level_font" type="range" min="7" max="18" step="1" value="<?php echo $levelSettings['level_font']; ?>"><span id="aa_level_font_value" class="aa-range-value"><?php echo $levelSettings['level_font']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_height">ارتفاع الشارة</label><input class="aa-range" id="aa_level_height" type="range" min="12" max="30" step="1" value="<?php echo $levelSettings['level_height']; ?>"><span id="aa_level_height_value" class="aa-range-value"><?php echo $levelSettings['level_height']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_radius">استدارة الحواف</label><input class="aa-range" id="aa_level_radius" type="range" min="0" max="24" step="1" value="<?php echo $levelSettings['level_radius']; ?>"><span id="aa_level_radius_value" class="aa-range-value"><?php echo $levelSettings['level_radius']; ?> px</span></div>
                <div class="aa-frame-preview" id="aa_level_preview">
                    <span class="aa-preview-avatar" aria-hidden="true"><i class="fa fa-user"></i></span>
                    <img class="aa-preview-frame" src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode(count(aaFrameList()) ? aaFrameList()[0] : 'dragon.webp'); ?>" alt="">
                    <span class="aa-preview-level lite_olay" id="aa_preview_level_badge">128</span>
                </div>
                <button type="button" class="reg_button theme_btn" onclick="saveAaLevelSettings()"><i class="fa fa-floppy-o"></i> حفظ إعدادات المستوى</button>
                <div id="aa_level_message" class="aa-muted" style="margin-top:8px"></div>
            </div>
        </div>
    </div>
</div>
<script data-cfasync="false" type="text/javascript">
function saveAaPhotoSettings(){
    $.post('addons/AA_photo_frame/system/action.php', {
        save_settings:1,
        set_addon_access:$('#set_addon_access').val(),
        set_addon_access_staff:$('#set_addon_access_staff').val(),
        token:utk
    }, function(response){
        if(response == 1) callSaved(system.saved,1); else callSaved(system.error,3);
    });
}
function editAaPhotoFrame(frame){
    $.post('addons/AA_photo_frame/system/frame_editor.php', {frame_name:frame,token:utk}, function(response){
        if(response == 0) callSaved(system.error,3); else showEmptyModal(response,560);
    });
}
function uploadAaPhotoFrame(){
    var input = document.getElementById('aa_new_frame_file');
    if(!input || !input.files || !input.files.length){ $('#aa_upload_message').text('اختر صورة إطار أولاً.'); return; }
    var form = new FormData();
    form.append('frame_file', input.files[0]);
    form.append('token', utk);
    $.ajax({url:'addons/AA_photo_frame/system/upload_frame.php',type:'POST',data:form,processData:false,contentType:false,success:function(response){
        if(response == 1){
            $('#aa_upload_message').text('تم رفع الإطار بنجاح.');
            input.value = '';
            $('#aa-photo-grid').load('addons/AA_photo_frame/system/frame_grid.php', {token:utk}, function(){ this.scrollTop = this.scrollHeight; });
            if(window.AAFrameReloadData) window.AAFrameReloadData();
        }else{
            $('#aa_upload_message').text('تعذر رفع الإطار. تحقق من نوع الصورة وحجمها (5 ميجابايت كحد أقصى).');
        }
    },error:function(){ $('#aa_upload_message').text('تعذر الاتصال أثناء رفع الإطار.'); }});
}
function saveAaPhotoFrameRule(frame){
    var rankPlaces = (typeof window.aaCollectRankPlaces === 'function') ? window.aaCollectRankPlaces() : {};
    $.post('addons/AA_photo_frame/system/action.php', {
        save_frame_rule:1, frame_name:frame, rank_places:JSON.stringify(rankPlaces),
        frame_place_sizes:JSON.stringify((typeof window.aaCollectFrameSizes === 'function') ? window.aaCollectFrameSizes() : {}), token:utk
    }, function(response){
        if(response == 1){
            $('#aa_frame_editor_message').text('تم حفظ إعدادات الإطار بنجاح.');
            $('#aa-photo-grid').load('addons/AA_photo_frame/system/frame_grid.php', {token:utk});
            if(window.AAFrameReloadData) window.AAFrameReloadData();
        }else if(response == 2){
            $('#aa_frame_editor_message').text('يوجد إطار آخر مخصص للرتبة نفسها في أحد الأماكن المختارة. أزل التداخل أو اختر مكاناً مختلفاً لهذه الرتبة.');
        }else{
            $('#aa_frame_editor_message').text('تعذر حفظ الإعدادات.');
        }
    });
}
function updateAaLevelPreview(){
    var x = parseInt($('#aa_level_x').val(),10) || 0;
    var y = parseInt($('#aa_level_y').val(),10) || 0;
    var scale = (parseInt($('#aa_level_scale').val(),10) || 100) / 100;
    var font = parseInt($('#aa_level_font').val(),10) || 10;
    var height = parseInt($('#aa_level_height').val(),10) || 17;
    var radius = parseInt($('#aa_level_radius').val(),10) || 0;
    $('#aa_level_x_value').text(x + ' px');
    $('#aa_level_y_value').text(y + ' px');
    $('#aa_level_scale_value').text(Math.round(scale * 100) + '%');
    $('#aa_level_font_value').text(font + ' px');
    $('#aa_level_height_value').text(height + ' px');
    $('#aa_level_radius_value').text(radius + ' px');
    $('#aa_preview_level_badge').css({left:'calc(4px + '+x+'px)',top:'calc(4px + '+y+'px)',transform:'scale('+scale+')',transformOrigin:'top left',fontSize:font+'px',height:height+'px',minWidth:height+'px',borderRadius:radius+'px'});
}
$(function(){ $('#aa_level_x,#aa_level_y,#aa_level_scale,#aa_level_font,#aa_level_height,#aa_level_radius').on('input change',updateAaLevelPreview); $('#aa_level_enabled').on('change',function(){ $('#aa_preview_level_badge').toggle(this.checked); }); updateAaLevelPreview(); $('#aa_preview_level_badge').toggle($('#aa_level_enabled').is(':checked')); });
function saveAaLevelSettings(){
    $.post('addons/AA_photo_frame/system/action.php', {
        save_level_settings:1,
        level_enabled:$('#aa_level_enabled').is(':checked') ? 1 : 0,
        level_x:$('#aa_level_x').val(), level_y:$('#aa_level_y').val(),
        level_scale:$('#aa_level_scale').val(), level_font:$('#aa_level_font').val(),
        level_height:$('#aa_level_height').val(), level_radius:$('#aa_level_radius').val(), token:utk
    }, function(response){
        if(response == 1){ $('#aa_level_message').text('تم حفظ موضع وحجم وشكل المستوى.'); if(window.AAFrameReloadData) window.AAFrameReloadData(); }
        else $('#aa_level_message').text('تعذر حفظ إعدادات المستوى.');
    });
}
</script>
