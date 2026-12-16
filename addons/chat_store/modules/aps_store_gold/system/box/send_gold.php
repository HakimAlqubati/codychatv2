<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
$gold = isset($_POST['user_gold']) ? (int)$_POST['user_gold'] : 0;
if (!canManageAddons() || $gold < 1) die();
$user = userDetails($gold);
if (empty($user) || isBot($user)) die();
?>
<div class="pad15" style="direction: rtl;">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_top centered_element bold pad5">
				<p class="text_med"><?php echo $lang['store_sdto']; ?>  : <?php echo htmlspecialchars((string)$user['user_name'], ENT_QUOTES, 'UTF-8'); ?></p>
			</div>
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text"><?php echo $lang['store_sdcount']; ?>:  <b class="error"><?php echo COUNTGOLD; ?></b></p>
				<p class="text_small sub_text" style="display: flex;justify-content: center;"><?php echo $lang['store_sdcgold']; ?> <?php echo htmlspecialchars((string)$user['user_name'], ENT_QUOTES, 'UTF-8'); ?>  :  <b class="error">  <?php echo $user['user_gold']; ?> </b></p>
			</div> 
		</div>
	</div>
	<div class="setting_element ">
		<p class="label"><?php echo $lang['store_sdcans']; ?></p>
		<input id="store_name" class="full_input" type="number" placeholder="<?php echo $lang['store_sddata']; ?> <?php echo $user['user_gold']; ?>">
	</div>
	<div class="sub_list_option" style="width: 25%;">
		<button onclick="SendGoldStore(<?php echo $user['user_id']; ?>);" type="button" class=" reg_button theme_btn"><i class="fa fa fa-send"></i> <?php echo $lang['send']; ?> </button>
	</div>
</div>
<script>
SendGoldStore = function(data){
	$.post('addons/chat_store/modules/aps_store_gold/system/action.php', {
		send_gold_store: 1,
		gold: $('#store_name').val(),
		user_gold_id: data,
        token: utk,
		}, function(response) {
			if(response == 5){
				callSuccess(system.saved);
				openSendGold(data);
			}
			else{
				callError(system.error);
			}
	});	
}
</script>