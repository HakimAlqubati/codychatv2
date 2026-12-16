<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="pad15">
			<p class="text_large bold vpad10"><?php echo $lang['you_sure']; ?></p>
			<p><?php echo $lang['private_read']; ?></p>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_request" data-boom="action/action_member" name="acu_priv_read"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>