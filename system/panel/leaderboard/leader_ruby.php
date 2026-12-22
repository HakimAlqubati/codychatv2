<?php
require(__DIR__ . '/../../config_session.php');
require(__DIR__ . '/../../function_leaderboard.php');

if(!useWallet()){ 
	die();
}
start();
?>
<div class="pad15">
	<div id="ruby_leaderboard_content">
		<?php echo getRubyLeader(); ?>
	</div>
</div>
<?php
echo boomLeftPanel(clean(), 'أعلى الجواهر');
?>
