<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$account = escape($_POST['target'], true);
$user = userDetails($account);
if(empty($user)){
	echo 0;
	die();
}
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="vpad15">
			<div class="centered_element">
				<img class="large_avatar brad50" src="<?php echo myAvatar($user['user_tumb']); ?>"/>
			</div>
			<div class="text_large bold bpad15">
				<?php echo $user['user_name']; ?>
			</div>
			<div class="">
				<?php echo $lang['want_delete']; ?>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_request" data-boom="action/action_users" name="acs_del_user" data-target="<?php echo $user['user_id']; ?>"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>