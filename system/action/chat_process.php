<?php
require(__DIR__ . '/../config_session.php');

if(mainBlocked()){
	die();
}

if (!isset($_POST['content'], $_POST['quote'])){
	echo boomCode(0);
	die();
}
$format = $_POST['format'] ?? 'normal';
if($format !== 'normal'){
	echo boomCode(0);
	die();
}
if(isTooLong($_POST['content'], $setting['max_main'])){
	echo boomCode(0);
	die();
}

$quote = escape($_POST['quote'], true);
$content = escape($_POST['content']);
$content = wordFilter($content, 1);
$content = textFilter($content);

if(!validText($content)){
	echo boomModalWarning('subfont');
	die();
}

if(empty($content) && $content !== '0' || !inRoom()){
	echo boomCode(0);
	die();
}

$result = userPostChat($content, array('quote'=> $quote));

echo boomAction('appendSelfChatMessage' , $result);
?>



