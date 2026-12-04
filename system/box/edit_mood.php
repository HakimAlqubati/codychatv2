<?php
require(__DIR__ . '/../config_session.php');
if(!canMood()){ 
	die();
}
start();
?>
<div class="modal_title">
	<?php echo $lang['mood']; ?>
</div>
<div class="modal_content">
	<div id="mood_form" data-boom="action/action_profile" name="svu_mood">
		<div class="mood_content">
			<input id="set_mood" maxlength="30" class="full_input form_data" name="mood" value="<?php echo $data['user_mood']; ?>" autocomplete="off" type="text"/>
		</div>
	</div>
</div>
<div class="modal_control">
	<button class="reg_button theme_btn boom_form_request" data-form="mood_form"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>