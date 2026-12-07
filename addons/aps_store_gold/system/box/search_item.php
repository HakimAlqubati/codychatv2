<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');
$search = isset($_POST['data_search_item']) ? (int)$_POST['data_search_item'] : 0;
if (!canManageAddons() || $search < 1) die();
$store = storeDetails($search);
if (empty($store)) die();
?>
<div class="">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text"><?php echo $lang['store_srtitle']; ?> : <?php echo htmlspecialchars((string)$store['store_name'], ENT_QUOTES, 'UTF-8'); ?></p>
			</div>
		</div>
	</div>
	<div class="ulist_container">
		<?php echo listLastMembersStore($store['id']); ?>
	</div>
</div>
<script>
clearItemStore = function(data, item){
	$.post('addons/aps_store_gold/system/action.php', {
		clearUserItem: 1,
		foundUserItem: data,
		foundItem: item,
        token: utk,
		}, function(response) {
			if(response == 5){
				callSuccess(system.saved);
				$('#found'+ data).remove();
			}
			else{
				callError(system.error);
			}
	});	
}
</script>