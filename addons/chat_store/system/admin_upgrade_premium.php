<?php 
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');

if(!isset($_POST['target'])){
	echo 0;
	die();
}
$target = escape($_POST['target']);
$user = userDetails($target);

if(!boomAllow(11)){
	die();
}
?>
<div class="pad20">
	<p class="label">Promotion to membership</p>
	<select id="upgrade_premium_user" onchange="upgradeUserPremium(<?php echo $user['user_id']; ?>);">
		<option <?php echo selCurrent($user['user_prim'], 0); ?> value="0">No premium</option>
		<option <?php echo selCurrent($user['user_prim'], 1); ?> value="1">premium 7 days</option>
		<option <?php echo selCurrent($user['user_prim'], 2); ?> value="2">premium 15 days</option>
		<option <?php echo selCurrent($user['user_prim'], 3); ?> value="3">Primum 1 month</option>
		<option <?php echo selCurrent($user['user_prim'], 4); ?> value="4">Premium 6 months</option>
		<option <?php echo selCurrent($user['user_prim'], 5); ?> value="5">Premium 1 year</option>
	</select>
</div>