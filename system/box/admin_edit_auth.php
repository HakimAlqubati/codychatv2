<?php
require(__DIR__ . '/../config_session.php');

if(!canAuth()){
	die();
}

if(!isset($_POST['target'])){
	die();
}

$target = escape($_POST['target'], true);
$user = userDetails($target);
if(authUser($user) || !canEditUser($user, $setting['can_auth'], 0)){
	die();
}
start();
?>
<div class="modal_content centered_element">
	<div class="vpad15">
		<div class="bold text_med bpad5">
			<?php echo $lang['auth']; ?>
		</div>
		<div class="">
			<?php echo $lang['want_auth']; ?>
		</div>
	</div>
</div>
<div class="modal_control centered_element">
	<button class="reg_button theme_btn boom_request" data-boom="action/action_users" name="svs_auth" data-target="<?php echo $user['user_id']; ?>"><?php echo $lang['yes']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>