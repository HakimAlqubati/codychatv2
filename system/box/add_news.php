<?php
require(__DIR__ . '/../config_session.php');

if(!canPostNews()){
	die();
}
start();
?>
<div class="modal_content">
	<div class="modal_title">
		<?php echo $lang['start_new_post']; ?>
	</div>
	<div class="post_input_container">
		<div id="news_post_form" data-boom="action/action_news" name="acu_add_news" data-comment="1" data-like="1">
			<textarea id="news_data" onkeyup="textArea(this, 120);" maxlength="3000" spellcheck="false" placeholder="<?php echo $lang['type_something']; ?>" class="full_textarea form_data" name="content"></textarea>
			<input id="news_file_key" class="form_data" name="post_file" type="hidden" value="" />
		</div>
		<div id="post_file_data" class="pad10 main_post_data tborder hidden" data-key="">
		</div>
		<div id="post_emo" class="post_emo_content hidden vpad5 back_box tborder">
			<?php echo listSmilies(4); ?>
		</div>
	</div>
	<div class="main_post_control">
		<div id="news_opts" class="main_post_item boom_request" data-boom="box/news_post_options" data-com="1" data-like="1">
			<i class="fa fa-cog"></i>
		</div>
		<div class="bcell_mid">
		</div>
		<div class="main_post_item" onclick="showPostEmoticon();">
			<i class="fa-regular fa-face-smile"></i>
		</div>
		<div class="main_post_item">
			<p id="news_trigger"><i class="fa fa-paperclip"></i></p>
			<input id="news_file" class="boom_file_request" data-boom="action/file_news" name="acs_news_upload" data-trigger="news_trigger" data-max="fileMax" type="file"/>
		</div>
		<div class="main_post_item boom_form_request" data-form="news_post_form">
			<i class="fa fa-paper-plane default_color"></i>
		</div>
	</div>
</div>
<?php
echo boomModal(clean(), 500);
?>