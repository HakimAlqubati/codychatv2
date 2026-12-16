<?php
$brtl = 0;
function getGreetingTime()
{
	global $data, $lang;
	date_default_timezone_set($data['user_timezone']);
	$greetingTime = '';
	$hour = date('G');
	if ($hour >= 4 && $hour < 12) {
		$greetingTime = '' . $lang['greet_time1'] . '';
	} else if ($hour >= 12 && $hour < 16) {
		$greetingTime = '' . $lang['greet_time2'] . '';
	} else if ($hour >= 16 && $hour <= 23) {
		$greetingTime = '' . $lang['greet_time3'] . '';
	} else if ($hour >= 0 && $hour < 4) {
		$greetingTime = '' . $lang['greet_time4'] . '';
	}
	return $greetingTime;
}

function getGreetingMessage()
{
	global $data, $lang;
	date_default_timezone_set($data['user_timezone']);
	$greetingMessage = '';
	$hour = date('G');
	if ($hour >= 4 && $hour < 12) {
		$greetingMessage = '' . $lang['greet_msg1'] . '';
	} else if ($hour >= 12 && $hour < 16) {
		$greetingMessage = '' . $lang['greet_msg2'] . '';
	} else if ($hour >= 16 && $hour <= 23) {
		$greetingMessage = '' . $lang['greet_msg3'] . '';
	} else if ($hour >= 0 && $hour < 4) {
		$greetingMessage = '' . $lang['greet_msg4'] . '';
	}
	return $greetingMessage;
}

function getGreetingClass()
{
	global $data;
	date_default_timezone_set($data['user_timezone']);
	$greetingClass = '';
	$hour = date('G');
	if ($hour >= 4 && $hour < 12) {
		$greetingClass = 'time-morning';
	} else if ($hour >= 12 && $hour < 16) {
		$greetingClass = 'time-afternoon';
	} else if ($hour >= 16 && $hour <= 23) {
		$greetingClass = 'time-night';
	} else if ($hour >= 0 && $hour < 4) {
		$greetingClass = 'time-night';
	}
	return $greetingClass;
}
function leftRank($user){
	global $data;
	if(isBot($user)){
		return '';
	}
	$rank = systemRank($user['user_rank'], 'left_rank');
	if($rank != ''){
		return $rank;
	}
}
if (isRtl($data['user_language'])) {
	$brtl = 1;
}
if ($brtl == 1) {
	$lang['greet_time1'] = 'صباح الخير ، ';
	$lang['greet_time2'] = 'مساء جميل ، ';
	$lang['greet_time3'] = 'مساء الخير ، ';
	$lang['greet_time4'] = 'تصبح على خير ، ';
	$lang['greet_msg1'] = 'نتمنى لك صباح جميل هذا اليوم.';
	$lang['greet_msg2'] = 'هذا المساء سيكون افضل يوم في حياتك.';
	$lang['greet_msg3'] = 'مساء هذا اليوم لن يتكرر مره ثانيه.';
	$lang['greet_msg4'] = 'نتمنى لك سهره جميله معنا.';
} else {
	$lang['greet_time1'] = 'Good morning ، ';
	$lang['greet_time2'] = 'Good night ، ';
	$lang['greet_time3'] = 'Beautiful night ، ';
	$lang['greet_time4'] = 'Happy dreams ، ';
	$lang['greet_msg1'] = 'We hope you a nice morning today.';
	$lang['greet_msg2'] = 'We hope you a nice evening today.';
	$lang['greet_msg3'] = 'This evening wont be like any day.';
	$lang['greet_msg4'] = 'We hope you a happy evening today.';
}
?>
<?php if ($addons['addons_access'] == 1) {
	$bbfv = boomFileVersion();
?>
	<script data-cfasync="false" type="text/javascript">
		$(document).ready(function() {
			boomAddCss('addons/AA_left_menu_welcome/files/css.css<?php echo $bbfv; ?>');
			$('<div class="user-info-wrapper sm quick-report-side"><div class="peep_greeting"><div class="clearfix"></div></div><div class="profile-wrapper sm" align="middle"><div id="greeting_ico" class="<?php echo getGreetingClass(); ?>"></div><img src="<?php echo myavatar($data['user_tumb']); ?>" class="avsex left-avatar" alt="<?php echo $data['user_name']; ?>"><div id="greeting_ico2"><?php echo leftRank($data); ?></div></div><div class="user-info sm"><div class="welcome-text"><span class="greeting_time"><?php echo getGreetingTime(); ?></span><div class="username2">-:[ <?php echo $data['user_name']; ?> ]:-</div><span class="greeting_message"><?php echo getGreetingMessage(); ?></span></div></div></div>').insertBefore('#status_menu');
		});
	</script>
<?php } ?>