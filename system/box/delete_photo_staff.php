<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['id'])){ 
	die();
}
$id = escape($_POST['id'], true);
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="pad15">
			<p class="text_large bold bpad10"><?php echo $lang['you_sure']; ?></p>
			<p><?php echo $lang['delete_photo']; ?></p>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_request" data-boom="action/action_photo" name="acs_del_photo" data-id="<?php echo $id; ?>"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomTopModal(clean());
?>