<?php
$load_addons='Room_wall';
require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
if(!rwsCanView('story')){echo json_encode(array('ok'=>1,'items'=>array()));exit;}
$uid=(int)$data['user_id'];$friends=rwsFriendIds($uid);$allow=array_merge(array($uid),$friends);$csv=implode(',',array_map('intval',$allow));if($csv==='')$csv=(string)$uid;
$now=time();
$q=$mysqli->query("SELECT s.story_id,s.user_id,s.story_privacy,s.story_seen,s.story_time,s.story_expires_at,v.view_id AS seen_id FROM stories s LEFT JOIN boom_wall_story_view v ON v.story_id=s.story_id AND v.viewer_id='{$uid}' WHERE ((s.story_expires_at>{$now}) OR (s.story_expires_at=0 AND s.story_time>".($now-86400).")) AND (s.user_id='{$uid}' OR s.story_privacy=0 OR (s.story_privacy=1 AND s.user_id IN ({$csv}))) ORDER BY s.story_time DESC");
$items=array();
if($q){while($r=$q->fetch_assoc()){$id=(int)$r['user_id'];if($id===$uid)continue;if(!isset($items[$id])){$private=(int)$r['story_privacy']===1;$seen=!empty($r['seen_id']);if(!$seen && !empty($r['story_seen'])){$legacy=json_decode($r['story_seen'],true);$seen=is_array($legacy)&&in_array($uid,array_map('intval',$legacy),true);}if(!$seen)$items[$id]=array('user_id'=>$id,'state'=>$private?'private':'public');}}}
echo json_encode(array('ok'=>1,'items'=>array_values($items),'settings'=>array(
    'public'=>rwsSettings()['stories']['ring_public'],'private'=>rwsSettings()['stories']['ring_private'],'seen'=>rwsSettings()['stories']['ring_seen'],
    'width'=>array('public'=>(int)rwsSettings()['stories']['ring_public_width'],'private'=>(int)rwsSettings()['stories']['ring_private_width'],'seen'=>(int)rwsSettings()['stories']['ring_seen_width']),
    'places'=>array('public'=>rwsSettings()['stories']['ring_public_places'],'private'=>rwsSettings()['stories']['ring_private_places'])
)),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
?>
