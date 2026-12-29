<?php
if(!defined('BOOM')){ return; }

// The hook is included from inside core action functions. Use a process-wide
// constant rather than an include-local variable so the global callback sees
// the active state regardless of the caller's PHP scope.
$drHookActive = false;
if(isset($mysqli) && is_object($mysqli)){
    $drInstalled = $mysqli->query("SELECT addons FROM boom_addons WHERE addons = 'daily_rewards' LIMIT 1");
    if($drInstalled && $drInstalled->num_rows > 0){
        $drHookActive = true;
        require_once __DIR__ . '/lib.php';
    }
}
if(!defined('DR_DAILY_REWARDS_HOOK_ACTIVE')){
    define('DR_DAILY_REWARDS_HOOK_ACTIVE', $drHookActive);
}

if(!function_exists('dailyRewardsTrack')){
    function dailyRewardsTrack($metric, $amount = 1, $reference = 0){
        if(!defined('DR_DAILY_REWARDS_HOOK_ACTIVE') || !DR_DAILY_REWARDS_HOOK_ACTIVE || !function_exists('drRewardTrack')){ return false; }
        return drRewardTrack($metric, $amount, $reference);
    }
}
?>
