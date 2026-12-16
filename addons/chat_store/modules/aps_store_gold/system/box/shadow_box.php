<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
if(!changeItemStoreUser(2)){
	echo 0;
	die();
}
?>
<div class="note_gold"><p><?= $lang['store_note']; ?></p></div>
<div class="modal_content">
	<div class="user_edit_color">
		<div class="user_color" data="<?php echo $data['user_shadow']; ?>">
			<div class="reg_menu_container tmargin10">		
				<div class="reg_menu">
					<ul>
						<li class="reg_menu_item rselected" data="color_tab" data-z="reg_color">shadow</li>
					</ul>
				</div>
			</div> 
			<div id="color_tab">
				<div id="reg_color" class="reg_zone vpad5">
					<?php echo shadowProfile($data['user_shadow'], 3); ?>
					<div class="clear"></div>
				</div>
			</div>
		</div>
		<div class="clear"></div>
	</div>

</div>
<div class="modal_control">
	<button onclick="saveProfileShadow();" class="reg_button theme_btn"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<script>
saveProfileShadow = function(){
	$.post('addons/chat_store/modules/aps_store_gold/system/action.php', {
		my_profile_shadow: $('.user_color').attr('data'),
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