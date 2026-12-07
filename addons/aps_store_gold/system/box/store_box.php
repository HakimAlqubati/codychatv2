<?php
$load_addons = 'aps_store_gold';
require_once('../../../../system/config_addons.php');
?>
<div class="pad15">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_top centered_element bold pad5">
				<p class="text_med"><?php echo $lang['store_title']; ?></p>
			</div>
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text"><?php echo $lang['store_sub']; ?></p>
                <button type="button" class="reg_button default_btn tmargin10" onclick="openPurchases();"><i class="fa fa-history"></i> مشترياتي</button>
			</div>
			<div class="vpad10 centered_element">
				<div class="btable">
					<div id="gold" class="bcell_mid gold_text bold hpad5">
						<img width="13px" src="<?php echo goldIcon(); ?>"/> <?php echo $data['user_gold']; ?>
					</div>
					<div id="gold" class="bcell_mid gold_text bold hpad5">
						<img width="13px" src="<?php echo rubyIcon(); ?>"/> <?php echo $data['user_ruby']; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="">
		<?php echo productStore(); ?>
	</div>
	<div id="store_cart" class="modal_control centered_element hidden">
		<p class="bpad15"><?php echo $lang['store_ac']; ?></p>
		<button id="click_store" onclick="" class="large_button ok_btn bmargin5"><i class="fa fa-external-link-square"></i> <?php echo $lang['store_push']; ?></button>
	</div>
</div>
<script data-cfasync="false">
	storePlan = function(item, plan){
		if($('#store_cart').attr('value') == plan){
			$(item).children('.vip_checkbox').children('i').removeClass('fa-circle-check').addClass('fa-circle').removeClass('success');
			$('#store_cart').attr('value', '');
			$('#click_store').attr('onclick', '');
			$('#store_cart').hide();
		}
		else {
			$('#store_cart').attr('value', plan);
			$('#click_store').attr('onclick', plan + '();');
			$('.vip_checkbox').children('i').removeClass('fa-circle-check').addClass('fa-circle').removeClass('success');
			$(item).children('.vip_checkbox').children('i').removeClass('fa-circle').addClass('fa-circle-check').addClass('success');
			$('#store_cart').show();
		}
	}
</script>