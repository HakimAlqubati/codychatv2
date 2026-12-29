<?php
require(__DIR__ . '/../config_session.php');

function editEmail(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$email_raw = isset($_POST['email']) ? $_POST['email'] : (isset($_POST['set_user_email']) ? $_POST['set_user_email'] : '');
	$target = escape($_POST['target'], true);
	$email = escape(trim($email_raw));
	$user = userDetails($target);
	if (empty($user) || !canModifyEmail($user)){
		return boomError('error');
	}
	if (!validEmail($email)){
		return boomError('invalid_email');
	}
	$smail = smailProcess($email);
	$mysqli->query("UPDATE boom_users SET user_email = '$email', user_smail = '$smail' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function editName(){
	global $mysqli, $data;
	if (!setPost('target', 'name')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$name = escape(trim($_POST['name']));
	$user = userDetails($target);
	if (empty($user) || !canModifyName($user)){
		return boomError('error');
	}
	if (!validName($name)){
		return boomError('invalid_username');
	}
	$old_name = $user['user_name'];
	if ($old_name == $name){
		return batch(
			batchHideModal(),
			batchSuccess('saved')
		);
	}
	// Ensure no collision with another member using auto-numbering if needed
	$name = generateUniqueUsername($name, $target);
	$user['user_roomid'] = $data['user_roomid'];
	changeNameLog($user, $name);
	$mysqli->query("UPDATE boom_users SET user_name = '$name' WHERE user_id = '$target'");
	if(function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($target, ['feature.change-username']); }
	boomConsole('rename_user', [
		'target' => $target,
		'custom' => $old_name
	]);
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchText('pro_admin_name', $name),
		batchSuccess('saved'),
		batchActionArgs('updateUserlistName', [$target, $name])
	);
}

function editMood(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$mood_raw = isset($_POST['mood']) ? $_POST['mood'] : (isset($_POST['user_new_mood']) ? $_POST['user_new_mood'] : '');
	$target = escape($_POST['target'], true);
	$mood = escape(trim($mood_raw));
	$user = userDetails($target);
	if (empty($user) || !canModifyMood($user)){
		return boomError('error');
	}
	if ($mood !== '' && !validText($mood)){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_mood = '$mood' WHERE user_id = '$target'");
	if((string)($user['user_mood'] ?? '') !== (string)$mood && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($target, ['feature.status-text']); }
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved'),
		batchActionArgs('updateUserlistMood', [$target, $mood])
	);
}

function editPassword(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$pass_raw = isset($_POST['pass']) ? $_POST['pass'] : (isset($_POST['user_new_password']) ? $_POST['user_new_password'] : '');
	$target = escape($_POST['target'], true);
	$pass = escape($pass_raw);
	$user = userDetails($target);
	if (empty($user) || !canModifyPassword($user)){
		return boomError('error');
	}
	if (!validPassword($pass)){
		return boomError('invalid_pass');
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
	if (!setPost('target')){
		return boomError('error');
	}
	$about_raw = isset($_POST['about']) ? $_POST['about'] : (isset($_POST['set_user_about']) ? $_POST['set_user_about'] : '');
	$target = escape($_POST['target'], true);
	$about = escape($about_raw);
	$user = userDetails($target);
	if (empty($user) || !canModifyAbout($user)){
		return boomError('error');
	}
	$check = $mysqli->query("SELECT uid FROM boom_users_data WHERE uid = '$target' LIMIT 1");
	if ($check && $check->num_rows > 0){
		$mysqli->query("UPDATE boom_users_data SET user_about = '$about' WHERE uid = '$target'");
	}
	else {
		$mysqli->query("INSERT INTO boom_users_data (uid, user_about) VALUES ('$target', '$about')");
	}
	$chatshopConflicts = [];
	if($color != '' && (string)($user['user_color'] ?? '') !== (string)$color){ $chatshopConflicts[] = 'feature.name-color'; }
	if($font != '' && (string)($user['user_font'] ?? '') !== (string)$font){ $chatshopConflicts[] = 'feature.name-font'; }
	if($chatshopConflicts && function_exists('chatShopRevokeNativeConflicts')){ chatShopRevokeNativeConflicts($target, $chatshopConflicts); }
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function editColor(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canModifyColor($user)){
		return boomError('error');
	}
	$color = isset($_POST['color']) ? escape($_POST['color']) : (isset($_POST['user_color']) ? escape($_POST['user_color']) : '');
	$font = isset($_POST['font']) ? escape($_POST['font']) : (isset($_POST['user_font']) ? escape($_POST['user_font']) : '');
	if ($color === ''){
		$color = 'user';
	}
	$mysqli->query("UPDATE boom_users SET user_color = '$color', user_font = '$font' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('saved')
	);
}

function blockFeatures(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canBlockUser($user)){
		return boomError('error');
	}
	$bupload = isset($_POST['bupload']) ? (intval($_POST['bupload']) ? 1 : 0) : (isset($_POST['set_bupload']) ? 1 : (int)$user['bupload']);
	$bnews = isset($_POST['bnews']) ? (intval($_POST['bnews']) ? 1 : 0) : (isset($_POST['set_bnews']) ? 1 : (int)$user['bnews']);
	$bcall = isset($_POST['bcall']) ? (intval($_POST['bcall']) ? 1 : 0) : (isset($_POST['set_bcall']) ? 1 : (int)$user['bcall']);
	$mysqli->query("UPDATE boom_users SET bupload = '$bupload', bnews = '$bnews', bcall = '$bcall' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchSuccess('saved')
	);
}

function handleRankChange(){
	global $mysqli, $data;
	if (!setPost('target', 'rank')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$rank = escape($_POST['rank'], true);
	$user = userDetails($target);
	if (empty($user) || !canRankUser($user)){
		return boomError('error');
	}
	$mysqli->query("UPDATE boom_users SET user_rank = '$rank', user_action = user_action + 1 WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function toggleVerify(){
	global $mysqli, $data, $setting;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canEditUser($user, $setting['can_verify'], 1)){
		return boomError('error');
	}
	$new_verify = $user['user_verify'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_users SET user_verify = '$new_verify' WHERE user_id = '$target'");
	redisUpdateUser($target);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete')
	);
}

function toggleAuth(){
	global $mysqli, $data, $setting;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canAuth() || !canEditUser($user, $setting['can_auth'], 0)){
		return boomError('error');
	}
	$new_auth = $user['user_auth'] == 1 ? 0 : 1;
	$mysqli->query("UPDATE boom_users SET user_auth = '$new_auth' WHERE user_id = '$target'");
	if ($new_auth == 1) {
		$check = $mysqli->query("SELECT uid FROM boom_users_data WHERE uid = '$target' LIMIT 1");
		if ($check && $check->num_rows > 0){
			$mysqli->query("UPDATE boom_users_data SET badge_auth = 1 WHERE uid = '$target'");
		} else {
			$mysqli->query("INSERT INTO boom_users_data (uid, badge_auth) VALUES ('$target', 1)");
		}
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
		return boomError('error');
	}
	if (!canCreateUser()){
		return boomError('error');
	}
	$name = escape(trim($_POST['name']));
	$password = escape($_POST['password']);
	$email = escape(trim($_POST['email']));
	$gender = isset($_POST['gender']) ? escape($_POST['gender'], true) : 3;
	$age = isset($_POST['age']) ? escape($_POST['age'], true) : 0;
	if (!validName($name)){
		return boomError('invalid_username');
	}
	if (!validPassword($password)){
		return boomError('invalid_pass');
	}
	if (!validEmail($email)){
		$email = generateAutoEmail();
	}
	$name = generateUniqueUsername($name);
	$pro = [
		'name' => $name,
		'password' => hashPassword($password),
		'email' => $email,
		'gender' => $gender,
		'age' => $age,
		'birth' => null,
		'verify' => 0,
		'cookie' => 0
	];
	$new_user = boomInsertUser($pro, 1);
	if (empty($new_user)){
		return boomError('error');
	}
	redisUpdateUser($new_user['user_id']);
	return batch(
		batchHideModal(),
		batchSuccess('action_complete'),
		batchPrepend('member_list', boomTemplate('element/admin_user', $new_user))
	);
}

function deleteUser(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canDeleteUser($user)){
		return boomError('error');
	}
	clearUserData($user);
	return batch(
		batchHideAllModal(),
		batchDelete('found' . $target),
		batchSuccess('action_complete')
	);
}

function setVpn(){
	global $mysqli, $data;
	if (!setPost('target')){
		return boomError('error');
	}
	$target = escape($_POST['target'], true);
	$user = userDetails($target);
	if (empty($user) || !canWhitelist($user)){
		return boomError('error');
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
