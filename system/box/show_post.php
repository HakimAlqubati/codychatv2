<?php
require(__DIR__ . '/../config_session.php');

if(!isset($_POST['id'])){
	die();
}
$postid = escape($_POST["id"], true);
if(!canPostAction($postid)){
	die();
}
start();
?>
<div class="left_keep pad20">
	<?php echo showWallPost($postid); ?>
</div>
<?php
echo boomLeftPanel(clean(), $lang['wall']);
?>