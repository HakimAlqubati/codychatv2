<?php
require(__DIR__ . '/../../config_session.php');

if(!canManageContact()){
	die();
}
start();
?>
<?php echo elementTitle($lang['manage_contact']); ?>
<div class="page_full">
	<?php if(boomAllow(100)){ ?>
	<div class="page_element">
		<button class="reg_button delete_btn boom_request" data-boom="box/contact_confirm"><?php echo $lang['clear']; ?></button>
	</div>
	<?php } ?>
	<div class="page_element">
		<div id="contact_listing">
			<?php echo listContact(); ?>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>