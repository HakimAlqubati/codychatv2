<?php 
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canModifyName($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="staff_name_form" data-boom="action/action_users" name="svs_name" data-target="<?php echo $user['user_id']; ?>">
		<p class="label"><?php echo $lang['username']; ?></p>
		<input type="text" id="new_user_username" class="full_input form_data" name="name" value="<?php echo $user['user_name']; ?>"/>
	</div>
</div>
<div class="modal_control">
	<button onclick="adminSaveName(<?php echo $user['user_id']; ?>);" class="reg_button theme_btn boom_form_request" data-form="staff_name_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>