<?php
require(__DIR__ . '/../config_session.php');
if(!boomAllow(100)){
	die();
}
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="pad15">
			<p class="text_large bold bpad10"><?php echo $lang['you_sure']; ?></p>
			<p><?php echo $lang['console_clear']; ?></p>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_load_request" data-boom="action/system_console" name="aca_cconsole"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>