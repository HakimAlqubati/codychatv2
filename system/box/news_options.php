<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['id'])){
	die();
}
$id = escape($_POST['id'], true);

$news = newsDetails($id);

if(empty($news)){
	die();
}
if(!mySelf($news['news_poster'])){
	die();
}
start();
?>
<div class="modal_title">
	<?php echo $lang['post_options']; ?>
</div>
<div class="modal_content">
	<div id="new_options_form" data-boom="action/action_news" name="svs_noptions" data-id="<?php echo $id; ?>">
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['post_comments']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('comment', $news['news_comment'], 'new_options_form'); ?>
				</div>
			</div>
		</div>
		<div class="switch_item bbackhover">
			<div class="switch_item_text">
				<?php echo $lang['post_likes']; ?>
			</div>
			<div class="switch_item_switch">
				<div class="switch_wrap">
					<?php echo createSwitchForm('like', $news['news_like'], 'new_options_form'); ?>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomModal(clean());
?>