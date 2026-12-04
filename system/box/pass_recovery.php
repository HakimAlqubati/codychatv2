<?php 
require(__DIR__ . '/../config.php');
start();
?>
<div class="modal_title">
	<?php echo $lang['recovery']; ?>
</div>
<div class="modal_content">
	<div id="recovery_form" data-boom="action/recovery" name="acu_send_recovery" data-form-check="recovery_email">
		<input id="recovery_email" class="full_input form_data" name="rec_email" maxlength="80" type="text" placeholder="<?php echo $lang['email']; ?>">
	</div>
</div>
<div class="modal_control">
	<button onclick="sendRecovery();" type="button" class="large_button full_button theme_btn boom_form_request" data-form="recovery_form"><?php echo $lang['recover']; ?></button>
</div>
<?php
echo boomModal(clean());
?>