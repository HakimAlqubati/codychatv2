<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');
$frameHelper = BOOM_PATH . '/addons/AA_photo_frame/system/frame_helpers.php';
if (!is_file($frameHelper)) {
    echo '<div class="pad15">محرك الإطارات غير مثبت. ثبّت AA_photo_frame أولاً.</div>';
    die();
}
require_once $frameHelper;
aaEnsureFrameSchema();
if(!changeItemStoreUser(5)){
	echo 0;
	die();
}
$forcedFrame = aaFrameLockedUser((int)$data['user_id']);
?>
<div class="note_gold"><p><?= $lang['store_note']; ?></p></div>
<?php if ($forcedFrame) { ?>
<div class="pad15 centered_element"><i class="fa fa-lock"></i><div class="tpad10">إطار رتبتك مثبت من الإدارة، ولا يمكن تغييره أو إزالته من المتجر.</div></div>
<?php die(); } ?>
<div class="modal_content">
	<div class="user_edit_color">
		<div class="user_color" data="<?php echo ($data['user_frame'] ?? ''); ?>">
			<div class="reg_menu_container tmargin10">		
				<div class="reg_menu">
					<ul>
						<li class="reg_menu_item rselected" data="color_tab" data-z="reg_color">Frame</li>
					</ul>
				</div>
			</div> 
			<div id="color_tab">
				<div id="reg_color" class="reg_zone vpad5 flex_frame_list">
					<?php echo frameProfile(($data['user_frame'] ?? ''), 3); ?>
					<div class="clear"></div>
				</div>
			</div>
		</div>
		<div class="clear"></div>
	</div>

</div>
<div class="modal_control">
	<button onclick="saveProfileFrame();" class="reg_button theme_btn"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<script>
saveProfileFrame = function(){
	$.post('addons/aps_store_gold/system/action.php', {
		my_profile_frame: $('.user_color').attr('data'),
        token: utk,
		}, function(response) {
			if(response == 1){
				callSuccess(system.saved);
			}else if(response == 0){
				callError(system.noGold);
			}
			else {
				callError(system.error);
			}
	});
}
</script>