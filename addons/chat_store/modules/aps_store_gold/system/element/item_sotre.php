<div class="vip_plan sub_list_item blist store_item" onclick="storePlan(this, '<?php echo $boom['store_click']; ?>');">
	<div class="bcell_mid vip_checkbox input_item">
		<i class="fa-regular fa-circle"></i>
	</div>
	<div class="bcell_mid bold store_table">
		<p><?php echo htmlspecialchars((string)$boom['store_name'], ENT_QUOTES, 'UTF-8'); ?> </p>
	</div>
	<div class="bcell_mid_right vip_price_cell rtl_aleft">
		<div class="bcell_mid gold_text bold"><?php if((int)$boom['store_gold'] === 0){ echo 'مجاني'; } else { ?><img style="width: 13px;" src="<?php echo walletIcon($boom['store_type']); ?>"/> <?php echo (int)$boom['store_gold']; ?><?php } ?></div>
	</div>
</div>
