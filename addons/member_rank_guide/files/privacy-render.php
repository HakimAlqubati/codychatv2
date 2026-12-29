<?php
if (!function_exists('rmgPrivacyTxt')) {
function rmgPrivacyTxt($value, $lang='ar') {
    if (is_array($value)) {
        $v = trim((string)($value[$lang] ?? ''));
        if ($v === '' && $lang === 'en' && !empty($GLOBALS['rmgPrivacyAutoEnglish'])) $v = trim((string)($value['ar'] ?? ''));
        elseif ($v === '' && $lang !== 'en') $v = trim((string)($value['ar'] ?? ''));
        return rmgEsc($v);
    }
    return rmgEsc($value ?? '');
}}
if (!function_exists('rmgPrivacyIcon')) {
function rmgPrivacyIcon($name) {
    $icons = array('ban','shield','flag','userBlock','idCard','chat','phone','camera','gears','userShield','server','handStop','scale','lock','clock','userX','heartShield','headset','child','userSlash','buildingShield','user','at','send','trash','check');
    $name = in_array($name, $icons, true) ? $name : 'shield';
    $map = array('userBlock'=>'user-lock','idCard'=>'id-card','userShield'=>'user-shield','handStop'=>'hand','heartShield'=>'shield-heart','userX'=>'user-xmark','userSlash'=>'user-slash','buildingShield'=>'building-shield');
    $fa = isset($map[$name]) ? $map[$name] : strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $name));
    return '<i class="fa fa-' . rmgEsc($fa) . '" aria-hidden="true"></i>';
}}
if (!function_exists('rmgPrivacyAssetUrl')) {
function rmgPrivacyAssetUrl($name) {
    $name = rmgVerificationAssetName($name);
    $draft = !empty($GLOBALS['rmgPrivacyPreviewMode']) && function_exists('canManageAddons') && canManageAddons() ? '&draft=1' : '';
    return $name !== '' ? 'addons/member_rank_guide/files/privacy-asset.php?f=' . rawurlencode($name) . $draft : '';
}}
if (!function_exists('rmgPrivacyNav')) {
function rmgPrivacyNav($route, $title, $desc, $icon, $tone, $lang) {
    $url = 'addons/member_rank_guide/system/privacy.php?view=' . rawurlencode($route);
    return '<a class="rmg-p-nav boom_request" data-rmg-launch="1" data-boom="' . rmgEsc($url) . '" href="#"><span class="rmg-p-sq ' . rmgEsc($tone) . '">' . rmgPrivacyIcon($icon) . '</span><span class="rmg-p-nav-text"><b>' . rmgPrivacyTxt($title,$lang) . '</b><small>' . rmgPrivacyTxt($desc,$lang) . '</small></span><i class="fa fa-chevron-left rmg-p-arrow"></i></a>';
}}
if (!function_exists('rmgPrivacyRenderList')) {
function rmgPrivacyRenderList($items, $lang) {
    $items = array_values(array_filter((array)$items, function($x){ return (!array_key_exists('enabled',$x) || !empty($x['enabled'])) && rmgRankAllowed($x['allowed_ranks'] ?? ''); }));
    usort($items, function($a,$b){ return (int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0); });
    if (!$items) return '';
    $out = '<div class="rmg-p-list">'; $n = 0;
    foreach ($items as $item) {
        if ($n++) $out .= '<div class="rmg-p-divider"></div>';
        $imageName = $lang === 'en' ? ($item['image_en'] ?? '') : ($item['image_ar'] ?? ''); if ($imageName === '') $imageName = $item['image'] ?? ''; $image = rmgPrivacyAssetUrl($imageName);
        $iconSize = (int)rmgClamp($item['icon_size'] ?? 18, 8, 72, 18);
        $out .= '<div class="rmg-p-item"><span class="rmg-p-sq ' . rmgEsc($item['tone'] ?? 'sq-violet') . '" style="font-size:' . $iconSize . 'px">';
        $out .= $image ? '<img loading="lazy" decoding="async" fetchpriority="low" src="' . rmgEsc($image) . '" alt="" draggable="false">' : rmgPrivacyIcon($item['icon'] ?? 'shield');
        $out .= '</span><span class="rmg-p-item-text"><b>' . rmgPrivacyTxt($item['title'] ?? '',$lang) . '</b><small>' . rmgPrivacyTxt($item['desc'] ?? '',$lang) . '</small></span></div>';
    }
    return $out . '</div>';
}}
if (!function_exists('rmgPrivacyRenderSteps')) {
function rmgPrivacyRenderSteps($steps, $lang, $maxHeight) {
    $steps = array_values(array_filter((array)$steps, function($x){
        return is_array($x) && (!array_key_exists('enabled',$x) || !empty($x['enabled'])) && rmgRankAllowed($x['allowed_ranks'] ?? '');
    }));
    usort($steps, function($a,$b){ return (int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0); });
    $out = '<div class="rmg-p-steps">';
    foreach ($steps as $step) {
        $title = rmgPrivacyTxt($step['title'] ?? '',$lang);
        $desc = rmgPrivacyTxt($step['desc'] ?? '',$lang);
        $imageName = $lang === 'en' ? ($step['image_en'] ?? '') : ($step['image_ar'] ?? '');
        if ($imageName === '') $imageName = $step['image_ar'] ?? $step['image_en'] ?? '';
        $url = rmgPrivacyAssetUrl($imageName);
        if ($url === '' && trim(strip_tags($title)) === '' && trim(strip_tags($desc)) === '') continue;
        $fit = ($step['image_fit'] ?? 'contain') === 'cover' ? 'cover' : 'contain';
        $out .= '<article class="rmg-p-step">';
        if ($url) {
            $out .= '<div class="rmg-p-step-image" style="max-height:' . (int)$maxHeight . 'px"><img loading="lazy" decoding="async" fetchpriority="low" src="' . rmgEsc($url) . '" alt="' . $title . '" style="object-fit:' . $fit . '" draggable="false" oncontextmenu="return false"></div>';
        }
        if (trim(strip_tags($title)) !== '' || trim(strip_tags($desc)) !== '') {
            $out .= '<div class="rmg-p-step-caption"><span class="rmg-p-step-num">' . (int)($step['num'] ?? 1) . '</span><span>';
            if (trim(strip_tags($title)) !== '') $out .= '<b>' . $title . '</b>';
            if (trim(strip_tags($desc)) !== '') $out .= '<small>' . $desc . '</small>';
            $out .= '</span></div>';
        }
        $out .= '</article>';
    }
    return $out . '</div>';
}}
if (!function_exists('rmgRenderPrivacyPage')) {
function rmgRenderPrivacyPage($module, $view, $profile = array()) {
    $GLOBALS['rmgPrivacyAutoEnglish'] = !empty($module['auto_english']);
    $pages = isset($module['pages']) && is_array($module['pages']) ? $module['pages'] : array();
    if (!isset($pages[$view])) $view = 'privacy';
    $page = $pages[$view]; $lang = isset($_GET['lang']) && in_array($_GET['lang'], array('ar','en'), true) ? $_GET['lang'] : ((($module['default_language'] ?? 'ar') === 'en') ? 'en' : 'ar');
    $rtl = $lang === 'ar'; $dir = $rtl ? 'rtl' : 'ltr';
    $design = isset($module['design']) ? $module['design'] : array();
    $maxWidth = (int)rmgClamp($design['max_width'] ?? 740, 320, 1200, 740);
    $maxImage = (int)rmgClamp($design['step_image_max_height'] ?? 360, 100, 900, 360);
    $animationMs = !empty($design['animation_enabled']) ? (int)rmgClamp($design['animation_ms'] ?? 220, 0, 1200, 220) : 0;
    $animationCss = $animationMs > 0 ? 'animation:rpViewIn ' . number_format($animationMs / 1000, 3, '.', '') . 's cubic-bezier(.22,1,.36,1) both' : 'animation:none';
    $title = $page['title'] ?? array('ar'=>'','en'=>'');
    $badgeText = $page['badge_text'] ?? array('ar'=>'','en'=>'');
    if ($view === 'privacy' && !empty($module['show_update_date']) && trim((string)($module['last_updated'] ?? '')) !== '') {
        $badgeText = array('ar'=>'آخر تحديث: ' . (string)$module['last_updated'], 'en'=>'Last updated: ' . (string)($module['last_updated_en'] ?? $module['last_updated']));
    }
    $path = 'addons/member_rank_guide/system/privacy.php?view=';
    $close = '<button type="button" class="rmg-p-close rmg-privacy-close" aria-label="إغلاق"><i class="fa fa-xmark"></i></button>';
    $deleteModalHtml = '';
    $out = '<div class="rmg-privacy-page" dir="' . $dir . '" data-rmg-privacy-page="' . rmgEsc($view) . '" data-rmg-privacy-lang="' . $lang . '" style="--rp-bg:' . rmgEsc(rmgValidColor($design['background'] ?? '#f4f5fa')) . ';--rp-surface:' . rmgEsc(rmgValidColor($design['surface'] ?? '#ffffff')) . ';--rp-text:' . rmgEsc(rmgValidColor($design['text'] ?? '#181a24')) . ';--rp-muted:' . rmgEsc(rmgValidColor($design['muted'] ?? '#686d82')) . ';--rp-accent:' . rmgEsc(rmgValidColor($design['accent'] ?? '#6d28d9')) . ';--rp-radius:' . (int)($design['radius'] ?? 14) . 'px;--rp-icon-box:' . (int)($design['icon_box'] ?? 36) . 'px;--rp-page-pad:' . (int)($design['page_padding'] ?? 16) . 'px;--rp-section-gap:' . (int)($design['section_gap'] ?? 16) . 'px;--rp-body-size:' . (int)($design['body_size'] ?? 13) . 'px;--rp-title-size:' . (int)($design['title_size'] ?? 18) . 'px;--rp-heading-size:' . (int)($design['heading_size'] ?? 14) . 'px;--rp-line-height:' . rmgClamp($design['line_height'] ?? 1.6,1.2,2.4,1.6) . ';--rp-mobile-width:' . (int)($design['mobile_width'] ?? 480) . 'px;max-width:' . $maxWidth . 'px">';
    $out .= '<style>
.rmg-privacy-page{position:relative;font-family:RMGAlmarai,system-ui,sans-serif;background:var(--rp-bg);color:var(--rp-text);width:100%;height:100%;min-height:0;max-height:100%;margin:0 auto;padding:0;display:flex;flex-direction:column;overflow:hidden;box-sizing:border-box;-webkit-tap-highlight-color:transparent;' . $animationCss . '}
.rmg-privacy-page *{box-sizing:border-box}.rmg-privacy-page .rmg-p-header{height:54px;min-height:54px;flex:0 0 54px;display:flex;align-items:center;justify-content:space-between;padding:0 16px;background:rgba(255,255,255,.96);border-bottom:1px solid rgba(226,230,243,.8);box-shadow:0 3px 14px -5px rgba(24,28,50,.05);position:relative;z-index:2}
.rmg-privacy-page .rmg-p-header h1{font-size:var(--rp-title-size);font-weight:800;margin:0;letter-spacing:-.02em}.rmg-privacy-page .rmg-p-close{width:36px;height:36px;border-radius:10px;border:1px solid rgba(226,230,243,.8);background:#f1f2f7;color:#3f4459;display:flex;align-items:center;justify-content:center;cursor:pointer}
.rmg-privacy-page .rmg-p-main{width:100%;max-width:var(--rp-mobile-width);flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;margin:0 auto;padding:14px var(--rp-page-pad) 28px}.rmg-privacy-page .rmg-p-controls{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:14px}
.rmg-privacy-page .rmg-p-lang{display:inline-flex;padding:2px;border-radius:10px;background:#eaecef;border:1px solid #e2e8f0}.rmg-privacy-page .rmg-p-lang a{border:0;background:transparent;border-radius:8px;padding:4px 13px;font:700 12px RMGAlmarai;cursor:pointer;color:#686d82;text-decoration:none}.rmg-privacy-page .rmg-p-lang a.is-active{background:#fff;color:#181a24;box-shadow:0 1px 4px #0001}
.rmg-privacy-page .rmg-p-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:7px;background:linear-gradient(180deg,#f3eeff,#e8dffe);border:1px solid #ddd2fc;color:#5b21b6;box-shadow:0 3px 10px -2px #6d28d922;font-size:12px;font-weight:800}
.rmg-privacy-page .rmg-p-intro{font-size:var(--rp-body-size);line-height:var(--rp-line-height);color:#454a60;padding:0 2px;margin:0 0 12px}.rmg-privacy-page .rmg-p-section{margin-bottom:var(--rp-section-gap)}.rmg-privacy-page .rmg-p-section h2{font-size:var(--rp-heading-size);font-weight:800;color:#7b8198;margin:0 2px 6px}
.rmg-privacy-page .rmg-p-list,.rmg-privacy-page .rmg-p-card{background:linear-gradient(180deg,#fff,#fcfcfe);border-radius:var(--rp-radius);box-shadow:0 8px 22px -6px rgba(24,28,50,.055),0 2px 8px -2px rgba(24,28,50,.03),0 0 0 1px rgba(24,28,50,.04);overflow:hidden}
.rmg-privacy-page .rmg-p-item{padding:10px 14px;display:flex;align-items:center;gap:12px;min-width:0}.rmg-privacy-page .rmg-p-sq{width:var(--rp-icon-box);height:var(--rp-icon-box);min-width:var(--rp-icon-box);border-radius:10px;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1px solid rgba(24,28,50,.07);box-shadow:inset 0 1px 0 #fff;transition:transform .18s}.rmg-privacy-page .rmg-p-item:hover .rmg-p-sq{transform:scale(1.05)}.rmg-privacy-page .rmg-p-sq img{width:100%;height:100%;object-fit:contain;pointer-events:none}
.rmg-privacy-page .sq-rose{background:linear-gradient(180deg,#fff1f3,#ffe0e6);color:#e11d48}.rmg-privacy-page .sq-violet{background:linear-gradient(180deg,#f5f2ff,#e7dfff);color:#6d28d9}.rmg-privacy-page .sq-amber{background:linear-gradient(180deg,#fffbeb,#fdecc8);color:#d97706}.rmg-privacy-page .sq-sky{background:linear-gradient(180deg,#eff8ff,#d8ecff);color:#0284c7}.rmg-privacy-page .sq-indigo{background:linear-gradient(180deg,#eef2ff,#dce4ff);color:#4f46e5}.rmg-privacy-page .sq-teal{background:linear-gradient(180deg,#f0fdfa,#c8f9ef);color:#0d9488}.rmg-privacy-page .sq-emerald{background:linear-gradient(180deg,#ecfdf5,#ccf7e1);color:#059669}.rmg-privacy-page .sq-slate{background:linear-gradient(180deg,#f8fafc,#e2e8f0);color:#475569}
.rmg-privacy-page .rmg-p-item-text,.rmg-privacy-page .rmg-p-nav-text{display:flex;flex:1;min-width:0;flex-direction:column;gap:2px}.rmg-privacy-page .rmg-p-item-text b,.rmg-privacy-page .rmg-p-nav-text b{font-size:var(--rp-heading-size);font-weight:800;line-height:1.35}.rmg-privacy-page .rmg-p-item-text small,.rmg-privacy-page .rmg-p-nav-text small{font-size:12.5px;line-height:1.45;color:#686d82}.rmg-privacy-page .rmg-p-divider{height:1px;margin:0 14px;background:linear-gradient(90deg,#e2e6f31a,#e2e6f3e6,#e2e6f31a)}
.rmg-privacy-page .rmg-p-alert{padding:10px 14px;border-radius:14px;background:linear-gradient(180deg,#fff1f3,#ffe7ec);border:1px solid #fecdd3;display:flex;align-items:center;gap:10px;color:#9f1239;font-size:12.5px;font-weight:800;line-height:1.5;margin-top:10px}
.rmg-privacy-page .rmg-p-nav{padding:10px 14px;display:flex;align-items:center;gap:12px;color:inherit;text-decoration:none}.rmg-privacy-page .rmg-p-nav+.rmg-p-nav{border-top:1px solid #e2e6f3}.rmg-privacy-page .rmg-p-arrow{color:#9ca3af;font-size:12px}.rmg-privacy-page .rmg-p-nav:hover{background:#faf9fe}.rmg-privacy-page .rmg-p-steps{display:grid;grid-template-columns:1fr;gap:14px}.rmg-privacy-page .rmg-p-step{background:#fff;border-radius:14px;padding:14px;box-shadow:0 8px 22px -6px rgba(24,28,50,.055),0 2px 8px -2px rgba(24,28,50,.03),0 0 0 1px rgba(24,28,50,.04);display:flex;flex-direction:column;gap:12px}
.rmg-privacy-page .rmg-p-step-image{width:100%;aspect-ratio:9/14;max-height:' . $maxImage . 'px;border-radius:12px;background:#eef0f8;border:1px solid rgba(24,28,50,.06);overflow:hidden;display:flex;align-items:center;justify-content:center}.rmg-privacy-page .rmg-p-step-image img{width:100%;height:100%;display:block;user-select:none;-webkit-user-drag:none;pointer-events:none}.rmg-privacy-page .rmg-p-step-placeholder{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#7b8198;font-weight:800}.rmg-privacy-page .rmg-p-step-placeholder strong{font-size:24px;color:#6d28d9}.rmg-privacy-page .rmg-p-step-placeholder span{font-size:12px}.rmg-privacy-page .rmg-p-step-caption{display:flex;align-items:center;gap:12px}.rmg-privacy-page .rmg-p-step-caption>span:last-child{display:flex;flex-direction:column;gap:3px;min-width:0}.rmg-privacy-page .rmg-p-step-caption b{font-size:14px;font-weight:800}.rmg-privacy-page .rmg-p-step-caption small{font-size:12.5px;color:#686d82;line-height:1.45}.rmg-privacy-page .rmg-p-step-num{width:32px;height:32px;min-width:32px;border-radius:10px;background:linear-gradient(180deg,#7c3aed,#5b21b6);color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;box-shadow:0 4px 10px #6d28d94d}
.rmg-privacy-page .rmg-p-contact-field{padding:10px 14px;display:flex;align-items:center;gap:12px}.rmg-privacy-page .rmg-p-contact-field label{display:block;font-size:11px;font-weight:800;color:#7b8198}.rmg-privacy-page .rmg-p-contact-field input,.rmg-privacy-page .rmg-p-contact-field textarea{width:100%;border:0;outline:0;background:transparent;color:#181a24;font:700 14px RMGAlmarai}.rmg-privacy-page .rmg-p-contact-field input[readonly]{opacity:.8}.rmg-privacy-page .rmg-p-button{border:0;width:100%;padding:11px 18px;border-radius:10px;background:linear-gradient(180deg,#6d28d9,#4c1d95);color:#fff;font:800 14px RMGAlmarai;display:flex;justify-content:center;align-items:center;gap:8px;box-shadow:0 8px 18px -4px #5b21b666;cursor:pointer}.rmg-privacy-page .rmg-p-button:disabled{opacity:.65}.rmg-privacy-page .rmg-p-delete-status{display:flex;align-items:center;gap:9px;padding:10px 13px;border-radius:12px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;font-size:12px;line-height:1.5;font-weight:800;margin:0 0 12px}.rmg-privacy-page .rmg-p-delete-status.is-pending{background:#fff1f2;border-color:#fecdd3;color:#9f1239}.rmg-privacy-page .rmg-p-delete-modal{position:absolute;inset:0;z-index:999999;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.58);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}.rmg-privacy-page .rmg-p-delete-modal.is-open{display:flex}.rmg-privacy-page .rmg-p-delete-dialog{width:min(100%,420px);max-height:min(90vh,560px);overflow:auto;background:#fff;border-radius:18px;padding:20px;box-shadow:0 24px 70px #0f172a44;border:1px solid #e9eaf2;animation:rpModalIn .18s ease-out both}.rmg-privacy-page .rmg-p-delete-dialog-head{display:flex;align-items:center;gap:12px;margin-bottom:12px}.rmg-privacy-page .rmg-p-delete-dialog-icon{width:42px;height:42px;flex:0 0 42px;border-radius:13px;background:linear-gradient(180deg,#fff1f2,#ffe4e6);color:#e11d48;display:flex;align-items:center;justify-content:center;font-size:18px}.rmg-privacy-page .rmg-p-delete-dialog h3{font-size:16px;font-weight:900;margin:0;color:#181a24}.rmg-privacy-page .rmg-p-delete-dialog .rmg-p-delete-sub{font-size:11px;color:#8b91a5;font-weight:800;margin-top:3px}.rmg-privacy-page .rmg-p-delete-dialog p{font-size:12.5px;line-height:1.7;color:#646b80;margin:8px 0 16px}.rmg-privacy-page .rmg-p-delete-dialog label{display:block;font-size:12px;font-weight:800;color:#454a60;margin:0 0 7px}.rmg-privacy-page .rmg-p-delete-dialog input{display:block;width:100%;height:44px;border:1px solid #dfe3ee;border-radius:10px;background:#f9fafc;padding:0 12px;font:700 14px RMGAlmarai;color:#181a24;outline:none;direction:ltr;text-align:left}.rmg-privacy-page .rmg-p-delete-dialog input:focus{border-color:#8b5cf6;box-shadow:0 0 0 3px #8b5cf622}.rmg-privacy-page .rmg-p-delete-actions{display:flex;gap:9px;margin-top:16px}.rmg-privacy-page .rmg-p-delete-actions button{min-height:42px;flex:1;border:0;border-radius:10px;font:800 12px RMGAlmarai;cursor:pointer}.rmg-privacy-page .rmg-p-delete-confirm{background:linear-gradient(180deg,#e11d48,#be123c);color:#fff;box-shadow:0 5px 14px #e11d4830}.rmg-privacy-page .rmg-p-delete-confirm.is-undo{background:linear-gradient(180deg,#059669,#047857);box-shadow:0 5px 14px #05966930}.rmg-privacy-page .rmg-p-delete-cancel{background:#f1f3f8;color:#4b5563}.rmg-privacy-page .rmg-p-delete-feedback{min-height:18px;margin-top:10px;font-size:11px;font-weight:800;color:#be123c}.rmg-privacy-page .rmg-p-delete-feedback.is-success{color:#047857}@keyframes rpModalIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}.rmg-privacy-page .rmg-p-footer-note{padding:10px 14px;border-radius:14px;background:linear-gradient(180deg,#ecfdf5,#d1fae5);border:1px solid #a7f3d0;color:#065f46;font-size:12px;font-weight:800;line-height:1.5;display:flex;gap:10px;align-items:center}
@keyframes rpViewIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
@media(min-width:640px){.rmg-privacy-page .rmg-p-main{max-width:740px}.rmg-privacy-page .rmg-p-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(prefers-reduced-motion:reduce){.rmg-privacy-page,.rmg-privacy-page *{animation:none!important;transition:none!important}}
</style>';
    $out .= '<header class="rmg-p-header"><h1>' . rmgPrivacyTxt($title,$lang) . '</h1>' . $close . '</header><main class="rmg-p-main">';
    $out .= '<div class="rmg-p-controls"><div class="rmg-p-lang"><a class="boom_request rmg-privacy-nav ' . ($lang==='ar'?'is-active':'') . '" data-rmg-launch="1" data-boom="addons/member_rank_guide/system/privacy.php?view=' . rmgEsc($view) . '&amp;lang=ar" href="#">عربي</a><a class="boom_request rmg-privacy-nav ' . ($lang==='en'?'is-active':'') . '" data-rmg-launch="1" data-boom="addons/member_rank_guide/system/privacy.php?view=' . rmgEsc($view) . '&amp;lang=en" href="#">EN</a></div><span class="rmg-p-pill">' . rmgPrivacyIcon($view==='privacy'?'calendar':($view==='contact'?'headset':($view==='child'?'shieldCheck':'userX'))) . '<span>' . rmgPrivacyTxt($badgeText,$lang) . '</span></span></div>';
    if ($view === 'privacy') {
        $out .= '<p class="rmg-p-intro">' . rmgPrivacyTxt($page['intro'] ?? '',$lang) . '</p>';
        $policySections = array_values(array_filter((array)($page['sections'] ?? array()), function($x){ return (!array_key_exists('enabled',$x) || !empty($x['enabled'])) && rmgRankAllowed($x['allowed_ranks'] ?? ''); }));
        usort($policySections, function($a,$b){ return (int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0); });
        foreach ($policySections as $section) {
            $listHtml = rmgPrivacyRenderList($section['items'] ?? array(),$lang);
            $alertText = $section['alert'] ?? array();
            $alertVisible = is_array($alertText) ? (trim((string)($alertText[$lang] ?? ($alertText['ar'] ?? ''))) !== '') : trim((string)$alertText) !== '';
            if ($listHtml === '' && !$alertVisible) continue;
            $out .= '<section class="rmg-p-section">';
            if (trim(strip_tags(rmgPrivacyTxt($section['heading'] ?? '',$lang))) !== '') $out .= '<h2>' . rmgPrivacyTxt($section['heading'] ?? '',$lang) . '</h2>';
            $out .= $listHtml;
            if ($alertVisible) $out .= '<div class="rmg-p-alert"><span>' . rmgPrivacyIcon('child') . '</span><span>' . rmgPrivacyTxt($alertText,$lang) . '</span></div>';
            $out .= '</section>';
        }
        if (!empty($page['rights_enabled'])) {
            $routeEnabled = array('delete'=>!empty($pages['delete']['enabled']), 'child'=>!empty($pages['child']['enabled']), 'contact'=>!empty($pages['contact']['enabled']));
            $rightsLinks = array_values(array_filter((array)($page['rights_links'] ?? array()), function($x) use ($routeEnabled){ $route = $x['route'] ?? ''; return (!array_key_exists('enabled',$x) || !empty($x['enabled'])) && rmgRankAllowed($x['allowed_ranks'] ?? '') && !empty($routeEnabled[$route]); }));
            usort($rightsLinks, function($a,$b){ return (int)($a['order'] ?? 0) <=> (int)($b['order'] ?? 0); });
            if ($rightsLinks) {
                $out .= '<section class="rmg-p-section"><h2>' . rmgPrivacyTxt($page['rights_heading'] ?? array('ar'=>'حقوقك','en'=>'Your Rights'),$lang) . '</h2><div class="rmg-p-list">';
                foreach ($rightsLinks as $ri=>$right) {
                    if ($ri) $out .= '<div class="rmg-p-divider"></div>';
                    $route = in_array($right['route'] ?? '', array('delete','child','contact'), true) ? $right['route'] : 'contact';
                    $out .= rmgPrivacyNav($route,$right['title'] ?? array(),$right['desc'] ?? array(),$right['icon'] ?? 'shield',$right['tone'] ?? 'sq-slate',$lang);
                }
                $out .= '</div></section>';
            }
        }
    } elseif ($view === 'child') {
        $out .= '<p class="rmg-p-intro">' . rmgPrivacyTxt($page['intro'] ?? '',$lang) . '</p>';
        $visibleRules = array_values(array_filter((array)($page['rules'] ?? array()), function($rule){ return is_array($rule) && (!array_key_exists('enabled',$rule) || !empty($rule['enabled'])) && rmgRankAllowed($rule['allowed_ranks'] ?? ''); }));
        if ($visibleRules) $out .= '<section class="rmg-p-section"><h2>' . rmgPrivacyTxt($page['rules_heading'] ?? '',$lang) . '</h2>' . rmgPrivacyRenderList($visibleRules,$lang) . '</section>';
        $visibleSteps = array_values(array_filter((array)($page['steps'] ?? array()), function($step){ return is_array($step) && (!array_key_exists('enabled',$step) || !empty($step['enabled'])) && rmgRankAllowed($step['allowed_ranks'] ?? ''); }));
        if ($visibleSteps) $out .= '<section class="rmg-p-section"><div class="rmg-p-controls"><h2>' . rmgPrivacyTxt($page['steps_heading'] ?? '',$lang) . '</h2><span class="rmg-p-pill">' . count($visibleSteps) . ($lang==='ar'?' خطوات':' Steps') . '</span></div>' . rmgPrivacyRenderSteps($visibleSteps,$lang,$maxImage) . '</section>';
        if (!empty($pages['contact']['enabled']) && rmgRankAllowed($pages['contact']['allowed_ranks'] ?? '')) $out .= '<section class="rmg-p-section"><h2>' . rmgPrivacyTxt($page['contact_heading'] ?? '',$lang) . '</h2><div class="rmg-p-list">' . rmgPrivacyNav('contact',$page['contact_title'] ?? array(),$page['contact_desc'] ?? array(),'headset','sq-emerald',$lang) . '</div></section>';
    } elseif ($view === 'delete') {
        $out .= '<p class="rmg-p-intro">' . rmgPrivacyTxt($page['intro'] ?? '',$lang) . '</p>';
        $visibleDeleteSteps = array_values(array_filter((array)($page['steps'] ?? array()), function($step){ return is_array($step) && (!array_key_exists('enabled',$step) || !empty($step['enabled'])) && rmgRankAllowed($step['allowed_ranks'] ?? ''); }));
        if (trim(strip_tags(rmgPrivacyTxt($page['button_label'] ?? '',$lang))) !== '' && $visibleDeleteSteps) {
            $out .= '<div class="rmg-p-card" style="padding:14px;margin-bottom:12px"><button type="button" class="rmg-p-button rmg-p-scroll-steps">' . rmgPrivacyIcon('trash') . '<span>' . rmgPrivacyTxt($page['button_label'] ?? '',$lang) . '</span></button>';
            if (trim(strip_tags(rmgPrivacyTxt($page['button_note'] ?? '',$lang))) !== '') $out .= '<p style="font-size:12px;color:#7b8198;text-align:center;margin:9px 0 0">' . rmgPrivacyTxt($page['button_note'] ?? '',$lang) . '</p>';
            $out .= '</div>';
        }
        if (trim(strip_tags(rmgPrivacyTxt($page['warning_text'] ?? '',$lang))) !== '') $out .= '<div class="rmg-p-alert" style="margin-bottom:14px">' . rmgPrivacyIcon('lock') . '<span>' . rmgPrivacyTxt($page['warning_text'] ?? '',$lang) . '</span></div>';
        if (!empty($profile['can_delete']) && empty($GLOBALS['rmgPrivacyPreviewMode'])) {
            $isDeleted = !empty($profile['is_deleted']);
            $modal = isset($page['modal']) && is_array($page['modal']) ? $page['modal'] : array();
            $openLabel = $isDeleted ? ($lang === 'en' ? 'Undo account deletion' : 'التراجع عن طلب حذف الحساب') : ($lang === 'en' ? 'Request account deletion' : 'طلب حذف الحساب');
            $statusLabel = $isDeleted ? ($lang === 'en' ? 'Your account deletion request is pending. You can undo it using your password.' : 'طلب حذف حسابك قيد الانتظار. يمكنك التراجع عنه بإدخال كلمة المرور.') : ($lang === 'en' ? 'Your account is active. No deletion request is pending.' : 'حسابك نشط حالياً ولا يوجد طلب حذف معلّق.');
            $confirmLabel = $isDeleted ? ($lang === 'en' ? 'Undo request' : 'تأكيد التراجع') : rmgPrivacyTxt($modal['confirm'] ?? array('ar'=>'حذف','en'=>'Delete'),$lang);
            $out .= '<div class="rmg-p-card" style="padding:14px;margin-bottom:14px"><div class="rmg-p-delete-status ' . ($isDeleted ? 'is-pending' : '') . '" data-rmg-delete-status data-active-text="' . rmgEsc($lang === 'en' ? 'Your account is active. No deletion request is pending.' : 'حسابك نشط حالياً ولا يوجد طلب حذف معلّق.') . '" data-pending-text="' . rmgEsc($lang === 'en' ? 'Your account deletion request is pending. You can undo it using your password.' : 'طلب حذف حسابك قيد الانتظار. يمكنك التراجع عنه بإدخال كلمة المرور.') . '"><i class="fa ' . ($isDeleted ? 'fa-clock' : 'fa-shield-check') . '"></i><span>' . rmgEsc($statusLabel) . '</span></div><button type="button" class="rmg-p-button" data-rmg-delete-open data-rmg-delete-state="' . ($isDeleted ? 'pending' : 'active') . '" data-active-label="' . rmgEsc($lang === 'en' ? 'Request account deletion' : 'طلب حذف الحساب') . '" data-pending-label="' . rmgEsc($lang === 'en' ? 'Undo account deletion' : 'التراجع عن طلب حذف الحساب') . '"><i class="fa ' . ($isDeleted ? 'fa-rotate-left' : 'fa-trash-can') . '"></i><span data-rmg-delete-button-label>' . rmgEsc($openLabel) . '</span></button><p style="font-size:12px;color:#7b8198;text-align:center;margin:9px 0 0">' . ($lang === 'en' ? 'This uses CodyChat’s native password verification and account deletion/undo actions.' : 'تستخدم هذه النافذة التحقق الأصلي من كلمة المرور وعمليتي حذف الحساب والتراجع في CodyChat.') . '</p></div>';
            $deleteModalHtml = '<div class="rmg-p-delete-modal" data-rmg-delete-modal aria-hidden="true"><section class="rmg-p-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="rmg-p-delete-title"><div class="rmg-p-delete-dialog-head"><span class="rmg-p-delete-dialog-icon"><i class="fa fa-user-shield"></i></span><span><h3 id="rmg-p-delete-title" data-rmg-delete-title data-active-title="' . rmgEsc(rmgPrivacyTxt($modal['title'] ?? array('ar'=>'حذف الحساب','en'=>'Delete Account'),$lang)) . '" data-pending-title="' . rmgEsc($lang === 'en' ? 'Undo Account Deletion' : 'التراجع عن حذف الحساب') . '">' . rmgPrivacyTxt($modal['title'] ?? array('ar'=>'حذف الحساب','en'=>'Delete Account'),$lang) . '</h3><span class="rmg-p-delete-sub" data-rmg-delete-sub data-active-sub="' . rmgEsc(rmgPrivacyTxt($modal['sub'] ?? array('ar'=>'تأكيد العملية','en'=>'Confirm Action'),$lang)) . '" data-pending-sub="' . rmgEsc($lang === 'en' ? 'Cancel Deletion Request' : 'إلغاء طلب الحذف') . '">' . rmgPrivacyTxt($modal['sub'] ?? array('ar'=>'تأكيد العملية','en'=>'Confirm Action'),$lang) . '</span></span></div><p data-rmg-delete-desc data-active-desc="' . rmgEsc($lang === 'en' ? 'Enter your password to submit an account deletion request using CodyChat’s native account service.' : 'أدخل كلمة المرور لإرسال طلب حذف الحساب عبر خدمة الحساب الأصلية في CodyChat.') . '" data-pending-desc="' . rmgEsc($lang === 'en' ? 'Enter your password to cancel the pending deletion request using CodyChat’s native account service.' : 'أدخل كلمة المرور لإلغاء طلب الحذف المعلّق عبر خدمة الحساب الأصلية في CodyChat.') . '">' . rmgEsc($isDeleted ? ($lang === 'en' ? 'Enter your password to cancel the pending deletion request using CodyChat’s native account service.' : 'أدخل كلمة المرور لإلغاء طلب الحذف المعلّق عبر خدمة الحساب الأصلية في CodyChat.') : ($lang === 'en' ? 'Enter your password to submit an account deletion request using CodyChat’s native account service.' : 'أدخل كلمة المرور لإرسال طلب حذف الحساب عبر خدمة الحساب الأصلية في CodyChat.')) . '</p><form data-rmg-delete-form><label for="rmg-p-delete-password">' . rmgPrivacyTxt($modal['pass_label'] ?? array('ar'=>'كلمة المرور','en'=>'Password'),$lang) . '</label><input id="rmg-p-delete-password" name="password" type="password" autocomplete="current-password" required maxlength="255"><div class="rmg-p-delete-feedback" data-rmg-delete-feedback aria-live="polite"></div><div class="rmg-p-delete-actions"><button type="submit" class="rmg-p-delete-confirm ' . ($isDeleted ? 'is-undo' : '') . '" data-rmg-delete-confirm data-active-label="' . rmgEsc(rmgPrivacyTxt($modal['confirm'] ?? array('ar'=>'حذف','en'=>'Delete'),$lang)) . '" data-pending-label="' . rmgEsc($lang === 'en' ? 'Undo request' : 'تأكيد التراجع') . '">' . rmgEsc($confirmLabel) . '</button><button type="button" class="rmg-p-delete-cancel" data-rmg-delete-cancel>' . rmgPrivacyTxt($modal['cancel'] ?? array('ar'=>'إلغاء','en'=>'Cancel'),$lang) . '</button></div></form></section></div>';
        }
        if ($visibleDeleteSteps) $out .= '<section class="rmg-p-section" id="rmg-p-delete-steps"><div class="rmg-p-controls"><h2>' . rmgPrivacyTxt($page['steps_heading'] ?? '',$lang) . '</h2><span class="rmg-p-pill">' . rmgPrivacyTxt($page['steps_badge'] ?? '',$lang) . '</span></div>' . rmgPrivacyRenderSteps($visibleDeleteSteps,$lang,$maxImage) . '</section>';
    } elseif ($view === 'contact') {
        $name = rmgEsc($profile['name'] ?? ''); $email = rmgEsc($profile['email'] ?? ''); $nonce = rmgEsc($profile['nonce'] ?? '');
        $out .= '<form class="rmg-p-contact-form" data-rmg-contact-form data-error-empty="' . rmgPrivacyTxt($page['empty_error'] ?? array('ar'=>'اكتب رسالتك أولاً.','en'=>'Please write your message first.'),$lang) . '"><input type="hidden" name="contact_nonce" value="' . $nonce . '"><p class="rmg-p-intro">' . rmgPrivacyTxt($page['intro'] ?? '',$lang) . '</p><section class="rmg-p-section"><h2>' . rmgPrivacyTxt($page['info_heading'] ?? '',$lang) . '</h2><div class="rmg-p-list"><div class="rmg-p-contact-field"><span class="rmg-p-sq sq-violet">' . rmgPrivacyIcon('user') . '</span><span style="flex:1;min-width:0"><label>' . rmgPrivacyTxt($page['name_label'] ?? '',$lang) . '</label><input value="' . $name . '" readonly></span></div><div class="rmg-p-divider"></div><div class="rmg-p-contact-field"><span class="rmg-p-sq sq-sky">' . rmgPrivacyIcon('at') . '</span><span style="flex:1;min-width:0"><label>' . rmgPrivacyTxt($page['email_label'] ?? '',$lang) . '</label><input value="' . $email . '" readonly dir="ltr"></span></div></div></section><section class="rmg-p-section"><h2>' . rmgPrivacyTxt($page['message_heading'] ?? '',$lang) . '</h2><div class="rmg-p-card" style="padding:14px"><textarea name="message" rows="4" maxlength="5000" placeholder="' . rmgPrivacyTxt($page['message_placeholder'] ?? '',$lang) . '" style="width:100%;border:0;outline:0;resize:vertical;background:transparent;color:#181a24;font:13.5px/1.6 RMGAlmarai"></textarea></div></section><button class="rmg-p-button" type="submit">' . rmgPrivacyIcon('send') . '<span>' . rmgPrivacyTxt($page['send_button'] ?? '',$lang) . '</span></button><div class="rmg-p-footer-note" style="margin-top:12px">' . rmgPrivacyIcon('check') . '<span>' . rmgPrivacyTxt($page['footer_note'] ?? '',$lang) . '</span></div><div class="rmg-p-contact-status" aria-live="polite" style="font-size:12px;margin-top:8px"></div></form>';
    }
    $out .= '</main>' . $deleteModalHtml . '</div>';
    return $out;
}}
