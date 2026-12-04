<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!canBan()){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canBanUser($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="ban_form" data-boom="action/action" name="acs_add_action" data-action="ban" data-target="<?php echo $user['user_id']; ?>">
		<p class="label"><?php echo $lang['reason']; ?> <span class="sub_text text_xsmall"><?php echo $lang['optional']; ?></span></p>
		<textarea id="ban_reason" maxlength="300" class="full_textarea small_textarea form_data" name="reason" type="text"></textarea>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button delete_btn boom_form_request" data-form="ban_form"><?php echo $lang['ban']; ?></button>
	<button class="close_modal reg_button default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>