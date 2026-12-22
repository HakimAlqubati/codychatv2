<?php
require(__DIR__ . '/../config_session.php');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	echo json_encode(['code' => 0, 'error' => 'invalid_method']);
	die();
}

$uid = (int) $data['user_id'];
$updates = [];

// 1. Segmented privacy fields: user_private, user_call
$segmentedFields = ['user_private', 'user_call'];
foreach ($segmentedFields as $col) {
	if (isset($_POST[$col])) {
		$val = (int) $_POST[$col];
		$allowed = boomAllow(1) ? [0, 1, 2, 3] : [0, 1];
		if (!in_array($val, $allowed, true)) {
			$val = 1;
		}
		$updates[] = "$col = '$val'";
	}
}

// 2. Boolean toggle fields
$toggleFields = [
	'ufriend',
	'user_bubble',
	'pmusic',
	'ashare',
	'sshare',
	'lshare',
	'fshare',
	'gshare',
];
foreach ($toggleFields as $col) {
	if (isset($_POST[$col])) {
		$val = ((int) $_POST[$col]) > 0 ? 1 : 0;
		$updates[] = "$col = '$val'";
	}
}

// 3. Sound settings (encoded identically to action_profile.php::saveSound)
$newSound = null;
if (
	isset($_POST['sound_update']) ||
	isset($_POST['sound_chat']) ||
	isset($_POST['sound_private']) ||
	isset($_POST['sound_notify']) ||
	isset($_POST['sound_name']) ||
	isset($_POST['sound_call'])
) {
	$chat    = isset($_POST['sound_chat'])    ? (((int) $_POST['sound_chat']) > 0 ? 1 : 0)    : soundStatus(1);
	$private = isset($_POST['sound_private']) ? (((int) $_POST['sound_private']) > 0 ? 1 : 0) : soundStatus(2);
	$notify  = isset($_POST['sound_notify'])  ? (((int) $_POST['sound_notify']) > 0 ? 1 : 0)  : soundStatus(3);
	$name    = isset($_POST['sound_name'])    ? (((int) $_POST['sound_name']) > 0 ? 1 : 0)    : soundStatus(4);
	$call    = isset($_POST['sound_call'])    ? (((int) $_POST['sound_call']) > 0 ? 1 : 0)    : soundStatus(5);

	$sound = soundCode('chat', $chat)
		. soundCode('private', $private)
		. soundCode('notify', $notify)
		. soundCode('name', $name)
		. soundCode('call', $call);

	if ($sound === '') {
		$sound = '0';
	}
	$soundEsc = escape($sound);
	$updates[] = "user_sound = '$soundEsc'";
	$newSound = $sound;
}

if (empty($updates)) {
	echo json_encode(['code' => 0, 'error' => 'no_changes']);
	die();
}

$sql = "UPDATE boom_users SET " . implode(', ', $updates) . " WHERE user_id = '$uid'";
$ok = $mysqli->query($sql);

if (!$ok) {
	echo json_encode(['code' => 0, 'error' => 'db_error']);
	die();
}

redisUpdateUser($uid);

$resp = ['code' => 1];
if ($newSound !== null) {
	$resp['sound'] = $newSound;
}
echo json_encode($resp);
die();
