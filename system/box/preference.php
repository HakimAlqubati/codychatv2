<?php
require(__DIR__ . '/../config_session.php');
$call = '';
$login = '';
$friend = '';
$seen = '';
if(!useCall()){
	$call = 'hidden';
}
if(!isMember($data) || !isSecure($data)){
	$login = 'hidden';
}
if(!isMember($data)){
	$friend = 'hidden';
}
start();
?>
<div class="modal_content">
	<div id="pref_form" data-boom="action/action_profile" name="svu_pref">
		<div class="setting_element <?php echo $call; ?>">
			<p class="label"><?php echo $lang['call']; ?></p>
			<select class="form_data" name="pcall">
				<option <?php echo selCurrent($data['user_call'], 1); ?> value="1"><?php echo $lang['on']; ?></option>
				<?php if(boomAllow(1)){ ?>
				<option <?php echo selCurrent($data['user_call'], 3); ?> value="3"><?php echo $lang['members_only']; ?></option>
				<option <?php echo selCurrent($data['user_call'], 2); ?> value="2"><?php echo $lang['friend_only']; ?></option>
				<?php } ?>
				<option <?php echo selCurrent($data['user_call'], 0); ?> value="0"><?php echo $lang['off']; ?></option>
			</select>
		</div>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['private_mode']; ?></p>
			<select class="form_data" name="ppriv">
				<option <?php echo selCurrent($data['user_private'], 1); ?> value="1"><?php echo $lang['on']; ?></option>
				<?php if(boomAllow(1)){ ?>
				<option <?php echo selCurrent($data['user_private'], 3); ?> value="3"><?php echo $lang['members_only']; ?></option>
				<option <?php echo selCurrent($data['user_private'], 2); ?> value="2"><?php echo $lang['friend_only']; ?></option>
				<?php } ?>
				<option <?php echo selCurrent($data['user_private'], 0); ?> value="0"><?php echo $lang['off']; ?></option>
			</select>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['member_color']; ?></p>
			<select class="form_data" name="pbubble">
				<?php echo onOff($data['user_bubble']); ?>
			</select>
		</div>
		<div class="setting_element">
			<p class="label"><?php echo $lang['auto_pmusic']; ?></p>
			<select class="form_data" name="pmusic">
				<?php echo onOff($data['pmusic']); ?>
			</select>
		</div>
		<div class="setting_element <?php echo $friend; ?>">
			<p class="label"><?php echo $lang['friend_request']; ?></p>
			<select class="form_data" name="pfriend">
				<?php echo onOff($data['ufriend']); ?>
			</select>
		</div>
		<div class="setting_element <?php echo $login; ?>">
			<p class="label"><?php echo $lang['login_allow']; ?></p>
			<select class="form_data" name="plogin">
				<option <?php echo selCurrent($data['ulogin'], 0); ?> value="0"><?php echo $lang['login_all']; ?></option>
				<option <?php echo selCurrent($data['ulogin'], 1); ?> value="1"><?php echo $lang['login_mail']; ?></option>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="pref_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 460);
?>