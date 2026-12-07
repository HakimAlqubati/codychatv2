<?php
require(__DIR__ . '/../config_session.php');

function addFriend(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$targetUser = userDetails($target);
	if (empty($targetUser) || !canFriend($targetUser)){
		return boomCode(0);
	}
	$check = $mysqli->query("SELECT * FROM boom_friends WHERE ((hunter = '{$data['user_id']}' AND target = '$target') OR (hunter = '$target' AND target = '{$data['user_id']}')) AND fstatus > 0");
	if ($check && $check->num_rows > 0){
		return boomCode(0);
	}
    $mysqli->query("INSERT INTO boom_friends (hunter, target, fstatus) VALUES ('{$data['user_id']}', '$target', '2')");
    redisUpdateUser($data['user_id']);
    redisUpdateUser($target);
    updateNotify($target);
    return batch(
		batchHideModal(),
		batchSuccess('friend_sent')
	);
}

function removeFriend(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$mysqli->query("DELETE FROM boom_friends WHERE (hunter = '{$data['user_id']}' AND target = '$target') OR (hunter = '$target' AND target = '{$data['user_id']}')");
	redisUpdateUser($data['user_id']);
	redisUpdateUser($target);

	if (isset($_POST['acu_del_friend'])){
		$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE hunter = '{$data['user_id']}' AND fstatus > 1");
		$remaining = (int) $count->fetch_assoc()['cnt'];
		if ($remaining == 0){
			return batch(batchDelete('mfriend' . $target), batchHideModal());
		}
		return batch(batchDelete('mfriend' . $target), batchSuccess('action_complete'));
	}

	$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE target = '{$data['user_id']}' AND fstatus = '2'");
	$remaining = (int) $count->fetch_assoc()['cnt'];
	if ($remaining == 0){
		return batch(
			batchDelete('friend_request' . $target),
			batchHide('friends_menu'),
			batchHide('notify_friends'),
			batchVar('curFriends', 0)
		);
	}
	return batch(batchDelete('friend_request' . $target), batchSuccess('action_complete'));
}

function acceptFriend(){
	global $mysqli, $data;
	if (!setPost('id')){
		return;
	}
	$id = escape($_POST['id'], true);
	$mysqli->query("UPDATE boom_friends SET fstatus = '3' WHERE id = '$id' AND target = '{$data['user_id']}'");
	$check = $mysqli->query("SELECT hunter, target FROM boom_friends WHERE id = '$id'");
	if ($check && $check->num_rows > 0){
		$friend = $check->fetch_assoc();
		redisUpdateUser($friend['hunter']);
		redisUpdateUser($data['user_id']);

		$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE target = '{$data['user_id']}' AND fstatus = '2'");
		$remaining = (int) $count->fetch_assoc()['cnt'];
		if ($remaining == 0){
			return batch(
				batchDelete('friend_request' . $friend['hunter']),
				batchHide('friends_menu'),
				batchHide('notify_friends'),
				batchVar('curFriends', 0)
			);
		}
		return batch(
			batchDelete('friend_request' . $friend['hunter']),
			batchSuccess('action_complete')
		);
	}
	redisUpdateUser($data['user_id']);
	return batch(batchSuccess('action_complete'));
}

if (isset($_POST['acu_add_friend'])){
	echo addFriend();
}
if (isset($_POST['acu_del_friend']) || isset($_POST['acu_decline_friend'])){
	echo removeFriend();
}
if (isset($_POST['acu_accept_friend'])){
	echo acceptFriend();
}
die();
?>
