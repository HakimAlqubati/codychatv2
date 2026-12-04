<?php 
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="modal_content">
	<div id="username_form" data-boom="action/action_profile" name="svu_username" data-form-check="new_username">
		<p class="label"><?php echo $lang['username']; ?></p>
		<input type="text" id="new_username" value="<?php echo $data['user_name']; ?>" class="full_input form_data" name="name"/>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="username_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>