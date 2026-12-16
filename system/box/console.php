<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="modal_content">
	<div id="console_form" data-boom="action/console" name="acs_console">
		<p class="label"><?php echo $lang['console']; ?></p>
		<input class="full_input form_data" name="console" id="console_content"/>
	</div>
</div>
<div class="modal_control">
	<button id="send_console" class="reg_button theme_btn boom_form_request" data-form="console_form"><?php echo $lang['execute']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>