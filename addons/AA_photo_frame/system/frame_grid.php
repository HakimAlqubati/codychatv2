<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');
if(!aaFrameAdminAllowed()) die('0');
$rules = aaFrameGetRules();
$ruleMap = array();
foreach($rules as $r) $ruleMap[$r['frame_name']] = $r;
$frames = aaFrameList();
if(!count($frames)){
    echo '<div class="aa-muted">لا توجد إطارات في المجلد حالياً. ارفع إطاراً من النموذج أعلاه.</div>';
}
foreach($frames as $frame){
    $rule = isset($ruleMap[$frame]) ? $ruleMap[$frame] : array('ranks'=>array(), 'rank_places'=>array());
    $placeLabels = array(
        'list'=>'قائمة الأعضاء', 'chat'=>'الدردشة العامة', 'social'=>'الأخبار وحائط الأصدقاء',
        'daily'=>'اليوميات', 'stories'=>'القصص', 'comments'=>'التعليقات', 'friends'=>'الأصدقاء',
        'categories'=>'التصنيفات', 'leaderboard'=>'المتصدرين',
        'private'=>'الخاص', 'profile'=>'الملف الشخصي', 'header'=>'الشريط العلوي'
    );
    $rankSummaries = array();
    foreach($rule['rank_places'] as $rank => $places){
        $names = array();
        foreach($places as $place){ if(isset($placeLabels[$place])) $names[] = $placeLabels[$place]; }
        if(count($names)) $rankSummaries[] = rankTitle((int)$rank) . ': ' . implode('، ', $names);
    }
    $summary = count($rankSummaries) ? implode(' | ', $rankSummaries) : 'غير مخصص للرتب';
    $safe = htmlspecialchars($frame, ENT_QUOTES, 'UTF-8');
    $thumbSize = number_format(max(31.5, min(66, 30 * (int)($rule['frame_size'] ?? 140) / 100)), 1, '.', '');
    echo '<button type="button" class="aa-photo-card" onclick="editAaPhotoFrame(' . htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8') . ')" aria-label="فتح إعدادات الإطار ' . $safe . '">';
    echo '<span class="aa-photo-thumb" style="--aa-thumb-frame-size:' . $thumbSize . 'px"><span class="aa-photo-thumb-avatar"><i class="fa fa-user" aria-hidden="true"></i></span><img src="addons/AA_photo_frame/files/frame/' . rawurlencode($frame) . '" alt="" loading="lazy"></span>';
    echo '<span class="aa-photo-card-name">' . $safe . '</span>';
    echo '<span class="aa-photo-card-state">' . htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') . '</span>';
    echo '</button>';
}
?>
