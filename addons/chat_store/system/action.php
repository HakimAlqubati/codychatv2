<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');
require_once __DIR__ . '/integrated_lib.php';
csStoreEnsureSchema();
csStoreEnsureExtensionSchema();
if ((csStoreGetMeta('store_lifecycle','installed') !== 'installed' || csStoreGetMeta('store_enabled','1') !== '1') && (!function_exists('canManageAddons') || !canManageAddons())) { http_response_code(403); exit('0'); }


if(isset($_POST['set_addon_access'])){
    $rank = escape($_POST['set_addon_access']);
    if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_addons SET addons_access = '$rank' WHERE addons = 'chat_store'");
	echo 1;
}
if(isset($_POST['set_store_item1'], $_POST['set_store_info1'], $_POST['set_store_price1'], $_POST['set_store_level1'], $_POST['set_store_item2'], $_POST['set_store_info2'], $_POST['set_store_price2'],
$_POST['set_store_level2'], $_POST['set_store_item3'], $_POST['set_store_info3'], $_POST['set_store_price3'], $_POST['set_store_level3'],
$_POST['set_item1_time1'], $_POST['set_item2_time1'], $_POST['set_item3_time1'])){
    $item1 = escape($_POST['set_store_item1']);
    $info1 = escape($_POST['set_store_info1']);
    $price1 = escape($_POST['set_store_price1']);
    $level1 = escape($_POST['set_store_level1']);
    $item2 = escape($_POST['set_store_item2']);
    $info2 = escape($_POST['set_store_info2']);
    $price2 = escape($_POST['set_store_price2']);
    $level2 = escape($_POST['set_store_level2']);
    $item3 = escape($_POST['set_store_item3']);
    $info3 = escape($_POST['set_store_info3']);
    $price3 = escape($_POST['set_store_price3']);
    $level3 = escape($_POST['set_store_level3']);
    $time1 = escape($_POST['set_item1_time1']);
    $time2 = escape($_POST['set_item2_time1']);
    $time3 = escape($_POST['set_item3_time1']);
    if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_store SET store_name = '$item1', store_info = '$info1', store_price = '$price1', store_level = '$level1', store_time = '$time1'  WHERE store_id = '1'");
	$mysqli->query("UPDATE boom_store SET store_name = '$item2', store_info = '$info2', store_price = '$price2', store_level = '$level2', store_time = '$time2' WHERE store_id = '2'");
	$mysqli->query("UPDATE boom_store SET store_name = '$item3', store_info = '$info3', store_price = '$price3', store_level = '$level3', store_time = '$time3' WHERE store_id = '3'");
	echo 1;
}
if(isset($_POST['set_store_Primitem1'], $_POST['set_store_Priminfo1'], $_POST['set_store_Primprice1'], $_POST['set_store_Primlevel1'], $_POST['set_store_Primitem2'], $_POST['set_store_Priminfo2'], 
$_POST['set_store_Primprice2'], $_POST['set_store_Primlevel2'], $_POST['set_store_Primitem3'], $_POST['set_store_Priminfo3'], $_POST['set_store_Primprice3'], $_POST['set_store_Primlevel3'])){
    $item1 = escape($_POST['set_store_Primitem1']);
    $info1 = escape($_POST['set_store_Priminfo1']);
    $price1 = escape($_POST['set_store_Primprice1']);
    $level1 = escape($_POST['set_store_Primlevel1']);
    $item2 = escape($_POST['set_store_Primitem2']);
    $info2 = escape($_POST['set_store_Priminfo2']);
    $price2 = escape($_POST['set_store_Primprice2']);
    $level2 = escape($_POST['set_store_Primlevel2']);
    $item3 = escape($_POST['set_store_Primitem3']);
    $info3 = escape($_POST['set_store_Priminfo3']);
    $price3 = escape($_POST['set_store_Primprice3']);
    $level3 = escape($_POST['set_store_Primlevel3']);
    if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_store SET store_name = '$item1', store_info = '$info1', store_price = '$price1', store_level = '$level1' WHERE store_id = '4'");
	$mysqli->query("UPDATE boom_store SET store_name = '$item2', store_info = '$info2', store_price = '$price2', store_level = '$level2' WHERE store_id = '5'");
	$mysqli->query("UPDATE boom_store SET store_name = '$item3', store_info = '$info3', store_price = '$price3', store_level = '$level3' WHERE store_id = '6'");
	echo 1;
}
//=== Developer Mode
if(isset($_POST['setdev_coins'], $_POST['setdev_level'], $_POST['setdev_target'])){
	$setdev_coins = escape($_POST['setdev_coins']);
	$setdev_level = escape($_POST['setdev_level']);
	$setdev_target = escape($_POST['setdev_target']);
	$user = userDetails($setdev_target);
	if(!boomAllow(10)){
        die();
    }
    if(!isGreater($user['user_rank'])){
        die();
    }
    if(!ctype_digit($setdev_coins) || !ctype_digit($setdev_level)){
		echo 2;
		die();
	}
	$mysqli->query("UPDATE boom_users SET user_coins = '$setdev_coins', user_level = '$setdev_level', user_action = user_action + 1 WHERE user_id = '$setdev_target'");
	echo 1;
	die();
}

// upgrade user premium
if(isset($_POST['premium_plan'], $_POST['premium_target'])){
	$premium_plan = escape($_POST['premium_plan']);
	$premium_target = escape($_POST['premium_target']);
	$user = userDetails($premium_target);
	$new_time = premiumNewTime($premium_plan, $user);
	if(!boomAllow(11)){
        die();
    }
	if($premium_plan == 1){
		$mysqli->query("UPDATE boom_users SET user_prim = '1', prim_end = '$new_time', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		$message = 'Your membership has been upgraded to Premium 7 days';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
	elseif($premium_plan == 2){
		$mysqli->query("UPDATE boom_users SET user_prim = '2', prim_end = '$new_time', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		$message = 'Your membership has been upgraded to Premium Extended 15 days';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
	elseif($premium_plan == 3){
		$mysqli->query("UPDATE boom_users SET user_prim = '3', prim_end = '$new_time', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		$message = 'Your membership has been upgraded to Premium 1 Month';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
	elseif($premium_plan == 4){
		$mysqli->query("UPDATE boom_users SET user_prim = '4', prim_end = '$new_time', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		$message = 'Your membership has been upgraded to Premium for a period 6 Months';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
	elseif($premium_plan == 5){
		$mysqli->query("UPDATE boom_users SET user_prim = '5', prim_end = '$new_time', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		$message = 'Your membership has been upgraded to Premium 1 Year';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
	elseif($premium_plan == 0){
		$mysqli->query("UPDATE boom_users SET user_prim = '0', prim_end = '0', user_action = user_action + 1 WHERE user_id = '$premium_target'");
		
		$message = 'Your Premium Membership has expired';
	    postPrivate($data['system_id'], $user['user_id'], $message);
		echo 1;
		die();
	}
}
// send / take coins
if(isset($_POST['send_coins'], $_POST['target'])){
	$coins = escape($_POST['send_coins']);
	$target = escape($_POST['target']);
	$user = userDetails($target);
	if(!boomAllow($data['allow_sendcoins'])){
	    die();
	}
	if($data['user_coins'] == 0){
	    echo 2;
	    die();
	}
	if($data['user_coins'] < $coins){
	    echo 2;
	    die();
	}
	if(empty($coins)){
	    echo 2;
	    die();
	}
	if($coins < 1){
	    echo 2;
	    die();
	}
	if(!ctype_digit($coins)){
		echo 2;
		die();
	}
	    $mysqli->query("UPDATE boom_users SET user_coins = user_coins + $coins WHERE user_id = '$target'");
	    $mysqli->query("UPDATE boom_users SET user_coins = user_coins - $coins WHERE user_id = '{$data['user_id']}'");
		$msg = str_replace(array('@hunter@', '@target@', '@coins@'), array($data['user_name'], $user['user_name'], $coins), 'User [ <b style="color:red;">@hunter@</b> ] Send [ <b style="color:green;">@coins@</b> ] Coins to the member [ <b style="color:blue;">@target@</b> ] Congratulations to him');
		systemPostChat($data['user_roomid'], $msg);
	    echo 1;
}
if(isset($_POST['take_coins'], $_POST['target'])){
	$tcoins = escape($_POST['take_coins']);
	$target = escape($_POST['target']);
	$user = userDetails($target);
	if(!boomAllow($data['allow_takecoins'])){
	    die();
	}
	if($user['user_coins'] == 0){
	    echo 2;
	    die();
	}
	if($user['user_coins'] < $tcoins){
	    echo 2;
	    die();
	}
	if($tcoins == ''){
	    echo 2;
	    die();
	}
	if($tcoins < 1){
	    echo 2;
	    die();
	}
	if(!ctype_digit($tcoins)){
		echo 2;
		die();
	}
	    $mysqli->query("UPDATE boom_users SET user_coins = user_coins - $tcoins WHERE user_id = '$target'");
		$msg = str_replace(array('@hunter@', '@target@', '@coins@'), array($data['user_name'], $user['user_name'], $tcoins), 'قام [ <b style="color:red;">@hunter@</b> ] بخصم [ <b style="color:green;">@coins@</b> ] كوينز من العضو [ <b style="color:blue;">@target@</b> ] التزم بالقوانين');
		systemPostChat($data['user_roomid'], $msg);
	    echo 1;
}
if(isset($_POST['set_allow_sendcoins'],$_POST['set_allow_takecoins'])){
	$allow_sendcoins = escape($_POST['set_allow_sendcoins']);
	$allow_takecoins = escape($_POST['set_allow_takecoins']);
	if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_setting SET allow_sendcoins = '$allow_sendcoins', allow_takecoins = '$allow_takecoins'");
	echo 1;
	die();
}
if(isset($_POST['set_coins_gift'],$_POST['set_coins_code'])){
	$set_coinsgift = escape($_POST['set_coins_gift']);
	$set_coinscode = escape($_POST['set_coins_code']);
	if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_setting SET coins_gift_text = '$set_coinsgift', coins_gift_code = '$set_coinscode'");
	$news_msg = str_replace(array('@gift@','@code@'),array($set_coinsgift,$set_coinscode), 'Administration sent a gift, Gift code is <b data="@gift@" class="copy_gift_code" style="color:#b70606;">[ @gift@ ]</b> copy it and paste main room and get <b style="color:#b70606;">[ @code@ Coin ]</b> We wish you a good time');
	$msg4 = str_replace(array('@gift@','@code@'),array($set_coinsgift,$set_coinscode), 'Administration sent a gift,Gift code is <b data="@gift@" class="copy_gift_code" style="color:#b70606;">[ @gift@ ]</b> Click on the code or copy paste main room and get <b style="color:#b70606;">[ @code@ Coins ]</b> We Wish you Good time');
	systemPostChat($data['user_roomid'], $msg4, array('color'=> 'gift_msg', 'type'=> 'gift_bg animate__animated animate__backInDown'));
	systemPostNews($data['system_id'], $news_msg);
	echo 1;
	die();
}
if(isset($_POST['resetcoins'])){
	if(!boomAllow(10)){
        die();
    }
	$mysqli->query("UPDATE boom_users SET user_coins = 0");
	echo 1;
	die();
}
?>