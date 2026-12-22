<?php
// Optional custom-rank engine. Definitions are safe before the database connection is opened.
$rankControlEngine = BOOM_PATH . '/addons/rank_control_blk/system/addons_function.php';
if (is_file($rankControlEngine)) { require_once $rankControlEngine; }

function botRank(){
	return 69;
}
function rankList(){
	$ranks = array(0,1,15,25,30,35,40,45,50,69,70,80,90,94,97,100,999);
	if (function_exists('rankControlIsActive') && rankControlIsActive()) {
		foreach (rankControlCustomRanks() as $value => $meta) {
			$value = (int)$value;
			if ($value >= 2 && $value <= 95 && !in_array($value, $ranks, true)) $ranks[] = $value;
		}
	}
	sort($ranks, SORT_NUMERIC);
	return $ranks;
}
function rankIcon($rank){
	if (function_exists('rankControlGetCustomRank')) {
		$meta = rankControlGetCustomRank((int)$rank);
		if (!empty($meta['rank_icon'])) return basename((string)$meta['rank_icon']);
	}
	switch($rank){
		case 0:
			return 'guest.svg';
		case 1:
			return 'user.svg';
		case 15:
			return 'rank_15.svg';
		case 25:
			return 'rank_25.svg';
		case 30:
			return 'rank_30.svg';
		case 35:
			return 'rank_35.svg';
		case 40:
			return 'rank_40.svg';
		case 45:
			return 'rank_45.svg';
		case 50:
			return 'vip.svg';
		case 69:
			return 'bot.svg';
		case 70:
			return 'mod.svg';
		case 80:
			return 'admin.svg';
		case 90:
			return 'super.svg';
		case 94:
			return 'rank_94.svg';
		case 97:
			return 'rank_97.svg';
		case 100:
			return 'owner.svg';
		default:
			return 'user.svg';
	}
}
function rankTitle($rank){
	global $lang;
	if (function_exists('rankControlGetCustomRank')) {
		$meta = rankControlGetCustomRank((int)$rank);
		if (!empty($meta['rank_name'])) return (string)$meta['rank_name'];
	}
	switch($rank){
		case 0:
			return $lang['guest'];
		case 1:
			return $lang['user'];
		case 15:
			return $lang['rank_15'];
		case 25:
			return $lang['rank_25'];
		case 30:
			return $lang['rank_30'];
		case 35:
			return $lang['rank_35'];
		case 40:
			return $lang['rank_40'];
		case 45:
			return $lang['rank_45'];
		case 50:
			return $lang['vip'];
		case 69:
			return $lang['user_bot'];
		case 70:
			return $lang['mod'];
		case 80:
			return $lang['admin'];
		case 90:
			return $lang['super_admin'];
		case 94:
			return $lang['rank_94'];
		case 97:
			return $lang['rank_97'];
		case 100:
			return $lang['owner'];
		case 999:
			return $lang['nobody'];
		default:
			return $lang['user'];
	}
}

 

function roomRankList(){
	return array(0,4,5,6,9);
}

function roomRankTitle($rank){
	global $lang;
	switch($rank){
		case 0:
			return $lang['user'];
		case 4:
			return $lang['r_mod'];
		case 5:
			return $lang['r_admin'];
		case 6:
			return $lang['r_owner'];
		case 9:
			return $lang['nobody'];
		default:
			return $lang['user'];
	}
}
function roomRankIcon($rank){
	switch($rank){
		case 4:
			return 'room_mod.svg';
		case 5:
			return 'room_admin.svg';
		case 6:
			return 'room_owner.svg';
		default:
			return 'user.svg';
	}
}

 

function statusList(){
	return array(1,2,3,99);
}
function statusTitle($status){
	global $lang;
	switch($status){
		case 1:  
			return $lang['online'];
		case 2:  
			return $lang['away'];
		case 3:  
			return $lang['busy'];
		case 99:  
			return $lang['invisible'];
		default: 
			return $lang['online'];
	}
}
function statusIcon($status){
	switch($status){
		case 1:
			return 'online.svg';
		case 2:
			return 'away.svg';
		case 3:
			return 'busy.svg';
		case 99:
			return 'invisible.svg';
		default:
			return 'online.svg';
	}	
}
?>