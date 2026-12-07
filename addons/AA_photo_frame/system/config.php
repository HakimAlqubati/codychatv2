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
            <p class="aa-muted">اضغط على أي إطار لفتح نافذة إعداداته. اختيار الرتب يعرض أسماء الرتب المسجلة في الشات من 1 إلى 100، وتتحدث القائمة تلقائياً عند إضافة رتبة جديدة إلى نظام الرتب. يمكنك تحديد الرتب ومكان الظهور والحجم لكل إطار بشكل مستقل.</p>
            <div id="aa-photo-grid" class="aa-photo-grid">
                <?php
                $aaRules = aaFrameGetRules();
                $aaRuleMap = array();
                foreach($aaRules as $r) $aaRuleMap[$r['frame_name']] = $r;
                foreach(aaFrameList() as $frame){
                    $rule = isset($aaRuleMap[$frame]) ? $aaRuleMap[$frame] : array('ranks'=>array(), 'places'=>array());
                    $rankNames = array();
                    foreach($rule['ranks'] as $rank) $rankNames[] = rankTitle((int)$rank);
                    $placeNames = array();
                    if(in_array('list', $rule['places'], true)) $placeNames[] = 'قائمة الأعضاء';
                    if(in_array('chat', $rule['places'], true)) $placeNames[] = 'رسائل الشات';
                    if(in_array('social', $rule['places'], true)) $placeNames[] = 'الحائط والأخبار';
                    if(in_array('comments', $rule['places'], true)) $placeNames[] = 'التعليقات';
                    if(in_array('friends', $rule['places'], true)) $placeNames[] = 'قوائم الأعضاء';
                    if(in_array('leaderboard', $rule['places'], true)) $placeNames[] = 'المتصدرين';
                    if(in_array('private', $rule['places'], true)) $placeNames[] = 'الخاص';
                    if(in_array('profile', $rule['places'], true)) $placeNames[] = 'الملف الشخصي';
                    if(in_array('header', $rule['places'], true)) $placeNames[] = 'الشريط العلوي';
                    $summary = count($rankNames) && count($placeNames) ? implode('، ', $rankNames) . ' • ' . implode('، ', $placeNames) : 'غير مخصص للرتب';
                ?>
                    <button type="button" class="aa-photo-card" onclick="editAaPhotoFrame(<?php echo htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8'); ?>)">
                        <img src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode($frame); ?>" alt="">
                        <div class="aa-photo-card-name"><?php echo htmlspecialchars($frame, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="aa-photo-card-state"><?php echo htmlspecialchars($summary, ENT_QUOTES, 'UTF-8'); ?></div>
                    </button>
                <?php } ?>
                <?php if(!count(aaFrameList())){ ?><div class="aa-muted">لا توجد إطارات بعد. ارفع إطاراً من الأعلى.</div><?php } ?>
            </div>
        </div>

        <div class="config_section">
            <p class="label"><i class="fa fa-sort-numeric-asc"></i> ضبط رقم المستوى فوق الإطار</p>
            <p class="aa-muted">رقم المستوى يظهر افتراضياً عند الزاوية العلوية اليسرى للإطار. حرّكه أفقياً أو عمودياً بدرجات صغيرة، وكبّر الشارة أو صغّرها مع الرقم.</p>
            <div class="aa-admin-panel">
                <div class="aa-control-line">
                    <label><input type="checkbox" id="aa_level_enabled" <?php echo $levelSettings['level_enabled'] ? 'checked' : ''; ?>> إظهار رقم المستوى فوق الإطار</label>
                </div>
                <div class="aa-control-line"><label for="aa_level_x">تحريك يسار / يمين</label><input class="aa-range" id="aa_level_x" type="range" min="-24" max="24" step="1" value="<?php echo $levelSettings['level_x']; ?>"><span id="aa_level_x_value" class="aa-range-value"><?php echo $levelSettings['level_x']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_y">تحريك أعلى / أسفل</label><input class="aa-range" id="aa_level_y" type="range" min="-24" max="24" step="1" value="<?php echo $levelSettings['level_y']; ?>"><span id="aa_level_y_value" class="aa-range-value"><?php echo $levelSettings['level_y']; ?> px</span></div>
                <div class="aa-control-line"><label for="aa_level_scale">حجم الشارة والرقم</label><input class="aa-range" id="aa_level_scale" type="range" min="55" max="180" step="1" value="<?php echo $levelSettings['level_scale']; ?>"><span id="aa_level_scale_value" class="aa-range-value"><?php echo $levelSettings['level_scale']; ?>%</span></div>
                <div class="aa-control-line"><label for="aa_level_font">حجم الرقم داخلها</label><input class="aa-range" id="aa_level_font" type="range" min="7" max="18" step="1" value="<?php echo $levelSettings['level_font']; ?>"><span id="aa_level_font_value" class="aa-range-value"><?php echo $levelSettings['level_font']; ?> px</span></div>
                <div class="aa-frame-preview" id="aa_level_preview">
                    <img class="aa-preview-avatar" src="default_images/avatar/default_male.png" alt="">
                    <img class="aa-preview-frame" src="addons/AA_photo_frame/files/frame/<?php echo rawurlencode(count(aaFrameList()) ? aaFrameList()[0] : 'dragon.webp'); ?>" alt="">
                    <span class="aa-preview-level" id="aa_preview_level_badge">12</span>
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
            $('#aa-photo-grid').load('addons/AA_photo_frame/system/frame_grid.php', {token:utk});
        }else{
            $('#aa_upload_message').text('تعذر رفع الإطار. تحقق من نوع الصورة وحجمها (5 ميجابايت كحد أقصى).');
        }
    },error:function(){ $('#aa_upload_message').text('تعذر الاتصال أثناء رفع الإطار.'); }});
}
function saveAaPhotoFrameRule(frame){
    var rankPlaces = (typeof window.aaCollectRankPlaces === 'function') ? window.aaCollectRankPlaces() : {};
    $.post('addons/AA_photo_frame/system/action.php', {
        save_frame_rule:1, frame_name:frame, rank_places:JSON.stringify(rankPlaces),
        frame_size:$('#aa_frame_size').val(), token:utk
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
    $('#aa_level_x_value').text(x + ' px');
    $('#aa_level_y_value').text(y + ' px');
    $('#aa_level_scale_value').text(Math.round(scale * 100) + '%');
    $('#aa_level_font_value').text(font + ' px');
    $('#aa_preview_level_badge').css({left:'calc(4px + '+x+'px)',top:'calc(4px + '+y+'px)',transform:'scale('+scale+')',transformOrigin:'top left',fontSize:font+'px'});
}
$(function(){ $('#aa_level_x,#aa_level_y,#aa_level_scale,#aa_level_font').on('input change',updateAaLevelPreview); $('#aa_level_enabled').on('change',function(){ $('#aa_preview_level_badge').toggle(this.checked); }); updateAaLevelPreview(); $('#aa_preview_level_badge').toggle($('#aa_level_enabled').is(':checked')); });
function saveAaLevelSettings(){
    $.post('addons/AA_photo_frame/system/action.php', {
        save_level_settings:1,
        level_enabled:$('#aa_level_enabled').is(':checked') ? 1 : 0,
        level_x:$('#aa_level_x').val(), level_y:$('#aa_level_y').val(),
        level_scale:$('#aa_level_scale').val(), level_font:$('#aa_level_font').val(), token:utk
    }, function(response){
        if(response == 1){ $('#aa_level_message').text('تم حفظ موضع وحجم المستوى.'); if(window.AAFrameReloadData) window.AAFrameReloadData(); }
        else $('#aa_level_message').text('تعذر حفظ إعدادات المستوى.');
    });
}
</script>
