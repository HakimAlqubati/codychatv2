<?php
require(__DIR__ . '/../config_session.php');
$count = photoCount($data);
start();
?>
<div class="modal_content pad5">
	<div class="btable vpad15 bborder">
	<?php if(canPhoto($data) && canUploadPhoto($data)){ ?>
	<div id="photoup" class="bcell_mid <?php if(maxPhoto($count)){ echo 'hidden'; } ?>">
		<div class="btable_auto brelative">
			<button id="photo_trigger" class="ok_btn reg_button boom_pick_file"><i class="fa fa-plus"></i> <?php echo $lang['add']; ?></button>
			<input id="add_photo" class="up_input boom_file_request" data-boom="action/action_photo" name="acu_add_photo" data-trigger="photo_trigger" data-max="photoMax" accept="image/*" type="file">
		</div>
	</div>
	<?php } ?>
	<div class="bcell_bottom aright text_med bold">
		<p><span id="curphoto"><?php echo $count; ?></span> / <span data="<?php echo $setting['max_photo']; ?>" id="maxphoto"><?php echo $setting['max_photo']; ?></span>
	</div>
	</div>
	<div id="my_photos">
		<div id="my_photo" class="photo_gallery tpad15">
			<?php echo loadPhoto($data, 'self'); ?>
		</div>
	</div>
</div>
<?php
echo boomOverModal(clean(), 460);
?>