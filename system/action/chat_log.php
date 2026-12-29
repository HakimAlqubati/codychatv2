<?php
require(__DIR__ . '/../config_chat.php');

if(isset($_POST['last'], $_POST['caction'], $_POST['fload'], $_POST['priv'], $_POST['lastp'], $_POST['pcount'], $_POST['room'], $_POST['notify'], $_POST['curset'])){
	
	$last = escape($_POST['last'], true);
	$fload = escape($_POST['fload'], true);
	$caction = escape($_POST['caction'], true);
	$priv = escape($_POST['priv'], true);
	$lastp = escape($_POST['lastp'], true);
	$pcount = escape($_POST['pcount'], true);
	$croom = escape($_POST['room'], true);
	$notify = escape($_POST['notify'], true);
	$curset = escape($_POST['curset'], true);
	
	if($croom != $data['user_roomid']){
		echo boomJson(array("check" => 188, "act" => $data['user_action']));
		die();
	}
	
	$d['mlogs'] = [];
	$d['plogs'] = [];
	$d['pcount'] = $pcount;
	$cpriv = 1;
    // chat_log.php has a dedicated polling path, so apply the private-message whitelist here.
    if (function_exists('fpIsCurrentUserJailed') && fpIsCurrentUserJailed()
        && function_exists('fpRestrictionEnabled') && fpRestrictionEnabled('private_messages')) {
        if ($priv < 1 || !function_exists('fpIsAllowedAdminTarget') || !fpIsAllowedAdminTarget($priv)) {
            $cpriv = 0;
        }
    }
	
	 
	if(time() > $data['last_action'] + 30){
		$ip = getIp();
		$gold_update = '';
		$ruby_update = '';
		if(useWallet()){
			if(canGoldReward()){
				$gold_update = ",user_gold = user_gold + {$setting['gold_base']}, last_gold = '" . time() . "'";
			}
			if(canRubyReward()){
				$ruby_update = ",user_ruby = user_ruby + {$setting['ruby_base']}, last_ruby = '" . time() . "'";
			}
		}
		$mysqli->query("UPDATE boom_users SET last_action = '" . time() . "', user_beat = user_beat + 1, user_ip = '$ip' $gold_update $ruby_update WHERE user_id = '{$data['user_id']}'");
		redisUpdateUser($data['user_id']);
	}
	
	 
	if($notify < $data['naction']){
		$d['notify'] = getNotification();
	}

	 
	if($fload == 0){
		$d['rdata'] = createRoomData($room);
	}
	else if($caction != $room['rcaction']){
		$d['mlogs'] = getChatLogs($data['user_roomid'], $last);
	}
	
	 
	if(!empty($room['rldelete']) && !delExpired($room['rltime'])){
		$d['del'] = $room['rldelete'];
	}
	
	 
	if(!canPrivate()){
		$cpriv = 0;
	}
	if($priv > 0 && $cpriv > 0){
		if($pcount != $data['pcount']){
			$d['plogs'] = getPrivateLogs($priv, $lastp);
		}
		if(!empty($data['pdel']) && !delExpired($data['pdeltime'])){
			$d['pdel'] = $data['pdel'];
		}
	}
	
	 
	if(canEditRoom()){
		$d['rset'] = 1;
	}
	
	 
	if(haveRole($data['user_role'])){
		$d['role'] = $data['user_role'];
	}
	
	 
	$d['rm'] = checkMute($data);
	
	 
	if($data['private_count'] > 0){
		$d['pico'] = $data['private_count'];
	}
	
	if($setting['curset'] > $curset){
		$d['curset'] = reloadSettings();
	}
	
	 
	if(isWarned($data)){
		$d['warn'] = $data['warn_msg'];
	}
	
	 
	if($cpriv > 0){
		$d['pcount'] = (int) $data['pcount'];
	}

	$d['cact'] = (int) $room['rcaction'];
	$d['act'] = (int) $data['user_action'];
	$d['curp'] = (int) $priv;
	$d['spd'] = (int)$setting['speed'];
	$d['acd'] = (int) $setting['act_delay'];
	$d['pmin'] = (int) $setting['allow_private'];
	$d['call'] = (int) $data['ucall'];
	$d['uwall'] = (int) $data['user_wall'];
	
	echo boomJson($d);
}
?>