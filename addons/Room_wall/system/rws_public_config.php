<?php
$load_addons='Room_wall';require_once('../../../system/config_addons.php');
header('Content-Type: application/json; charset=utf-8');
$s=rwsSettings();
$storyPublic=array('paid_enabled'=>(int)$s['stories']['paid_enabled'],'prices'=>$s['stories']['prices'],'max_chars'=>(int)$s['stories']['max_chars'],'display_seconds'=>(int)$s['stories']['display_seconds'],'reaction_icons'=>$s['stories']['reaction_icons'],'line_breaks_enabled'=>(int)$s['stories']['line_breaks_enabled']);
$diaryPublic=array('paid_enabled'=>(int)$s['diaries']['paid_enabled'],'prices'=>$s['diaries']['prices'],'max_chars'=>(int)$s['diaries']['max_chars'],'comments_enabled'=>(int)$s['diaries']['comments_enabled'],'comment_max_chars'=>(int)$s['diaries']['comment_max_chars'],'line_breaks_enabled'=>(int)$s['diaries']['line_breaks_enabled']);
$general=array('stories_enabled'=>(int)$s['general']['stories_enabled'],'diaries_enabled'=>(int)$s['general']['diaries_enabled'],'settings_page_enabled'=>(int)$s['general']['settings_page_enabled']);
$out=array('me'=>(int)$data['user_id'],'general'=>$general,'stories'=>$storyPublic,'diaries'=>$diaryPublic,'can_story'=>rwsCanPublish('story')?1:0,'can_diary'=>rwsCanPublish('diary')?1:0,'can_view_stories'=>rwsCanView('story')?1:0,'can_view_diaries'=>rwsCanView('diary')?1:0,'avatar'=>myAvatar($data['user_tumb']),'name'=>$data['user_name']);
echo json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
?>
