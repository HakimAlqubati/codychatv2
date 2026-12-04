<?php
if(!defined('BOOM')){
	die();
}
?>
<div class="out_page_container back_page">
	<div class="out_page_content">
		<div class="out_page_box">
			<div class="pad_box">
				<div id="verify_form" data-boom="action/action_member" name="acu_verify" data-form-check="boom_code">
					<div class="bpad15">
						<img class="large_icon" src="default_images/icons/verify.svg"/>
					</div>
					<div class="bpad10">
						<p class="text_xlarge bold bpad10"><?php echo $lang['active_title']; ?></p>
						<p class="text_med"><?php echo boomThisText($lang['active_message']); ?></p>
					</div>
					<div class="vpad25">
						<input type="text" id="boom_code" placeholder="<?php echo $lang['code']; ?>" class="full_input centered_element sub_input form_data" name="code"/>
					</div>
				</div>
				<div class="tpad10">
					<div class="bpad10">
						<button class="reg_button ok_btn boom_form_request" data-form="verify_form"><i class="fa fa-paper-plane"></i> <?php echo $lang['verify_account']; ?></button>
						<?php if(okVerify()){ ?>
						<button id="vresend" class="resend_hide reg_button theme_btn boom_request" data-boom="action/action_member" name="acu_resend_verify"><?php echo $lang['resend']; ?></button>
						<?php } ?>
					</div>
					<div class="tpad5">
						<p onclick="logOut();" class="link_like tmargin5 bclick" ><?php echo $lang['logout']; ?></p>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>