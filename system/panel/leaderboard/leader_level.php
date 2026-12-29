<?php
require(__DIR__ . '/../../config_session.php');
require(__DIR__ . '/../../function_leaderboard.php');

if(!useLevel()){ 
	die();
}
start();
?>
<div class="pad15">
	<div id="level_leaderboard_content">
		<?php echo getLevelLeader(); ?>
	</div>
	</div>
<?php
echo boomLeftPanel(clean(), $lang['level_leaderboard']);
?>