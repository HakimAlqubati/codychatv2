<?php
require(__DIR__ . '/../../config_session.php');
require(__DIR__ . '/../../function_leaderboard.php');

if(!useLike()){ 
	die();
}
start();
?>
<div class="pad15">
	<div id="like_leaderboard_content">
		<?php echo getLikeLeader(); ?>
	</div>
	</div>
<?php
echo boomLeftPanel(clean(), $lang['like_leaderboard']);
?>