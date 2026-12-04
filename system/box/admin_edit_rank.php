<?php
require(__DIR__ . '/../config_session.php');

if(!boomAllow($setting['can_rank'])){
	die();
}

if(!isset($_POST['target'])){
	die();
}

$target = escape($_POST['target'], true);
$user = userDetails($target);

if(!canRankUser($user)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="rank_form" data-boom="action/action_users" name="acs_rank" data-target="<?php echo $user['user_id']; ?>">
		<p class="label"><?php echo $lang['user_rank']; ?></p>
		<select class="form_data" name="rank">
			<?php echo changeRank($user); ?>
		</select>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="rank_form"><?php echo $lang['save']; ?></button>
	<button type="button" class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>