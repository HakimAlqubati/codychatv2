<?php
require(__DIR__ . '/../../config_session.php');
require(__DIR__ . '/../../function_leaderboard.php');

if(!useWallet()){ 
	die();
}
start();
?>
<div class="pad15">
	<div id="gold_leaderboard_content">
		<?php echo getGoldLeader('user_gold'); ?>
	</div>
</div>
<?php
echo boomLeftPanel(clean(), $lang['gold_leaderboard']);
?>