<?php
require(__DIR__ . '/../config_session.php');
if(!isset($_POST['target'])){
	die();
}
if(!canDeletePrivate()){
	die();
}
$id = escape($_POST['target'], true);
start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="pad15">
			<p class="text_large bold bpad10"><?php echo $lang['you_sure']; ?></p>
			<p><?php echo $lang['delete_private']; ?></p>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_request" data-boom="action/action_chat" name="acu_del_plogs" data-target="<?php echo $id; ?>"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>