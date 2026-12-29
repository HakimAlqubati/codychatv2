<?php
if (!defined('BOOM')) { die(); }
if (!function_exists('rmgVerificationIcon')) {
function rmgVerificationIcon($name) {
    $paths = array(
        'crown'=>'<path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/>',
        'calendar'=>'<path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 017.5 3v1.5h9V3A.75.75 0 0118 3v1.5h.75a3 3 0 013 3v11.25a3 3 0 01-3 3H5.25a3 3 0 01-3-3V7.5a3 3 0 013-3H6V3a.75.75 0 01.75-.75zm13.5 9a1.5 1.5 0 00-1.5-1.5H5.25a1.5 1.5 0 00-1.5 1.5v7.5a1.5 1.5 0 001.5 1.5h13.5a1.5 1.5 0 001.5-1.5v-7.5z" clip-rule="evenodd"/><path d="M15.53 12.97a.75.75 0 010 1.06l-4.25 4.25a.75.75 0 01-1.06 0l-1.75-1.75a.75.75 0 111.06-1.06l1.22 1.22 3.72-3.72a.75.75 0 011.06 0z"/>',
        'star'=>'<path d="m12 2 2.9 6.2 6.8.8-5 4.7 1.3 6.7-6-3.4-6 3.4 1.3-6.7-5-4.7 6.8-.8L12 2z"/>',
        'shield'=>'<path d="M12 2 4 5v6c0 5.1 3.4 9.2 8 11 4.6-1.8 8-5.9 8-11V5l-8-3zm-1.1 13.8-3.2-3.2 1.4-1.4 1.8 1.8 4-4 1.4 1.4-5.4 5.4z"/>',
        'user'=>'<path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/>',
        'check'=>'<path d="M5 13l4 4L19 7" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>'
    );
    return isset($paths[$name]) ? $paths[$name] : $paths['star'];
}}
if (!function_exists('rmgVerificationBadgeMark')) {
function rmgVerificationBadgeMark($name) {
    $marks = array(
        'check'=>'<path d="M35.5 51.5L44.8 60.8L65.5 40.1" stroke="white" stroke-width="7.8" stroke-linecap="round" stroke-linejoin="round"/>',
        'star'=>'<path d="m50 28 6.8 14 15.5 2.2-11.2 10.9 2.6 15.4L50 63.2l-13.7 7.3 2.6-15.4-11.2-10.9L43.2 42z" fill="white"/>',
        'shield'=>'<path d="M50 27 72 35v16c0 14-9 24-22 30-13-6-22-16-22-30V35l22-8zm-4 39 20-20-5-5-15 15-8-8-5 5 13 13z" fill="white"/>',
        'crown'=>'<path d="m27 64-5-28 17 14 11-22 11 22 17-14-5 28H27zm3 7h40v5H30z" fill="white"/>'
    );
    return isset($marks[$name]) ? $marks[$name] : $marks['check'];
}}
if (!function_exists('rmgVerificationAssetUrl')) {
function rmgVerificationAssetUrl($name) {
    $name = rmgVerificationAssetName($name);
    if ($name === '') return '';
    return 'addons/member_rank_guide/files/verification-asset.php?f=' . rawurlencode($name) . ((function_exists('canManageAddons') && canManageAddons()) ? '&draft=1' : '');
}}
if (!function_exists('rmgVerificationImage')) {
function rmgVerificationImage($name, $class, $size, $extra = '') {
    $url = rmgVerificationAssetUrl($name);
    if ($url === '') return '';
    $size = (int)rmgClamp($size, 8, 220, 24);
    return '<img class="' . rmgEsc($class) . '" src="' . rmgEsc($url) . '" alt="" draggable="false" loading="eager" style="--vp-art-size:' . $size . 'px" ' . $extra . ' />';
}}
if (!function_exists('rmgRenderVerificationPage')) {
function rmgRenderVerificationPage($v) {
    $blue = $v['blue']; $gold = $v['gold']; $reqs = isset($v['requirements']) ? $v['requirements'] : array();
    $allowedThemes = isset($v['_allowed_themes']) && is_array($v['_allowed_themes']) ? array_values(array_intersect(array('blue','gold'), $v['_allowed_themes'])) : array('blue','gold');
    if (!$allowedThemes) $allowedThemes = array('blue','gold');
    $activeTheme = in_array('blue', $allowedThemes, true) ? 'blue' : 'gold';
    $reqHtml = '';
    foreach ($reqs as $req) {
        $reqSize = (int)rmgClamp($req['icon_size'] ?? $v['requirement_icon_size'], 8, 100, 24);
        $reqImage = rmgVerificationImage($req['image'] ?? '', 'rmg-vp-req-image', $reqSize);
        $reqArtwork = $reqImage !== '' ? $reqImage : '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="width:' . $reqSize . 'px;height:' . $reqSize . 'px">' . rmgVerificationIcon($req['icon'] ?? 'star') . '</svg>';
        $reqHtml .= '<article class="rmg-vp-requirement"><div class="rmg-vp-req-icon" style="--vp-req-art-size:' . $reqSize . 'px">' . $reqArtwork . '</div><div class="rmg-vp-req-copy"><h4>' . rmgEsc($req['title']) . '</h4><p>' . rmgEsc($req['desc']) . '</p></div></article>';
    }
    $perks = '';
    foreach ($allowedThemes as $key) {
        $perks .= '<div class="rmg-vp-perks" data-vp-perks="' . $key . '" ' . ($key !== $activeTheme ? 'hidden' : '') . '>';
        foreach ($v[$key]['perks'] as $perk) {
            $perkSize = (int)rmgClamp($perk['icon_size'] ?? 14, 8, 40, 14);
            $perkImage = rmgVerificationImage($perk['image'] ?? '', 'rmg-vp-perk-image', $perkSize);
            $perkArtwork = $perkImage !== '' ? $perkImage : '<svg viewBox="0 0 24 24" fill="currentColor" style="width:' . $perkSize . 'px;height:' . $perkSize . 'px">' . rmgVerificationIcon($perk['icon'] ?? 'check') . '</svg>';
            $perks .= '<article class="rmg-vp-perk"><span class="rmg-vp-check" style="--vp-perk-art-size:' . $perkSize . 'px">' . $perkArtwork . '</span><div><div class="rmg-vp-perk-title">' . rmgEsc($perk['title']) . '</div><div class="rmg-vp-perk-desc">' . rmgEsc($perk['desc']) . '</div></div></article>';
        }
        $perks .= '</div>';
    }
    $style = '--vp-page-bg:' . rmgValidColor($v['background']) . ';--vp-surface:' . rmgValidColor($v['surface']) . ';--vp-text:' . rmgValidColor($v['text_color']) . ';--vp-muted:' . rmgValidColor($v['muted']) . ';--vp-max-width:' . (int)$v['max_width'] . 'px;--vp-pad-x:' . (int)$v['page_padding_x'] . 'px;--vp-pad-y:' . (int)$v['page_padding_y'] . 'px;--vp-hero-pad:' . (int)$v['hero_padding'] . 'px;--vp-card-radius:' . (int)$v['card_radius'] . 'px;--vp-section-radius:' . (int)$v['section_radius'] . 'px;--vp-badge-box:' . (int)$v['badge_icon_box'] . 'px;--vp-badge-size:' . (int)$v['badge_icon_size'] . 'px;--vp-req-size:' . (int)$v['requirement_icon_size'] . 'px;--vp-shimmer:' . (float)$v['shimmer_seconds'] . 's;--vp-float:' . (float)$v['float_seconds'] . 's;--vp-float-distance:' . (int)$v['float_distance'] . 'px;--vp-transition:' . (int)$v['transition_ms'] . 'ms;--vp-font:' . rmgEsc($v['font']) . ';--vp-title-size:' . (int)$v['title_size'] . 'px;--vp-subtitle-size:' . (int)$v['subtitle_size'] . 'px;--vp-description-size:' . (int)$v['description_size'] . 'px;--vp-section-title-size:' . (int)$v['section_title_size'] . 'px;--vp-req-gap:' . (int)$v['requirement_gap'] . 'px;--vp-req-pad:' . (int)$v['requirement_padding'] . 'px;--vp-footer-pad:' . (int)$v['footer_padding'] . 'px;--vp-tab-font:' . (int)$v['tab_font_size'] . 'px;--vp-perk-title-size:' . (int)$v['perk_title_size'] . 'px;--vp-perk-desc-size:' . (int)$v['perk_desc_size'] . 'px;--vp-compare-pad:' . (int)$v['compare_padding'] . 'px;--vp-compare-gap:' . (int)$v['compare_gap'] . 'px;--vp-blue-primary:' . rmgValidColor($blue['primary']) . ';--vp-blue-secondary:' . rmgValidColor($blue['secondary']) . ';--vp-blue-light:' . rmgValidColor($blue['light']) . ';--vp-blue-text:' . rmgValidColor($blue['text']) . ';--vp-blue-glow:' . rmgValidColor($blue['glow']) . ';--vp-gold-primary:' . rmgValidColor($gold['primary']) . ';--vp-gold-secondary:' . rmgValidColor($gold['secondary']) . ';--vp-gold-light:' . rmgValidColor($gold['light']) . ';--vp-gold-text:' . rmgValidColor($gold['text']) . ';--vp-gold-glow:' . rmgValidColor($gold['glow']) . ';';
    $anim = !empty($v['animation_enabled']) ? '1' : '0';
    $html = '';
    $html .= '<main class="rmg-verification-page" dir="rtl" lang="ar" data-theme="' . $activeTheme . '" data-animation="' . $anim . '" data-allowed-themes="' . rmgEsc(implode(',', $allowedThemes)) . '" style="' . rmgEsc($style) . '">';
    $html .= '<div class="rmg-vp-glow rmg-vp-glow-top"></div><div class="rmg-vp-glow rmg-vp-glow-bottom"></div><div class="rmg-vp-wrap">';
    $html .= '<header class="rmg-vp-header"><div class="rmg-vp-system"><span></span>' . rmgEsc($v['header_label']) . '</div><button type="button" class="rmg-vp-close" aria-label="إغلاق"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></header>';
    $tabHtml = ''; foreach ($allowedThemes as $themeKey) { $tabHtml .= '<button type="button" class="rmg-vp-tab ' . ($themeKey === $activeTheme ? 'is-active' : '') . '" data-vp-theme="' . $themeKey . '"><span></span>' . rmgEsc($v[$themeKey]['tab_label']) . '</button>'; }
    $html .= '<section class="rmg-vp-main-card"><div class="rmg-vp-hero"><div class="rmg-vp-tabs">' . $tabHtml . '</div>';
    $html .= '<div class="rmg-vp-badge-stage"><div class="rmg-vp-outer-ring"></div><div class="rmg-vp-badge-glow"></div><svg class="rmg-vp-badge-svg" data-vp-badge-fallback="1" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="rmgVpBlueGrad" x1="12" y1="8" x2="88" y2="92" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="' . rmgValidColor($blue['secondary']) . '"/><stop offset="48%" stop-color="' . rmgValidColor($blue['primary']) . '"/><stop offset="100%" stop-color="' . rmgValidColor($blue['text']) . '"/></linearGradient><linearGradient id="rmgVpGoldGrad" x1="10" y1="8" x2="90" y2="92" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="' . rmgValidColor($gold['secondary']) . '"/><stop offset="30%" stop-color="' . rmgValidColor($gold['secondary']) . '"/><stop offset="68%" stop-color="' . rmgValidColor($gold['primary']) . '"/><stop offset="100%" stop-color="' . rmgValidColor($gold['text']) . '"/></linearGradient><linearGradient id="rmgVpShine" x1="25" y1="15" x2="75" y2="85" gradientUnits="userSpaceOnUse"><stop offset="0%" stop-color="#FFFFFF" stop-opacity=".75"/><stop offset="50%" stop-color="#FFFFFF" stop-opacity=".1"/><stop offset="100%" stop-color="#FFFFFF" stop-opacity=".45"/></linearGradient></defs><path class="rmg-vp-badge-shape" d="M50 4C54.8 4 58.6 8.6 63.1 10.1C67.7 11.6 73.5 9.8 77.3 12.6C81.2 15.4 81.3 21.5 84.1 25.4C86.9 29.2 92.7 31 94.2 35.6C95.7 40.1 92.5 45.2 92.5 50C92.5 54.8 95.7 59.9 94.2 64.4C92.7 69 86.9 70.8 84.1 74.6C81.3 78.5 81.2 84.6 77.3 87.4C73.5 90.2 67.7 88.4 63.1 89.9C58.6 91.4 54.8 96 50 96C45.2 96 41.4 91.4 36.9 89.9C32.3 88.4 26.5 90.2 22.7 87.4C18.8 84.6 18.7 78.5 15.9 74.6C13.1 70.8 7.3 69 5.8 64.4C4.3 59.9 7.5 54.8 7.5 50C7.5 45.2 4.3 40.1 5.8 35.6C7.3 31 13.1 29.2 15.9 25.4C18.7 21.5 18.8 15.4 22.7 12.6C26.5 9.8 32.3 11.6 36.9 10.1C41.4 8.6 45.2 4 50 4Z" fill="url(#rmgVpBlueGrad)"/><circle cx="50" cy="50" r="33" stroke="url(#rmgVpShine)" stroke-width="2"/>' . '<g data-vp-mark="blue">' . rmgVerificationBadgeMark($blue['icon']) . '</g><g data-vp-mark="gold" style="display:none">' . rmgVerificationBadgeMark($gold['icon']) . '</g>' . '</svg>' . implode('', array_map(function($themeKey) use ($v,$activeTheme) { $img = rmgVerificationImage($v[$themeKey]['icon_image'] ?? '', 'rmg-vp-badge-image', $v['badge_icon_size'], 'data-vp-badge-image="' . $themeKey . '"' . ($themeKey === $activeTheme ? '' : ' hidden')); return $img; }, $allowedThemes)) . '</div>';
    $themeAttrs = ''; foreach ($allowedThemes as $themeKey) { $themeAttrs .= ' data-' . $themeKey . '-tag="' . rmgEsc($v[$themeKey]['tag']) . '" data-' . $themeKey . '-subtitle="' . rmgEsc($v[$themeKey]['subtitle']) . '" data-' . $themeKey . '-description="' . rmgEsc($v[$themeKey]['description']) . '"'; }
    $html .= '<span class="rmg-vp-tag" data-vp-text="tag"' . $themeAttrs . '>' . rmgEsc($v[$activeTheme]['tag']) . '</span><h1>' . rmgEsc($v['page_title']) . '</h1><h2 class="rmg-vp-subtitle" data-vp-text="subtitle">' . rmgEsc($v[$activeTheme]['subtitle']) . '</h2><p class="rmg-vp-description" data-vp-text="description">' . rmgEsc($v[$activeTheme]['description']) . '</p></div>';
    $html .= '<div class="rmg-vp-content"><div class="rmg-vp-section-head"><div><h3>' . rmgEsc($v['requirements_title']) . '</h3><div class="rmg-vp-underline"></div></div><span class="rmg-vp-count">' . rmgEsc($v['step_label']) . '</span></div><div class="rmg-vp-requirements">' . $reqHtml . '</div>';
    $html .= '<div class="rmg-vp-perks-area"><h4><span></span>' . rmgEsc($v['perks_title']) . '</h4>' . $perks . '</div></div></section>';
    $compareCards = ''; foreach ($allowedThemes as $themeKey) { $compareCards .= '<button type="button" class="rmg-vp-compare-card ' . $themeKey . '" data-vp-theme="' . $themeKey . '"><span class="rmg-vp-compare-head"><b>' . rmgEsc($v[$themeKey]['tab_label']) . '</b><i></i></span><ul><li>• ' . rmgEsc($v['compare_rank_label'] ?? 'رتبة') . ' <strong>' . rmgEsc($v['compare_rank']) . '</strong></li><li>• ' . rmgEsc($v['compare_duration_label'] ?? 'اشتراك') . ' <strong>' . rmgEsc($v['compare_duration']) . ' ' . rmgEsc($v['compare_suffix'] ?? 'أو أكثر') . '</strong></li></ul></button>'; }
    $html .= '<section class="rmg-vp-compare"><h3>' . rmgEsc($v['comparison_title']) . '</h3><div class="rmg-vp-compare-grid">' . $compareCards . '</div></section>';
    $footerImage = rmgVerificationImage($v['footer_icon_image'] ?? '', 'rmg-vp-footer-image', $v['footer_icon_size'] ?? 20);
    $footerArtwork = $footerImage !== '' ? $footerImage : '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>';
    $html .= '<footer class="rmg-vp-footer"><div class="rmg-vp-footer-icon" style="--vp-footer-art-size:' . (int)rmgClamp($v['footer_icon_size'] ?? 20,8,48,20) . 'px">' . $footerArtwork . '</div><p>' . rmgEsc($v['footer_note']) . '</p></footer></div><div class="rmg-vp-toast" aria-live="polite">تم الضغط على زر الإغلاق</div></main>';
    return $html;
}}
?>
