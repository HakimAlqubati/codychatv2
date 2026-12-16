<?php
require(__DIR__ . '/../config_session.php');

$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!isStaff($data)){
	die();
}
if(empty($user)){
	die();
}
if(!canNote($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div class="tpad15">
		<div id="note_form" data-boom="action/action_staff" name="svs_user_note" data-target="<?php echo $user['user_id']; ?>">
			<textarea id="set_user_note" class="xlarge_textarea about_area full_textarea form_data" name="note" spellcheck="false" maxlength="10000" ><?php echo getUserData($user, 'user_note'); ?></textarea>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="note_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>