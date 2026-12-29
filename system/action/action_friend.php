<?php
require(__DIR__ . '/../config_session.php');

function addFriend(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	if (mySelf($target)){
		return boomError('error');
	}
	$targetUser = userDetails($target);
	if (empty($targetUser) || !canFriend($targetUser)){
		return boomError('error');
	}
	if (function_exists('userAcceptFriend') && !userAcceptFriend($targetUser)){
		return boomError('error');
	}
	$check = $mysqli->query("SELECT id, hunter, target, fstatus FROM boom_friends WHERE (hunter = '{$data['user_id']}' AND target = '$target') OR (hunter = '$target' AND target = '{$data['user_id']}') LIMIT 1");
	if ($check && $check->num_rows > 0){
		$existing = $check->fetch_assoc();
		// If the other user already sent us a pending request, accept both sides automatically
		if ((int)$existing['hunter'] === (int)$target && (int)$existing['fstatus'] === 2){
			$mysqli->query("UPDATE boom_friends SET fstatus = '3', viewed = '1' WHERE id = '{$existing['id']}'");
			$rev = $mysqli->query("SELECT id FROM boom_friends WHERE hunter = '{$data['user_id']}' AND target = '$target' LIMIT 1");
			if ($rev && $rev->num_rows > 0){
				$mysqli->query("UPDATE boom_friends SET fstatus = '3', viewed = '1' WHERE hunter = '{$data['user_id']}' AND target = '$target'");
			} else {
				$mysqli->query("INSERT INTO boom_friends (hunter, target, fstatus, viewed) VALUES ('{$data['user_id']}', '$target', '3', '1')");
			}
			redisUpdateUser($data['user_id']);
			redisUpdateUser($target);
			updateNotify($target);
			updateNotify($data['user_id']);
			return batch(
				batchHideModal(),
				batchSuccess('action_complete')
			);
		}
		if ((int)$existing['fstatus'] >= 2){
			return boomSuccess('friend_sent');
		}
	}
	$mysqli->query("DELETE FROM boom_friends WHERE hunter = '{$data['user_id']}' AND target = '$target'");
	$mysqli->query("INSERT INTO boom_friends (hunter, target, fstatus, viewed) VALUES ('{$data['user_id']}', '$target', '2', '0')");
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
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$mysqli->query("DELETE FROM boom_friends WHERE (hunter = '{$data['user_id']}' AND target = '$target') OR (hunter = '$target' AND target = '{$data['user_id']}')");
	redisUpdateUser($data['user_id']);
	redisUpdateUser($target);
	updateNotify($data['user_id']);
	updateNotify($target);

	if (isset($_POST['acu_del_friend'])){
		$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE hunter = '{$data['user_id']}' AND fstatus > 1");
		$remaining = $count ? (int) $count->fetch_assoc()['cnt'] : 0;
		if ($remaining == 0){
			return batch(batchDelete('mfriend' . $target), batchHideModal(), batchSuccess('action_complete'));
		}
		return batch(batchDelete('mfriend' . $target), batchSuccess('action_complete'));
	}

	$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE target = '{$data['user_id']}' AND fstatus = '2'");
	$remaining = $count ? (int) $count->fetch_assoc()['cnt'] : 0;
	if ($remaining == 0){
		return batch(
			batchDelete('friend_request' . $target),
			batchHide('friends_menu'),
			batchHide('notify_friends'),
			batchVar('curFriends', 0),
			batchSuccess('action_complete')
		);
	}
	return batch(batchDelete('friend_request' . $target), batchSuccess('action_complete'));
}

function acceptFriend(){
	global $mysqli, $data;
	if (!setPost('id')){
		return boomError('error');
	}
	$id = escape($_POST['id'], true);
	$check = $mysqli->query("SELECT id, hunter, target FROM boom_friends WHERE id = '$id' AND target = '{$data['user_id']}' AND fstatus = '2' LIMIT 1");
	if (!$check || $check->num_rows < 1){
		return boomError('error');
	}
	$friend = $check->fetch_assoc();
	$hunter = (int) $friend['hunter'];
	$me = (int) $data['user_id'];

	// Update sender -> receiver row to accepted (3)
	$mysqli->query("UPDATE boom_friends SET fstatus = '3', viewed = '1' WHERE id = '$id' AND target = '$me'");

	// Ensure reciprocal row receiver -> sender exists with fstatus = 3 so BOTH appear in each other's friend list
	$rev = $mysqli->query("SELECT id FROM boom_friends WHERE hunter = '$me' AND target = '$hunter' LIMIT 1");
	if ($rev && $rev->num_rows > 0){
		$mysqli->query("UPDATE boom_friends SET fstatus = '3', viewed = '1' WHERE hunter = '$me' AND target = '$hunter'");
	} else {
		$mysqli->query("INSERT INTO boom_friends (hunter, target, fstatus, viewed) VALUES ('$me', '$hunter', '3', '1')");
	}

	redisUpdateUser($hunter);
	redisUpdateUser($me);
	updateNotify($hunter);
	updateNotify($me);

	$count = $mysqli->query("SELECT COUNT(*) as cnt FROM boom_friends WHERE target = '$me' AND fstatus = '2'");
	$remaining = $count ? (int) $count->fetch_assoc()['cnt'] : 0;
	if ($remaining == 0){
		return batch(
			batchDelete('friend_request' . $hunter),
			batchHide('friends_menu'),
			batchHide('notify_friends'),
			batchVar('curFriends', 0),
			batchSuccess('action_complete')
		);
	}
	return batch(
		batchDelete('friend_request' . $hunter),
		batchSuccess('action_complete')
	);
}

if (isset($_POST['acu_add_friend'])){
	echo addFriend();
	die();
}
if (isset($_POST['acu_del_friend']) || isset($_POST['acu_decline_friend'])){
	echo removeFriend();
	die();
}
if (isset($_POST['acu_accept_friend'])){
	echo acceptFriend();
	die();
}
die();
?>
