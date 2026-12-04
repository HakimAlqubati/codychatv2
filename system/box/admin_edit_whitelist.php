<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);
if(!canWhitelist($user)){
	die();
}
if(isGuest($user)){
	die();
}
start();
?>
<div class="modal_content">
	<p class="label"><?php echo $lang['vpn_check']; ?></p>
	<select class="boom_change_request" data-boom="action/action_users" name="svs_vpn" data-target="<?php echo $user['user_id']; ?>">
		<?php echo yesNo($user['uvpn']); ?>
	</select>
</div>
<?php
echo boomOverModal(clean());
?>