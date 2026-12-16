<?php
$load_addons = 'AA_photo_frame';
require_once('../../../system/config_addons.php');

$userFrames = array();
$q = $mysqli->query("SELECT user_id, frame_name FROM photo_frames");
if($q){
    while($r = $q->fetch_assoc()) $userFrames[] = $r;
    $q->free();
}
$userMeta = array();
$requestedIds = array();
if(isset($_POST['user_ids']) && is_array($_POST['user_ids'])){
    foreach(array_slice($_POST['user_ids'], 0, 150) as $rawId){
        $id = (int)$rawId;
        if($id > 0 && !in_array($id, $requestedIds, true)) $requestedIds[] = $id;
    }
}
if(count($requestedIds)){
    $idList = implode(',', $requestedIds);
    $metaQuery = $mysqli->query("SELECT user_id, user_rank, user_level FROM boom_users WHERE user_id IN ($idList)");
    if($metaQuery){
        while($meta = $metaQuery->fetch_assoc()){
            $userMeta[(string)$meta['user_id']] = array('rank'=>(int)$meta['user_rank'], 'level'=>(int)$meta['user_level']);
        }
        $metaQuery->free();
    }
}
$payload = array(
    'FrameUser' => $userFrames,
    'FrameFiles' => aaFrameList(),
    'FrameRules' => aaFrameGetRules(),
    'LevelSettings' => aaFrameGetLevelSettings(),
    'UserMeta' => $userMeta
);
echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
