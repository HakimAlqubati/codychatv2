<?php
require(__DIR__ . '/../config_session.php');

$cnmFunctions = BOOM_PATH . '/addons/chat_news_manager/system/functions.php';
if (is_file($cnmFunctions)) {
	require_once $cnmFunctions;
}
$cnmNewsOrder = (function_exists('cnmIsEnabled') && cnmIsEnabled() && cnmEnsureSchema()) ? cnmNewsOrderBy() : 'news_date DESC';

$content = '';
$count = 0;
$max_news = 6;

$get_news = $mysqli->query("SELECT boom_news.*, boom_users.*,
(SELECT count(id) FROM boom_news) as news_count,
(SELECT count( parent_id ) FROM boom_news_reply WHERE parent_id = boom_news.id ) as reply_count,
(SELECT like_type FROM boom_news_like WHERE uid = '{$data['user_id']}' AND like_post = boom_news.id) as liked
FROM boom_news, boom_users
WHERE boom_news.news_poster = boom_users.user_id 
ORDER BY $cnmNewsOrder LIMIT $max_news");

$last = 0;

if($get_news->num_rows > 0){
	while ($news = $get_news->fetch_assoc()){
		$count = $news['news_count'];
		$content .= boomTemplate('element/news', $news);
		$last = $max_news;
	}
	$mysqli->query("UPDATE boom_users SET user_news = '" . time() . "' WHERE user_id = '{$data['user_id']}'");
	redisUpdateUser($data['user_id']);
}
else {
	$content .= emptyZone($lang['no_news']);
}

start();
?>
<div class="left_keep cr_news_wrap">
	<div class="pad15">
		<?php if(canPostNews()){ ?>
		<div class="feed_compose boom_request" data-boom="box/add_news" role="button" tabindex="0">
			<img class="feed_compose_av" src="<?php echo myAvatar($data['user_tumb']); ?>" alt=""/>
			<span class="feed_compose_pill">كتابة خبر جديد</span>
			<span class="feed_compose_btn" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
		</div>
		<?php } ?>
		<div id="container_news">
			<?php echo $content; ?>
		</div>
		<?php if($count > $max_news){ ?>
		<div id="load_more_news" class="centered_element vpad10">
			<button id="news_counter" class="cr_wpill load_more boom_load_request" data-boom="action/action_news" name="acu_more_news" data-last="<?php echo $last; ?>" style="padding:8px 22px;"><i class="fa-solid fa-plus-circle"></i> <?php echo $lang['load_more']; ?></button>
		</div>
		<?php } ?>
	</div>
</div>
<?php
echo batch(
		batchHide('news_notify'),
		batchLeftPanel(clean(), $lang['system_news'])
	);
?>
