<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
$manage = isset($_POST['manage_item']) ? (int)$_POST['manage_item'] : 0;
if (!canManageAddons() || $manage < 1) die();
$store = storeDetails($manage);
if (empty($store)) die();
$isFree = (int)($store['store_gold'] ?? 0) === 0;
?>
<div class="modal_content">
	<div class="setting_element">
		<p class="label"><?php echo $lang['store_chname']; ?> : </p>
		<input id="store_name" class="full_input" type="text" value="<?php echo htmlspecialchars((string)$store['store_name'], ENT_QUOTES, 'UTF-8'); ?>">
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['store_chprice']; ?> : </p>
		<input id="store_golds" class="full_input" type="number" min="1" max="100000000" step="1" value="<?php echo $isFree ? 100 : (int)$store['store_gold']; ?>" <?php echo $isFree ? 'disabled' : ''; ?>>
	</div>
	<div class="setting_element">
		<label class="label"><input type="checkbox" id="store_free" value="1" <?php echo $isFree ? 'checked' : ''; ?>> مجانية لهذه الخدمة</label>
		<p class="sub_text">عند تفعيل المجانية يصبح السعر صفراً مع بقاء شرط الرتبة كما هو.</p>
	</div>
	<div class="setting_element">
		<p class="label"><?php echo $lang['limit_feature']; ?></p>
		<select id="store_rank">
			<?= listRank($store['store_rank']); ?>
		</select>
	</div>
	<div class="setting_element">
		<p class="label">حالة الخدمة</p>
		<select id="store_active"><option value="1" <?php echo (int)($store['is_active']??1)===1?'selected':''; ?>>منشورة</option><option value="0" <?php echo (int)($store['is_active']??1)===0?'selected':''; ?>>مخفية</option></select>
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
$(document).off('change.apsStoreFree', '#store_free').on('change.apsStoreFree', '#store_free', function(){
    $('#store_golds').prop('disabled', this.checked);
    if(this.checked){ $('#store_golds').attr('data-last-price', $('#store_golds').val()); }
    else if($('#store_golds').val() === '0' || $('#store_golds').val() === ''){ $('#store_golds').val($('#store_golds').attr('data-last-price') || 100); }
});
changeItem = function(data){
	var isFree = $('#store_free').is(':checked');
    var price = isFree ? 0 : parseInt($('#store_golds').val(), 10);
    if(!isFree && (!Number.isInteger(price) || price < 1 || price > 100000000)){ callError('يرجى إدخال سعر صحيح أو اختيار المجانية'); return; }
	$.post('addons/chat_store/modules/aps_store_gold/system/action.php', {
		change_item: data,
		store_name: $('#store_name').val(),
		store_gold: price,
		store_rank: $('#store_rank').val(),
		store_method: $('#store_method').val(),
        store_active: $('#store_active').val(),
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