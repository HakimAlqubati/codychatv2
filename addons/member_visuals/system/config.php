<?php
$load_addons = 'member_visuals';
require('../../../system/config_addons.php');
require_once __DIR__ . '/helpers.php';

if(!boomRank(100)){
    die();
}

start();
if(!mvEnsureBundledAssets($mysqli)){
    die('تعذر تجهيز الإطار والخامة المرفقين في مكتبة الإضافة. تحقق من وجود الجدول وصلاحيات قاعدة البيانات.');
}

function mvEncode($value){
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
}
function mvH($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function mvRows($type){
    global $mysqli;
    $rows = [];
    $type = escape($type);
    $q = $mysqli->query("SELECT * FROM boom_member_visuals WHERE visual_type = '$type' ORDER BY visual_id DESC");
    if($q){
        while($r = $q->fetch_assoc()){
            $r['places_data'] = json_decode($r['places'] ?? '', true) ?: [];
            $r['sizes_data'] = json_decode($r['sizes'] ?? '', true) ?: [];
            $r['settings_data'] = json_decode($r['settings'] ?? '', true) ?: [];
            $rows[] = $r;
        }
    }
    return $rows;
}

$frameRows = mvRows('frame');
$backgroundRows = mvRows('background');
$backgroundColorRows = mvRows('background_color');
$rankOptions = listRankMember(1);
$placeOptions = [
    'chat' => 'الدردشة العامة',
    'private' => 'الرسائل الخاصة',
    'comments' => 'التعليقات',
    'online' => 'قائمة المتصلين',
    'news' => 'الأخبار',
    'friendwall' => 'حائط الأصدقاء',
    'profile' => 'نافذة الملف الشخصي',
    'message' => 'الرسائل والتنبيهات',
    'commands' => 'الأوامر',
    'categories' => 'التصنيفات',
    'other' => 'بقية مواضع الصور',
];
$assetData = [];
foreach(array_merge($frameRows, $backgroundRows, $backgroundColorRows) as $r){
    $assetSettings = $r['settings_data'];
    $assetColor = trim($assetSettings['color'] ?? '');
    if($assetColor === ''){ $assetColor = '#4a90e2'; }
    $assetData[(string)$r['visual_id']] = [
        'id' => (int)$r['visual_id'],
        'type' => $r['visual_type'],
        'name' => $r['visual_name'],
        'file' => mvAssetUrl($r['visual_file']),
        'color' => $r['visual_type'] === 'background_color' ? $assetColor : '',
        'rank' => (int)$r['target_rank'],
        'active' => (int)$r['is_active'],
        'places' => $r['places_data'],
        'sizes' => $r['sizes_data'],
        'bundled' => (strpos((string)$r['visual_file'], '@') === 0),
    ];
}
$levelRow = null;
$lq = $mysqli->query("SELECT settings FROM boom_member_visuals WHERE visual_type = 'level_badge' ORDER BY visual_id ASC LIMIT 1");
if($lq && $lq->num_rows){
    $lr = $lq->fetch_assoc();
    $levelRow = json_decode($lr['settings'] ?? '', true);
}
$levelDefaults = [
    'size' => 18,
    'radius' => 8,
    'offset_y' => -4,
    'number_color' => '#ffffff',
    'background_opacity' => 40,
];
$levelSettings = array_merge($levelDefaults, is_array($levelRow) ? $levelRow : []);
?>
<?php echo elementTitle('إدارة الإطارات وخلفية بطاقة المتصلين وشارة المستوى', "loadLob('admin/setting_addons.php');"); ?>
<div class="page_full mv_admin" id="mv_admin">
    <div class="page_element">
        <div class="mv_intro">
            <div class="mv_intro_icon"><i class="fa fa-images"></i></div>
            <div><div class="mv_intro_title">إدارة مظهر صور الأعضاء</div><div class="mv_intro_text">جميع الإعدادات هنا للمالك صاحب الرتبة 100 فقط، ولا توجد أي أدوات اختيار أو تحكم للأعضاء.</div></div>
        </div>
        <div class="mv_tabs">
            <button type="button" class="mv_tab active" data-target="mv_frames"><i class="fa fa-border-all"></i> إدارة الإطارات</button>
            <button type="button" class="mv_tab" data-target="mv_backgrounds"><i class="fa fa-panorama"></i> خلفية بطاقة المتصلين</button>
            <button type="button" class="mv_tab" data-target="mv_level"><i class="fa fa-ranking-star"></i> شارة المستوى</button>
        </div>

        <section class="mv_section active" id="mv_frames">
            <div class="mv_section_head"><div><h3>مكتبة الإطارات</h3><p>ارفع الإطارات، ثم افتح الإطار لتحديد الرتبة ومواضع الظهور وحجم الإطار في كل موضع.</p></div>
                <label class="mv_upload_btn"><i class="fa fa-cloud-arrow-up"></i> رفع إطار جديد<input type="file" id="mv_upload_frame" accept="image/*"></label>
            </div>
            <div class="mv_grid" id="mv_frame_grid">
                <?php if(empty($frameRows)){ ?><div class="mv_empty">لا توجد إطارات مرفوعة حتى الآن.</div><?php } ?>
                <?php foreach($frameRows as $r){ ?>
                    <button type="button" class="mv_asset_card" data-id="<?php echo (int)$r['visual_id']; ?>" data-type="frame">
                        <span class="mv_asset_preview"><img src="<?php echo mvH(mvAssetUrl($r['visual_file'])); ?>" alt=""></span>
                        <span class="mv_asset_name"><?php echo mvH($r['visual_name']); ?></span>
                        <span class="mv_asset_meta"><?php echo $r['is_active'] ? 'مفعّل للرتبة ' . (int)$r['target_rank'] : 'غير مثبت'; ?></span>
                    </button>
                <?php } ?>
            </div>
        </section>

        <section class="mv_section" id="mv_backgrounds">
            <div class="mv_section_head"><div><h3>مكتبة خلفيات بطاقة المتصلين</h3><p>تظهر الخلفية خلف بطاقة العضو في قائمة المتصلين فقط، بعد ربطها برتبة محددة.</p></div>
                <label class="mv_upload_btn"><i class="fa fa-cloud-arrow-up"></i> رفع خلفية جديدة<input type="file" id="mv_upload_background" accept="image/*"></label>
            </div>
            <div class="mv_grid" id="mv_background_grid">
                <?php if(empty($backgroundRows)){ ?><div class="mv_empty">لا توجد خلفيات مرفوعة حتى الآن.</div><?php } ?>
                <?php foreach($backgroundRows as $r){ ?>
                    <button type="button" class="mv_asset_card" data-id="<?php echo (int)$r['visual_id']; ?>" data-type="background">
                        <span class="mv_asset_preview"><img src="<?php echo mvH(mvAssetUrl($r['visual_file'])); ?>" alt=""></span>
                        <span class="mv_asset_name"><?php echo mvH($r['visual_name']); ?></span>
                        <span class="mv_asset_meta"><?php echo $r['is_active'] ? 'مفعّل للرتبة ' . (int)$r['target_rank'] : 'غير مثبت'; ?></span>
                    </button>
                <?php } ?>
            </div>
            <div class="mv_color_library_head">
                <div><h3>ألوان وتأثيرات بطاقات المتصلين</h3><p>يدعم أكواد CSS للألوان العادية والشفافة والتدرجات مثل HEX وRGB وHSL وlinear-gradient وradial-gradient، ويمتد التأثير على البطاقة كاملة.</p></div>
                <button type="button" class="mv_upload_btn" id="mv_add_background_color"><i class="fa fa-plus"></i> إضافة لون أو تأثير CSS</button>
            </div>
            <div class="mv_grid" id="mv_background_color_grid">
                <?php if(empty($backgroundColorRows)){ ?><div class="mv_empty">لا توجد أكواد ألوان محفوظة حتى الآن.</div><?php } ?>
                <?php foreach($backgroundColorRows as $r){
                    $colorData = $r['settings_data'];
                    $cardColor = trim($colorData['color'] ?? '');
                    if($cardColor === ''){ $cardColor = '#4a90e2'; }
                    $colorFile = mvAssetUrl($r['visual_file']);
                ?>
                    <button type="button" class="mv_asset_card mv_color_asset_card" data-id="<?php echo (int)$r['visual_id']; ?>" data-type="background_color">
                        <span class="mv_asset_preview mv_color_swatch" data-color="<?php echo mvH($cardColor); ?>" data-file="<?php echo mvH($colorFile); ?>"><b><?php echo mvH(substr($cardColor, 0, 64)); ?></b></span>
                        <span class="mv_asset_name"><?php echo mvH($r['visual_name'] ?: substr($cardColor, 0, 64)); ?></span>
                        <span class="mv_asset_meta"><?php echo $r['is_active'] ? 'مفعّل للرتبة ' . (int)$r['target_rank'] : 'غير مثبت'; ?></span>
                    </button>
                <?php } ?>
            </div>
        </section>

        <section class="mv_section" id="mv_level">
            <div class="mv_section_head"><div><h3>إعدادات شارة المستوى</h3><p>تظهر الشارة فوق الإطار في صور الدردشة العامة فقط، وتستخدم رقم المستوى وأيقونته الأصليين دون تعديل طريقة الاحتساب أو النظام.</p></div></div>
            <div class="mv_level_layout">
                <div class="mv_level_form">
                    <label class="mv_setting"><span>حجم الشارة</span><output id="mv_level_size_out"><?php echo (int)$levelSettings['size']; ?> px</output><input type="range" id="mv_level_size" min="10" max="36" step="1" value="<?php echo (int)$levelSettings['size']; ?>"></label>
                    <label class="mv_setting"><span>استدارة أطراف الشارة</span><output id="mv_level_radius_out"><?php echo (int)$levelSettings['radius']; ?> px</output><input type="range" id="mv_level_radius" min="0" max="24" step="1" value="<?php echo (int)$levelSettings['radius']; ?>"></label>
                    <label class="mv_setting"><span>تحريك الشارة للأعلى والأسفل</span><output id="mv_level_offset_out"><?php echo (int)$levelSettings['offset_y']; ?> px</output><input type="range" id="mv_level_offset" min="-18" max="18" step="1" value="<?php echo (int)$levelSettings['offset_y']; ?>"></label>
                    <label class="mv_setting mv_color_setting"><span>لون رقم المستوى</span><input type="color" id="mv_level_color" value="<?php echo mvH($levelSettings['number_color']); ?>"></label>
                    <label class="mv_setting"><span>شفافية خلفية الشارة</span><output id="mv_level_opacity_out"><?php echo (int)$levelSettings['background_opacity']; ?>%</output><input type="range" id="mv_level_opacity" min="0" max="100" step="1" value="<?php echo (int)$levelSettings['background_opacity']; ?>"></label>
                    <div class="mv_form_actions"><button type="button" class="mv_save_btn" id="mv_save_level"><i class="fa fa-floppy-disk"></i> حفظ إعدادات الشارة</button></div>
                </div>
                <div class="mv_level_preview_wrap"><div class="mv_level_preview_label">معاينة مباشرة</div><div class="mv_level_preview_avatar"><img src="default_images/avatar/default_avatar.png" alt=""><span class="mv_level_preview_badge" id="mv_level_preview_badge"><img src="default_images/icons/level.svg" alt=""><b>25</b></span></div><p>تظهر الشارة أعلى الإطار من الجهة اليسرى.</p></div>
            </div>
        </section>
    </div>
</div>

<div class="mv_modal" id="mv_asset_modal" aria-hidden="true">
    <div class="mv_modal_backdrop" data-mv-close="1"></div>
    <div class="mv_modal_panel back_modal" role="dialog" aria-modal="true">
        <button type="button" class="mv_modal_close" data-mv-close="1"><i class="fa fa-times"></i></button>
        <div class="mv_modal_heading"><h3 id="mv_modal_title">إعداد الإطار</h3><p id="mv_modal_description"></p></div>
        <div class="mv_modal_preview"><img id="mv_modal_image" src="" alt=""><span class="mv_modal_color_preview" id="mv_modal_color_preview"></span><span id="mv_modal_name"></span></div>
        <div class="mv_modal_field"><label for="mv_target_rank">الرتبة التي سيتم تثبيت العنصر لها</label><select id="mv_target_rank"><?php echo $rankOptions; ?></select></div>
        <div class="mv_modal_field mv_color_code_field" id="mv_color_code_wrap" style="display:none"><label for="mv_color_code">كود اللون أو التأثير (CSS)</label><input type="text" id="mv_color_code" maxlength="700" placeholder="#1A2B3C أو rgba(...) أو linear-gradient(...)" autocomplete="off" spellcheck="false"><small>يدعم أكواد CSS للألوان والتدرجات والشفافية والطبقات المتعددة. مثال تأثير كريستالي: linear-gradient(135deg,rgba(255,255,255,.32),rgba(255,255,255,.04) 42%,rgba(0,0,0,.2)),linear-gradient(120deg,#85a9c8,#24384d). أدخل قيمة الخلفية فقط دون وسوم HTML أو تعليمات CSS أخرى.</small></div>
        <div id="mv_frame_places_wrap">
            <div class="mv_modal_subtitle">أماكن ظهور الإطار وحجم كل موضع بصورة مستقلة</div>
            <div class="mv_place_grid">
                <?php foreach($placeOptions as $key => $label){ ?>
                <div class="mv_place_row">
                    <label class="mv_place_check"><input type="checkbox" class="mv_place_enabled" value="<?php echo mvH($key); ?>"><span><?php echo mvH($label); ?></span></label>
                    <label class="mv_place_size"><span>الحجم</span><input type="number" class="mv_size_value" data-place="<?php echo mvH($key); ?>" min="70" max="180" step="5" value="120"><b>%</b></label>
                </div>
                <?php } ?>
            </div>
        </div>
        <div class="mv_modal_actions"><div class="mv_modal_danger_actions"><button type="button" class="mv_delete_btn" id="mv_delete_asset"><i class="fa fa-trash"></i> حذف</button><button type="button" class="mv_cancel_btn" id="mv_unassign_asset" style="display:none"><i class="fa fa-ban"></i> إلغاء التثبيت عن الرتبة</button></div><div><button type="button" class="mv_cancel_btn" data-mv-close="1">إغلاق</button><button type="button" class="mv_save_btn" id="mv_save_asset"><i class="fa fa-check"></i> حفظ وتفعيل</button></div></div>
    </div>
</div>

<script data-cfasync="false">
if(typeof boomAddCss === 'function'){ boomAddCss('addons/member_visuals/files/member_visuals.css'); }
window.mvAssets = <?php echo mvEncode($assetData); ?>;
window.mvRankOptions = <?php echo mvEncode($rankOptions); ?>;
window.mvLevelSettings = <?php echo mvEncode($levelSettings); ?>;
window.mvPlaceLabels = <?php echo mvEncode($placeOptions); ?>;
(function(){
    const root = document.getElementById('mv_admin');
    if(!root) return;
    const $ = (s, c=root) => c.querySelector(s);
    const $$ = (s, c=root) => Array.from(c.querySelectorAll(s));
    let currentAsset = null;
    const modal = document.getElementById('mv_asset_modal');
    const M = s => modal.querySelector(s);
    const MM = s => Array.from(modal.querySelectorAll(s));
    const notify = (msg, ok=true) => { if(ok && typeof callSuccess === 'function') callSuccess(msg); else if(!ok && typeof callError === 'function') callError(msg); else { let box=document.getElementById('mv_operation_notice'); if(!box){box=document.createElement('div');box.id='mv_operation_notice';box.className='mv_operation_notice';document.body.appendChild(box);} box.textContent=msg;box.className='mv_operation_notice '+(ok?'is_success':'is_error');box.style.display='block'; clearTimeout(box._mvTimer);box._mvTimer=setTimeout(()=>{box.style.display='none';},4200); } };
    const reloadConfig = () => { jQuery.post('addons/member_visuals/system/config.php', {}, function(html){ if(typeof loadPageContent === 'function') loadPageContent(html); }); };
    const tokenValue = () => (typeof utk !== 'undefined' ? utk : '');
    async function requestAction(action, values={}, file=null){
        const fd = new FormData(); fd.append('token', tokenValue()); fd.append('mv_action', action);
        Object.keys(values).forEach(k => { if(Array.isArray(values[k])) values[k].forEach(v => fd.append(k+'[]', v)); else fd.append(k, values[k]); });
        if(file) fd.append('visual_file', file);
        const response = await fetch('addons/member_visuals/system/action.php', {method:'POST', body:fd, credentials:'same-origin'});
        const result = await response.json();
        if(!response.ok || !result || !result.success) throw new Error((result && result.message) || 'تعذر تنفيذ العملية');
        return result;
    }
    function showTab(target){
        $$('.mv_tab').forEach(b=>b.classList.toggle('active', b.dataset.target===target));
        $$('.mv_section').forEach(s=>s.classList.toggle('active', s.id===target));
    }
    $$('.mv_tab').forEach(b=>b.addEventListener('click',()=>showTab(b.dataset.target)));
    function assetCard(asset){
        const card=document.createElement('button'); card.type='button'; card.className='mv_asset_card'; card.dataset.id=asset.id; card.dataset.type=asset.type;
        const preview=document.createElement('span'); preview.className='mv_asset_preview';
        if(asset.type==='background_color'){
            preview.classList.add('mv_color_swatch'); paintColorPreview(preview,asset.color,asset.file || '');
            const code=document.createElement('b'); code.textContent=String(asset.color || '').slice(0,64); preview.appendChild(code);
        }
        else {
            const img=document.createElement('img'); img.src=asset.file; img.alt=''; preview.appendChild(img);
        }
        const name=document.createElement('span'); name.className='mv_asset_name'; name.textContent=asset.name;
        const meta=document.createElement('span'); meta.className='mv_asset_meta'; meta.textContent=asset.active ? 'مفعّل للرتبة '+asset.rank : 'غير مثبت';
        card.append(preview,name,meta); return card;
    }
    function addAsset(asset){
        window.mvAssets[String(asset.id)] = asset;
        const grid=document.getElementById(asset.type==='frame'?'mv_frame_grid':(asset.type==='background_color'?'mv_background_color_grid':'mv_background_grid'));
        const empty=grid.querySelector('.mv_empty'); if(empty) empty.remove();
        grid.prepend(assetCard(asset));
    }
    async function upload(type, input){
        if(!input.files || !input.files[0]) return;
        try{ const r=await requestAction('upload',{visual_type:type},input.files[0]); addAsset(r.asset); notify('تم رفع الملف بنجاح'); }
        catch(e){ notify(e.message,false); }
        input.value='';
    }
    $('#mv_upload_frame').addEventListener('change',e=>upload('frame',e.target));
    $('#mv_upload_background').addEventListener('change',e=>upload('background',e.target));
    function paintColorPreview(element, value, image=''){
        const probe=document.createElement('div');
        probe.style.background=String(value || '#4a90e2');
        if(!probe.style.background) probe.style.background='#4a90e2';
        element.style.backgroundColor=probe.style.backgroundColor || 'transparent';
        const layers=[];
        const hasGradient=probe.style.backgroundImage && probe.style.backgroundImage!=='none';
        if(hasGradient) layers.push(probe.style.backgroundImage);
        if(image && hasGradient) layers.push('url(\"'+String(image).replace(/\"/g,'%22')+'\")');
        element.style.backgroundImage=layers.length ? layers.join(', ') : 'none';
        element.style.backgroundSize='cover';
        element.style.backgroundPosition='center';
        if(element.id==='mv_modal_color_preview') element.textContent=String(value || '#4a90e2').slice(0,64);
    }
    function setColorModalPreview(color, image=''){
        paintColorPreview(M('#mv_modal_color_preview'), color, image);
    }
    function validCssBackground(value){
        value=String(value || '').trim();
        if(!value || value.length>700 || /[\x00-\x1F\x7F<>{};"'`\\]/.test(value) || /(?:url|var|env|attr|expression|javascript|behavior|binding|image-set|cross-fade|paint)\s*\(/i.test(value)) return false;
        const probe=document.createElement('div');
        probe.style.background=value;
        return !!probe.style.background;
    }
    function openAsset(id){
        const item=window.mvAssets[String(id)]; if(!item) return;
        currentAsset=item; M('#mv_delete_asset').style.display=item.bundled?'none':''; M('#mv_unassign_asset').style.display=(item.active && (item.type==='frame' || item.type==='background_color'))?'':'none';
        const frame=item.type==='frame', colorAsset=item.type==='background_color';
        M('#mv_modal_image').style.display=colorAsset?'none':'block';
        M('#mv_modal_image').src=item.file || '';
        M('#mv_modal_color_preview').style.display=colorAsset?'flex':'none';
        M('#mv_modal_name').textContent=item.name;
        M('#mv_target_rank').value=String(item.rank || 1);
        M('#mv_frame_places_wrap').style.display=frame?'block':'none';
        M('#mv_color_code_wrap').style.display=colorAsset?'flex':'none';
        M('#mv_modal_title').textContent=frame?'إعداد الإطار':(colorAsset?'إعداد لون أو تأثير بطاقة المتصلين':'إعداد خلفية بطاقة المتصلين');
        M('#mv_modal_description').textContent=frame?'حدد الرتبة والمواضع، ثم اضبط حجم الإطار في كل موضع.':(colorAsset?'أدخل قيمة CSS صالحة؛ يمكن أن تكون لوناً عادياً أو شفافاً أو تدرجاً، ثم حدد الرتبة.':'حدد الرتبة التي ستظهر خلف بطاقاتها هذه الخلفية.');
        M('#mv_color_code').value=colorAsset?(item.color || '#4a90e2'):'';
        if(colorAsset) setColorModalPreview(item.color || '#4a90e2', item.file || '');
        MM('.mv_place_enabled').forEach(ch=>ch.checked=!!(item.places && item.places[ch.value]));
        MM('.mv_size_value').forEach(inp=>{ const value=item.sizes && item.sizes[inp.dataset.place]; inp.value=value || 120; });
        modal.classList.add('open'); modal.setAttribute('aria-hidden','false');
    }
    function openNewColor(){
        currentAsset={id:0,type:'background_color',name:'لون جديد',file:'',color:'',rank:1,active:0};
        M('#mv_modal_image').style.display='none'; M('#mv_modal_color_preview').style.display='flex';
        M('#mv_modal_name').textContent='كود لون جديد'; M('#mv_target_rank').value='1';
        M('#mv_frame_places_wrap').style.display='none'; M('#mv_color_code_wrap').style.display='flex';
        M('#mv_modal_title').textContent='إضافة لون أو تأثير لبطاقة المتصلين';
        M('#mv_modal_description').textContent='أدخل أي قيمة خلفية CSS صالحة وحدد الرتبة؛ سيغطي اللون أو التدرج كامل البطاقة.';
        M('#mv_color_code').value=''; setColorModalPreview('#4a90e2');
        M('#mv_delete_asset').style.display='none'; M('#mv_unassign_asset').style.display='none';
        modal.classList.add('open'); modal.setAttribute('aria-hidden','false');
    }
    $('#mv_add_background_color').addEventListener('click',openNewColor);
    M('#mv_color_code').addEventListener('input',()=>setColorModalPreview(M('#mv_color_code').value.trim(), currentAsset && currentAsset.file ? currentAsset.file : ''));
    $$('.mv_color_asset_card').forEach(card=>{
        const swatch=card.querySelector('.mv_color_swatch');
        if(swatch) paintColorPreview(swatch,swatch.dataset.color || '#4a90e2',swatch.dataset.file || '');
    });
    root.addEventListener('click',e=>{const card=e.target.closest('.mv_asset_card'); if(card) openAsset(card.dataset.id);});
    $$('[data-mv-close]',modal).forEach(el=>el.addEventListener('click',closeModal));
    function closeModal(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');}
    M('#mv_save_asset').addEventListener('click',async()=>{
        if(!currentAsset) return;
        const values={id:currentAsset.id,rank:M('#mv_target_rank').value};
        if(currentAsset.type==='background_color'){
            values.color=M('#mv_color_code').value.trim();
            if(!validCssBackground(values.color)){notify('أدخل كود لون أو تدرج CSS صالحاً. أمثلة: #1A2B3C أو rgba(20,40,60,.7) أو linear-gradient(135deg,#222,#777).',false);return;}
        }
        if(currentAsset.type==='frame'){
            const places={}; const sizes={};
            MM('.mv_place_enabled').forEach(ch=>{if(ch.checked) places[ch.value]=1;});
            MM('.mv_size_value').forEach(inp=>{sizes[inp.dataset.place]=Math.max(70,Math.min(180,parseInt(inp.value,10)||120));});
            values.places=JSON.stringify(places); values.sizes=JSON.stringify(sizes);
            if(Object.keys(places).length===0){notify('حدد موضع ظهور واحداً على الأقل',false);return;}
        }
        try{
            const saveAction=currentAsset.type==='frame'?'save_frame':(currentAsset.type==='background_color'?'save_background_color':'save_background');
            const r=await requestAction(saveAction,values);
            const wasNew=!currentAsset.id;
            Object.assign(currentAsset,r.asset);
            window.mvAssets[String(currentAsset.id)]=currentAsset;
            $$('.mv_asset_card[data-type="'+currentAsset.type+'"]').forEach(card=>{
                const other=window.mvAssets[String(card.dataset.id)];
                if(other && other.id!==currentAsset.id && other.rank===currentAsset.rank){other.active=0; card.querySelector('.mv_asset_meta').textContent='غير مثبت';}
            });
            let card=root.querySelector('.mv_asset_card[data-id="'+currentAsset.id+'"]');
            if(wasNew){addAsset(currentAsset); card=root.querySelector('.mv_asset_card[data-id="'+currentAsset.id+'"]');}
            else if(card){
                const previewCard=card.querySelector('.mv_asset_preview');
                if(currentAsset.type==='background_color'){paintColorPreview(previewCard,currentAsset.color,currentAsset.file || ''); const code=previewCard.querySelector('b'); if(code) code.textContent=String(currentAsset.color || '').slice(0,64); card.querySelector('.mv_asset_name').textContent=currentAsset.name;}
            }
            if(card){card.querySelector('.mv_asset_meta').textContent='مفعّل للرتبة '+currentAsset.rank;}
            M('#mv_delete_asset').style.display=currentAsset.bundled?'none':''; M('#mv_unassign_asset').style.display=(currentAsset.active && (currentAsset.type==='frame' || currentAsset.type==='background_color'))?'':'none';
            notify(currentAsset.type==='frame'?'تم حفظ الإعدادات وتفعيل الإطار للرتبة المحددة.':(currentAsset.type==='background_color'?'تم حفظ اللون وتفعيله على بطاقة الرتبة المحددة.':'تم حفظ الخلفية وتفعيلها للرتبة المحددة.')); closeModal();
        }
        catch(e){notify(e.message,false);}
    });
    M('#mv_unassign_asset').addEventListener('click',async()=>{
        if(!currentAsset || !currentAsset.id || !currentAsset.active || !['frame','background_color'].includes(currentAsset.type)) return;
        const kind=currentAsset.type==='frame'?'الإطار':'اللون';
        if(!confirm('هل تريد إلغاء تثبيت '+kind+' عن الرتبة المحددة؟ سيبقى العنصر محفوظاً في المكتبة ويمكن تفعيله لاحقاً.')) return;
        try{
            const result=await requestAction('unassign',{id:currentAsset.id});
            Object.assign(currentAsset,result.asset);
            window.mvAssets[String(currentAsset.id)]=currentAsset;
            const card=root.querySelector('.mv_asset_card[data-id="'+currentAsset.id+'"]');
            if(card){const meta=card.querySelector('.mv_asset_meta');if(meta)meta.textContent='غير مثبت';}
            M('#mv_unassign_asset').style.display='none';
            notify(result.message || ('تم إلغاء تثبيت '+kind+' عن الرتبة.'));
            closeModal();
        }
        catch(e){notify(e.message || 'فشل إلغاء التثبيت.',false);}
    });
    M('#mv_delete_asset').addEventListener('click',async()=>{
        if(!currentAsset || !currentAsset.id || currentAsset.bundled || !confirm('هل تريد حذف هذا العنصر نهائياً من المكتبة؟')) return;
        try{await requestAction('delete',{id:currentAsset.id}); const card=root.querySelector('.mv_asset_card[data-id="'+currentAsset.id+'"]'); if(card) card.remove(); delete window.mvAssets[String(currentAsset.id)]; M('#mv_delete_asset').style.display=''; closeModal(); notify('تم حذف العنصر');}
        catch(e){notify(e.message,false);}
    });
    const levelControls={size:$('#mv_level_size'),radius:$('#mv_level_radius'),offset:$('#mv_level_offset'),color:$('#mv_level_color'),opacity:$('#mv_level_opacity')};
    const preview=$('#mv_level_preview_badge');
    function refreshLevelPreview(){
        const size=+levelControls.size.value, radius=+levelControls.radius.value, offset=+levelControls.offset.value, opacity=+levelControls.opacity.value;
        $('#mv_level_size_out').textContent=size+' px'; $('#mv_level_radius_out').textContent=radius+' px'; $('#mv_level_offset_out').textContent=offset+' px'; $('#mv_level_opacity_out').textContent=opacity+'%';
        preview.style.fontSize=(size*.56)+'px'; preview.style.height=size+'px'; preview.style.borderRadius=radius+'px'; preview.style.top=offset+'px'; preview.style.color=levelControls.color.value;
        preview.style.backgroundColor='rgba(100,100,100,'+(opacity/100)+')'; preview.querySelector('img').style.width=(size*.72)+'px';
    }
    Object.values(levelControls).forEach(el=>el.addEventListener('input',refreshLevelPreview)); refreshLevelPreview();
    $('#mv_save_level').addEventListener('click',async()=>{
        try{await requestAction('save_level',{size:levelControls.size.value,radius:levelControls.radius.value,offset_y:levelControls.offset.value,number_color:levelControls.color.value,background_opacity:levelControls.opacity.value}); notify('تم حفظ إعدادات شارة المستوى');}
        catch(e){notify(e.message,false);}
    });
})();
</script>
<?php echo boomPage(clean()); ?>
