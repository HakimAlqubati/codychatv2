<?php
require(__DIR__ . '/../config_session.php');

if(!setPost('id','type')){
	die();
}

$type = escape($_POST['type']);
$id = escape($_POST['id'], true);

if($type == 'wall'){
	$file = 'system/action/action_wall.php';
	$name = 'acu_del_wall';
}
else if($type == 'wall_reply'){
	$file = 'system/action/action_wall.php';
	$name = 'acu_del_wreply';
}
else if($type == 'news'){
	$file = 'system/action/action_news.php';
	$name = 'acs_del_news';
}
else if($type == 'news_reply'){
	$file = 'system/action/action_news.php';
	$name = 'acu_del_nreply';
}
else {
	die();
}

start();
?>
<div class="centered_element">
	<div class="modal_content">
		<div class="pad15">
			<p class="text_large bold bpad10"><?php echo $lang['you_sure']; ?></p>
			<p><?php echo $lang['delete_post']; ?></p>
		</div>
	</div>
	<div class="modal_control">
		<button class="reg_button theme_btn boom_request" data-boom="<?php echo $file; ?>" name="<?php echo $name; ?>" data-id="<?php echo $id; ?>"><?php echo $lang['yes']; ?></button>
		<button class="reg_button close_modal default_btn"><?php echo $lang['cancel']; ?></button>
	</div>
</div>
<?php
echo boomOverModal(clean());
?>