<?php
require('../../../system/config.php');
require_once __DIR__ . '/addons_function.php';
$adnoyerAddon = addonsDetails('adnoyer');
$masterRewardEnabled = !empty($adnoyerAddon) && (int)($adnoyerAddon['custom6'] ?? 0) === 1;
$token = isset($_GET['t']) ? (string)$_GET['t'] : '';
if(!preg_match('/\\A[a-f0-9]{64}\\z/i', $token)) { http_response_code(404); exit; }
$stmt = $mysqli->prepare("SELECT link_id,target_url,reward_gold,notification_text,created_at FROM boom_adnoyer_reward_links WHERE token=? LIMIT 1");
if(!$stmt){ http_response_code(503); exit; }
$stmt->bind_param('s',$token); $stmt->execute(); $res=$stmt->get_result(); $reward=$res?$res->fetch_assoc():false; $stmt->close();
if(!$reward){ http_response_code(404); exit; }
$target = adnoyerValidUrl($reward['target_url']);
if(!$target){ http_response_code(410); exit; }
$now = time();
if(($now-(int)$reward['created_at']) > 2592000){ header('Location: '.$target, true, 302); exit; }
$uid = !empty($data['user_id']) ? (int)$data['user_id'] : 0;
$canReceive = $masterRewardEnabled && $uid > 0 && !empty($data) && validSession() && !isBot($data) && !isBanned($data) && !isKicked($data);
$paid = false;
if($canReceive && (int)$reward['reward_gold'] > 0){
    $user = userDetails($uid);
    if(!empty($user)){
        $mysqli->begin_transaction();
        $linkId=(int)$reward['link_id']; $claimedAt=$now;
        $claim=$mysqli->prepare("INSERT IGNORE INTO boom_adnoyer_reward_claims (link_id,user_id,claimed_at) VALUES (?,?,?)");
        $claimOk=false;
        if($claim){
            $claim->bind_param('iii',$linkId,$uid,$claimedAt);
            $claim->execute();
            $claimOk=($claim->affected_rows===1);
            $claim->close();
        }
        if($claimOk){
            addGold($user, (int)$reward['reward_gold']);
            if($mysqli->errno){
                $mysqli->rollback();
                header('Location: '.$target, true, 302);
                exit;
            }
            $mysqli->commit();
            redisUpdateUser($uid);
            $message = html_entity_decode((string)$reward['notification_text'], ENT_QUOTES, 'UTF-8');
            if(trim($message)==='') $message='حصلت على {gold} ذهب من مكافأة البوت';
            $message = str_replace('{gold}', (string)(int)$reward['reward_gold'], $message);
            $message = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            boomNotify('adnoyer_gold', array('target'=>$uid,'source'=>'adnoyer','custom'=>$message,'icon'=>'gold'));
            $paid=true;
        }
        else {
            $mysqli->commit();
        }
    }
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Referrer-Policy: no-referrer');
header('Location: '.$target, true, 302);
exit;
?>