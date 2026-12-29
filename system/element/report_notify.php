<?php
$report_message = '';
$data = '';

if($boom['report_type'] == 1){
	$report_message = $lang['reported_chat'];
	$data = 'data-boom="box/show_chat_report" data-id="' . $boom['report_id'] . '"';
}
else if($boom['report_type'] == 2){
	$report_message = $lang['reported_post'];
	$data = 'data-boom="box/show_wall_report" data-id="' . $boom['report_id'] . '"';
}
else if($boom['report_type'] == 3){
	$report_message = $lang['reported_private'];
	$data = 'data-boom="box/show_private_report" data-id="' . $boom['report_id'] . '"';
}
else if($boom['report_type'] == 4){
	$report_message = $lang['reported_profile'];
	$data = 'data-boom="action/action_reports" name="acs_dismiss_report" data-id="' . $boom['report_id'] . '" data-type="' . $boom['report_type'] . '" onclick="getProfile(' . $boom['report_target'] . ');"';
}
else if($boom['report_type'] == 5){
	$report_message = $lang['reported_news'];
	$data = 'data-boom="box/show_news_report" data-id="' . $boom['report_id'] . '"';
}
else if($boom['report_type'] == 6){
	$report_message = ((int)$boom['report_room'] === 2) ? 'بلاغ عن رد في كرسي الاعتراف' : 'بلاغ عن سؤال في كرسي الاعتراف';
	$data = 'data-boom="box/show_chair_report" data-id="' . (int)$boom['report_id'] . '"';
}
?>

<div <?php echo $data; ?> class="boom_request fmenu_item bhover brad5 notify_item" id="report<?php echo $boom['report_id']; ?>">
	<div class="notify_avatar">
		<img src="<?php echo myAvatar($boom['user_tumb']); ?>"/>
	</div>
	<div class="notify_details">
		<p class="hnotify username <?php echo myColor($boom); ?>"><?php echo $boom['user_name']; ?></p>
		<p class="notify_text"><?php echo $report_message; ?></p>
		<p class="vpad3 sub_text text_xsmall">
			<span class="bold"><?php echo $lang['reason']; ?> - </span> 
			<?php echo renderReport($boom['report_reason']); ?>
		</p>
	</div>
</div>