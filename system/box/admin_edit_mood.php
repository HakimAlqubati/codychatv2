<?php 
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canModifyMood($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="staff_mood_form" data-boom="action/action_users" name="svs_mood" data-target="<?php echo $user['user_id']; ?>">
		<p class="label"><?php echo $lang['mood']; ?></p>
		<input type="text" id="new_user_mood" class="full_input form_data" name="mood" value="<?php echo $user['user_mood']; ?>"/>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="staff_mood_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>