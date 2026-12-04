<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['target'])){
	die();
}

if(!canManagePhoto()){
	die();
}

$target = escape($_POST['target'], true);
$user = userDetails($target, true);

if(empty($user)){
	die();
}
if(!canModifyPhoto($user)){
	die();
}
start();
?>
<div class="modal_content pad5">
	<div id="my_photos" class="tpad15">
		<div id="my_photo" class="photo_gallery">
			<?php echo loadPhoto($user, 'staff'); ?>
		</div>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>