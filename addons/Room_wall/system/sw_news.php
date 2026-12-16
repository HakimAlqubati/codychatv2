<?php
$load_addons = 'Room_wall';
require_once('../../../system/config_addons.php');
$content = '';
$count = 0;
$max_news = 10;
$diaryHtml = '';
if(rwsCanView('diary')){
    $uid=(int)$data['user_id'];
    $friends=rwsFriendIds($uid); $visible=array_merge(array($uid),$friends); $visibleCsv=implode(',',array_map('intval',$visible));
    if($visibleCsv==='') $visibleCsv=(string)$uid;
    $get_gen = $mysqli->query("SELECT g.*,u.*,
        (SELECT COUNT(reply_id) FROM boom_gen_reply WHERE parent_id=g.id) AS reply_count,
        (SELECT like_type FROM boom_gen_like WHERE uid='{$uid}' AND like_post=g.id LIMIT 1) AS liked
        FROM boom_gen g JOIN boom_users u ON g.news_poster=u.user_id
        WHERE (g.news_expires_at=0 OR g.news_expires_at>".time().") AND (g.news_privacy=0 OR g.news_poster='{$uid}' OR (g.news_privacy=1 AND g.news_poster IN ({$visibleCsv})))
        ORDER BY g.static DESC,g.news_date DESC,g.id DESC LIMIT {$max_news}");
    $totalQ=$mysqli->query("SELECT COUNT(*) AS c FROM boom_gen g WHERE (g.news_expires_at=0 OR g.news_expires_at>".time().") AND (g.news_privacy=0 OR g.news_poster='{$uid}' OR (g.news_privacy=1 AND g.news_poster IN ({$visibleCsv})))");
    $totalQrow=$totalQ?$totalQ->fetch_assoc():array('c'=>0); $count=(int)$totalQrow['c'];
    if($get_gen && $get_gen->num_rows){
        while($gen=$get_gen->fetch_assoc()) $diaryHtml.=genTemplate('element/gen',$gen);
        $mysqli->query("UPDATE boom_users SET user_gen='".time()."' WHERE user_id='{$uid}'");
        if(function_exists('redisUpdateUser')) redisUpdateUser($uid);
    } else { $diaryHtml.=emptyZone($lang['no_news']); }
}
ob_start();
?>
<div class="left_keep rws-hub">
  <?php echo rwsRenderStoryStrip(); ?>
  <?php if(rwsCanView('diary')){ ?>
    <section class="rws-diary-section">
      <div class="rws-diary-head"><strong>اليوميات</strong><?php if(rwsCanPublish('diary')){ ?><button type="button" class="rws-add-diary" onclick="rwsOpenComposer('diary')">إضافة <i class="fa fa-plus"></i></button><?php } ?></div>
      <div id="container_news"><?php echo $diaryHtml; ?></div>
      <?php if($count>$max_news){ ?><div class="load_more_news centered_element"><button onclick="moreNewsgen(this);" class="theme_btn small_button rounded_button load_more"><i class="fa fa-plus-circle"></i> <?php echo $lang['load_more']; ?></button></div><?php } ?>
    </section>
  <?php } ?>
</div>
<?php
$res['content']=ob_get_clean();
$menuLabel=(string)rwsSettings()['general']['menu_label'];
$res['title']=$menuLabel!==''?$menuLabel:'القصص واليوميات';
echo boomCode(1,$res);
?>
