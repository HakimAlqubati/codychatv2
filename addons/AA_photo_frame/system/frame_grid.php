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
        'list'=>'قائمة الأعضاء', 'chat'=>'رسائل الشات', 'social'=>'الحائط والأخبار',
        'comments'=>'التعليقات', 'friends'=>'قوائم الأعضاء', 'leaderboard'=>'المتصدرين',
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
    echo '<button type="button" class="aa-photo-card" onclick="editAaPhotoFrame(' . htmlspecialchars(json_encode($frame), ENT_QUOTES, 'UTF-8') . ')">';
    echo '<img src="addons/AA_photo_frame/files/frame/' . rawurlencode($frame) . '" alt="">';
    echo '<div class="aa-photo-card-name">' . $safe . '</div>';
    echo '<div class="aa-photo-card-state">' . htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') . '</div>';
    echo '</button>';
}
?>
