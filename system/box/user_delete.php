<?php
require(__DIR__ . '/../config_session.php');
if(!boomAllow(1)){ 
	die();
}
start();
?>
<div class="modal_content">
	<div id="del_account_form" data-boom="action/action_secure" name="acu_del_self" data-form-check="delete_account_password">
		<div>
			<p class="text_med bold bpad5"><i class="fa fa-exclamation-triangle error"></i> <?php echo $lang['close_account']; ?></p>
			<p class="sub_text text_small"><?php echo $lang['close_message']; ?></p>
		</div>
		<div class="vpad15 ">
			<p class="label"><?php echo $lang['password']; ?></p>
			<input id="delete_account_password" type="password" class="full_input form_data" name="password"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button delete_btn boom_form_request" data-form="del_account_form"><i class="fa fa-trash-can"></i> <?php echo $lang['delete']; ?></button>
	<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
</div>
<?php
echo boomOverModal(clean(), 500);
?>