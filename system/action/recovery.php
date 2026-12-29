<?php
require('../config.php');

function sendAccountRecovery(){
	global $mysqli;
	$raw_email = isset($_POST['remail']) ? $_POST['remail'] : (isset($_POST['rec_email']) ? $_POST['rec_email'] : '');
	$email = escape(trim($raw_email));
	if(!isEmail($email)){
		return boomError('invalid_email');
	}
	if(isAutoEmail($email)){
		return boomJson(array(
			'etype' => 'error',
			'econtent' => 'هذا البريد افتراضي مولد تلقائياً ولا يمكنه استقبال رسائل الاستعادة. يرجى استخدام بريد إلكتروني حقيقي.'
		));
	}
	$getuser = $mysqli->query("SELECT * FROM boom_users WHERE user_email = '$email' AND user_bot = 0 LIMIT 1");
	if($getuser && $getuser->num_rows > 0){
		$user = $getuser->fetch_assoc();
		if(isAutoEmail($user['user_email'])){
			return boomJson(array(
				'etype' => 'error',
				'econtent' => 'الحساب مرتبط ببريد افتراضي لا يستقبل الرسائل.'
			));
		}
		$rmail = sendRecovery($user);
		if($rmail == 1){
			return batch(
				batchHideModal(),
				batchSuccess('recovery_sent')
			);
		}
		else {
			return boomJson(array(
				'etype' => 'error',
				'econtent' => 'تعذر إرسال رسالة الاستعادة. يرجى التحقق من إعدادات البريد (SMTP) في لوحة التحكم.'
			));
		}
	}
	else {
		return boomError('no_user');
	}
}

function accountRecovery(){
	global $mysqli, $setting;
	$pass = escape($_POST['rpass']);
	$repeat = escape($_POST['rrepeat']);
	$k = escape($_POST['rk']);
	$v = escape($_POST['rv']);
	$t = escape($_POST['rt']);
	
	if($pass == '' || $repeat == ''){
		return boomCode(0, array('error' => 'Please fill all fields'));
	}
	if(!validRecovery($k, $t, $v)){
		return boomCode(0, array('error' => 'Recovery link is invalid or expired'));
	}
	if(!boomSame($pass, $repeat)){
		return boomCode(0, array('error' => 'Passwords do not match'));
	}
	if(!validPassword($pass)){
		return boomCode(0, array('error' => 'Invalid password'));
	}
	$get_recovery = $mysqli->query("SELECT * FROM boom_temp WHERE temp_key = '$k' LIMIT 1");
	if(!$get_recovery || $get_recovery->num_rows < 1){
		return boomCode(0, array('error' => 'Recovery link is invalid or already used'));
	}
	$recovery = $get_recovery->fetch_assoc();
	if((int)$recovery['temp_date'] != (int)$t){
		return boomCode(0, array('error' => 'Recovery link is invalid'));
	}
	if((int)$recovery['temp_date'] < tempTimer()){
		return boomCode(0, array('error' => 'Recovery link has expired'));
	}
	$user = userDetails($recovery['temp_user']);
	if(empty($user)){
		return boomCode(0, array('error' => 'User not found'));
	}
	$new_pass = hashPassword($pass);
	$mysqli->query("UPDATE boom_users SET user_password = '$new_pass' WHERE user_id = '{$user['user_id']}'");
	$mysqli->query("DELETE FROM boom_temp WHERE temp_user = '{$user['user_id']}'");
	redisUpdateUser($user['user_id']);
	return boomCode(1);
}

if (isset($_POST["acu_send_recovery"])){
	echo sendAccountRecovery();
	die();
}
if (isset($_POST["rpass"], $_POST['rrepeat'], $_POST['rk'], $_POST['rv'], $_POST['rt'])){
	echo accountRecovery();
	die();
}
else {
	echo boomCode(0);
	die();
}
?>
