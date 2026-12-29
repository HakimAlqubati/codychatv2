<?php
$load_addons = 'daily_rewards';
require(__DIR__ . '/../../../system/config_addons.php');
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');

$config = drGetConfig();
if(!drUserAllowed($config)){
    echo json_encode(array('code' => 0, 'message' => 'المكافآت اليومية غير متاحة لهذا الحساب.'), JSON_UNESCAPED_UNICODE);
    die();
}

$command = isset($_POST['do']) ? escape($_POST['do']) : 'state';
if($command === 'state'){
    $state = drGetState();
    echo json_encode(array('code' => $state ? 1 : 0, 'state' => $state), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    die();
}
if($command === 'heartbeat'){
    drHeartbeat();
    echo json_encode(array('code' => 1), JSON_UNESCAPED_UNICODE);
    die();
}
if($command === 'claim_daily' || $command === 'claim_weekly'){
    $result = drClaimReward($command === 'claim_daily' ? 'daily' : 'weekly');
    $state = drGetState();
    echo json_encode(array('code' => !empty($result['ok']) ? 1 : 0, 'message' => $result['message'], 'reward' => isset($result['reward']) ? $result['reward'] : null, 'state' => $state), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    die();
}
echo json_encode(array('code' => 0, 'message' => 'طلب غير معروف.'), JSON_UNESCAPED_UNICODE);
die();
?>
