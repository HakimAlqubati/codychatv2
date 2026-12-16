<?php
$load_addons = 'adnoyer';
require(__DIR__ . '/../../../../system/config_cron.php');
if((int)$addons['custom1'] === 0) die();
$addons = addonsDetails('adnoyer');
if(empty($addons)) die();
$data = userDetails($addons['bot_id']);
if(empty($data)) die();
if(!adnoyerEnsureSchema()) die();

function adnoyerPostChat($rooms, $items){
    global $mysqli, $data, $addons;
    foreach($rooms as $room){
        if(empty($items)) continue;
        $item = $items[array_rand($items)];
        $message = $item['adnoyer_content'];
        $rewardEnabled = ((int)($addons['custom6'] ?? 0) === 1 && (int)($item['reward_enabled'] ?? 0) === 1);
        if($rewardEnabled){
            $message = adnoyerPrepareRewardLinks($message, (int)$item['adnoyer_id'], 1, (int)$item['reward_gold'], (string)$item['notification_text']);
        }
        botPostChat($data['user_id'], $room, $message);
    }
    $roomList = listThisArray($rooms);
    if(!empty($roomList)){
        $now=time();
        $mysqli->query("UPDATE boom_rooms SET rcaction=rcaction+1,room_action='$now',adnoyer_time='$now' WHERE room_id IN ($roomList)");
        redisUpdateRoomList($roomList);
    }
}

mysqli_close($mysqli);
function runAdnoyer(){
    global $mysqli, $setting, $addons, $data;
    $rooms = array(); $items = array();
    $mysqli->query("DELETE FROM boom_chat WHERE user_id = '{$addons['bot_id']}'");
    $get = $mysqli->query("SELECT a.*, COALESCE(r.reward_enabled,0) AS reward_enabled, COALESCE(r.reward_gold,0) AS reward_gold, COALESCE(r.notification_text,'') AS notification_text FROM boom_adnoyer a LEFT JOIN boom_adnoyer_rewards r ON r.adnoyer_id=a.adnoyer_id WHERE a.adnoyer_id>0");
    if($get && $get->num_rows>0){ while($row=$get->fetch_assoc()){ $items[]=$row; } }
    else return false;
    $check = $mysqli->query("SELECT boom_rooms.room_id,boom_rooms.adnoyer_time,
        (SELECT count(post_id) FROM boom_chat WHERE post_date>=boom_rooms.adnoyer_time AND user_id!='{$addons['bot_id']}' AND user_id!='{$setting['system_id']}' AND post_roomid=boom_rooms.room_id) AS log_count,
        (SELECT count(user_id) FROM boom_users WHERE user_roomid=boom_rooms.room_id AND last_action>='".getDelay()."') AS user_count
        FROM boom_rooms");
    $later=time()-(int)$addons['custom2'];
    if($check){ while($r=$check->fetch_assoc()){
        if((int)$r['adnoyer_time'] <= $later && (int)$r['log_count'] >= (int)$addons['custom4'] && (int)$r['user_count'] >= (int)$addons['custom5']) $rooms[]=(int)$r['room_id'];
    }}
    if(!empty($rooms) && !empty($items)) adnoyerPostChat($rooms,$items);
    $expiry=time()-2592000;
    $mysqli->query("DELETE FROM boom_adnoyer_reward_claims WHERE claimed_at<'$expiry'");
    $mysqli->query("DELETE FROM boom_adnoyer_reward_links WHERE created_at<'$expiry'");
}
$i=0; $max=3;
while($i<=$max){
    $mysqli=@new mysqli(BOOM_DHOST,BOOM_DUSER,BOOM_DPASS,BOOM_DNAME);
    if($mysqli->connect_errno) break;
    runAdnoyer();
    mysqli_close($mysqli);
    $i++;
    if($i<=$max) sleep(15);
}
die();
?>