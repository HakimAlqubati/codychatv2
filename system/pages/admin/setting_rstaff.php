<?php
require(__DIR__ . '/../../config_session.php');

if(!boomAllow(100)){
	die();
}
start();
?>
<?php echo elementTitle($lang['room_permission']); ?>
<div class="page_full">

	<div>		
		<div class="tab_menu">
			<ul>
				<li class="tab_menu_item tab_selected" data="staffperm" data-z="staff_act"><?php echo $lang['action']; ?></li>
			</ul>
		</div>
	</div>
	<div class="page_element">
		<div id="staffperm">
			<div id="staff_act" class="tab_zone">
				<div id="staff_room_form" data-boom="action/system_save" name="sva_rperm" class="form_content">
					<div class="setting_element">
						<p class="label"><?php echo $lang['can_rlogs']; ?></p>
						<select class="form_data" name="can_rlogs">
							<?php echo listRoomStaffRank($setting['can_rlogs']); ?>
						</select>
					</div>
					<div class="setting_element">
						<p class="label"><?php echo $lang['can_clear']; ?></p>
						<select class="form_data" name="can_rclear">
							<?php echo listRoomStaffRank($setting['can_rclear']); ?>
						</select>
					</div>
				</div>
				<div class="form_control">
					<button type="button" class="reg_button theme_btn boom_form_request" data-form="staff_room_form"><?php echo $lang['save']; ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
<?php
echo boomPage(clean());
?>