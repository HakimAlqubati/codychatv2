<?php
require(__DIR__ . '/../config_session.php');

if(privateBlocked()){
	die();
}

session_write_close();

if (!isset($_POST['target'], $_POST['content'], $_POST['quote'])){
	echo boomCode(0);
	die();
}

if(isTooLong($_POST['content'], $setting['max_private'])){
	echo boomCode(0);
	die();
}

$target = escape($_POST['target'], true);
$user = userRelationDetails($target);

if(function_exists('megaStorePrivateNeedsApproval') && megaStorePrivateNeedsApproval((int)$target,(int)$data['user_id'])){
	echo boomActionArgs('megaStorePrivateGate', array((int)$target, megaStorePrivateRequestState((int)$target,(int)$data['user_id'])));
	die();
}
if(!canSendPrivate($user)){
	echo boomError('cannot_contact');
	die();
}

$child_check = childSafeCheck($data, $user);
if(!empty($child_check)){
	echo $child_check;
	die();
}

$content = escape($_POST['content']);
$quote = escape($_POST['quote'], true);
$content = wordFilter($content);
$content = textFilter($content);

if(!validText($content)){
	echo boomModalWarning('subfont');
	die();
}

if(empty($content) || !inRoom()){
	echo boomCode(0);
	die();
}

$result = userPostPrivate($user, $content, array('quote'=> $quote));

echo boomAction('appendSelfPrivateMessage', $result);
die();

?>