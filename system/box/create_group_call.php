<?php
require(__DIR__ . '/../config_session.php');

if(!canCreateGroupCall()){
	echo 0;
	die();
}
start();
?>
<div id="group_call_select" class="">
	<div class="modal_content">
		<div class="centered_element hpad25">
			<p class="vpad5"><?php echo $lang['call_select']; ?></p>
		</div>
	</div>
	<div class="modal_control centered_element">
		<?php if(canCreateVideoGroupCall()){ ?>
		<div>
			<button data-type="1" class="group_call_type delete_btn large_button"><i class="fa fa-video-camera"></i>  <?php echo $lang['video_call']; ?></button>
		</div>
		<?php } ?>
		<?php if(canCreateAudioGroupCall()){ ?>
		<div class="tpad10">
			<button data-type="2" class="group_call_type default_btn large_button"><i class="fa fa-microphone"></i> <?php echo $lang['audio_call']; ?></button>
		</div>
		<?php } ?>
	</div>
</div>
<div id="group_call_form" class="fhide" data-type="">
	<div class="modal_content">
		<div id="add_gcall_form" data-boom="action/action_group_call" name="svu_add_gcall" data-type="1">
			<div class="setting_element">
				<p class="label"><?php echo $lang['room_name']; ?></p>
				<input class="full_input form_data" name="name" type="text" maxlength="30" />
			</div>
			<div class="setting_element">
				<p class="label"><?php echo $lang['password']; ?> <span class="theme_color text_xsmall"><?php echo $lang['optional']; ?></span></p>
				<input id="call_password" class="full_input form_data" name="password" type="text" maxlength="20"/>
			</div>
			<div class="setting_element">	
				<p class="label"><?php echo $lang['room_type']; ?></p>
				<select  class="select_room form_data" name="access"  id="set_call_access">
					<?php echo listRoomAccess(); ?>
				</select>
			</div>
		</div>
	</div>
	<div class="modal_control">
		<button type="button" class="reg_button theme_btn boom_form_request" data-form="add_gcall_form"><?php echo $lang['create']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<script>
$(document).on('click', '.group_call_type', function() {
    const type = $(this).data('type');
    $('#add_gcall_form').attr('data-type', type);
    $('#group_call_select').addClass('fhide');
    $('#group_call_form').removeClass('fhide');
	selectIt();
});
</script>
<?php
echo boomOverModal(clean());
?>