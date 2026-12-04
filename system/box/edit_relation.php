<?php
require(__DIR__ . '/../config_session.php');
start();
?>
<div class="modal_content">
	<div id="relation_form" data-boom="action/action_profile" name="svu_relation">
		<div class="setting_element ">
			<p class="label"><?php echo $lang['relationship']; ?></p>
			<select id="set_profile_relation" class="form_data" name="relation">
				<?php echo listRelation($data['user_relation']); ?>
			</select>
		</div>
	</div>
</div>
<div class="modal_control">
	<button type="button" class="reg_button theme_btn boom_form_request" data-form="relation_form"><?php echo $lang['save']; ?></button>
</div>
<?php
echo boomOverModal(clean());
?>