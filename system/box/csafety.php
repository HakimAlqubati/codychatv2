<?php
require(__DIR__ . '/../config_session.php');

start();
?>
<div class="modal_content">
	<div id="csafety_form" data-boom="action/action_profile" name="svu_csafety">
		<div class="bpad15 text_med bold">
			<i class="fa fa-exclamation-triangle warn"></i> <?php echo $lang['child_safety']; ?>
		</div>
		<div class="bpad10">
			<p class="text_small" ><?php echo $lang['csafety_warning']; ?></p>
		</div>
		<div class="setting_element">
			<select id="report_reason" class="form_data" name="safety">
				<?php echo onOff($data['uchild']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="csafety_form"><?php echo $lang['save']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 400);
die();
?>