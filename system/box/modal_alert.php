<?php
if($boom['type'] == 'success'){
	$icon = 'success.svg';
}
else if($boom['type'] == 'error'){
	$icon = 'error.svg';
}
else if($boom['type'] == 'warning'){
	$icon = 'warning.svg';
}
else {
	$icon = 'warning.svg';
}
?>
<div class="pad15 close_modal">
	<div class="modal_content">
		<div class="centered_element">
			<div class="bpad5">
				<img class="reg_icon brad50" src="default_images/system/<?php echo $icon; ?>"/>
			</div>
			<div class="tpad15 bpad10 text_xxreg">
				<p><?php echo $boom['content']; ?></p>
			</div>
		</div>
	</div>
	<?php if($boom['button'] === true){ ?>
	<div class="modal_control centered_element">
		<button type="button" class="reg_button ok_btn close_modal"><?php echo $lang['close']; ?></button>
	</div>
	<?php } ?>
</div>