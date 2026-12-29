<?php
if(!defined('BOOM')){
	die();
}

$modernRoomData = is_array($boom) ? $boom : [];
$modernRoomTopic = [];
if(!empty($modernRoomData['room_id']) && !empty($modernRoomData['topic'])){
	$modernRoomTopic = getTopic($modernRoomData);
}
$modernRoomDescription = trim((string) ($modernRoomData['description'] ?? ''));
$modernTopicContent = (string) ($modernRoomTopic['content'] ?? '');
?>
<div class="modern-chat-announcements" id="modernChatAnnouncements" aria-label="إعلانات الغرفة" <?php echo ($modernTopicContent === '' && $modernRoomDescription === '') ? 'hidden' : ''; ?>>
	<aside class="modern-pinned-topic" id="modernPinnedTopic" role="note" aria-label="الرسالة القرآنية المثبتة" <?php echo $modernTopicContent === '' ? 'hidden' : ''; ?>>
		<div class="modern-pinned-band">
			<i class="fa fa-thumb-tack" aria-hidden="true"></i>
			<span>الرسالة القرآنية المثبتة</span>
			<span class="modern-topic-state">مثبّتة</span>
		</div>
		<div class="modern-topic-message" id="modernTopicMessage"><?php echo $modernTopicContent; ?></div>
	</aside>
	<div class="modern-room-ticker" id="modernRoomTicker" role="status" aria-label="إشعار الغرفة المتحرك" <?php echo $modernRoomDescription === '' ? 'hidden' : ''; ?>>
		<div class="modern-ticker-label"><i class="fa fa-bullhorn" aria-hidden="true"></i><span>إشعار الغرفة</span></div>
		<div class="modern-ticker-viewport"><span class="modern-ticker-text" id="modernTickerText"><?php echo htmlspecialchars($modernRoomDescription, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></span></div>
	</div>
</div>
