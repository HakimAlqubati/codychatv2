<?php
require(__DIR__ . '/../config_session.php');

if(!usePhoto()){
	die();
}

if(!isset($_POST['target'])){
	die();
}
$target = escape($_POST['target'], true);
$user = userDetails($target);

if(empty($user)){
	die();
}
if(!mySelf($target) && function_exists('megaStoreProfileLocked') && megaStoreProfileLocked($target)){ die(); }
if(!canPhoto($user)){
	die();
}
start();
?>
<div class="photo_gallery">
	<?php echo loadPhoto($user, 'profile'); ?>
</div>
<?php
echo batch(
	batchContent('prophoto', clean()),
	batchRemoveClass('pro_user_photo', 'boom_request'),
);
?>