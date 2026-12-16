<?php 
require(__DIR__ . '/../config.php');
start();
?>
<div id="login_form_box">
	<div class="modal_title">
		<?php echo $lang['login']; ?>
	</div>
	<div class="modal_content">
		<div id="main_login_form" data-boom="action/login" name="acu_login" data-form-check="login_username,login_password">
			<div class="bpad15">
				<input id="login_username" class="user_username full_input form_data" name="username" autocomplete="username" type="text" maxlength="50" placeholder="<?php echo $lang['name_email']; ?>">
			</div>
			<div>
				<input id="login_password"  class="full_input form_data" name="password" maxlength="30" autocomplete="current-password" type="password" placeholder="<?php echo $lang['password']; ?>">
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button id="trigger_login" type="button" class="theme_btn full_button large_button boom_form_request" data-form="main_login_form"><i class="fa fa-sign-in"></i> <?php echo $lang['login']; ?></button>
		<div class="forgot_pass_elem tpad15">
			<p class="forgot_password text_small bclick sub_text boom_request" data-boom="box/pass_recovery"><?php echo $lang['forgot']; ?></p>
		</div>
	</div>
</div>
<?php
echo boomModal(clean());
?>