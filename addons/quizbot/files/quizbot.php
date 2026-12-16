<?php
include(addonsLang('quizbot'));
require_once BOOM_PATH . '/system/addon_menu_labels.php';
$quizMenuTitle = addonMenuLabelGet('quizbot', 'مسابقة الأعضاء');
?>
<script data-cfasync="false">

quizLeaderboard = function(){
	$.post('addons/quizbot/system/leaderboard.php', { 
		token: utk,
		}, function(response) {
		showModal(response, 420);
	});
}

$(document).ready(function(){
	appLeftMenu('question-circle', <?php echo json_encode($quizMenuTitle, JSON_UNESCAPED_UNICODE); ?>, 'quizLeaderboard();', '', 'quizbot');
	boomAddCss('addons/quizbot/files/quizbot.css');
	if (!window.QuizbotAutoRunnerStarted) {
		window.QuizbotAutoRunnerStarted = true;
		var quizbotTick = function(){
			if (typeof user_room !== 'undefined' && Number(user_room) !== <?php echo (int)(addonsDetails('quizbot')['custom1'] ?? 0); ?>) return;
			if (typeof utk === 'undefined' || !utk) return;
			$.post('addons/quizbot/system/tick.php', {token:utk}).fail(function(){});
		};
		quizbotTick();
		window.QuizbotAutoRunnerTimer = setInterval(quizbotTick, 8000);
	}
});
</script>