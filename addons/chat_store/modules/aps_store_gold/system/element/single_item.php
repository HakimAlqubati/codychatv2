<div class="vip_plan sub_list_item blist " onclick="<?php echo $boom['store_click']; ?>();">
	<div class="bcell_mid vip_plan_title bold">
		<?php echo $boom['store_name']; ?>
		<p class="text_small sub_text">
			<?php echo ($boom['store_info'] == 'empty') ? $boom['store_info'] : ''; ?>
		</p>
	</div>
	<div class="bcell_mid_right vip_price_cell rtl_aleft btable">
		<button onclick="<?php echo $boom['store_click']; ?>();"  class="card_button warn_btn bmargin5"> <?php echo $lang['store_use']; ?> </button>
	</div>
</div>
