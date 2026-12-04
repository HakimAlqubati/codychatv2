<?php
require(__DIR__ . '/../config_session.php');

if(!userDj($data)){
	die();
}
start();
?>
<div class="modal_content">
	<div id="onair_form" data-boom="action/action_dj" name="acu_set_onair">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['onair_status']; ?></p>
			<select class="form_data" name="status">
				<?php echo onOff($data['user_onair']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="onair_form"><?php echo $lang['save']; ?></button>
	<button type="button" class="reg_button default_btn close_modal"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomModal(clean(), 360);
?>