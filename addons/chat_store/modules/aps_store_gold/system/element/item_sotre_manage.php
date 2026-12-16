<div class="vip_plan sub_list_item blist store_item sub_list_item blisting">
	<div class="bcell_mid vip_plan_title bold store_table">
		<p><?php echo htmlspecialchars((string)$boom['store_name'], ENT_QUOTES, 'UTF-8'); ?> <span class="sub_text"><?php echo (int)$boom['store_gold'] === 0 ? '— مجاني' : '— السعر: '.(int)$boom['store_gold']; ?></span></p>
	</div>
	<div class="bcell_mid_right vip_price_cell rtl_aleft btable">
		<div class="btable">
			<div onclick="openDataItem(<?php echo $boom['id']; ?>);" class="sub_list_option"><i class="fa fa-edit"></i></div>
			<div onclick="deleteApsStoreItem(<?php echo (int)$boom['id']; ?>);" class="sub_list_option"><i class="fa fa-eye-slash"></i></div>
		</div>
	</div>
</div>
