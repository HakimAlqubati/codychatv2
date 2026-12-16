<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['id'])){
	die();
}

$info = basename($_POST['id']);

if (!preg_match('/^[A-Za-z0-9_-]+$/', $info)) { 
	die();
}
if(!is_file(BOOM_PATH . '/system/help/' . $info . '.php')){
	die();
}
ob_start();
?>
<div class="info_container pad10">
	<div class="info_content">
		<?php echo boomTemplate('help/' . $info); ?>
	</div>
</div>
<?php
echo boomTopModal(ob_get_clean(), 500);
?>