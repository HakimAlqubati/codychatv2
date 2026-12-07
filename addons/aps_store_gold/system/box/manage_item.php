<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');
$manage = isset($_POST['manage_item']) ? (int)$_POST['manage_item'] : 0;
if (!canManageAddons() || $manage < 1) die();
$store = storeDetails($manage);
if (empty($store)) die();
?>
<div class="modal_content">
	<div class="setting_element">
		<p class="label"><?php echo $lang['store_chname']; ?> : </p>
		<input id="store_name" class="full_input" type="text" value="<?php echo htmlspecialchars((string)$store['store_name'], ENT_QUOTES, 'UTF-8'); ?>">
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['store_chprice']; ?> : </p>
		<input id="store_golds" class="full_input" type="text" value="<?php echo $store['store_gold']; ?>">
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['limit_feature']; ?></p>
		<select id="store_rank">
			<?= listRank($store['store_rank']); ?>
		</select>
	</div>
	<div class="setting_element">
		<p class="label"><?= $lang['payment_method']; ?></p>
		<select id="store_method">
			<option value="1" <?php echo selCurrent($store['store_type'], 1); ?>><?php echo $lang['gold']; ?></option>
			<option value="2" <?php echo selCurrent($store['store_type'], 2); ?>><?php echo $lang['ruby']; ?></option>
		</select>
	</div>
</div>
<div class="modal_control">
	<button onclick="changeItem(<?php echo $manage; ?>);" type="button" class="reg_button theme_btn"><i class="fa fa-save"></i> <?php echo $lang['save']; ?></button>
</div>
<script data-cfasync="false">
changeItem = function(data){
	$.post('addons/aps_store_gold/system/action.php', {
		change_item: data,
		store_name: $('#store_name').val(),
		store_gold: $('#store_golds').val(),
		store_rank: $('#store_rank').val(),
		store_method: $('#store_method').val(),
        token: utk
		}, function(response) {
			if(response == 5){
				callSuccess(system.saved);
			}
			else{
				callError(system.error);
			}
	});	
}
</script>