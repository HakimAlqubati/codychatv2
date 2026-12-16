<?php
require(__DIR__ . '/../config_session.php');

if(!boomAllow(100)){
	die();
}
if(!isset($_POST['id'])){
	die();
}

$id = escape($_POST['id'], true);
$style = styleDetails($id);
if(empty($style)){
	die();
}
$style['preview'] = true;
start();
?>
<div class="tpad25">
	<?php echo boomTemplate('element/profile_style', $style); ?>
</div>
<?php
echo boomOverModal(clean(), 500);
?>