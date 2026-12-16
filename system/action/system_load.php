<?php
require(__DIR__ . '/../config_session.php');

session_write_close();

$curpage = escape($_POST['cp']);

function updateAge(){
	global $mysqli, $data;
	$age = getDateAge($data['user_birth']);
	if($age != $data['user_age']){
		$mysqli->query("UPDATE boom_users SET user_age = '$age' WHERE user_id = '{$data['user_id']}'");
		redisUpdateUser($data['user_id']);
	}
}
function boomGeo(){
    global $mysqli, $data;
    if(checkGeo()){
        require BOOM_PATH . '/system/location/country_list.php';
        require BOOM_PATH . '/system/location/timezone.php';
        $ip = getIp();
        $country = 'ZZ';
        $tzone = $data['user_timezone'];
		$loc = doCurl("http://ip-api.com/json/{$ip}?fields=status,countryCode,timezone");
		$res = json_decode($loc, true);
        if($res && isset($res['status']) && $res['status'] === 'success'){
            if(isset($res['countryCode']) && array_key_exists($res['countryCode'], $country_list)){
                $country = escape($res['countryCode']);
            }
            if(isset($res['timezone']) && in_array($res['timezone'], $timezone)){
                $tzone = escape($res['timezone']);
            }
        }
        $mysqli->query("UPDATE boom_users SET user_ip = '$ip', country = '$country', user_timezone = '$tzone' WHERE user_id = '{$data['user_id']}'");
        redisUpdateUser($data['user_id']);
    }
}

$check_age = updateAge();
$check_geo = boomGeo();

if($curpage == 'chat'){
	if(isRegmuted($data)){
		echo boomPendingEmptyModal(boomTemplate('element/regmute'), 400);
		die();
	}
}
?>