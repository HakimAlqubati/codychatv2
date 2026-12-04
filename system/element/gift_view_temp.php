<div id="view_gift_template" class="hidden">
	<div class="modal_content">
		<div id="view_gift_id" data="" class="centered_element tpad25">
			<div class="bpad3">
				<img id="view_gift_img" class="gift_received" src=""/>
			</div>
			<div class="vpad15">
				<div id="view_gift_title" class="text_med bold">
				</div>
			</div>
		</div>
	</div>
	<div class="modal_control centered_element">
		<button class="reg_button ok_btn close_modal"><?php echo $lang['close']; ?></button>
		<?php if($boom == 1){ ?>
		<button id="gift_delete" class="reg_button default_btn"><?php echo $lang['delete']; ?></button>
		<?php } ?>
	</div>
</div>