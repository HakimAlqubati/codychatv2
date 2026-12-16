<?php if($boom['type'] == 'profile'){ ?>
<div id="mphoto<?php echo $boom['id']; ?>" class="photo_item">
	<img data-fancybox="" href="photo/<?php echo $boom['photo_full']; ?>" src="photo/<?php echo $boom['photo_tumb']; ?>"/>
</div>
<?php } ?>
<?php if($boom['type'] == 'self'){ ?>
<div id="mphoto<?php echo $boom['id']; ?>" class="photo_item">
	<img data-fancybox="" href="photo/<?php echo $boom['photo_full']; ?>" src="photo/<?php echo $boom['photo_tumb']; ?>"/>
	<div class="del_photo olay boom_request" data-boom="box/delete_photo" data-id="<?php echo $boom['id']; ?>">
		<div class="bcell_mid centered_element">
			<i class="fa fa-times"></i>
		</div>
	</div>
</div>
<?php } ?>
<?php if($boom['type'] == 'staff'){ ?>
<div id="mphoto<?php echo $boom['id']; ?>" class="photo_item">
	<img data-fancybox="" href="photo/<?php echo $boom['photo_full']; ?>" src="photo/<?php echo $boom['photo_tumb']; ?>"/>
	<div class="del_photo olay boom_request" data-boom="box/delete_photo_staff" data-id="<?php echo $boom['id']; ?>">
		<div class="bcell_mid centered_element">
			<i class="fa fa-times"></i>
		</div>
	</div>
</div>
<?php } ?>
