<?php
$load_addons = 'adnoyer';
require('../../../system/config_addons.php');
if(!canManageAddons()) die();
if(!adnoyerEnsureSchema()) die();

function adnoyerPostReward($id, $enabled, $gold, $message){
    global $mysqli;
    $id = (int)$id; $enabled = (int)$enabled; $gold = (int)$gold;
    if($id < 1 || !in_array($enabled, array(0,1), true)) return false;
    if($gold < 0) $gold = 0;
    if($gold > 1000000) $gold = 1000000;
    $message = trim(strip_tags((string)$message));
    if(function_exists('mb_substr')) $message = mb_substr($message, 0, 400, 'UTF-8'); else $message = substr($message, 0, 400);
    $message = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $stmt = $mysqli->prepare("INSERT INTO boom_adnoyer_rewards (adnoyer_id,reward_enabled,reward_gold,notification_text) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE reward_enabled=VALUES(reward_enabled),reward_gold=VALUES(reward_gold),notification_text=VALUES(notification_text)");
    if(!$stmt) return false;
    $stmt->bind_param('iiis', $id, $enabled, $gold, $message);
    $ok = $stmt->execute(); $stmt->close();
    return $ok;
}

if(isset($_POST['adnoyer_status'], $_POST['adnoyer_delay'], $_POST['adnoyer_hide'], $_POST['adnoyer_users'], $_POST['adnoyer_mlogs'], $_POST['adnoyer_reward_master'])){
    $status = (int)$_POST['adnoyer_status'];
    $delay = (int)$_POST['adnoyer_delay'];
    $hide = (int)$_POST['adnoyer_hide'];
    $users = (int)$_POST['adnoyer_users'];
    $mlogs = (int)$_POST['adnoyer_mlogs'];
    $master = (int)$_POST['adnoyer_reward_master'];
    $status = $status === 1 ? 1 : 0;
    $master = $master === 1 ? 1 : 0;
    $delay = max(15, min(86400, $delay));
    $users = max(1, min(10, $users));
    $mlogs = max(3, min(15, $mlogs));
    $hide = max(0, min(100, $hide));
    $stmt = $mysqli->prepare("UPDATE boom_addons SET custom1=?,custom2=?,custom3=?,custom4=?,custom5=?,custom6=? WHERE addons='adnoyer'");
    if(!$stmt) { echo 0; die(); }
    $stmt->bind_param('iiiiii', $status, $delay, $hide, $mlogs, $users, $master);
    $ok = $stmt->execute(); $stmt->close();
    redisUpdateAddons('adnoyer');
    echo $ok ? 5 : 0; die();
}

if(isset($_POST['adnoyer_save'], $_POST['adnoyer_title'], $_POST['adnoyer_content'])){
    $id = (int)$_POST['adnoyer_save'];
    $title = trim((string)$_POST['adnoyer_title']);
    $title = function_exists('mb_substr') ? mb_substr($title,0,200,'UTF-8') : substr($title,0,200);
    $content = adnoyerEscape(clearBreak((string)$_POST['adnoyer_content']));
    $stmt = $mysqli->prepare("UPDATE boom_adnoyer SET adnoyer_title=?,adnoyer_content=? WHERE adnoyer_id=?");
    if(!$stmt) { echo boomCode(0); die(); }
    $stmt->bind_param('ssi', $title, $content, $id);
    $ok = $stmt->execute(); $stmt->close();
    $rewardEnabled = (int)($_POST['reward_enabled'] ?? 0);
    $rewardGold = (int)($_POST['reward_gold'] ?? 0);
    $rewardNotify = (string)($_POST['reward_notify'] ?? '');
    $rewardOK = adnoyerPostReward($id, $rewardEnabled, $rewardGold, $rewardNotify);
    $get_back = $mysqli->query("SELECT * FROM boom_adnoyer WHERE adnoyer_id = '$id' LIMIT 1");
    if($ok && $rewardOK && $get_back && $get_back->num_rows == 1){
        $adnoyer = $get_back->fetch_assoc();
        $content = boomAddonsTemplate('../addons/adnoyer/system/template/adnoyer_data', $adnoyer);
        echo boomCode(1, array('data'=> $content)); die();
    }
    echo boomCode(0); die();
}

if(isset($_POST['delete_adnoyer'])){
    $id = (int)$_POST['delete_adnoyer'];
    $stmt = $mysqli->prepare("DELETE FROM boom_adnoyer WHERE adnoyer_id=?");
    if($stmt){ $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close(); }
    $stmt = $mysqli->prepare("DELETE FROM boom_adnoyer_rewards WHERE adnoyer_id=?");
    if($stmt){ $stmt->bind_param('i',$id); $stmt->execute(); $stmt->close(); }
    echo 1; die();
}

if(isset($_POST['adnoyer_new'], $_POST['adnoyer_title'], $_POST['adnoyer_content'])){
    $title = trim((string)$_POST['adnoyer_title']);
    $title = function_exists('mb_substr') ? mb_substr($title,0,200,'UTF-8') : substr($title,0,200);
    $content = adnoyerEscape(clearBreak((string)$_POST['adnoyer_content']));
    $date = time();
    $stmt = $mysqli->prepare("INSERT INTO boom_adnoyer (adnoyer_title,adnoyer_content,adnoyer_date) VALUES (?,?,?)");
    if(!$stmt) { echo boomCode(0); die(); }
    $stmt->bind_param('ssi', $title, $content, $date);
    $ok = $stmt->execute(); $last_id = (int)$stmt->insert_id; $stmt->close();
    $rewardEnabled = (int)($_POST['reward_enabled'] ?? 0);
    $rewardGold = (int)($_POST['reward_gold'] ?? 0);
    $rewardNotify = (string)($_POST['reward_notify'] ?? '');
    $rewardOK = adnoyerPostReward($last_id, $rewardEnabled, $rewardGold, $rewardNotify);
    $get_back = $mysqli->query("SELECT * FROM boom_adnoyer WHERE adnoyer_id = '$last_id' LIMIT 1");
    if($ok && $rewardOK && $get_back && $get_back->num_rows == 1){
        $adnoyer = $get_back->fetch_assoc();
        $content = boomAddonsTemplate('../addons/adnoyer/system/template/adnoyer_data', $adnoyer);
        echo boomCode(1, array('data'=> $content)); die();
    }
    echo boomCode(0); die();
}
?>