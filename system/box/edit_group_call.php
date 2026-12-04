<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['id'])){
	die();
}
$id = escape($_POST['id'], true);
$call = groupCallDetails($id);
if(empty($call)){
	die();
}
if(!canEditCall($call)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="save_gcall_form" data-boom="action/action_group_call" name="svu_gcall" data-id="<?php echo $call['call_id']; ?>">
		<div class="setting_element">
			<p class="label"><?php echo $lang['room_name']; ?></p>
			<input class="full_input form_data" name="name" type="text" maxlength="30" value="<?php echo $call['call_name']; ?>"/>
		</div>
		<?php if(mySelf($call['call_creator'])){ ?>
		<div class="setting_element">
			<p class="label"><?php echo $lang['password']; ?> <span class="theme_color text_xsmall"><?php echo $lang['optional']; ?></span></p>
			<input class="full_input form_data" name="password" type="text" maxlength="20" value="<?php echo $call['call_password']; ?>"/>
		</div>
		<?php } ?>
		<div class="setting_element ">
			<p class="label"><?php echo $lang['room_type']; ?></p>
			<select class="form_data" name="access">
				<?php echo listRoomAccess($call['call_access']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="save_gcall_form"><?php echo $lang['save']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomModal(clean());
?>