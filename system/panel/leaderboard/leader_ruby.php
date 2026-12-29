<?php
require(__DIR__ . '/../../config_session.php');
require(__DIR__ . '/../../function_leaderboard.php');

if(!useWallet()){
    die();
}

start();
?>
<div class="pad15" id="ruby_leaderboard_content">
    <?php echo getRubyLeader(); ?>
</div>
<?php
echo boomLeftPanel(clean(), isset($lang['ruby_leaderboard']) ? $lang['ruby_leaderboard'] : 'أعلى الجواهر');
?>
