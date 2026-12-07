<?php
require(__DIR__ . '/../config_session.php');

function editEmail(){
	global $mysqli, $data;
	if (!setPost('target', 'set_user_email')){
		return;
	}
	$target = escape($_POST['target'], true);
	$email = escape($_POST['set_user_email']);
	$user = userDetails($target);
	if (empty($user) || !canModifyEmail($user)){
		return boomCode(0);
	}
	if (!validEmail($email)){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_email = '$email' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function editName(){
	global $mysqli, $data;
	if (!setPost('target', 'name')){
		return;
	}
	$target = escape($_POST['target'], true);
	$name = escape($_POST['name']);
	$user = userDetails($target);
	if (empty($user) || !canModifyName($user)){
		return boomCode(0);
	}
	if (!validName($name)){
		return boomError('error');
	}
	if (empty($user)){
		return boomError('error');
	}
	$old_name = $user['user_name'];
	if ($old_name == $name){
		return batch(
			batchHideModal(),
			batchSuccess('saved')
		);
	}
	$user['user_roomid'] = $data['user_roomid'];
	changeNameLog($user, $name);
	$mysqli->query("UPDATE boom_users SET user_name = '$name' WHERE user_id = '$target'");
	boomConsole('rename_user', [
		'target' => $target,
		'custom' => $old_name
	]);
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved'),
		batchActionArgs('updateUserlistName', [$target, $name])
	);
}

function editMood(){
	global $mysqli, $data;
	if (!setPost('target', 'user_new_mood')){
		return;
	}
	$target = escape($_POST['target'], true);
	$mood = escape($_POST['user_new_mood']);
	$user = userDetails($target);
	if (empty($user) || !canModifyMood($user)){
		return boomCode(0);
	}
	if (!validText($mood)){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_mood = '$mood' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved'),
		batchActionArgs('updateUserlistMood', [$target, $mood])
	);
}

function editPassword(){
	global $mysqli, $data;
	if (!setPost('target', 'user_new_password')){
		return;
	}
	$target = escape($_POST['target'], true);
	$pass = escape($_POST['user_new_password']);
	$user = userDetails($target);
	if (empty($user) || !canModifyPassword($user)){
		return boomCode(0);
	}
	if (!validPassword($pass)){
		return boomError('error');
	}
	$hash = hashPassword($pass);
	$mysqli->query("UPDATE boom_users SET user_password = '$hash' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function editAbout(){
	global $mysqli, $data;
	if (!setPost('target', 'set_user_about')){
		return;
	}
	$target = escape($_POST['target'], true);
	$about = escape($_POST['set_user_about']);
	$user = userDetails($target);
	if (empty($user) || !canModifyAbout($user)){
		return boomCode(0);
	}
	$check = $mysqli->query("SELECT user_id FROM boom_users_data WHERE user_id = '$target'");
	if ($check->num_rows > 0){
		$mysqli->query("UPDATE boom_users_data SET user_about = '$about' WHERE user_id = '$target'");
	}
	else {
		$mysqli->query("INSERT INTO boom_users_data (user_id, user_about) VALUES ('$target', '$about')");
	}
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function editColor(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canModifyColor($user)){
		return boomCode(0);
	}
	$color = isset($_POST['user_color']) ? escape($_POST['user_color']) : '';
	$font = isset($_POST['user_font']) ? escape($_POST['user_font']) : '';
	if ($color != ''){
		$mysqli->query("UPDATE boom_users SET user_color = '$color' WHERE user_id = '$target'");
	}
	if ($font != ''){
		$mysqli->query("UPDATE boom_users SET user_font = '$font' WHERE user_id = '$target'");
	}
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function blockFeatures(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canBlockUser($user)){
		return boomCode(0);
	}
	$bupload = isset($_POST['set_bupload']) ? 1 : 0;
	$bnews = isset($_POST['set_bnews']) ? 1 : 0;
	$bcall = isset($_POST['set_bcall']) ? 1 : 0;
	$mysqli->query("UPDATE boom_users SET bupload = '$bupload', bnews = '$bnews', bcall = '$bcall' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function handleRankChange(){
	global $mysqli, $data, $setting;
	if (!setPost('target', 'rank')){
		return;
	}
	$target = escape($_POST['target'], true);
    $rankRaw = (string)$_POST['rank'];
    if(!ctype_digit($rankRaw)) return boomCode(0);
    $rank = (int)$rankRaw;
    $user = userDetails($target);
    if(empty($user) || !validRank($rank) || $rank <= 0 || $rank >= 100 || $rank === botRank()) return boomCode(0);
    $nativeAllowed = canRankUser($user) && canEditUser($user, $setting['can_rank'], 0);
    $delegatedAllowed = function_exists('rankControlCanAssignRank') && rankControlCanAssignRank($data, $user, $rank);
    if(!$nativeAllowed && !$delegatedAllowed) return boomCode(0);
    if($nativeAllowed && !$delegatedAllowed && (int)$data['user_rank'] < 100 && $rank > 70) return boomCode(0);
    $oldRank = (int)$user['user_rank'];
    $mysqli->query("UPDATE boom_users SET user_rank = '$rank', user_action = user_action + 1 WHERE user_id = '$target'");
    if(function_exists('rankControlWriteAudit') && function_exists('rankControlIsActive') && rankControlIsActive()) rankControlWriteAudit('rank_change', (int)$target, $oldRank, $rank, 'Rank changed through CodyChat user management');
    redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function toggleVerify(){
	global $mysqli, $data, $setting;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || verified($user) || !canVerify() || !canEditUser($user, $setting['can_verify'], 0)){
		return boomCode(0);
	}
	$mysqli->query("UPDATE boom_users SET user_verify = 1, valid_key = '' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function toggleAuth(){
	global $mysqli, $data, $setting;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || authUser($user) || !canAuth() || !canEditUser($user, $setting['can_auth'], 0)){
		return boomCode(0);
	}
	$new_auth = 1;
	$mysqli->query("UPDATE boom_users SET user_auth = '$new_auth' WHERE user_id = '$target'");
    if ($new_auth == 1) {
        $mysqli->query("UPDATE boom_users_data SET badge_auth = 1 WHERE uid = '$target' AND badge_auth = 0");
    }
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function createUser(){
	global $mysqli, $data;
	if (!setPost('name', 'password', 'email')){
		return;
	}
	if (!canManageUser() || !canCreateUser()){
		return boomCode(0);
	}
	$name = escape($_POST['name']);
	$password = escape($_POST['password']);
	$email = escape($_POST['email']);
	$gender = isset($_POST['gender']) ? escape($_POST['gender'], true) : 3;
	$age = isset($_POST['age']) ? escape($_POST['age'], true) : 0;
	if (!validName($name)){
		return boomError('error');
	}
	if (!validPassword($password)){
		return boomError('error');
	}
	if (!validEmail($email)){
		return boomError('error');
	}
	$pro = [
		'name' => $name,
		'password' => $password,
		'email' => $email,
		'gender' => $gender,
		'age' => $age
	];
	$new_user = boomInsertUser($pro, 1);
	if (empty($new_user)){
		return boomError('error');
	}
	redisUpdateUser($new_user['user_id']);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		['etype' => 'reload']
	);
}

function deleteUser(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user)){
		return boomCode(0);
	}
	if (!canDeleteUser($user)){
		return boomCode(0);
	}
	clearUserData($user);
	return boomSuccess('action_complete');
}

function setVpn(){
	global $mysqli, $data;
	if (!setPost('target')){
		return;
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || isGuest($user) || !canWhitelist($user)){
		return boomCode(0);
	}
	$new_vpn = $user['uvpn'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_users SET uvpn = '$new_vpn' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

if (isset($_POST['svs_email'])){
	echo editEmail();
}
else if (isset($_POST['svs_name'])){
	echo editName();
}
else if (isset($_POST['svs_mood'])){
	echo editMood();
}
else if (isset($_POST['svs_pass'])){
	echo editPassword();
}
else if (isset($_POST['svs_about'])){
	echo editAbout();
}
else if (isset($_POST['svs_ucolor'])){
	echo editColor();
}
else if (isset($_POST['svs_block'])){
	echo blockFeatures();
}
else if (isset($_POST['acs_rank'])){
	echo handleRankChange();
}
else if (isset($_POST['svs_verify'])){
	echo toggleVerify();
}
else if (isset($_POST['svs_auth'])){
	echo toggleAuth();
}
else if (isset($_POST['svs_add_user'])){
	echo createUser();
}
else if (isset($_POST['acs_del_user'])){
	echo deleteUser();
}
else if (isset($_POST['svs_vpn'])){
	echo setVpn();
}
die();
?>
