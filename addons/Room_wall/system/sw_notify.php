<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');

$notify = 0;
if(rwsCanView('diary') && !empty(rwsSettings()['general']['diaries_enabled'])){
    $uid = (int)$data['user_id'];
    $lastSeen = isset($data['user_gen']) ? (int)$data['user_gen'] : 0;
    $friends = rwsFriendIds($uid);
    $visible = array_merge(array($uid), $friends);
    $visibleCsv = implode(',', array_map('intval', $visible));
    if($visibleCsv === '') $visibleCsv = (string)$uid;
    $now = time();
    $query = "SELECT COUNT(*) AS total FROM boom_gen g JOIN boom_users u ON u.user_id=g.news_poster
        WHERE g.news_date>{$lastSeen}
        AND (g.news_expires_at=0 OR g.news_expires_at>{$now})
        AND (g.news_privacy=0 OR g.news_poster='{$uid}' OR (g.news_privacy=1 AND g.news_poster IN ({$visibleCsv})))";
    $result = $mysqli->query($query);
    if($result){
        $row = $result->fetch_assoc();
        $notify = (int)($row['total'] ?? 0);
    }
}
echo json_encode(array('notify'=>$notify), JSON_UNESCAPED_UNICODE);
?>
