<?php
require(__DIR__ . '/../config_session.php');

if(!useWall() || muted()){
	die();
}
start();
?>
<div class="modal_content">
	<div class="modal_title">
		<?php echo $lang['start_new_post']; ?>
	</div>
	<div class="post_input_container">
		<div id="wall_post_form" data-boom="action/action_wall" name="acu_add_wall" data-comment="1" data-like="1">
			<textarea id="friend_post" onkeyup="textArea(this, 120);" spellcheck="false" maxlength="500" placeholder="<?php echo $lang['type_something']; ?>" class="full_textarea form_data" name="content"></textarea>
			<input id="wall_file_key" class="form_data" name="post_file" type="hidden" value="" />
		</div>
		<div id="post_file_data" class="pad10 main_post_data tborder hidden" data-key="">
		</div>
		<div id="post_emo" class="post_emo_content hidden vpad5 back_box tborder">
			<?php echo listSmilies(3); ?>
		</div>
	</div>
	<div class="main_post_control">
		<div id="wall_opts" class="main_post_item boom_request" data-boom="box/wall_post_options" data-com="1" data-like="1">
			<i class="fa fa-cog"></i>
		</div>
		<div class="bcell_mid">
		</div>
		<div class="main_post_item" onclick="showPostEmoticon();">
			<i class="fa-regular fa-face-smile"></i>
		</div>
		<?php if(canUploadWall()){ ?>
		<div class="main_post_item">
			<p id="wall_trigger"><i class="fa fa-paperclip"></i></p>
			<input id="wall_file" class="boom_file_request" data-boom="action/file_wall" name="acu_wall_upload" data-trigger="wall_trigger" data-max="fileMax" type="file"/>
		</div>
		<?php } ?>
		<div class="main_post_item boom_form_request" data-form="wall_post_form">
			<i class="fa fa-paper-plane default_color"></i>
		</div>
	</div>
</div>
<?php
echo boomModal(clean(), 500);
?>